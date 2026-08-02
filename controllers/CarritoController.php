<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/producto.php';

class CarritoController {
    private $producto;
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->producto = new Producto($this->db);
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

    public function add($id) {
        if ($id) {
            $this->producto->id = $id;
            $this->producto->leerUno();

            if (isset($_GET['mesa'])) {
                $_SESSION['mesa_cliente'] = intval($_GET['mesa']);
            }

            if(!isset($_SESSION['carrito'])) { $_SESSION['carrito'] = array(); }

            if(isset($_SESSION['carrito'][$id])) {
                if ($_SESSION['carrito'][$id]['cantidad'] >= 99) {
                    if (isset($_GET['ajax'])) {
                        echo json_encode(['count' => $this->contarItems(), 'error' => 'Máximo 99 unidades por producto']);
                        exit;
                    }
                    $sufijo = $_SESSION['mesa_cliente'] ? '&mesa=' . $_SESSION['mesa_cliente'] : '';
                    header("Location: index.php?action=listar" . $sufijo);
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

        if (isset($_GET['ajax'])) {
            echo json_encode(['count' => $this->contarItems()]);
            exit;
        }

        $sufijo = $_SESSION['mesa_cliente'] ? '&mesa=' . $_SESSION['mesa_cliente'] : '';
        header("Location: index.php?action=listar" . $sufijo);
        exit;
    }

    public function eliminarDeCarrito($id) {
        if(isset($_SESSION['carrito'][$id])) { unset($_SESSION['carrito'][$id]); }
        $this->guardarCookie();
        $sufijo = $_SESSION['mesa_cliente'] ? '&mesa=' . $_SESSION['mesa_cliente'] : '';
        header("Location: index.php?action=verCarrito" . $sufijo);
        exit;
    }

    public function vaciarCarrito() {
        unset($_SESSION['carrito']);
        $this->guardarCookie();
        $sufijo = $_SESSION['mesa_cliente'] ? '&mesa=' . $_SESSION['mesa_cliente'] : '';
        header("Location: index.php?action=verCarrito" . $sufijo);
        exit;
    }

    public function verCarrito() {
        require_once __DIR__ . '/../views/cliente/carrito.php';
    }

    private function contarItems() {
        $total = 0;
        if (isset($_SESSION['carrito'])) {
            foreach ($_SESSION['carrito'] as $item) {
                $total += $item['cantidad'];
            }
        }
        return $total;
    }
}
