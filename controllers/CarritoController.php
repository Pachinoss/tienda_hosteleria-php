<?php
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

    private function respuestaCarrito() {
        $mesa_id = $this->mesaIdActual();
        if ($mesa_id) {
            $items = $this->carritoMesa->obtener($mesa_id);
        } else {
            $items = $_SESSION['carrito'] ?? [];
        }

        $count = 0;
        $total = 0;
        $cantidades = [];
        foreach ($items as $item) {
            $cantidad = (int)($item['cantidad'] ?? 1);
            $count += $cantidad;
            $total += (float)$item['precio'] * $cantidad;
            $pid = $item['producto_id'] ?? $item['id'];
            $cantidades[(string)$pid] = $cantidad;
        }

        header('Content-Type: application/json');
        echo json_encode(['count' => $count, 'total' => number_format($total, 2), 'cantidades' => $cantidades]);
    }

    public function eliminarDeCarrito($id) {
        $mesa_id = $this->mesaIdActual();
        if ($mesa_id) {
            $this->carritoMesa->eliminar($mesa_id, $id);
        } else {
            if (isset($_SESSION['carrito'][$id])) { unset($_SESSION['carrito'][$id]); }
            $this->guardarCookie();
        }
        header("Location: index.php?action=verCarrito" . $this->sufijoMesa());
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
        header("Location: index.php?action=verCarrito" . $this->sufijoMesa());
        exit;
    }

    public function verCarrito() {
        $mesa_id = $this->mesaIdActual();
        $carrito_items = $mesa_id ? $this->carritoMesa->obtener($mesa_id) : ($_SESSION['carrito'] ?? []);
        $es_mesa_compartida = (bool)$mesa_id;
        $total_general = $mesa_id ? $this->carritoMesa->total($mesa_id) : 0;
        require_once __DIR__ . '/../views/cliente/carrito.php';
    }

    public function obtenerCarrito() {
        header('Content-Type: application/json');
        $mesa_id = $this->mesaIdActual();

        if ($mesa_id) {
            $items = $this->carritoMesa->obtener($mesa_id);
        } else {
            $items = $_SESSION['carrito'] ?? [];
            foreach ($items as &$it) {
                $it['cantidad'] = $it['cantidad'] ?? 1;
            }
        }

        $count = 0;
        $total = 0;
        $lista = [];
        $cantidades = [];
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

        echo json_encode(['count' => $count, 'total' => number_format($total, 2), 'items' => $lista, 'cantidades' => $cantidades]);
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

            foreach ($items as $item) {
                $this->pedido->agregar(
                    $mesa_id,
                    (int)$item['producto_id'],
                    (string)$item['nombre'],
                    (float)$item['precio'],
                    (int)$item['cantidad'],
                    'cliente',
                    $comentario,
                    $para_llevar
                );
            }

            $this->carritoMesa->vaciar($mesa_id);
            unset($_SESSION['carrito']);

            $total = $this->pedido->totalPorMesa($mesa_id);
            $this->mesaModel->cambiarEstado($mesa_id, 'ocupada');
            $this->mesaModel->actualizarTotal($mesa_id, $total);

            echo json_encode(['success' => true, 'mesa' => $mesa_numero, 'total' => number_format($total, 2)]);
        } catch (Throwable $e) {
            error_log("confirmarPedido: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'No se pudo guardar el pedido: ' . $e->getMessage()]);
        }
        exit;
    }
}
