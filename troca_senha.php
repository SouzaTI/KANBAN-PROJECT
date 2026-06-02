<?php
// Arquivo: troca_senha.php
session_start();
require_once 'app/db/db.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['precisa_trocar_senha']) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nova_senha = trim($_POST['nova_senha'] ?? '');
    $confirma_senha = trim($_POST['confirma_senha'] ?? '');

    if (strlen($nova_senha) < 6) {
        $error = 'A nova senha deve ter pelo menos 6 caracteres.';
    } elseif ($nova_senha !== $confirma_senha) {
        $error = 'As senhas não coincidem.';
    } else {
        $database = new Database();
        $db = $database->getConnection();
        // Garante encoding correto e sem espaços extras
        $nova_senha_utf8 = mb_convert_encoding($nova_senha, 'UTF-8', 'auto');
        $hash = password_hash($nova_senha_utf8, PASSWORD_DEFAULT);
        $query = "UPDATE usuarios SET senha_hash = :hash, precisa_trocar_senha = 0 WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':hash', $hash);
        $stmt->bindParam(':id', $_SESSION['user_id'], PDO::PARAM_INT);
        if ($stmt->execute()) {
            $_SESSION['precisa_trocar_senha'] = 0;
            header('Location: index.php');
            exit;
        } else {
            $error = 'Erro ao atualizar a senha. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Trocar Senha - Kanban</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .senha-container {
            max-width: 350px;
            margin: 60px auto;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
            padding: 30px 25px;
        }
        .senha-container h2 { text-align: center; margin-bottom: 25px; }
        .senha-container label { display: block; margin-bottom: 6px; font-weight: 500; }
        .senha-container input[type="password"] {
            width: 100%; padding: 10px; margin-bottom: 18px; border: 1px solid #ccc; border-radius: 4px;
        }
        .senha-container button { width: 100%; padding: 10px; background: #28a745; color: #fff; border: none; border-radius: 4px; font-size: 1em; cursor: pointer; }
        .senha-container .error { color: #e74c3c; text-align: center; margin-bottom: 10px; }
        .senha-container .success { color: #27ae60; text-align: center; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="senha-container">
        <h2>Troca de Senha Obrigatória</h2>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <label for="nova_senha">Nova senha</label>
            <input type="password" id="nova_senha" name="nova_senha" required autofocus>
            <label for="confirma_senha">Confirme a nova senha</label>
            <input type="password" id="confirma_senha" name="confirma_senha" required>
            <button type="submit">Alterar Senha</button>
        </form>
    </div>
</body>
</html>
