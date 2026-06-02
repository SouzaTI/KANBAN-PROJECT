<?php
// Arquivo: kanban-project/api/move.php

// Define o cabeçalho para retornar JSON
header("Content-Type: application/json; charset=UTF-8");

// Acesso ao Controller e DB
require_once '../app/db/db.php';
require_once '../app/controllers/TaskController.php';

// 1. Recebe os dados RAW (JSON do JavaScript)
$data = json_decode(file_get_contents("php://input"));

// 2. Validação básica dos dados recebidos (todos são obrigatórios)
if (
    !isset($data->taskId) || 
    !isset($data->newStatus) || 
    !isset($data->oldStatus) ||
    !isset($data->userId)
) {
    http_response_code(400); // Requisição inválida
    echo json_encode(array("message" => "Dados incompletos para mover a tarefa.", "success" => false));
    exit();
}

// 3. Configuração
$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);

$taskId = $data->taskId;
$newStatus = $data->newStatus;
$oldStatus = $data->oldStatus;
$comment = $data->comment ?? "Movimentação sem comentário."; 
$userId = $data->userId;

// 4. Chama a função de movimentação do Controller (A Transação!)
if ($taskController->moveTask($taskId, $newStatus, $oldStatus, $comment, $userId)) {
    http_response_code(200);
    echo json_encode(array("message" => "Tarefa movida com sucesso!", "success" => true));
} else {
    http_response_code(500); // Erro do servidor/banco de dados
    echo json_encode(array("message" => "Falha ao mover a tarefa. Verifique logs do DB.", "success" => false));
}
?>