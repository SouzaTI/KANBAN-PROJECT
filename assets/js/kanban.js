// Arquivo: assets/js/kanban.js (FINAL E FLEXÍVEL - COM CHECKLIST)

// #######################################################
// # 1. DECLARAÇÃO DE VARIÁVEIS GLOBAIS E ESTADO         #
// #######################################################

// Elementos DOM (Serão preenchidos em initializeCards)
let columns = null; 
let finalizeArea = null;
let commentModal = null;
let commentTextarea = null;
let modalTitle = null;
let createTaskModal = null;
let taskTitleInput = null;
let taskPrioritySelect = null;
let taskTeamSelect = null;
let categoryCreateSelect = null;
let taskDeadlineInput = null;
let newCategoryInput = null; // NOVO: Input para digitar nova categoria
let taskDescriptionInput = null; // NOVO: Input para descrição da tarefa

// Estado da movimentação
let draggedCard = null;
let targetColumnElement = null; 
let originalParent = null; 
let isFinalizing = false;

// NOVO: Estado para as Subtarefas (Usado apenas no Modal de Criação)
let currentSubtasks = []; 


// #######################################################
// # 2. DEFINIÇÃO DAS FUNÇÕES                             #
// #######################################################

function updateTaskCounts() {
    if (!columns) return; 

    columns.forEach(column => {
        const cardsContainer = column.querySelector('.cards-container');
        if (!cardsContainer) return;

        const count = cardsContainer.children.length;
        const taskCountElement = column.querySelector('.column-header .task-count');
        
        if (taskCountElement) { 
            taskCountElement.textContent = count; 
        }
    });
}

// --- Funções de Modal ---
function openModal() {
    if (commentTextarea) commentTextarea.value = ''; 
    if (commentModal) commentModal.style.display = 'flex'; 
}

function closeModal() {
    if (commentModal) commentModal.style.display = 'none'; 
    draggedCard = null;
    targetColumnElement = null;
    originalParent = null;
    isFinalizing = false;
}

function openCreateModal() {
    if (createTaskModal) {
        populateCreateModal(); 
        createTaskModal.style.display = 'flex';
        // Garante que o checklist está vazio ao abrir
        currentSubtasks = []; 
        renderSubtasks();
    }
}

function closeCreateModal() {
    if (createTaskModal) createTaskModal.style.display = 'none';
    // Limpa o estado da subtarefa ao fechar
    currentSubtasks = []; 
    renderSubtasks(); 
}

// --- Lógica de Criação Flexível ---
function handleCategorySelectChange() {
    if (newCategoryInput) {
        if (categoryCreateSelect.value === 'new_category') {
            document.getElementById('newCategoryRow').style.display = 'flex';
            newCategoryInput.style.display = 'block';
            newCategoryInput.focus();
            newCategoryInput.required = true;
        } else {
            document.getElementById('newCategoryRow').style.display = 'none';
            newCategoryInput.required = false;
        }
    }
}

function populateCreateModal() {
    if (!categoryCreateSelect || !taskTeamSelect) return; 

    // 1. POPULAR SELETOR DE CATEGORIAS (FLEXÍVEL)
    categoryCreateSelect.innerHTML = `
        <option value="" disabled selected>-- Selecione a Categoria --</option>
        <option value="new_category">➕ Criar Nova Categoria</option> 
    `; 
    
    if (typeof ALL_CATEGORIES_DATA !== 'undefined' && ALL_CATEGORIES_DATA) {
        ALL_CATEGORIES_DATA.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.nome;
            categoryCreateSelect.appendChild(option);
        });
    }

    // 2. POPULAR SELETOR DE EQUIPES (Responsabilidade)
    taskTeamSelect.innerHTML = '<option value="0" selected>Tarefa Pessoal (Meu Nome)</option>'; 
    
    if (typeof ALL_TEAMS_DATA !== 'undefined' && ALL_TEAMS_DATA) {
        ALL_TEAMS_DATA.forEach(team => {
            const option = document.createElement('option');
            option.value = team.id;
            option.textContent = team.nome;
            taskTeamSelect.appendChild(option);
        });
    }
    
    // Esconde o input de nova categoria ao abrir
    if (newCategoryInput) newCategoryInput.style.display = 'none';
}

