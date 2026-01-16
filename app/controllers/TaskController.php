<?php
// Arquivo: app/controllers/TaskController.php (FINAL - COM CRUD SUBTAREFAS E REGRA DE STATUS)

require_once __DIR__ . '/../db/db.php';

class TaskController {
    private $conn;
    private $table_name = "tarefas";
    private $log_table = "movimentacoes";
    private $MASTER_ADMIN_ID = 1; 

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getUserTeamIds($userId) {
        $query = "SELECT equipe_id FROM equipes_membros WHERE usuario_id = :userId";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":userId", $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    }

    public function getUserRole($userId) {
        $query = "SELECT role FROM usuarios WHERE id = :userId"; 
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":userId", $userId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['role'] : 'member';
    }

    public function getUserName($userId) {
        $query = "SELECT nome FROM usuarios WHERE id = :userId";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":userId", $userId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['nome'] : 'Usuário Desconhecido';
    }

    public function getAllTeams() {
        $query = "SELECT id, nome FROM equipes ORDER BY nome ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllCategories() {
        $query = "SELECT id, nome FROM categorias ORDER BY nome ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Cria uma nova categoria e retorna o ID.
     */
    public function createCategory($categoryName) {
        $query = "INSERT INTO categorias (nome) VALUES (:categoryName)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":categoryName", $categoryName);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    /**
     * Busca as tarefas ativas, com filtro principal por EQUIPE.
     */
    public function getActiveKanbanTasks($userId, $teamId = 0, $all = false) {
        if ($all) {
            $query = "SELECT t.*, e.nome as nome_equipe, c.nome as nome_categoria 
                      FROM tarefas t 
                      LEFT JOIN equipes e ON t.equipe_id = e.id 
                      LEFT JOIN categorias c ON t.categoria_id = c.id 
                      WHERE t.status != 'done'
                      ORDER BY t.prioridade DESC, t.data_entrega ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
        } elseif ($teamId > 0) {
            $query = "SELECT t.*, e.nome as nome_equipe, c.nome as nome_categoria 
                      FROM tarefas t 
                      LEFT JOIN equipes e ON t.equipe_id = e.id 
                      LEFT JOIN categorias c ON t.categoria_id = c.id 
                      WHERE t.status != 'done' AND t.equipe_id = ?
                      ORDER BY t.prioridade DESC, t.data_entrega ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$teamId]);
        } else {
            $query = "SELECT t.*, e.nome as nome_equipe, c.nome as nome_categoria 
                      FROM tarefas t 
                      LEFT JOIN equipes e ON t.equipe_id = e.id 
                      LEFT JOIN categorias c ON t.categoria_id = c.id 
                      WHERE t.status != 'done' AND t.usuario_responsavel_id = ?
                      ORDER BY t.prioridade DESC, t.data_entrega ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$userId]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function moveTask($taskId, $newStatus, $oldStatus, $comment, $userId) {
        
        $this->conn->beginTransaction();

        try {
            $update_query = "UPDATE " . $this->table_name . " SET status = :newStatus";
            
            if ($newStatus === 'done') {
                $update_query .= ", concluida_em = NOW()"; 
            } else {
                $update_query .= ", concluida_em = NULL"; 
            }
            
            $update_query .= " WHERE id = :taskId";
            
            $stmt = $this->conn->prepare($update_query);
            $stmt->bindParam(":newStatus", $newStatus);
            $stmt->bindParam(":taskId", $taskId, PDO::PARAM_INT);
            $stmt->execute();
            
            $log_query = "INSERT INTO " . $this->log_table . " 
                          (tarefa_id, usuario_id, status_anterior, status_novo, comentario) 
                          VALUES (:taskId, :userId, :oldStatus, :newStatus, :comment)";
            
            $stmt_log = $this->conn->prepare($log_query);
            $stmt_log->bindParam(":taskId", $taskId, PDO::PARAM_INT);
            $stmt_log->bindParam(":userId", $userId, PDO::PARAM_INT);
            $stmt_log->bindParam(":oldStatus", $oldStatus);
            $stmt_log->bindParam(":newStatus", $newStatus);
            $stmt_log->bindParam(":comment", $comment);
            $stmt_log->execute();
            
            $this->conn->commit(); 
            return true;

        } catch (PDOException $e) {
            $this->conn->rollBack(); 
            error_log("Erro na transação de movimentação: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Cria uma nova tarefa com base na regra de status e subtarefas.
     */
    public function createTask($title, $priority, $teamId, $deadline, $categoryId, $creatorId, $description = '', $subtasks = []) {
        
        $is_team_task = ($teamId !== null && $teamId > 0);
        
        // Regra de Status: Admin -> 'planned', Manager/Member -> 'todo'
        $creatorRole = $this->getUserRole($creatorId); 
        
        if ($creatorRole === 'admin') {
            $initialStatus = 'planned';
        } else {
            $initialStatus = 'todo';
        }
        
        $query = "INSERT INTO " . $this->table_name . " (
                    categoria_id, titulo, descricao, status, prioridade, data_entrega,
                    equipe_id, usuario_responsavel_id
                  ) VALUES (
                    :categoryId, :title, :descricao, :initialStatus, :priority, :deadline, 
                    :equipeId, :usuarioResponsavelId
                  )";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":categoryId", $categoryId, PDO::PARAM_INT);
        $stmt->bindParam(":title", $title);
        $stmt->bindParam(":descricao", $description);
        $stmt->bindParam(":initialStatus", $initialStatus); 
        $stmt->bindParam(":priority", $priority);
        $stmt->bindParam(":deadline", $deadline);

        $equipeId = $is_team_task ? $teamId : null;
        $usuarioResponsavelId = $is_team_task ? null : $creatorId; 
        
        $stmt->bindParam(":equipeId", $equipeId, PDO::PARAM_INT);
        $stmt->bindParam(":usuarioResponsavelId", $usuarioResponsavelId, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $taskId = $this->conn->lastInsertId();
            
            // Processamento e Inserção das Subtarefas
            if (!empty($subtasks) && is_array($subtasks)) {
                $subtaskQuery = "INSERT INTO subtarefas (tarefa_id, descricao) VALUES (?, ?)";
                $stmtSubtask = $this->conn->prepare($subtaskQuery);
                
                foreach ($subtasks as $subtaskDescription) {
                    $desc = trim($subtaskDescription);
                    if (!empty($desc)) {
                        $stmtSubtask->execute([$taskId, $desc]); 
                    }
                }
            }
            
            return $taskId;
        } else {
            return false;
        }
    }

    /**
     * NOVO: Método para atualizar a TAREFA PRINCIPAL (Edição)
     */
    public function updateTask($taskId, $title, $description, $priority, $teamId, $deadline, $categoryId) {
        $query = "UPDATE " . $this->table_name . " SET 
                    titulo = :title, 
                    descricao = :descricao, 
                    prioridade = :priority, 
                    data_entrega = :deadline, 
                    equipe_id = :teamId, 
                    categoria_id = :categoryId
                  WHERE id = :taskId";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":taskId", $taskId, PDO::PARAM_INT);
        $stmt->bindParam(":title", $title);
        $stmt->bindParam(":descricao", $description);
        $stmt->bindParam(":priority", $priority);
        $stmt->bindParam(":deadline", $deadline);
        $stmt->bindParam(":teamId", $teamId, PDO::PARAM_INT);
        $stmt->bindParam(":categoryId", $categoryId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function getCompletedTasksReport($categoryId) {
        $query = "
            SELECT
                t.id AS tarefa_id, t.titulo, t.concluida_em,
                u_m.nome AS quem_moveu,
                m.data_movimentacao, m.status_anterior, m.status_novo, m.comentario
            FROM
                " . $this->table_name . " t
            LEFT JOIN movimentacoes m ON t.id = m.tarefa_id
            LEFT JOIN usuarios u_m ON m.usuario_id = u_m.id
            WHERE t.categoria_id = :categoryId AND t.status = 'done'
            ORDER BY t.concluida_em DESC
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":categoryId", $categoryId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Busca todas as subtarefas de uma tarefa específica.
     */
    public function getSubtasksByTaskId($taskId) {
        $query = "SELECT id, descricao, concluida FROM subtarefas WHERE tarefa_id = :taskId ORDER BY id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":taskId", $taskId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * NOVO: Método para inserir uma Subtarefa em tarefa existente
     */
    public function insertSubtask($taskId, $description) {
        $query = "INSERT INTO subtarefas (tarefa_id, descricao) VALUES (:taskId, :description)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":taskId", $taskId, PDO::PARAM_INT);
        $stmt->bindParam(":description", $description);
        return $stmt->execute();
    }

    /**
     * NOVO: Método para deletar uma Subtarefa
     */
    public function deleteSubtask($subtaskId) {
        $query = "DELETE FROM subtarefas WHERE id = :subtaskId";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":subtaskId", $subtaskId, PDO::PARAM_INT);
        return $stmt->execute();
    }
    
    /**
     * Atualiza o status de conclusão de uma subtarefa.
     */
    public function toggleSubtask($subtaskId, $newStatus) {
        $query = "UPDATE subtarefas SET concluida = :newStatus WHERE id = :subtaskId";
        $stmt = $this->conn->prepare($query);
        $statusInt = $newStatus ? 1 : 0;
        
        $stmt->bindParam(":newStatus", $statusInt, PDO::PARAM_INT);
        $stmt->bindParam(":subtaskId", $subtaskId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
}
?>