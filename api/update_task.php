<?php
// Arquivo: kanban-project/api/update_task.php (NOVO - Edição de Tarefa e Gerenciamento de Subtarefas)

header("Content-Type: application/json; charset=UTF-8");
// Suprimir erros para evitar o 500
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

require_once '../app/db/db.php';
require_once '../app/controllers/TaskController.php';

$data = json_decode(file_get_contents('php://input'), true);

$taskId = $data['id'] ?? null;
if (!$taskId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID da tarefa é obrigatório.']);
    exit;
}

// Dados da Tarefa Principal
$title = $data['title'] ?? '';
$description = $data['description'] ?? '';
$priority = $data['priority'] ?? '';
$teamId = $data['teamId'] ?? null;
$deadline = $data['deadline'] ?? null;
$categoryId = $data['categoryId'] ?? null;
// Subtarefas: array com descrições das NOVAS subtarefas
$newSubtasks = $data['newSubtasks'] ?? []; 
// IDs das subtarefas que JÁ EXISTIAM e foram mantidas/editadas
$existingSubtaskIds = $data['existingSubtaskIds'] ?? [];


$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);

$db->beginTransaction();

try {
    // 1. ATUALIZA A TAREFA PRINCIPAL
    $teamId_for_db = (intval($teamId) > 0) ? intval($teamId) : null;
    $taskController->updateTask(
        $taskId,
        $title,
        $description,
        $priority,
        $teamId_for_db,
        $deadline,
        $categoryId
    );

    // 2. GERENCIAMENTO DAS SUBTAREFAS

    // Passo 2a: Deleta as subtarefas que foram removidas pelo usuário.
    // Pega todas as subtarefas atuais no BD para esta tarefa
    $currentSubtasks = $taskController->getSubtasksByTaskId($taskId);
    
    foreach ($currentSubtasks as $subtask) {
        // Se o ID da subtarefa atual NÃO está na lista de IDs existentes que o frontend enviou, deleta.
        if (!in_array($subtask['id'], $existingSubtaskIds)) {
            $taskController->deleteSubtask($subtask['id']);
        }
    }
    
    // Passo 2b: Insere novas subtarefas (as que vieram como string no array newSubtasks)
    foreach ($newSubtasks as $subtaskDesc) {
        $desc = trim($subtaskDesc);
        if (!empty($desc)) {
            $taskController->insertSubtask($taskId, $desc);
        }
    }

    $db->commit();
    http_response_code(200); 
    echo json_encode(array("message" => "Tarefa e subtarefas atualizadas com sucesso!", "success" => true));

} catch (Exception $e) {
    $db->rollBack();
    error_log("Erro na transação de atualização: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(array("message" => "Falha ao atualizar a tarefa. (" . $e->getMessage() . ")", "success" => false));
}
?>