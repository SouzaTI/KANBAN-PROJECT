<?php
// Endpoint para retornar detalhes e logs de uma tarefa
header('Content-Type: application/json; charset=UTF-8');
require_once '../app/db/db.php';
require_once '../app/controllers/TaskController.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit;
}

$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);

// Busca dados da tarefa
$stmt = $db->prepare('SELECT t.id, t.titulo, t.descricao, t.status, t.data_entrega as prazo, c.nome as categoria, e.nome as equipe FROM tarefas t LEFT JOIN categorias c ON t.categoria_id = c.id LEFT JOIN equipes e ON t.equipe_id = e.id WHERE t.id = ?');
$stmt->execute([$id]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$task) {
    echo json_encode(['success' => false, 'message' => 'Tarefa não encontrada']);
    exit;
}

// Busca logs
$logs = [];
$stmt2 = $db->prepare('SELECT m.data_movimentacao, m.status_anterior, m.status_novo, m.comentario, u.nome as quem_moveu FROM movimentacoes m LEFT JOIN usuarios u ON m.usuario_id = u.id WHERE m.tarefa_id = ? ORDER BY m.data_movimentacao DESC');
$stmt2->execute([$id]);
while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
    $logs[] = $row;
}

// NOVO: Busca as subtarefas
$subtasks = $taskController->getSubtasksByTaskId($id);

// NOVO: Inclui o array de subtarefas no retorno
echo json_encode(['success' => true, 'task' => $task, 'logs' => $logs, 'subtasks' => $subtasks]);
?>