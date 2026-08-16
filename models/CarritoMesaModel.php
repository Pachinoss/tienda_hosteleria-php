<?php
/**
 * ============================================================================
 * CARRITO MESA MODEL — tabla `carrito_mesas` (carrito compartido por mesa)
 * ============================================================================
 * Carrito "en vivo" de la mesa: todos los clientes que escanean el mismo QR
 * comparten estas filas (clave unica mesa_id + producto_id). Se convierte en
 * pedido confirmado cuando el cliente pulsa "Ver y Confirmar Pedido".
 *  - agregar()     : +1 (limite 99 uds/unidad), inserta si no existe.
 *  - decrementar() : -1 y elimina la linea si llega a 0.
 *  - obtener/contar/total : estado del carrito para badges y drawer.
 *  - eliminar/vaciar       : quitar una linea o vaciar la mesa.
 * ============================================================================
 */
class CarritoMesaModel {
    private $conn;
    private $table_name = "carrito_mesas";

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
                imagen VARCHAR(255) DEFAULT NULL,
                cantidad INT NOT NULL DEFAULT 1,
                actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_mesa_producto (mesa_id, producto_id)
            )";
            $this->conn->exec($sql);
        } catch (Throwable $e) {
            error_log("CarritoMesaModel::garantizarTabla: " . $e->getMessage());
        }
    }

    public function obtener($mesa_id) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " WHERE mesa_id = ? ORDER BY id ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$mesa_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("CarritoMesaModel::obtener: " . $e->getMessage());
            return [];
        }
    }

    public function contar($mesa_id) {
        try {
            $query = "SELECT COALESCE(SUM(cantidad), 0) FROM " . $this->table_name . " WHERE mesa_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$mesa_id]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log("CarritoMesaModel::contar: " . $e->getMessage());
            return 0;
        }
    }

    public function total($mesa_id) {
        try {
            $query = "SELECT COALESCE(SUM(precio * cantidad), 0) FROM " . $this->table_name . " WHERE mesa_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$mesa_id]);
            return (float)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log("CarritoMesaModel::total: " . $e->getMessage());
            return 0;
        }
    }

    public function agregar($mesa_id, $producto) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " WHERE mesa_id = ? AND producto_id = ? LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$mesa_id, $producto['id']]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($item) {
                if ($item['cantidad'] >= 99) return false;
                $query = "UPDATE " . $this->table_name . " SET cantidad = cantidad + 1 WHERE id = ?";
                $stmt = $this->conn->prepare($query);
                return $stmt->execute([$item['id']]);
            }

            $query = "INSERT INTO " . $this->table_name . " (mesa_id, producto_id, nombre, precio, imagen, cantidad) VALUES (?, ?, ?, ?, ?, 1)";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$mesa_id, $producto['id'], $producto['nombre'], $producto['precio'], $producto['imagen']]);
        } catch (Throwable $e) {
            error_log("CarritoMesaModel::agregar: " . $e->getMessage());
            return false;
        }
    }

    public function decrementar($mesa_id, $producto_id) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " WHERE mesa_id = ? AND producto_id = ? LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$mesa_id, $producto_id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$item) return true;
            if ((int)$item['cantidad'] <= 1) {
                return $this->eliminar($mesa_id, $producto_id);
            }
            $query = "UPDATE " . $this->table_name . " SET cantidad = cantidad - 1 WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$item['id']]);
        } catch (Throwable $e) {
            error_log("CarritoMesaModel::decrementar: " . $e->getMessage());
            return false;
        }
    }

    public function eliminar($mesa_id, $producto_id) {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE mesa_id = ? AND producto_id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$mesa_id, $producto_id]);
        } catch (Throwable $e) {
            error_log("CarritoMesaModel::eliminar: " . $e->getMessage());
            return false;
        }
    }

    public function vaciar($mesa_id) {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE mesa_id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$mesa_id]);
        } catch (Throwable $e) {
            error_log("CarritoMesaModel::vaciar: " . $e->getMessage());
            return false;
        }
    }
}
