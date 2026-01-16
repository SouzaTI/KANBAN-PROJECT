<?php
// Arquivo: kanban-project/api/toggle_subtask.php (NOVO)

header("Content-Type: application/json; charset=UTF-8");

require_once '../app/db/db.php';
require_once '../app/controllers/TaskController.php';

$data = json_decode(file_get_contents('php://input'), true);

$subtaskId = $data['subtaskId'] ?? null;
$newStatus = $data['newStatus'] ?? null; // true ou false (booleano)
// $userId é opcional, mas manter por consistência
$userId = $data['userId'] ?? null; 

if (!$subtaskId || $newStatus === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID da subtarefa e novo status são obrigatórios.']);
    exit;
}

$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);

// Chama o método do Controller para fazer o toggle
$success = $taskController->toggleSubtask(intval($subtaskId), $newStatus);

if ($success) {
    echo json_encode(array("message" => "Subtarefa atualizada com sucesso.", "success" => true));
} else {
    http_response_code(500);
    echo json_encode(array("message" => "Falha ao atualizar subtarefa.", "success" => false));
}
?>