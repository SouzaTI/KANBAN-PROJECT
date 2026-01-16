<?php
// Arquivo: app/db/db.php

class Database {
    // Configurações do seu MySQL no XAMPP
    private $host = "127.0.0.1:3307";
    private $db_name = "kanban_db"; // USANDO O NOME QUE VOCÊ CONFIRMOU
    private $username = "root";
    private $password = ""; 

    public $conn;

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
            // Liga o modo de exceção: essencial para transações e debug
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
        } catch(PDOException $exception) {
            // Em ambiente de desenvolvimento (como o XAMPP), exibe o erro
            echo "<h1>Erro de Conexão com o Banco de Dados!</h1>";
            echo "Detalhes: " . $exception->getMessage();
            die();
        }
        
        return $this->conn;
    }
}
?>