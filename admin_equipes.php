<?php
// admin_equipes.php: Gerenciar membros das equipes
session_start();
require_once 'app/db/db.php';
require_once 'app/controllers/TaskController.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$USER_ID = (int)$_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);
$userRole = $taskController->getUserRole($USER_ID);

if ($userRole !== 'admin') {
    echo '<h2 style="color:red;">Acesso restrito!</h2>';
    exit;
}

// Adicionar/remover membro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $team_id = (int)($_POST['team_id'] ?? 0);
    $user_id = (int)($_POST['user_id'] ?? 0);
    if ($action === 'add' && $team_id && $user_id) {
        $stmt = $db->prepare('INSERT IGNORE INTO equipes_membros (equipe_id, usuario_id) VALUES (?, ?)');
        $stmt->execute([$team_id, $user_id]);
    }
    if ($action === 'remove' && $team_id && $user_id) {
        $stmt = $db->prepare('DELETE FROM equipes_membros WHERE equipe_id = ? AND usuario_id = ?');
        $stmt->execute([$team_id, $user_id]);
    }
    header('Location: admin_equipes.php?team_id=' . $team_id);
    exit;
}

// Listar equipes e membros
$allTeams = $taskController->getAllTeams();
$allUsers = $db->query('SELECT id, nome FROM usuarios ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);
$selected_team_id = isset($_GET['team_id']) ? (int)$_GET['team_id'] : ($allTeams[0]['id'] ?? 0);
$teamMembers = [];
if ($selected_team_id) {
    $stmt = $db->prepare('SELECT u.id, u.nome FROM usuarios u INNER JOIN equipes_membros em ON u.id = em.usuario_id WHERE em.equipe_id = ? ORDER BY u.nome');
    $stmt->execute([$selected_team_id]);
    $teamMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Administração de Equipes</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .admin-container { max-width: 700px; margin: 40px auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 24px #0002; padding: 40px 36px; }
        .admin-container h2 { margin-bottom: 22px; font-size: 2em; color: #223; }
        .admin-container label { font-weight: 500; color: #223; }
        .admin-container select { font-size: 1em; padding: 7px 12px; border-radius: 6px; border: 1px solid #bfc9d1; background: #f7fafd; transition: border 0.2s; }
        .admin-container select:focus { border: 1.5px solid #3b82f6; outline: none; }
        .admin-container button, .admin-container .remove-btn {
            font-size: 1em;
            padding: 7px 18px;
            border-radius: 6px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, box-shadow 0.2s, color 0.2s;
        }
        .admin-container button[type="submit"] {
            background: #2563eb;
            color: #fff;
            margin-left: 8px;
            box-shadow: 0 2px 8px #2563eb22;
        }
        .admin-container button[type="submit"]:hover {
            background: #1d4ed8;
        }
        .remove-btn {
            background: #e74c3c;
            color: #fff;
            margin-left: 8px;
            box-shadow: 0 2px 8px #e74c3c22;
        }
        .remove-btn:hover {
            background: #c0392b;
        }
        .team-members { margin-top: 22px; }
        .team-members ul { list-style: none; padding: 0; }
        .team-members li { margin-bottom: 10px; font-size: 1.08em; }
        .team-members strong { color: #223; }
        .admin-container a { color: #6366f1; text-decoration: underline; font-size: 1em; }
        .admin-container a:hover { color: #4338ca; }
        @media (max-width: 600px) {
            .admin-container { padding: 18px 4vw; }
        }
    </style>
</head>
<body>
<div class="admin-container">
    <h2>Administração de Membros das Equipes</h2>
    <form method="get" style="margin-bottom: 18px;">
        <label for="team_id">Selecione a equipe:</label>
        <select name="team_id" id="team_id" onchange="this.form.submit()">
            <?php foreach ($allTeams as $team): ?>
                <option value="<?= $team['id'] ?>" <?= $team['id'] == $selected_team_id ? 'selected' : '' ?>><?= htmlspecialchars($team['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <form method="post" style="margin-bottom: 18px; display: flex; gap: 10px; align-items: center;">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="team_id" value="<?= $selected_team_id ?>">
        <label for="user_id">Adicionar usuário:</label>
        <select name="user_id" id="user_id" required>
            <option value="">Selecione...</option>
            <?php foreach ($allUsers as $user): ?>
                <?php if (!in_array($user['id'], array_column($teamMembers, 'id'))): ?>
                    <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['nome']) ?></option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <button type="submit">Adicionar</button>
    </form>
    <div class="team-members">
        <strong>Membros da equipe:</strong>
        <ul>
            <?php foreach ($teamMembers as $member): ?>
                <li><?= htmlspecialchars($member['nome']) ?>
                    <form method="post" style="display:inline;" onsubmit="return confirm('Remover este usuário da equipe?');">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="team_id" value="<?= $selected_team_id ?>">
                        <input type="hidden" name="user_id" value="<?= $member['id'] ?>">
                        <button type="submit" class="remove-btn">Remover</button>
                    </form>
                </li>
            <?php endforeach; ?>
            <?php if (empty($teamMembers)): ?>
                <li><em>Nenhum membro nesta equipe.</em></li>
            <?php endif; ?>
        </ul>
    </div>
    <div style="margin-top:24px;"><a href="index.php">← Voltar ao Kanban</a></div>
</div>
</body>
</html>
