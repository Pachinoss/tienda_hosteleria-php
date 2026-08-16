<?php
/**
 * ============================================================================
 * MESA MODEL — tabla `mesas` (estado fisico de cada mesa del local)
 * ============================================================================
 * Estados: 'libre' | 'ocupada'. Ademas mantiene pedido_total (la suma actual
 * del pedido de la mesa) para mostrarlo en los paneles del modo caja.
 *  - leerTodas()     : para el grid de mesas del POS y la pagina de QR.
 *  - cambiarEstado() : libre/ocupada.
 *  - actualizarTotal(): sincroniza el total tras cada cambio de pedido.
 *  - liberar()       : deja la mesa libre con total a cero.
 * ============================================================================
 */
class MesaModel {
    private $conn;
    private $table_name = "mesas";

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