// --- Funções de Subtarefas / Checklist (NOVO: Usado apenas na Criação) ---
function renderSubtasks() {
    const container = document.getElementById('subtasksContainer');
    if (!container) return;
    
    container.innerHTML = '';
    
    currentSubtasks.forEach((desc, index) => {
        const item = document.createElement('div');
        item.className = 'subtask-item'; 
        item.style.display = 'flex';
        item.style.justifyContent = 'space-between';
        item.style.alignItems = 'center';
        item.style.padding = '5px 8px';
        item.style.backgroundColor = '#f4f4f4';
        item.style.borderRadius = '4px';
        item.style.marginTop = '4px';

        item.innerHTML = `
            <span>${desc}</span>
            <span style="color: #e74c3c; cursor: pointer; font-weight: bold; margin-left: 10px; font-size: 0.9em;" onclick="removeSubtask(${index})">X</span>
        `;
        container.appendChild(item);
    });
}

function addSubtask() {
    const input = document.getElementById('newSubtaskInput');
    const description = input.value.trim();
    
    if (description) {
        currentSubtasks.push(description);
        renderSubtasks();
        input.value = ''; 
        input.focus();
    }
}

function removeSubtask(index) {
    currentSubtasks.splice(index, 1);
    renderSubtasks();
}
// --- FIM Funções de Subtarefas / Checklist (Criação) ---


// --- Funções Drag and Drop (Mantidas as correções) ---
function dragStart(event) {
    draggedCard = this;
    originalParent = this.parentNode; 
    setTimeout(() => this.classList.add('dragging'), 0);
    event.dataTransfer.setData("text/plain", this.dataset.id); 
}

function dragEnd() {
    if (draggedCard) draggedCard.classList.remove('dragging');
    document.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
}

function dragOver(e) { e.preventDefault(); if (draggedCard) this.classList.add('drag-over'); }
function dragLeave() { this.classList.remove('drag-over'); }

function drop() {
    this.classList.remove('drag-over');
    const targetContainer = this.querySelector('.cards-container'); 
    if (draggedCard && targetContainer !== originalParent) {
        targetColumnElement = targetContainer; 
        isFinalizing = false;
        // Só exige comentário se NÃO for de "Planejado" para qualquer outra coluna
        const originalStatus = originalParent.dataset.status;
        const targetStatus = targetContainer.dataset.status;
        if (originalStatus === 'planned') {
            // Atualiza status no backend sem exigir comentário
            const cardId = draggedCard.dataset.id;
            const userIdToUse = LOGGED_USER_ID;
            const payload = {
                taskId: parseInt(cardId),
                newStatus: targetStatus,
                oldStatus: originalStatus,
                comment: '',
                userId: userIdToUse
            };
            fetch('api/move.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    targetColumnElement.appendChild(draggedCard);
                    updateTaskCounts();
                } else {
                    alert('❌ Erro ao mover tarefa: ' + data.message);
                }
            })
            .catch(error => { alert('❌ Falha ao mover tarefa.'); });
        } else {
            if (modalTitle) modalTitle.textContent = 'Comentar Movimentação de Status';
            openModal();
        }
    }
}

function dragOverFinalize(e) { e.preventDefault(); if (draggedCard && finalizeArea) finalizeArea.classList.add('drag-over'); }
function dragLeaveFinalize() { if (finalizeArea) finalizeArea.classList.remove('drag-over'); }

