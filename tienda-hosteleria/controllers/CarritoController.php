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
    public function add($id) {
        if ($id) {
            $this->producto->id = $id;
            $this->producto->leerUno(); // Busca el producto en la BD

            // Si el carrito no existe en la sesión, lo creamos
            if(!isset($_SESSION['carrito'])) {
                $_SESSION['carrito'] = array();
            }

            // Si el producto ya está en el carrito, sumamos 1 a la cantidad
            if(isset($_SESSION['carrito'][$id])) {
                $_SESSION['carrito'][$id]['cantidad']++;
            } else {
                // Si no está, lo añadimos por primera vez
                $item = array(
                    'id' => $id,
                    'nombre' => $this->producto->nombre,
                    'precio' => $this->producto->precio,
                    'cantidad' => 1
                );
                $_SESSION['carrito'][$id] = $item;
            }
        }
        // Redirigir de vuelta a la tienda
        header("Location: index.php?action=index");
        exit;
    }
}
?>