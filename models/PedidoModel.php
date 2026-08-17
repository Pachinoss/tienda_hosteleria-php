<?php
/**
 * ============================================================================
 * PEDIDO MODEL — tabla `pedidos_mesas` (pedidos confirmados por el cliente)
 * ============================================================================
 * Guarda las lineas de pedido confirmadas para cada mesa, con origen
 * ('cliente' o 'caja'), comentario y para_llevar (fase 11 del PRD_V3).
 * garantizarTabla() crea la tabla y añade columnas nuevas si faltan
 * (SHOW COLUMNS + ALTER), de modo que el modelo se auto-migra al desplegar.
 *
 * Metodos clave:
 *  - agregar(): incrementa cantidad si el producto ya existe en la mesa;
 *               si no, inserta la linea nueva.
 *  - listarPorMesa / totalPorMesa: datos del ticket del modo caja.
 *  - ultimoPedidoCliente(): maximo id de pedidos 'cliente' -> usado por el
 *    POS para detectar comandas nuevas y sonar la alerta.
 * ============================================================================
 */
class PedidoModel {
    private $conn;
    private $table_name = "pedidos_mesas";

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
                estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
                origen VARCHAR(10) NOT NULL DEFAULT 'cliente',
                comentario VARCHAR(255) DEFAULT NULL,
                para_llevar TINYINT(1) NOT NULL DEFAULT 0,
                creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_mesa (mesa_id)
            )";
            $this->conn->exec($sql);

            $col_comprobar = [
                'origen' => "ALTER TABLE " . $this->table_name . " ADD COLUMN origen VARCHAR(10) NOT NULL DEFAULT 'cliente' AFTER estado",
                'comentario' => "ALTER TABLE " . $this->table_name . " ADD COLUMN comentario VARCHAR(255) DEFAULT NULL AFTER origen",
                'para_llevar' => "ALTER TABLE " . $this->table_name . " ADD COLUMN para_llevar TINYINT(1) NOT NULL DEFAULT 0 AFTER comentario",
            ];
            foreach ($col_comprobar as $col => $ddl) {
                $stmt = $this->conn->query("SHOW COLUMNS FROM " . $this->table_name . " LIKE '" . $col . "'");
                if ($stmt && !$stmt->fetch()) {
                    $this->conn->exec($ddl);
                }
            }
        } catch (Throwable $e) {
            error_log("PedidoModel::garantizarTabla: " . $e->getMessage());
        }
    }

    public function ultimoPedidoCliente() {
        try {
            $query = "SELECT COALESCE(MAX(id), 0) FROM " . $this->table_name . " WHERE origen = 'cliente'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log("PedidoModel::ultimoPedidoCliente: " . $e->getMessage());
            return 0;
        }
    }

    public function ultimoPedidoClienteConMesa() {
        try {
            $query = "SELECT id, mesa_id FROM " . $this->table_name . " WHERE origen = 'cliente' ORDER BY id DESC LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("PedidoModel::ultimoPedidoClienteConMesa: " . $e->getMessage());
            return null;
        }
    }

    public function listarPorMesa($mesa_id) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " WHERE mesa_id = ? ORDER BY id ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$mesa_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("PedidoModel::listarPorMesa: " . $e->getMessage());
            return [];
        }
    }

    public function totalPorMesa($mesa_id) {
        try {
            $query = "SELECT COALESCE(SUM(precio * cantidad), 0) AS total FROM " . $this->table_name . " WHERE mesa_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$mesa_id]);
            return (float)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log("PedidoModel::totalPorMesa: " . $e->getMessage());
            return 0;
        }
    }

    public function agregar($mesa_id, $producto_id, $nombre, $precio, $cantidad = 1, $origen = 'cliente', $comentario = null, $para_llevar = 0) {
        try {
            $item = $this->queryProducto($mesa_id, $producto_id);
            if ($item) {
                $query = "UPDATE " . $this->table_name . " SET cantidad = cantidad + ? WHERE id = ?";
                $stmt = $this->conn->prepare($query);
                return $stmt->execute([$cantidad, $item['id']]);
            }
            $query = "INSERT INTO " . $this->table_name . " (mesa_id, producto_id, nombre, precio, cantidad, origen, comentario, para_llevar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$mesa_id, $producto_id, $nombre, $precio, $cantidad, $origen, $comentario ?: null, $para_llevar ? 1 : 0]);
        } catch (Throwable $e) {
            error_log("PedidoModel::agregar: " . $e->getMessage());
            return false;
        }
    }

    public function disminuir($mesa_id, $producto_id) {
        try {
            $item = $this->queryProducto($mesa_id, $producto_id);
            if (!$item) return false;
            if ($item['cantidad'] > 1) {
                $query = "UPDATE " . $this->table_name . " SET cantidad = cantidad - 1 WHERE id = ?";
                $stmt = $this->conn->prepare($query);
                return $stmt->execute([$item['id']]);
            }
            $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$item['id']]);
        } catch (Throwable $e) {
            error_log("PedidoModel::disminuir: " . $e->getMessage());
            return false;
        }
    }

    public function eliminarPorMesa($mesa_id) {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE mesa_id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$mesa_id]);
        } catch (Throwable $e) {
            error_log("PedidoModel::eliminarPorMesa: " . $e->getMessage());
            return false;
        }
    }

    private function queryProducto($mesa_id, $producto_id) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " WHERE mesa_id = ? AND producto_id = ? LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$mesa_id, $producto_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("PedidoModel::queryProducto: " . $e->getMessage());
            return false;
        }
    }
}