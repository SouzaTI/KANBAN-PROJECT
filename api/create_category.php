<?php
// Endpoint para criar nova categoria via AJAX
header('Content-Type: application/json; charset=UTF-8');
require_once '../app/db/db.php';
require_once '../app/controllers/TaskController.php';

$data = json_decode(file_get_contents('php://input'), true);
$categoryName = isset($data['categoryName']) ? trim($data['categoryName']) : '';

if (!$categoryName) {
    echo json_encode(['success' => false, 'message' => 'Nome da categoria é obrigatório.']);
    exit;
}

$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);

$newCategoryId = $taskController->createCategory($categoryName);

if ($newCategoryId) {
    echo json_encode(['success' => true, 'categoryId' => $newCategoryId]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao criar categoria.']);
}
