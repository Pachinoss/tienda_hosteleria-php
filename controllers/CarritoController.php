<?php
/**
 * ============================================================================
 * CARRITO CONTROLLER — carrito del cliente (por mesa y por sesion)
 * ============================================================================
 * El carrito puede vivir en dos sitios, dependiendo de si el cliente accedio
 * escaneando el QR de una mesa (?mesa=N):
 *  - Con mesa  -> tabla carrito_mesas (compartido: todos los dispositivos
 *                 que usen la misma mesa ven y modifican el mismo carrito).
 *  - Sin mesa  -> $_SESSION['carrito'] con copia de seguridad en cookie.
 *
 * Rutas AJAX (devuelven JSON):  add, quitar, obtener_carrito, confirmar_pedido.
 * Rutas HTTP (redirigen a listar): eliminarDeCarrito, vaciarCarrito.
 *
 * confirmarPedido(): valida la mesa, guarda cada linea como pedido
 * (con comentario y para_llevar), vacia el carrito y marca la mesa ocupada.
 * ============================================================================
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/producto.php';
require_once __DIR__ . '/../models/PedidoModel.php';
require_once __DIR__ . '/../models/MesaModel.php';
require_once __DIR__ . '/../models/CarritoMesaModel.php';

class CarritoController {
    private $producto;
    private $db;
    private $pedido;
    private $mesaModel;
    private $carritoMesa;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->producto = new Producto($this->db);
        $this->pedido = new PedidoModel($this->db);
        $this->mesaModel = new MesaModel($this->db);
        $this->carritoMesa = new CarritoMesaModel($this->db);
        $this->restaurarDeCookie();
    }

    private function guardarCookie() {
        if (!empty($_SESSION['carrito'])) {
            $data = json_encode($_SESSION['carrito']);
            setcookie('carrito_backup', $data, time() + 86400 * 30, '/', '', false, true);
        } else {
            setcookie('carrito_backup', '', time() - 3600, '/');
        }
    }

    private function restaurarDeCookie() {
        if (empty($_SESSION['carrito']) && !empty($_COOKIE['carrito_backup'])) {
            $data = json_decode($_COOKIE['carrito_backup'], true);
            if (is_array($data)) {
                $_SESSION['carrito'] = $data;
            }
        }
    }

    private function mesaIdActual() {
        $mesa_numero = $_SESSION['mesa_cliente'] ?? null;
        if (!$mesa_numero) return null;
        try {
            $stmt = $this->db->prepare("SELECT id FROM mesas WHERE numero = ? LIMIT 1");
            $stmt->execute([$mesa_numero]);
            $id = $stmt->fetchColumn();
            return $id ? (int)$id : null;
        } catch (Throwable $e) {
            error_log("CarritoController::mesaIdActual: " . $e->getMessage());
            return null;
        }
    }

    private function sufijoMesa() {
        return isset($_SESSION['mesa_cliente']) && $_SESSION['mesa_cliente'] ? '&mesa=' . $_SESSION['mesa_cliente'] : '';
    }

    public function add($id) {
        if ($id) {
            $this->producto->id = $id;
            $this->producto->leerUno();

            if (isset($_GET['mesa'])) {
                $_SESSION['mesa_cliente'] = intval($_GET['mesa']);
            }

            $mesa_id = $this->mesaIdActual();

            if ($mesa_id) {
                $ok = $this->carritoMesa->agregar($mesa_id, [
                    'id' => $id,
                    'nombre' => $this->producto->nombre,
                    'precio' => $this->producto->precio,
                    'imagen' => $this->producto->imagen,
                ]);
                if (!$ok && isset($_GET['ajax'])) {
                    echo json_encode(['count' => $this->contarItems(), 'error' => 'Máximo 99 unidades por producto']);
                    exit;
                }
            } else {
                if (!isset($_SESSION['carrito'])) { $_SESSION['carrito'] = array(); }

                if (isset($_SESSION['carrito'][$id])) {
                    if ($_SESSION['carrito'][$id]['cantidad'] >= 99) {
                        if (isset($_GET['ajax'])) {
                            echo json_encode(['count' => $this->contarItems(), 'error' => 'Máximo 99 unidades por producto']);
                            exit;
                        }
                        header("Location: index.php?action=listar" . $this->sufijoMesa());
                        exit;
                    }
                    $_SESSION['carrito'][$id]['cantidad']++;
                } else {
                    $_SESSION['carrito'][$id] = array(
                        'id' => $id,
                        'nombre' => $this->producto->nombre,
                        'precio' => $this->producto->precio,
                        'imagen' => $this->producto->imagen,
                        'cantidad' => 1
                    );
                }
                $this->guardarCookie();
            }
        }

        if (isset($_GET['ajax'])) {
            $this->respuestaCarrito();
            exit;
        }

        header("Location: index.php?action=listar" . $this->sufijoMesa());
        exit;
    }

    public function quitar($id) {
        if (!$id) {
            if (isset($_GET['ajax'])) { $this->respuestaCarrito(); exit; }
            header("Location: index.php?action=listar" . $this->sufijoMesa());
            exit;
        }

        $mesa_id = $this->mesaIdActual();
        if ($mesa_id) {
            $this->carritoMesa->decrementar($mesa_id, $id);
        } else {
            if (isset($_SESSION['carrito'][$id])) {
                if ($_SESSION['carrito'][$id]['cantidad'] <= 1) {
                    unset($_SESSION['carrito'][$id]);
                } else {
                    $_SESSION['carrito'][$id]['cantidad']--;
                }
                $this->guardarCookie();
            }
        }

        if (isset($_GET['ajax'])) {
            $this->respuestaCarrito();
            exit;
        }

        header("Location: index.php?action=listar" . $this->sufijoMesa());
        exit;
    }

    private function agregadoCarrito() {
        $mesa_id = $this->mesaIdActual();
        if ($mesa_id) {
            $items = $this->carritoMesa->obtener($mesa_id);
        } else {
            $items = $_SESSION['carrito'] ?? [];
        }

        $count = 0;
        $total = 0;
        $cantidades = [];
        $lista = [];
        foreach ($items as $item) {
            $cantidad = (int)($item['cantidad'] ?? 1);
            $count += $cantidad;
            $total += (float)$item['precio'] * $cantidad;
            $pid = $item['producto_id'] ?? $item['id'];
            $cantidades[(string)$pid] = $cantidad;
            $lista[] = [
                'id' => (int)$item['id'],
                'producto_id' => (int)$pid,
                'nombre' => $item['nombre'],
                'precio' => (float)$item['precio'],
                'cantidad' => $cantidad,
                'imagen_url' => obtenerUrlImagen($item['imagen'] ?? ''),
            ];
        }
        return ['count' => $count, 'total' => number_format($total, 2, '.', ''), 'cantidades' => $cantidades, 'lista' => $lista];
    }

    private function respuestaCarrito() {
        $a = $this->agregadoCarrito();
        header('Content-Type: application/json');
        echo json_encode(['count' => $a['count'], 'total' => $a['total'], 'cantidades' => $a['cantidades']]);
    }

    public function eliminarDeCarrito($id) {
        $mesa_id = $this->mesaIdActual();
        if ($mesa_id) {
            $this->carritoMesa->eliminar($mesa_id, $id);
        } else {
            if (isset($_SESSION['carrito'][$id])) { unset($_SESSION['carrito'][$id]); }
            $this->guardarCookie();
        }
        header("Location: index.php?action=listar" . $this->sufijoMesa());
        exit;
    }

    public function vaciarCarrito() {
        $mesa_id = $this->mesaIdActual();
        if ($mesa_id) {
            $this->carritoMesa->vaciar($mesa_id);
        } else {
            unset($_SESSION['carrito']);
            $this->guardarCookie();
        }
        header("Location: index.php?action=listar" . $this->sufijoMesa());
        exit;
    }

    public function obtenerCarrito() {
        header('Content-Type: application/json');
        $a = $this->agregadoCarrito();
        echo json_encode(['count' => $a['count'], 'total' => $a['total'], 'items' => $a['lista'], 'cantidades' => $a['cantidades']]);
        exit;
    }

    private function contarItems() {
        $mesa_id = $this->mesaIdActual();
        if ($mesa_id) {
            return $this->carritoMesa->contar($mesa_id);
        }
        $total = 0;
        if (isset($_SESSION['carrito'])) {
            foreach ($_SESSION['carrito'] as $item) {
                $total += $item['cantidad'];
            }
        }
        return $total;
    }

    public function confirmarPedido() {
        header('Content-Type: application/json');

        try {
            if (!$this->db instanceof PDO) {
                throw new RuntimeException('La conexión de base de datos no está disponible');
            }

            $mesa_numero = $_SESSION['mesa_cliente'] ?? null;
            if (!$mesa_numero) {
                echo json_encode(['success' => false, 'error' => 'No tienes una mesa asociada. Escanea el código QR de una mesa.']);
                exit;
            }

            $stmt = $this->db->prepare("SELECT id, numero FROM mesas WHERE numero = ? LIMIT 1");
            $stmt->execute([$mesa_numero]);
            $mesa = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$mesa) {
                echo json_encode(['success' => false, 'error' => 'La mesa no existe en el sistema.']);
                exit;
            }

            $mesa_id = (int)$mesa['id'];
            $items = $this->carritoMesa->obtener($mesa_id);

            if (empty($items)) {
                echo json_encode(['success' => false, 'error' => 'Tu carrito está vacío']);
                exit;
            }

            $comentario = trim($_POST['comentario'] ?? ($_GET['comentario'] ?? ''));
            $comentario = mb_substr($comentario, 0, 255, 'UTF-8');
            $para_llevar = !empty($_POST['para_llevar']) || !empty($_GET['para_llevar']) ? 1 : 0;

            /* Un pedido debe guardarse entero o no guardarse. Sin esta transacción
             * un error a mitad del bucle dejaba líneas sueltas y vaciaba el carrito. */
            $this->db->beginTransaction();
            foreach ($items as $item) {
                $guardado = $this->pedido->agregar(
                    $mesa_id,
                    (int)$item['producto_id'],
                    (string)$item['nombre'],
                    (float)$item['precio'],
                    (int)$item['cantidad'],
                    'cliente',
                    $comentario,
                    $para_llevar
                );
                if (!$guardado) {
                    throw new RuntimeException('No se pudo guardar una línea del pedido');
                }
            }

            $total = $this->pedido->totalPorMesa($mesa_id);
            if (!$this->mesaModel->cambiarEstado($mesa_id, 'ocupada') ||
                !$this->mesaModel->actualizarTotal($mesa_id, $total) ||
                !$this->carritoMesa->vaciar($mesa_id)) {
                throw new RuntimeException('No se pudo finalizar el pedido');
            }
            $this->db->commit();
            unset($_SESSION['carrito']);

            echo json_encode(['success' => true, 'mesa' => $mesa_numero, 'total' => number_format($total, 2, '.', '')]);
        } catch (Throwable $e) {
            if ($this->db instanceof PDO && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("confirmarPedido: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'No se pudo guardar el pedido, inténtalo de nuevo.']);
        }
        exit;
    }
}
