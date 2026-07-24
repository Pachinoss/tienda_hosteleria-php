<?php
class Database {
    // El host proporcionado por runhosting
    private $host = "fdb1027.runhosting.com";
    
    // Nombre exacto de la base de datos en tu panel
    private $db_name = "4776966_dbtienda"; 
    
    // Usuario asignado a esa base de datos
    private $username = "4776966_dbtienda"; 
    
    // Contraseña de la base de datos (Cámbiala en Runhosting por seguridad)
    private $password = "231988aA"; 
    
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            // Utilizamos error_log en lugar de echo para evitar corromper las respuestas JSON de AJAX
            error_log("Error de conexión BD: " . $exception->getMessage());
        }
        return $this->conn;
    }
}