function dropFinalize() {
    if (finalizeArea) finalizeArea.classList.remove('drag-over');
    if (draggedCard) {
        targetColumnElement = finalizeArea; 
        isFinalizing = true;
        if (modalTitle) modalTitle.textContent = 'Comentário Final de Conclusão';
        openModal();
    }
}


// --- Funções de API (Frontend) ---

function confirmMove() {
    let comment = commentTextarea.value.trim();
    // Só insere comentário padrão se for de 'review' para 'done'
    let originalStatus = originalParent && originalParent.dataset ? originalParent.dataset.status : null;
    if (isFinalizing && !comment && originalStatus === 'review') {
        comment = 'Tarefa Concluída';
    }
    // Para outras transições, comentário obrigatório
    if (!comment && !(isFinalizing && originalStatus === 'review')) {
        alert('O comentário é obrigatório para auditoria!');
        return;
    }

    if (!draggedCard || !targetColumnElement) { closeModal(); return; }

    const cardId = draggedCard.dataset.id;
    // originalStatus já definida acima
    let targetStatus = isFinalizing ? 'done' : targetColumnElement.dataset.status;
    
    const userIdToUse = LOGGED_USER_ID; 

    const payload = {
        taskId: parseInt(cardId),
        newStatus: targetStatus,
        oldStatus: originalStatus,
        comment: comment,
        userId: userIdToUse
    };

    fetch('api/move.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
    .then(response => { if (!response.ok) { return response.json().then(err => { throw new Error(err.message || 'Erro de transação no servidor.'); }); } return response.json(); })
    .then(data => {
        if (data.success) {
            if (isFinalizing) { draggedCard.remove(); alert(`✅ Tarefa FINALIZADA!`); } 
            else { targetColumnElement.appendChild(draggedCard); alert(`➡️ Tarefa movida para ${targetStatus}.`); }
        } else { alert('❌ Erro no Backend: ' + data.message); }
        
        closeModal();
        updateTaskCounts();
    })
    .catch(error => { console.error('Erro de Rede/Fetch:', error); alert(`❌ Falha de comunicação.`); closeModal(); });
}


// Função ASYNC para criar categoria/tarefa sequencialmente
async function createTask() {
    const title = taskTitleInput.value.trim();
    const priority = taskPrioritySelect.value;
    const teamId = taskTeamSelect.value;
    const deadline = taskDeadlineInput.value;
    let categoryId = categoryCreateSelect.value;
    const newCategoryName = document.getElementById('new-category-name-input')?.value?.trim();
    const description = taskDescriptionInput ? taskDescriptionInput.value.trim() : ''; // Captura o valor da descrição
    
    if (!title || !categoryId) { alert("Título e Categoria são obrigatórios!"); return; }

    const creatorIdToUse = LOGGED_USER_ID; 

    // 1. CRIAÇÃO DINÂMICA DE CATEGORIA (Se selecionado "Criar Nova Categoria")
    if (categoryId === 'new_category') {
        if (!newCategoryName) {
            alert("Por favor, digite o nome da nova categoria.");
            return;
        }
        
        // ** CHAMADA PARA CRIAR A CATEGORIA **
        const categoryPayload = { categoryName: newCategoryName };
        try {
            const categoryResponse = await fetch('api/create_category.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(categoryPayload)
            });
            const categoryData = await categoryResponse.json();

            if (categoryData.success) {
                categoryId = categoryData.categoryId; // Pega o novo ID criado
            } else {
                alert('❌ Erro ao criar nova categoria: ' + categoryData.message);
                return;
            }
        } catch (e) {
            alert('❌ Erro de comunicação ao criar categoria.');
            return;
        }
    }


    // 2. CRIAÇÃO DA TAREFA (Com o categoryId garantido)
    const payload = {
        title: title,
        description: description,
        priority: priority,
        teamId: teamId, 
        deadline: deadline,
        categoryId: parseInt(categoryId), // ID da categoria (nova ou existente)
        creatorId: creatorIdToUse,
        subtasks: currentSubtasks // NOVO: Inclui o array de subtarefas
    };

    fetch('api/create.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`🎉 Tarefa #${data.taskId} criada com sucesso.`);
            currentSubtasks = []; // Limpa o estado
            window.location.reload(); 
        } else {
            alert('❌ Erro: ' + data.message);
        }
        closeCreateModal();
    })
    .catch(error => { console.error('Erro de Criação:', error); alert(`❌ Falha na criação.`); closeCreateModal(); });
}


