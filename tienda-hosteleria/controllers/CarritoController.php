<?php
require_once 'tienda-hosteleria/config/database.php';
require_once 'tienda-hosteleria/models/Producto.php';

class CarritoController {
    private $producto;
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->producto = new Producto($this->db);
    }

    // Añadir producto al carrito
    // 3. Añadir producto al carrito
    public function add($id) {
        if ($id) {
            $this->producto->id = $id;
            $this->producto->leerUno();

            if(!isset($_SESSION['carrito'])) { $_SESSION['carrito'] = array(); }

            if(isset($_SESSION['carrito'][$id])) {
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
        }

        // --- NUEVA LÓGICA AJAX ---
        // Si la petición viene por AJAX, devolvemos el total y paramos el código
        if (isset($_GET['ajax'])) {
            $cantidad_total = 0;
            if(isset($_SESSION['carrito'])) {
                foreach($_SESSION['carrito'] as $item) {
                    $cantidad_total += $item['cantidad'];
                }
            }
            // Devolvemos un JSON con la cantidad nueva
            echo json_encode(['count' => $cantidad_total]);
            exit; // MUY IMPORTANTE: Que no haga el redirect de abajo
        }

        // Si por alguna razón no es AJAX (ej: JavaScript desactivado), hace lo de antes
        header("Location: index.php?action=listar");
        exit;
    }

    public function verCarrito() {
        require_once 'tienda-hosteleria/views/cliente/carrito.php';
    }

    public function eliminarDeCarrito($id) {
        if(isset($_SESSION['carrito'][$id])) { unset($_SESSION['carrito'][$id]); }
        header("Location: index.php?action=verCarrito");
        exit;
    }

    public function vaciarCarrito() {
        unset($_SESSION['carrito']);
        header("Location: index.php?action=verCarrito");
        exit;
    }
}
?>