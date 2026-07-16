<?php
class MesaModel {
    private $conn;
    private $table_name = "db_tienda.mesas";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Leer todas las mesas
    public function leerTodas() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY numero ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
    
    // Cambiar estado de la mesa (para el futuro)
    public function cambiarEstado($id, $estado) {
        $query = "UPDATE " . $this->table_name . " SET estado = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$estado, $id]);
    }
}
?>