<?php
// Arquivo: kanban-project/index.php (FINAL - FILTRO POR EQUIPE - COM EDICAO E CHECKLIST)

// ----------------------------------------------------
// 1. SETUP E CARREGAMENTO DO BACKEND
// ----------------------------------------------------
require_once 'app/db/db.php';
require_once 'app/controllers/TaskController.php';

session_start();

$USER_ID = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1;
// --- PARAMETROS DE FILTRO ---

$database = new Database();
$db = $database->getConnection();
$taskController = new TaskController($db);

// --- BUSCA DE DADOS ---
$userRole = $taskController->getUserRole($USER_ID); 
$USER_NAME = $taskController->getUserName($USER_ID);

if ($userRole === 'admin' || $userRole === 'manager') {
    // ALTERE AQUI: valor padrão -1 (todas as tarefas)
    $TEAM_ID = isset($_GET['team_id']) ? (int)$_GET['team_id'] : -1;
    $allTeams = $taskController->getAllTeams();
    // NOVO: opção para todas as tarefas
    if ($TEAM_ID === -1) {
        $CURRENT_VIEW_NAME = "Todas as Tarefas (Todas as Equipes e Pessoais)";
    } elseif ($TEAM_ID > 0) {
        $team = array_filter($allTeams, fn($t) => $t['id'] == $TEAM_ID);
        $CURRENT_VIEW_NAME = "Equipe: " . ($team ? reset($team)['nome'] : "Desconhecida");
    } else {
        $CURRENT_VIEW_NAME = "Tarefas Pessoais";
    }
} else {
    // Usuário comum: só vê suas equipes ou pessoais
    $allTeams = [];
    $userTeams = method_exists($taskController, 'getUserTeamIds') ? $taskController->getUserTeamIds($USER_ID) : [];
    if (!empty($userTeams)) {
        $TEAM_ID = $userTeams[0];
        $CURRENT_VIEW_NAME = "Equipe: ";
        $teamQuery = isset($db) ? $db->prepare("SELECT nome FROM equipes WHERE id = ?") : null;
        if ($teamQuery) {
            $teamQuery->execute([$TEAM_ID]);
            $row = $teamQuery->fetch(PDO::FETCH_ASSOC);
            $CURRENT_VIEW_NAME .= $row ? $row['nome'] : '';
        }
    } else {
        $TEAM_ID = 0;
        $CURRENT_VIEW_NAME = "Tarefas Pessoais";
    }
}


$allCategories = $taskController->getAllCategories(); 

// Busca quantidade de tarefas finalizadas para o filtro atual
$doneCount = 0;
$doneQuery = null;
if ($TEAM_ID === -1) {
    // Todas as tarefas finalizadas
    $doneQuery = $db->prepare("SELECT COUNT(*) FROM tarefas WHERE status = 'done'");
    $doneQuery->execute();
} elseif ($TEAM_ID > 0) {
    $doneQuery = $db->prepare("SELECT COUNT(*) FROM tarefas WHERE status = 'done' AND equipe_id = ?");
    $doneQuery->execute([$TEAM_ID]);
} else {
    $doneQuery = $db->prepare("SELECT COUNT(*) FROM tarefas WHERE status = 'done' AND usuario_responsavel_id = ?");
    $doneQuery->execute([$USER_ID]);
}
if ($doneQuery) {
    $doneCount = (int)$doneQuery->fetchColumn();
}

// Busca as tarefas ativas
if ($TEAM_ID === -1) {
    // Todas as tarefas ativas (sem filtro de equipe ou usuário)
    $tasks_data = $taskController->getActiveKanbanTasks($USER_ID, -1, true); // true = todas
} else {
    $tasks_data = $taskController->getActiveKanbanTasks($USER_ID, $TEAM_ID);
}

// --- Lógica de quais colunas exibir ---
$column_map = [
    'planned' => 'Planejado',
    'todo' => 'A Fazer',
    'inProgress' => 'Em Andamento',
    'review' => 'Aguardando Aprovação'
];

if ($userRole === 'member') {
    unset($column_map['planned']); 
}

