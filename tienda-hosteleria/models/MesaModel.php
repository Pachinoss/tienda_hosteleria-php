<?php
class MesaModel {
    private $conn;
    private $table_name = "db_tienda.mesas";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function leerTodas() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY numero ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
    
    public function cambiarEstado($id, $estado) {
        $query = "UPDATE " . $this->table_name . " SET estado = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$estado, $id]);
    }

    public function actualizarTotal($id, $total) {
        $query = "UPDATE " . $this->table_name . " SET pedido_total = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$total, $id]);
    }

    public function liberar($id) {
        $query = "UPDATE " . $this->table_name . " SET estado = 'libre', pedido_total = 0.00 WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }
}
?>