// FUNÇÃO QUE ANEXA TODOS OS LISTENERS DE DRAG AND DROP
function initializeCards() {
    // Botão de mover tarefa (mobile)
    document.querySelectorAll('.move-task-select').forEach(select => {
        select.addEventListener('change', function(e) {
            const taskId = this.dataset.taskId;
            const newStatus = this.value;
            if (!taskId || !newStatus) return;
            // Busca o card correspondente
            const card = document.querySelector('.kanban-card[data-id="' + taskId + '"]');
            if (!card) return;
            // Busca coluna destino
            const targetColumn = document.querySelector('.kanban-column .cards-container[data-status="' + newStatus + '"]');
            if (!targetColumn) return;
            // Simula movimentação
            draggedCard = card;
            originalParent = card.parentNode;
            targetColumnElement = targetColumn;
            isFinalizing = false;
            const originalStatus = originalParent.dataset.status;
            if (originalStatus === 'planned') {
                // Atualiza status no backend sem exigir comentário
                const userIdToUse = LOGGED_USER_ID;
                const payload = {
                    taskId: parseInt(taskId),
                    newStatus: newStatus,
                    oldStatus: originalStatus,
                    comment: '',
                    userId: userIdToUse
                };
                fetch('api/move.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        targetColumn.appendChild(card);
                        updateTaskCounts();
                        select.value = '';
                    } else {
                        alert('❌ Erro ao mover tarefa: ' + data.message);
                    }
                })
                .catch(error => { alert('❌ Falha ao mover tarefa.'); });
            } else {
                if (modalTitle) modalTitle.textContent = 'Comentar Movimentação de Status';
                openModal();
            }
        });
    });
    // 🚀 CHAVE DA CORREÇÃO: Busque os elementos Globais AQUI!
    columns = document.querySelectorAll('.kanban-column');
    finalizeArea = document.getElementById('finalize-area');
    commentModal = document.getElementById('commentModal');
    commentTextarea = document.getElementById('commentTextarea');
    modalTitle = document.getElementById('modalTitle');
    createTaskModal = document.getElementById('createTaskModal');
    taskTitleInput = document.getElementById('taskTitle');
    taskPrioritySelect = document.getElementById('taskPriority');
    taskTeamSelect = document.getElementById('taskTeam');
    categoryCreateSelect = document.getElementById('category-create-select');
    taskDeadlineInput = document.getElementById('taskDeadline');
    newCategoryInput = document.getElementById('new-category-name-input');
    taskDescriptionInput = document.getElementById('taskDescription');
    // NOVO: Elemento do botão Adicionar Subtarefa
    const addSubtaskBtn = document.getElementById('addSubtaskButton');


    // 1. Listeners para os Cards
    document.querySelectorAll('.kanban-card').forEach(card => {
        card.removeEventListener('dragstart', dragStart); 
        card.removeEventListener('dragend', dragEnd);
        card.addEventListener('dragstart', dragStart);
        card.addEventListener('dragend', dragEnd);
        // Listener para abrir modal de detalhes ao clicar
        card.addEventListener('click', function(e) {
            // Evita conflito com drag
            if (e.target.classList.contains('card-priority')) return;
            const taskId = this.dataset.id;
            if (taskId) openTaskDetailModal(taskId);
        });

        // Touch: tap-and-move para mobile (simula movimentação)
        card.addEventListener('touchstart', function(e) {
            if (e.touches.length > 1) return; // ignora multi-touch
            this.classList.add('dragging');
            draggedCard = this;
            originalParent = this.parentNode;
            // Mostra opções de destino
            document.querySelectorAll('.kanban-column').forEach(col => col.classList.add('touch-move-target'));
        });
        card.addEventListener('touchend', function(e) {
            this.classList.remove('dragging');
            document.querySelectorAll('.kanban-column').forEach(col => col.classList.remove('touch-move-target'));
            draggedCard = null;
            originalParent = null;
        });
    });

    // Touch: permite soltar em coluna ao tocar nela
    document.querySelectorAll('.kanban-column').forEach(column => {
        column.addEventListener('touchend', function(e) {
            if (draggedCard && draggedCard !== null) {
                const targetContainer = this.querySelector('.cards-container');
                if (targetContainer && targetContainer !== originalParent) {
                    targetColumnElement = targetContainer;
                    isFinalizing = false;
                    // Só exige comentário se NÃO for de "Planejado" para qualquer outra coluna
                    const originalStatus = originalParent.dataset.status;
                    const targetStatus = targetContainer.dataset.status;
                    if (originalStatus === 'planned') {
                        // Atualiza status no backend sem exigir comentário
                        const cardId = draggedCard.dataset.id;
                        const userIdToUse = LOGGED_USER_ID;
                        const payload = {
                            taskId: parseInt(cardId),
                            newStatus: newStatus,
                            oldStatus: originalStatus,
                            comment: '',
                            userId: userIdToUse
                        };
                        fetch('api/move.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                targetColumnElement.appendChild(draggedCard);
                                updateTaskCounts();
                            } else {
                                alert('❌ Erro ao mover tarefa: ' + data.message);
                            }
                        })
                        .catch(error => { alert('❌ Falha ao mover tarefa.'); });
                    } else {
                        if (modalTitle) modalTitle.textContent = 'Comentar Movimentação de Status';
                        openModal();
                    }
                }
            }
        });
    });
    
    // 2. Listeners para as COLUNAS (.kanban-column)
    columns.forEach(column => {
        column.removeEventListener('dragover', dragOver);
        column.removeEventListener('dragleave', dragLeave);
        column.removeEventListener('drop', drop);
        
        column.addEventListener('dragover', dragOver);
        column.addEventListener('dragleave', dragLeave);
        column.addEventListener('drop', drop);
    });

    // 3. Listeners para a Área de Finalização
    if (finalizeArea) {
        finalizeArea.addEventListener('dragover', dragOverFinalize);
        finalizeArea.addEventListener('dragleave', dragLeaveFinalize);
        finalizeArea.addEventListener('drop', dropFinalize);
    }
    
    // 4. Listener para a Criação Flexível
    if (categoryCreateSelect) {
        categoryCreateSelect.addEventListener('change', handleCategorySelectChange);
    }
    
    // NOVO: Listener para o botão de Subtarefa
    if (addSubtaskBtn) {
        addSubtaskBtn.addEventListener('click', addSubtask);
    }


    // 5. Popula e Inicializa
    populateCreateModal();
}


// #######################################################
// # 3. CHAMADAS DE INICIALIZAÇÃO (Onde o Script Começa) #
// #######################################################
initializeCards();
updateTaskCounts();

// Atualização automática da página a cada 30 segundos
// Atualização automática da página a cada 30 segundos
// Só recarrega se NÃO houver modal aberto (detalhe, comentário, criação)
setInterval(() => {
    const modalAberto = (
        (commentModal && commentModal.style.display === 'flex') ||
        (createTaskModal && createTaskModal.style.display === 'flex') ||
        (document.getElementById('taskDetailModal') && document.getElementById('taskDetailModal').style.display === 'flex')
    );
    if (document.visibilityState === 'visible' && !modalAberto) {
        window.location.reload();
    }
}, 30000);