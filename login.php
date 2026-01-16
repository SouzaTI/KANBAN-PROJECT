<?php
// Arquivo: login.php (Kanban adaptado ao padrão visual da empresa)
session_start();
require_once 'app/db/db.php';

// Se já está logado, redireciona para o index
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$showChangePasswordModal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $nome = trim($_POST['nome'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($nome && $senha) {
        $database = new Database();
        $db = $database->getConnection();
        $query = "SELECT * FROM usuarios WHERE nome = :nome LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nome', $nome);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($senha, $user['senha_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nome'] = $user['nome'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['precisa_trocar_senha'] = $user['precisa_trocar_senha'];
            if ($user['precisa_trocar_senha']) {
                $showChangePasswordModal = true;
            } else {
                header('Location: index.php');
                exit;
            }
        } else {
            $error = 'Nome ou senha inválidos.';
        }
    } else {
        $error = 'Preencha todos os campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kanban</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .gradient-bg { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); }
        .login-card { backdrop-filter: blur(16px); background: rgba(30, 41, 59, 0.8); border: 1px solid rgba(148, 163, 184, 0.2);}
        .input-focus:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);}
        .btn-hover:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);}
        .floating-animation { animation: float 6s ease-in-out infinite;}
        @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-20px); } }
        .pulse-animation { animation: pulse 2s infinite;}
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <!-- Background Elements -->
    <div class="absolute inset-0 overflow-hidden">
        <div class="absolute top-1/4 left-1/4 w-64 h-64 bg-blue-600/10 rounded-full blur-3xl floating-animation"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-purple-600/10 rounded-full blur-3xl floating-animation" style="animation-delay: -3s;"></div>
        <div class="absolute top-1/2 left-1/2 w-32 h-32 bg-green-600/10 rounded-full blur-2xl floating-animation" style="animation-delay: -1.5s;"></div>
    </div>

    <!-- Login Container -->
    <div class="relative z-10 w-full max-w-md">
        <!-- Logo/Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-white mb-2">Kanban Simples</h1>
            <p class="text-slate-400">Acesse o sistema com seu nome e senha</p>
        </div>

        <!-- Login Card -->
        <div class="login-card rounded-2xl p-8 shadow-2xl">
            <?php if (!empty($error)): ?>
                <div class="mb-4 text-red-400 text-center font-semibold"><?= $error ?></div>
            <?php endif; ?>
            <form id="loginForm" class="space-y-6" method="POST" action="">
                <!-- Nome Field -->
                <div>
                    <label for="nome" class="block text-sm font-medium text-slate-300 mb-2">Nome de usuário</label>
                    <input type="text" id="nome" name="nome" required autofocus class="w-full px-4 py-3 bg-slate-700/50 border border-slate-600 rounded-lg text-white placeholder-slate-400 input-focus">
                </div>
                <!-- Senha Field -->
                <div>
                    <label for="senha" class="block text-sm font-medium text-slate-300 mb-2">Senha</label>
                    <div class="relative">
                        <input type="password" id="senha" name="senha" required class="w-full px-4 py-3 bg-slate-700/50 border border-slate-600 rounded-lg text-white placeholder-slate-400 input-focus pr-12">
                        <button type="button" onclick="togglePassword('senha', 'eye-login')" tabindex="-1" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white">
                            <svg id="eye-login" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        </button>
                    </div>
                </div>
                <!-- Login Button -->
                <button type="submit" name="login" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-lg transition-all duration-200 btn-hover">Entrar</button>
            </form>
        </div>
        <!-- Footer -->
        <div class="text-center mt-8">
            <p class="text-slate-400 text-sm">
                © 2025 Comercial Souza Atacado. Todos os direitos reservados.
            </p>
        </div>
    </div>

    <!-- Modal Troca de Senha -->
    <?php if ($showChangePasswordModal): ?>
    <div id="changePasswordModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="login-card rounded-2xl p-8 shadow-2xl w-full max-w-md">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-semibold text-white">Defina sua nova senha</h3>
            </div>
            <form method="POST" action="troca_senha.php" onsubmit="return validatePasswordChange();">
                <div class="relative mb-3">
                    <input type="password" id="new_password" name="nova_senha" placeholder="Nova senha" required class="w-full px-4 py-3 bg-slate-700/50 border border-slate-600 rounded-lg text-white placeholder-slate-400 input-focus pr-12">
                    <button type="button" onclick="togglePassword('new_password', 'eye-new')" tabindex="-1" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white">
                        <svg id="eye-new" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268-2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                    </button>
                </div>
                <div class="relative mb-3">
                    <input type="password" id="confirm_password" name="confirma_senha" placeholder="Confirme a nova senha" required class="w-full px-4 py-3 bg-slate-700/50 border border-slate-600 rounded-lg text-white placeholder-slate-400 input-focus pr-12">
                    <button type="button" onclick="togglePassword('confirm_password', 'eye-confirm')" tabindex="-1" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white">
                        <svg id="eye-confirm" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268-2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                    </button>
                </div>
                <div id="password-error" class="text-red-400 text-sm mb-2 hidden"></div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-lg transition-all duration-200">Salvar nova senha</button>
            </form>
        </div>
    </div>
    <script>
    function validatePasswordChange() {
        var pass = document.getElementById('new_password').value;
        var conf = document.getElementById('confirm_password').value;
        var errorDiv = document.getElementById('password-error');
        if (pass.length < 6) {
            errorDiv.innerText = "A senha deve ter pelo menos 6 caracteres.";
            errorDiv.classList.remove('hidden');
            return false;
        }
        if (pass !== conf) {
            errorDiv.innerText = "As senhas não coincidem.";
            errorDiv.classList.remove('hidden');
            return false;
        }
        errorDiv.classList.add('hidden');
        return true;
    }
    document.body.style.overflow = 'hidden';
    </script>
    <?php endif; ?>

    <script>
    // Função global para exibir/ocultar senha
    function togglePassword(inputId, eyeId) {
        const input = document.getElementById(inputId);
        const eye = document.getElementById(eyeId);
        if (input.type === 'password') {
            input.type = 'text';
            eye.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"></path>';
        } else {
            input.type = 'password';
            eye.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268-2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
        }
    }
    </script>
</body>
</html>
