<?php
// Arquivo: app/db/db.php

// 1. Função nativa e leve para ler o arquivo .env
function carregarEnv($caminho) {
    if (!file_exists($caminho)) {
        return false;
    }
    $linhas = file($caminho, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($linhas as $linha) {
        if (strpos(trim($linha), '#') === 0) {
            continue; // Ignora comentários
        }
        if (strpos($linha, '=') !== false) {
            list($nome, $valor) = explode('=', $linha, 2);
            putenv(trim($nome) . '=' . trim($valor));
        }
    }
}

// Como este arquivo está em app/db/, subimos duas pastas para achar o .env na raiz
carregarEnv(__DIR__ . '/../../.env');

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password; 
    public $conn;

    public function __construct() {
        // 2. Injetamos as variáveis do ambiente vindas do .env nas propriedades
        // Se getenv retornar falso, ele assume o valor padrão (fallback)
        $this->host     = getenv('KANBAN_HOST') ?: "127.0.0.1:3307";
        $this->db_name  = getenv('KANBAN_DB')   ?: "kanban_db";
        $this->username = getenv('KANBAN_USER') ?: "root";
        $this->password = getenv('KANBAN_PASS') ?: "";
    }

    /**
     * Obtém a conexão com o banco de dados usando PDO.
     * @return PDO Retorna o objeto de conexão, ou encerra se houver erro.
     */
    public function getConnection() {
        $this->conn = null;
        
        try {
            // Usa PDO (PHP Data Objects) para consultas seguras
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
        } catch(PDOException $exception) {
            echo "<h1>Erro de Conexão com o Banco de Dados!</h1>";
            echo "Detalhes: " . $exception->getMessage();
            die();
        }
        
        return $this->conn;
    }
}
?>