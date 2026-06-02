<?php
// Arquivo: kanban-project/api/create.php (FINAL E CORRIGIDO - COM SUPRESSÃO DE ERRO)

// ********* CORREÇÃO DE BUG: SUPRIMIR ERROS PHP QUE QUEBRAM O JSON *********
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
// **************************************************************************

header("Content-Type: application/json; charset=UTF-8");

require_once '../app/db/db.php';
require_once '../app/controllers/TaskController.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data['title'] || !$data['categoryId']) {
    echo json_encode(['success' => false, 'message' => 'Título e categoria são obrigatórios.']);
    exit;
}

$title = $data['title'] ?? '';
$description = $data['description'] ?? '';
$priority = $data['priority'] ?? '';
$teamId = $data['teamId'] ?? null;
$deadline = $data['deadline'] ?? null;
$categoriaId = $data['categoryId'] ?? null;
$creatorId = $data['creatorId'] ?? null;
// NOVO: Coleta o array de subtarefas
$subtasks = $data['subtasks'] ?? [];

$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);

$teamId_for_db = (intval($teamId) > 0) ? intval($teamId) : null;

// NOVO: Passa o array $subtasks como último argumento
$newTaskId = $taskController->createTask(
    $title, 
    $priority, 
    $teamId_for_db, 
    $deadline, 
    $categoriaId, 
    $creatorId, 
    $description,
    $subtasks
);

if ($newTaskId !== false) {
    http_response_code(201); 
    echo json_encode(array(
        "message" => "Tarefa criada com sucesso!", 
        "success" => true,
        "taskId" => $newTaskId
    ));
} else {
    http_response_code(500);
    echo json_encode(array("message" => "Falha ao criar a tarefa.", "success" => false));
}
?>