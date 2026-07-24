<?php
require_once 'config/database.php';
require_once 'models/producto.php';

class ProductoController {
    private $producto;
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->producto = new Producto($this->db);
    }

    public function getProducto() {
        return $this->producto;
    }

    public function listar() {
        $stmt = $this->producto->leerTodos();
        require_once 'views/listar.php';
    }

    public function ver($id) {
        $this->producto->id = $id;
        $this->producto->leerUno();
        require_once 'views/ver.php';
    }

    public function nuevo() {
        if ($_POST) {
            if (!validarTokenCsrf($_POST['_token'] ?? '')) {
                redirigirConError('index.php?action=nuevo', 'Token de seguridad inválido');
            }
            $this->producto->nombre = $_POST['nombre'];
            $this->producto->descripcion = $_POST['descripcion'];
            $this->producto->precio = $_POST['precio'];
            $this->producto->imagen = $_POST['imagen'];
            $this->producto->categoria = $_POST['categoria']; 
            
            if($this->producto->crear()) {
                logActividad('CREAR', "Producto: {$_POST['nombre']}");
                header("Location: index.php?action=listar");
                exit; 
            }
            redirigirConError('index.php?action=nuevo', 'Error al guardar el producto');
        }
        require_once 'views/nuevo.php';
    }

    public function editar($id) {
        $this->producto->id = $id;
        
        if ($_POST) {
            if (!validarTokenCsrf($_POST['_token'] ?? '')) {
                redirigirConError("index.php?action=editar&id=$id", 'Token de seguridad inválido');
            }
            $this->producto->nombre = $_POST['nombre'];
            $this->producto->descripcion = $_POST['descripcion'];
            $this->producto->precio = $_POST['precio'];
            $this->producto->imagen = $_POST['imagen'];
            $this->producto->categoria = $_POST['categoria']; 
            
            if($this->producto->actualizar()) {
                logActividad('EDITAR', "ID: $id - Producto: {$_POST['nombre']}");
                header("Location: index.php?action=listar");
                exit; 
            }
            redirigirConError("index.php?action=editar&id=$id", 'Error al actualizar el producto');
        } else {
            $this->producto->leerUno(); 
        }
        require_once 'views/editar.php';
    }

    public function borrar($id) {
        $this->producto->id = $id;
        
        if ($_POST) {
            if (!validarTokenCsrf($_POST['_token'] ?? '')) {
                redirigirConError("index.php?action=borrar&id=$id", 'Token de seguridad inválido');
            }
            if($this->producto->eliminar()) {
                logActividad('BORRAR', "ID: $id - Producto: {$this->producto->nombre}");
                header("Location: index.php?action=listar");
                exit; 
            }
            redirigirConError("index.php?action=borrar&id=$id", 'Error al eliminar el producto');
        } else {
            $this->producto->leerUno(); 
        }
        require_once 'views/borrar.php';
    }
}