$kanban_columns = ['planned' => [], 'todo' => [], 'inProgress' => [], 'review' => []];

foreach ($tasks_data as $task) {
    if (isset($kanban_columns[$task['status']])) {
        $kanban_columns[$task['status']][] = $task;
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kanban Ativo - <?php echo $CURRENT_VIEW_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    
    <div class="header-nav">
        <div class="logo">Kanban Simples</div>
        <div class="nav-links">
            <a href="relatorio.php">📊 Relatórios (Finalizados)</a>
            <?php if ($userRole === 'admin'): ?>
                <a href="#" id="openTeamAdminModal" style="margin-left: 10px; color: #fff; text-decoration: underline; font-size: 0.98em;">👥 Gerenciar Equipes</a>
            <?php endif; ?>
            <span style="color:white; margin-left: 10px;">Olá, <?php echo htmlspecialchars($USER_NAME); ?>! (<?php echo $userRole; ?>)</span>
            <form action="logout.php" method="post" style="display:inline; margin-left: 15px;">
                <button type="submit" style="background:#e74c3c; color:white; border:none; padding:6px 14px; border-radius:4px; cursor:pointer; font-weight:bold;">Sair</button>
            </form>
        </div>
    </div>

    <h1>📋 Kanban Ativo:</h1>


    <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
        <?php if ($userRole === 'admin' || $userRole === 'manager'): ?>
            <button class="button-add-task" onclick="openCreateModal()">➕ Criar Nova Tarefa</button>
            <div style="display: flex; align-items: center; gap: 15px;">
                <label for="team-select" style="font-weight: bold; font-size: 1.1em;">Filtrar por Equipe:</label>
                <select id="team-select" onchange="window.location.href = '?team_id=' + this.value" 
            style="padding: 8px; border-radius: 4px; font-size: 1em;">
            <option value="-1" <?php echo ($TEAM_ID == -1) ? 'selected' : ''; ?>>Todas as Tarefas</option>
            <option value="0" <?php echo ($TEAM_ID == 0) ? 'selected' : ''; ?>>Tarefas Pessoais</option>
            <?php foreach ($allTeams as $team): ?>
                <option value="<?php echo $team['id']; ?>" <?php echo ($team['id'] == $TEAM_ID) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($team['nome']); ?>
                </option>
            <?php endforeach; ?>
        </select>
            </div>
        <?php endif; ?>
    </div>

    <h2 style="margin-top: -15px;">Visualizando: <?php echo $CURRENT_VIEW_NAME; ?></h2>

    <div class="done-summary-card">
        <div class="done-summary-title">Tarefas Concluídas</div>
        <div class="done-summary-count"><?php echo $doneCount; ?></div>
    </div>


    <div class="kanban-container">
        
        <?php 
        foreach ($column_map as $status_key => $column_title):
        ?>
        <div class="kanban-column" id="column-<?php echo $status_key; ?>">
            <div class="column-header">
                <span><?php echo $column_title; ?></span>
                <span class="task-count"><?php echo count($kanban_columns[$status_key]); ?></span>
            </div>
            <div class="cards-container" data-status="<?php echo $status_key; ?>">
                
                <?php 
                foreach ($kanban_columns[$status_key] as $task):
                    $priority_class = strtolower($task['prioridade']);
                    $team_name = $task['nome_equipe'] ?: ($task['usuario_responsavel_id'] == $USER_ID ? 'Você (Pessoal)' : 'Pessoal');
                    $deadline = $task['data_entrega'] ? date('d/m/Y', strtotime($task['data_entrega'])) : 'N/A';
                ?>
                <div class="kanban-card priority-<?php echo $priority_class; ?>" 
                     draggable="true" 
                     data-id="<?php echo $task['id']; ?>" 
                     data-prioridade="<?php echo $priority_class; ?>"
                     data-status-origem="<?php echo $task['status']; ?>">
                    <span class="card-priority priority-<?php echo $priority_class; ?>"><?php echo strtoupper($priority_class); ?></span>
                    <div class="card-title"><?php echo htmlspecialchars($task['titulo']); ?></div>
                    <div class="card-details">
                        Responsável: <?php echo $team_name; ?>
                        <br>Categoria: <?php echo htmlspecialchars($task['nome_categoria'] ?? 'N/A'); ?>
                        <br>Prazo: <?php echo $deadline; ?>
                    </div>
                    <div class="move-task-mobile" style="display:none; margin-top:8px;">
                        <select class="move-task-select" data-task-id="<?php echo $task['id']; ?>">
                            <option value="">Mover para...</option>
                            <?php foreach ($column_map as $status_key => $column_title): ?>
                                <?php if ($status_key !== $task['status']): ?>
                                    <option value="<?php echo $status_key; ?>"><?php echo $column_title; ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php endforeach; ?>
                
            </div>
        </div>
        <?php endforeach; ?>

        <div class="finalize-area" id="finalize-area">
            Arrastar aqui para FINALIZAR TAREFA
        </div>
    </div>

    <div id="commentModal" class="modal" style="display: none; align-items: center; justify-content: center; position: fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); z-index:1000;">
        <div class="modal-content" style="background:#fff; padding:24px; border-radius:8px; min-width:320px; max-width:90vw;">
            <h3 id="modalTitle">Comentar Movimentação</h3>
            <p>Por favor, adicione um comentário sobre esta mudança (Obrigatório para auditoria):</p>
            <textarea id="commentTextarea" rows="4" placeholder="Ex: 'Tarefa em progresso', 'Aguardando revisão do Admin'" style="width:100%;"></textarea>
            <div style="margin-top:12px; display:flex; gap:10px; justify-content:flex-end;">
                <button class="cancel-btn" onclick="closeModal()">Cancelar</button>
                <button class="confirm-btn" onclick="confirmMove()">Confirmar</button>
            </div>
        </div>
    </div>

    <div id="createTaskModal" class="modal" style="display: none; align-items: center; justify-content: center; position: fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); z-index:1000;">
        <div class="modal-content" style="background:#fff; padding:24px; border-radius:8px; min-width:320px; max-width:90vw;">
            <h3>Criar Nova Tarefa</h3>
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label for="taskTitle">Título da Tarefa:</label>
                    <input type="text" id="taskTitle" placeholder="Ex: Configurar VPN Filial X" required style="width:100%;">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="taskPriority">Prioridade:</label>
                    <select id="taskPriority" required>
                        <option value="high">ALTA</option>
                        <option value="medium" selected>MÉDIA</option>
                        <option value="low">BAIXA</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="taskDeadline">Prazo (Data Entrega):</label>
                    <input type="date" id="taskDeadline">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="taskTeam">Equipe Responsável:</label>
                    <select id="taskTeam" required>
                        </select>
                </div>
                <div class="form-group">
                    <label for="category-create-select">Categoria:</label>
                    <select id="category-create-select" required></select>
                </div>
            </div>
            <div class="form-row" id="newCategoryRow" style="display:none;">
                <div class="form-group" style="flex:2;">
                    <label for="new-category-name-input">Nome da Nova Categoria:</label>
                    <input type="text" id="new-category-name-input" placeholder="Digite o nome da nova categoria" style="width:100%;">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label for="taskDescription">Descrição:</label>
                    <textarea id="taskDescription" placeholder="Breve descrição da tarefa" style="width:100%; min-height:60px; resize:vertical;"></textarea>
                </div>
            </div>
            
            <div class="form-row" style="margin-top: 15px;">
                <div class="form-group" style="flex: 2;">
                    <label>🛠️ Subtarefas / Checklist:</label>
                    
                    <div id="subtasksContainer" style="margin-bottom: 10px; padding: 5px 0;">
                        </div>

                    <div style="display: flex; gap: 5px;">
                        <input type="text" id="newSubtaskInput" placeholder="Nova etapa (Ex: 'Revisar código')" style="flex-grow: 1; padding: 6px 10px;">
                        <button type="button" id="addSubtaskButton" style="padding: 6px 12px; background: #2ecc71; color: white; border: none; border-radius: 4px; cursor: pointer;">Adicionar</button>
                    </div>
                </div>
            </div>
            <div class="button-container" style="margin-top:12px; display:flex; gap:10px; justify-content:flex-end;">
                <button class="cancel-btn" onclick="closeCreateModal()">Cancelar</button>
                <button class="confirm-btn" onclick="createTask()">Criar Tarefa</button>
            </div>
        </div>
    </div>

    <script src="assets/js/kanban.js"></script>

    <div id="taskDetailModal" class="modal" style="display:none; align-items:center; justify-content:center; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); z-index:3000;">
        <div class="modal-content" style="background:#fff; padding:24px; border-radius:8px; min-width:340px; max-width:98vw; min-height:200px; max-height:90vh; box-shadow:0 8px 32px #0003; position:relative; display:flex; flex-direction:column;">
            <button id="closeTaskDetailModal" style="position:absolute; top:10px; right:16px; background:none; border:none; font-size:1.7em; color:#333; cursor:pointer;">&times;</button>
            <h3 id="taskDetailTitle">Detalhes da Tarefa</h3>
            <div id="taskDetailBody">
                </div>
        </div>
    </div>

    <script>
    // Estado global para guardar o ID da tarefa que está aberta no modal de detalhes
    let currentDetailTaskId = null; 
    
    // Guarda os dados da tarefa atual para facilitar a edição/visualização
    let currentTaskData = {}; 

    // Função que renderiza o modal de detalhes/edição
    async function openTaskDetailModal(taskId) {
        const modal = document.getElementById('taskDetailModal');
        const body = document.getElementById('taskDetailBody');
        const title = document.getElementById('taskDetailTitle');
        body.innerHTML = '<em>Carregando...</em>';
        modal.style.display = 'flex';
        currentDetailTaskId = taskId; // Guarda o ID

        try {
            const resp = await fetch('api/task_detail.php?id=' + taskId);
            const data = await resp.json();

            if (data.success) {
                currentTaskData = data; // Armazena os dados
                renderDetails(false); 
            } else {
                body.innerHTML = '<span style="color:red">Erro ao buscar detalhes.</span>';
            }
        } catch (e) {
            console.error(e);
            body.innerHTML = '<span style="color:red">Erro de comunicação.</span>';
        }
    }

    // Função para alternar o status da subtarefa via AJAX (Mantida)
    async function toggleSubtask(checkboxElement) {
        const subtaskId = checkboxElement.dataset.subtaskId;
        const newStatus = checkboxElement.checked;
        
        const textSpan = checkboxElement.nextElementSibling;
        textSpan.style.textDecoration = newStatus ? 'line-through' : 'none';
        textSpan.style.color = newStatus ? '#777' : '#333';
        
        const payload = {
            subtaskId: parseInt(subtaskId),
            newStatus: newStatus,
            userId: LOGGED_USER_ID 
        };

        try {
            const response = await fetch('api/toggle_subtask.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            
            if (!data.success) {
                alert('❌ Erro ao atualizar subtarefa: ' + data.message);
                checkboxElement.checked = !newStatus; 
                textSpan.style.textDecoration = !newStatus ? 'line-through' : 'none';
                textSpan.style.color = !newStatus ? '#777' : '#333';
            }
        } catch (error) {
            alert('❌ Falha de comunicação ao alternar subtarefa.');
            checkboxElement.checked = !newStatus;
            textSpan.style.textDecoration = !newStatus ? 'line-through' : 'none';
            textSpan.style.color = !newStatus ? '#777' : '#333';
        }
    }
    
    // NOVO: Renderiza o conteúdo do modal (visualização ou edição)
    function renderDetails(isEditMode) {
        const data = currentTaskData;
        const body = document.getElementById('taskDetailBody');
        const titleElement = document.getElementById('taskDetailTitle');
        const task = data.task;
        
        // Mapeamentos
        const statusMap = { 'planned': 'Planejado', 'todo': 'A Fazer', 'inProgress': 'Em Andamento', 'review': 'Aguardando Aprovação', 'done': 'Finalizado' };
        
        titleElement.textContent = task.titulo;
        let html = '';
        
        // --- Botões de Ação ---
        if (isEditMode) {
            html += `<div style="display:flex; justify-content:space-between; margin-bottom: 15px; padding-top:10px;">
                        <button onclick="toggleEditMode(false)" class="cancel-btn">Cancelar Edição</button>
                        <button onclick="saveTaskDetails()" class="confirm-btn">💾 Salvar Alterações</button>
                     </div>`;
        } else {
            html += `<button onclick="toggleEditMode(true)" class="confirm-btn" style="float:right;">✏️ Editar</button>`;
        }
        
        // --- Campos da Tarefa Principal ---
        if (isEditMode) {
            html += `<b>Título:</b> <input type="text" id="editTitle" value="${task.titulo}" style="width:100%; margin-bottom: 10px; padding: 6px;"><br>`;
            html += `<b>Descrição:</b> <textarea id="editDescription" style="width:100%; min-height:60px; resize:vertical; margin-bottom: 10px; padding: 6px;">${task.descricao || ''}</textarea><br>`;

            // Renderizando Selects de forma dinâmica
            html += `<b>Prioridade:</b> <select id="editPriority" style="padding: 6px; margin-bottom: 10px;">
                        <option value="high" ${task.prioridade === 'high' ? 'selected' : ''}>ALTA</option>
                        <option value="medium" ${task.prioridade === 'medium' ? 'selected' : ''}>MÉDIA</option>
                        <option value="low" ${task.prioridade === 'low' ? 'selected' : ''}>BAIXA</option>
                     </select><br>`;
                     
            html += `<b>Equipe:</b> <select id="editTeam" style="padding: 6px; margin-bottom: 10px;">`;
            if (typeof ALL_TEAMS_DATA !== 'undefined') {
                html += `<option value="0" ${!task.equipe_id || parseInt(task.equipe_id) === 0 ? 'selected' : ''}>Pessoal (Sem Equipe)</option>`;
                ALL_TEAMS_DATA.forEach(team => {
                    html += `<option value="${team.id}" ${parseInt(task.equipe_id) === team.id ? 'selected' : ''}>${team.nome}</option>`;
                });
            }
            html += `</select><br>`;

            html += `<b>Categoria:</b> <select id="editCategory" style="padding: 6px; margin-bottom: 10px;">`;
            if (typeof ALL_CATEGORIES_DATA !== 'undefined') {
                 ALL_CATEGORIES_DATA.forEach(category => {
                    html += `<option value="${category.id}" ${parseInt(task.categoria_id) === category.id ? 'selected' : ''}>${category.nome}</option>`;
                });
            }
            html += `</select><br>`;

            html += `<b>Prazo:</b> <input type="date" id="editDeadline" value="${task.prazo || ''}" style="padding: 6px; margin-bottom: 10px;"><br>`;

        } else {
            html += `<b>Título:</b> ${task.titulo}<br>`;
            html += `<b>Descrição:</b> ${task.descricao || '<em>Sem descrição</em>'}<br>`;
            html += `<b>Categoria:</b> ${task.categoria || '-'}<br>`;
            html += `<b>Equipe:</b> ${task.equipe || '-'}<br>`;
            html += `<b>Prazo:</b> ${task.prazo || '-'}<br>`;
            html += `<b>Status:</b> ${statusMap[task.status] || task.status || '-'}<br>`;
        }

        // --- Checklist (Comportamento diferente em Edição vs. Visualização) ---
        html += `<hr><h3>✅ Checklist:</h3>`;
        html += `<div style="max-height:200px; overflow-y:auto; padding: 10px; border-radius: 4px; background: #fafafa; margin-bottom: 15px;">`;

        if (isEditMode) {
            // MODO EDIÇÃO: Inputs e Botões de Remoção
            html += `<div id="subtasksEditContainer">`;
            if (data.subtasks && data.subtasks.length > 0) {
                data.subtasks.forEach(subtask => {
                    html += `<div class="subtask-edit-item" data-id="${subtask.id}" style="display:flex; gap:5px; margin-bottom:5px;">
                                <input type="text" value="${subtask.descricao}" class="subtask-edit-input" style="flex-grow:1; padding: 4px; border: 1px solid #ccc;">
                                <button onclick="removeSubtaskFromEdit(this)" style="background:#e74c3c; color:white; border:none; padding:4px 8px; border-radius:4px; cursor:pointer;">X</button>
                             </div>`;
                });
            }
            html += `</div>`;
            
            // Input para adicionar nova subtarefa
            html += `<div style="display:flex; gap:5px; margin-top:10px;">
                        <input type="text" id="newSubtaskEditInput" placeholder="Nova etapa" style="flex-grow:1; padding: 6px;">
                        <button onclick="addSubtaskToEdit()" style="background:#2ecc71; color:white; border:none; padding:4px 8px; border-radius:4px; cursor:pointer;">Adicionar</button>
                     </div>`;
        } else {
            // MODO VISUALIZAÇÃO: Checkboxes (apenas visualização)
            if (data.subtasks && data.subtasks.length > 0) {
                const total = data.subtasks.length;
                const concluidas = data.subtasks.filter(s => s.concluida == 1).length;
                html += `<div style="margin-bottom: 10px; font-weight: bold;">(${concluidas}/${total} Concluídas)</div>`;
                data.subtasks.forEach(subtask => {
                    const isChecked = subtask.concluida == 1 ? 'checked' : '';
                    const textStyle = subtask.concluida == 1 ? 'text-decoration: line-through; color: #777;' : '';
                    html += `
                        <li style="margin-bottom: 8px; display: flex; align-items: center; list-style: none;">
                            <input type="checkbox" data-subtask-id="${subtask.id}" ${isChecked} onchange="toggleSubtask(this)">
                            <span style="margin-left: 8px; ${textStyle}">${subtask.descricao}</span>
                        </li>
                    `;
                });
            } else {
                html += '<em>Nenhuma subtarefa registrada.</em>';
            }
        }
        html += `</div>`; // Fecha o div do scroll
        
        // --- Logs ---
        html += `<hr><b>Movimentações/Logs:</b><br>`;
        if (data.logs && data.logs.length > 0) {
            html += '<ul style="max-height:180px; overflow-y:auto; padding-left: 20px;">';
            data.logs.forEach(log => {
                html += `<li><b>${log.data_movimentacao}</b> - <b>${log.quem_moveu}</b>: ${statusMap[log.status_anterior] || log.status_anterior} → ${statusMap[log.status_novo] || log.status_novo}<br><em>${log.comentario || ''}</em></li>`;
            });
            html += '</ul>';
        } else {
            html += '<em>Nenhum log encontrado.</em>';
        }
        
        body.innerHTML = html;
    }

    // NOVO: Função para alternar o modo
    function toggleEditMode(enable) {
        if (!currentDetailTaskId) return;
        renderDetails(enable);
    }
    
    // NOVO: Adiciona subtarefa na lista de edição
    function addSubtaskToEdit() {
        const input = document.getElementById('newSubtaskEditInput');
        const description = input.value.trim();
        const container = document.getElementById('subtasksEditContainer');
        
        if (description && container) {
            const item = document.createElement('div');
            item.className = 'subtask-edit-item'; 
            // Sem data-id, pois é nova!
            item.style = "display:flex; gap:5px; margin-bottom:5px;";
            item.innerHTML = `<input type="text" value="${description}" class="subtask-edit-input" style="flex-grow:1; padding: 4px; border: 1px solid #ccc;">
                              <button onclick="removeSubtaskFromEdit(this)" style="background:#e74c3c; color:white; border:none; padding:4px 8px; border-radius:4px; cursor:pointer;">X</button>`;
            
            container.appendChild(item);
            input.value = '';
            input.focus();
        }
    }

    // NOVO: Remove subtarefa da lista de edição
    function removeSubtaskFromEdit(buttonElement) {
        const itemToRemove = buttonElement.parentNode;
        itemToRemove.remove();
    }
    
    // NOVO: Função para salvar a edição (CHAMADA API)
    function saveTaskDetails() {
        // 1. Coleta dados da tarefa principal
        const updatedTitle = document.getElementById('editTitle').value;
        const updatedDescription = document.getElementById('editDescription').value;
        const updatedPriority = document.getElementById('editPriority').value;
        const updatedTeam = document.getElementById('editTeam').value;
        const updatedCategory = document.getElementById('editCategory').value;
        const updatedDeadline = document.getElementById('editDeadline').value;
        
        // 2. Coleta dados das subtarefas para envio
        const newSubtasks = []; // Subtarefas NOVAS
        const existingSubtaskIds = []; // IDs das subtarefas existentes que foram MANTIDAS
        
        document.querySelectorAll('#subtasksEditContainer .subtask-edit-item').forEach(item => {
            const id = item.dataset.id;
            const description = item.querySelector('.subtask-edit-input').value;
            
            if (id) {
                // Subtarefa existente: enviamos o ID (e a descrição atualizada)
                // O backend só usa o ID para decidir se DELETA ou MANTÉM, mas a descrição precisa estar atualizada no BD
                // No nosso backend simplificado, o update é feito no updateTask principal, e o delete é feito por exclusão
                // A gente pode refinar a lógica de update de descrição no backend depois, por enquanto, apenas mantemos o ID para evitar a deleção
                existingSubtaskIds.push(parseInt(id)); 
            } else {
                // Nova subtarefa (sem ID)
                newSubtasks.push(description);
            }
        });
        
        const payload = {
            id: currentDetailTaskId,
            title: updatedTitle,
            description: updatedDescription,
            priority: updatedPriority,
            teamId: updatedTeam,
            categoryId: updatedCategory,
            deadline: updatedDeadline,
            newSubtasks: newSubtasks, // Novas subtarefas para inserção
            existingSubtaskIds: existingSubtaskIds // IDs das mantidas (para o backend saber o que DELETAR)
        };
        
        // 3. Envia para o novo endpoint
        fetch('api/update_task.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Alterações salvas com sucesso!');
                    // Recarrega o modal no modo visualização
                    openTaskDetailModal(currentDetailTaskId);
                    window.location.reload(); // Recarrega o kanban
                } else {
                    alert('❌ Erro ao salvar: ' + data.message);
                }
            })
            .catch(error => { console.error('Erro de Rede:', error); alert('Falha na comunicação com o servidor.'); });
    }
    
    document.getElementById('closeTaskDetailModal').onclick = function() {
        document.getElementById('taskDetailModal').style.display = 'none';
    };
    </script>
    <script>
        // Injeção de Variáveis para o JavaScript
        const LOGGED_USER_ID = <?php echo $USER_ID; ?>;
        const ALL_CATEGORIES_DATA = <?php echo json_encode($allCategories); ?>; // Para o modal de criação e edição
        const ALL_TEAMS_DATA = <?php echo json_encode($allTeams); ?>; // Para o modal de criação e edição
        const USER_ROLE = <?php echo json_encode($userRole); ?>;

        // Esconde a área de finalizar tarefa para usuário comum
        document.addEventListener('DOMContentLoaded', function() {
            if (USER_ROLE === 'member') {
                const finalizeArea = document.getElementById('finalize-area');
                if (finalizeArea) finalizeArea.style.display = 'none';
            }
        });

        // Modal para administração de equipes (iframe)
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('openTeamAdminModal');
            if (btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById('teamAdminModal').style.display = 'flex';
                });
            }
            document.getElementById('closeTeamAdminModal').onclick = function() {
                document.getElementById('teamAdminModal').style.display = 'none';
            };
        });
    </script>
    <div id="teamAdminModal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.45); z-index:2000; align-items:center; justify-content:center;">
        <div style="background:#fff; border-radius:10px; min-width:340px; max-width:98vw; min-height:300px; max-height:90vh; box-shadow:0 8px 32px #0003; position:relative; display:flex; flex-direction:column;">
            <button id="closeTeamAdminModal" style="position:absolute; top:10px; right:16px; background:none; border:none; font-size:1.7em; color:#333; cursor:pointer;">&times;</button>
            <iframe src="admin_equipes.php" style="border:none; width:600px; max-width:90vw; height:70vh; min-height:350px; border-radius:10px; margin:32px 0 0 0; background:#fff;"></iframe>
        </div>
    </div>
</body>
</html>