<?php
class Database {
    // Cambiamos localhost por 127.0.0.1 para forzar la conexión por TCP/IP
    private $host = "127.0.0.1";
    private $db_name = "db_tienda";
    private $username = "root";
    private $password = "231988aA";
    public $conn;

    // Obtener la conexión a la base de datos
    public function getConnection() {
        $this->conn = null;
        try {
            // Aquí también usamos 127.0.0.1
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            // Si da error de conexión, lo mostramos
            echo "Error de conexión: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>