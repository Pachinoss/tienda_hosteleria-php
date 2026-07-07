<?php
// Incluir archivos necesarios
require_once '../config/database.php';
require_once '../models/Producto.php';

class ProductoController {
    private $producto;
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->producto = new Producto($this->db);
    }

    // Mostrar todos los productos (Read)
    public function index() {
        $stmt = $this->producto->leerTodos();
        $num = $stmt->rowCount();

        // Pasar los datos a la vista
        require_once '../views/index.php';
    }

    // Aquí puedes agregar los métodos para Crear, Actualizar y Eliminar (Create, Update, Delete)
    public function crearProducto($nombre, $descripcion, $precio, $imagen) {
        $this->producto->nombre = $nombre;
        $this->producto->descripcion = $descripcion;
        $this->producto->precio = $precio;
        $this->producto->imagen = $imagen;

        if($this->producto->crear()) {
            echo "<script>alert('Producto creado correctamente');</script>";
        } else {
            echo "<script>alert('Error al crear el producto');</script>";
        }
    }
}
?>