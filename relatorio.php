<?php
// Arquivo: kanban-project/relatorio.php (COMPLETO E AJUSTADO)

// === 1. SETUP E INCLUDES ===
require_once 'app/db/db.php';
require_once 'app/controllers/TaskController.php';


session_start();
// Protege acesso: exige login e troca de senha feita
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (isset($_SESSION['precisa_trocar_senha']) && $_SESSION['precisa_trocar_senha']) {
    header('Location: troca_senha.php');
    exit;
}
$USER_ID = $_SESSION['user_id'];

// Buscar todas as categorias para o filtro

$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);
$allCategories = $taskController->getAllCategories();
$CATEGORY_ID = isset($_GET['categoria_id']) ? $_GET['categoria_id'] : 'all';
$CATEGORY_NAME = '';
if ($CATEGORY_ID === 'all') {
    $CATEGORY_NAME = 'Todas as Categorias';
} else {
    foreach ($allCategories as $cat) {
        if ($cat['id'] == $CATEGORY_ID) {
            $CATEGORY_NAME = $cat['nome'];
            break;
        }
    }
}

$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);

// === AJUSTE: OBTÉM O NOME DO USUÁRIO LOGADO ===
$LOGGED_USER_NAME = $taskController->getUserName($USER_ID);


// === 2. LÓGICA DE AGRUPAMENTO DE DADOS ===
$report_data = [];
if ($CATEGORY_ID === 'all') {
    foreach ($allCategories as $cat) {
        $report_data = array_merge($report_data, $taskController->getCompletedTasksReport($cat['id']));
    }
} else {
    $report_data = $taskController->getCompletedTasksReport($CATEGORY_ID);
}

// Agrupa os logs por Tarefa ID
$grouped_tasks = [];


// Função para traduzir status para nomes amigáveis
function statusLabel($status) {
    $map = [
        'planned' => 'Planejado',
        'todo' => 'A Fazer',
        'inProgress' => 'Em Execução',
        'review' => 'Em Revisão',
        'done' => 'Finalizado',
    ];
    return isset($map[$status]) ? $map[$status] : htmlspecialchars($status);
}

foreach ($report_data as $row) {
    $task_id = $row['tarefa_id'];
    if (!isset($grouped_tasks[$task_id])) {
        $grouped_tasks[$task_id] = [
            'titulo' => $row['titulo'],
            'concluida_em' => $row['concluida_em'],
            'logs' => []
        ];
    }
    $grouped_tasks[$task_id]['logs'][] = $row;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório - <?php echo $CATEGORY_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css"> 
    <style>
        /* Estilos de Tabela e Acordeão para o Relatório */
        body { background-color: #f0f2f5; }
        
        .report-container {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }

        /* 1. ESTILO DO ACORDEÃO (HEADER) */
        .report-task-header {
            cursor: pointer; 
            background-color: #ecf0f1;
            padding: 15px;
            margin-top: 15px;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            user-select: none;
        }

        .report-task-header:hover {
            background-color: #dce0e3;
        }

        .expand-icon {
            font-size: 1.2em;
            transition: transform 0.3s;
        }
        .expanded .expand-icon {
            transform: rotate(90deg); /* Gira quando expandido */
        }

        /* 2. ESTILO DOS DETALHES OCULTOS */
        .task-details-logs {
            display: none; /* CHAVE: Oculta a tabela de logs por padrão */
            border: 1px solid #ddd;
            border-top: none;
            padding: 10px;
            background-color: #f9f9f9;
            border-bottom-left-radius: 6px;
            border-bottom-right-radius: 6px;
        }

        /* Estilos da Tabela Interna (Logs) */
        .task-details-logs table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9em;
            margin-top: 5px;
        }
        .task-details-logs table th, .task-details-logs table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .task-details-logs table th {
            background-color: #e2e4e6 !important;
            font-weight: 700;
            color: #2c3e50;
        }
        .task-details-logs table tr:last-child td {
            border-bottom: none;
        }
    </style>
</head>
<body>

    <div class="header-nav">
        <div class="logo">Kanban Simples</div>
        <div class="nav-links">
            <a href="index.php">↩️ Voltar ao Kanban Ativo</a>
            <span style="color:white; margin-left: 10px;">Olá, <?php echo htmlspecialchars($LOGGED_USER_NAME); ?>!</span>
        </div>
    </div>

    <h1>📊 Relatório de Tarefas Finalizadas</h1>
    <form method="get" style="margin-bottom: 18px;">
        <label for="categoria_id"><b>Categoria:</b></label>
        <select name="categoria_id" id="categoria_id" onchange="this.form.submit()" style="padding: 6px 12px; border-radius: 4px; margin-left: 8px;">
            <option value="all" <?php if ($CATEGORY_ID === 'all') echo 'selected'; ?>>Todas as categorias</option>
            <?php foreach ($allCategories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php if ($cat['id'] == $CATEGORY_ID) echo 'selected'; ?>><?php echo htmlspecialchars($cat['nome']); ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <h2 style="margin-top: -10px; color: #444; font-size: 1.2em;">Categoria: <?php echo htmlspecialchars($CATEGORY_NAME); ?></h2>

    <div class="report-container">
        <?php if (empty($grouped_tasks)): ?>
            <p>Nenhuma tarefa concluída neste projeto ainda.</p>
        <?php else: ?>
        
            <?php foreach ($grouped_tasks as $task_id => $task): ?>
                
                <div class="report-task-header" onclick="toggleDetails(this)">
                    <div>
                        Tarefa #<?php echo $task_id; ?>: 
                        <?php echo htmlspecialchars($task['titulo']); ?> 
                        <span style="font-weight: 400;">(Concluída em: <?php echo date('d/m/Y', strtotime($task['concluida_em'])); ?>)</span>
                    </div>
                    <div class="expand-icon">▶</div>
                </div>

                <div class="task-details-logs" id="logs-<?php echo $task_id; ?>">
                    <table>
                        <thead>
                            <tr>
                                <th>Status Ant.</th>
                                <th>Status Novo</th>
                                <th>Alterado Por</th>
                                <th>Data Log</th>
                                <th style="width: 40%;">Comentário / Devolutiva</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($task['logs'] as $log): ?>
                            <tr>
                                <td><?php echo statusLabel($log['status_anterior']); ?></td>
                                <td><?php echo statusLabel($log['status_novo']); ?></td>
                                <td><?php echo htmlspecialchars($log['quem_moveu']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($log['data_movimentacao'])); ?></td>
                                <td><?php echo htmlspecialchars($log['comentario']); ?></td> 
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php endforeach; ?>

        <?php endif; ?>
    </div>
    
<script>
    /**
     * Alterna a visibilidade dos logs de detalhes de uma tarefa (função Acordeão).
     * @param {HTMLElement} headerElement O div que foi clicado (.report-task-header).
     */
    function toggleDetails(headerElement) {
        // Encontra o próximo elemento irmão, que é o div.task-details-logs
        const logsDiv = headerElement.nextElementSibling;
        
        // Alterna a classe 'expanded' no cabeçalho (para girar o ícone)
        headerElement.classList.toggle('expanded'); 

        // Alterna a visibilidade 
        if (logsDiv.style.display === "block") {
            logsDiv.style.display = "none";
        } else {
            logsDiv.style.display = "block";
        }
    }
</script>

</body>
</html>

