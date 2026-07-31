<?php
require_once __DIR__ . '/load_env.php';

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    public $conn;

    private $port;

    public function __construct() {
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->port = getenv('DB_PORT') ?: '3307';
        $this->db_name = getenv('DB_NAME') ?: 'db_tienda';
        $this->username = getenv('DB_USER') ?: 'root';
        $this->password = getenv('DB_PASS') ?: '231988aA';
    }

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            // Utilizamos error_log en lugar de echo para evitar corromper las respuestas JSON de AJAX
            error_log("Error de conexión BD: " . $exception->getMessage());
        }
        return $this->conn;
    }
}