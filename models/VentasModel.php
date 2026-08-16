<?php
/**
 * ============================================================================
 * VENTAS MODEL — tabla `ventas` (historico de ventas cobradas)
 * ============================================================================
 * Cada linea registrada preserva el snapshot (nombre/precio/cantidad) para
 * que el informe de fin de dia no dependa de cambios futuros del catalogo.
 *  - registrar()    : alta de linea (origen 'caja' por defecto).
 *  - ventasDelDia() : lineas de una fecha (por defecto hoy).
 *  - totalDelDia()  : suma importe*cantidad de la fecha.
 * ============================================================================
 */
class VentasModel {
    private $conn;
    private $table_name = "ventas";

    public function __construct($db) {
        $this->conn = $db;
        $this->garantizarTabla();
    }

    private function garantizarTabla() {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS " . $this->table_name . " (
                id INT AUTO_INCREMENT PRIMARY KEY,
                mesa_id INT NOT NULL,
                producto_id INT NOT NULL,
                nombre VARCHAR(100) NOT NULL,
                precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                cantidad INT NOT NULL DEFAULT 1,
                origen VARCHAR(10) NOT NULL DEFAULT 'caja',
                creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ventas_fecha (creado_en)
            )";
            $this->conn->exec($sql);
        } catch (Throwable $e) {
            error_log("VentasModel::garantizarTabla: " . $e->getMessage());
        }
    }

    public function registrar($mesa_id, $producto_id, $nombre, $precio, $cantidad, $origen = 'caja') {
        try {
            $query = "INSERT INTO " . $this->table_name . " (mesa_id, producto_id, nombre, precio, cantidad, origen) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$mesa_id, $producto_id, $nombre, $precio, $cantidad, $origen]);
        } catch (Throwable $e) {
            error_log("VentasModel::registrar: " . $e->getMessage());
            return false;
        }
    }

    public function ventasDelDia($fecha = null) {
        try {
            if (!$fecha) $fecha = date('Y-m-d');
            $query = "SELECT * FROM " . $this->table_name . " WHERE DATE(creado_en) = ? ORDER BY id ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$fecha]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("VentasModel::ventasDelDia: " . $e->getMessage());
            return [];
        }
    }

    public function totalDelDia($fecha = null) {
        try {
            if (!$fecha) $fecha = date('Y-m-d');
            $query = "SELECT COALESCE(SUM(precio * cantidad), 0) FROM " . $this->table_name . " WHERE DATE(creado_en) = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$fecha]);
            return (float)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log("VentasModel::totalDelDia: " . $e->getMessage());
            return 0;
        }
    }
}
