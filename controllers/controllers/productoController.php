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
            $this->producto->nombre = $_POST['nombre'];
            $this->producto->descripcion = $_POST['descripcion'];
            $this->producto->precio = $_POST['precio'];
            $this->producto->imagen = $_POST['imagen'];
            $this->producto->categoria = $_POST['categoria']; 
            
            if($this->producto->crear()) {
                header("Location: index.php?action=listar");
                exit; 
            }
        }
        require_once 'views/nuevo.php';
    }

    public function editar($id) {
        $this->producto->id = $id;
        
        if ($_POST) {
            $this->producto->nombre = $_POST['nombre'];
            $this->producto->descripcion = $_POST['descripcion'];
            $this->producto->precio = $_POST['precio'];
            $this->producto->imagen = $_POST['imagen'];
            $this->producto->categoria = $_POST['categoria']; 
            
            if($this->producto->actualizar()) {
                header("Location: index.php?action=listar");
                exit; 
            }
        } else {
            $this->producto->leerUno(); 
        }
        require_once 'views/editar.php';
    }

    public function borrar($id) {
        $this->producto->id = $id;
        
        if ($_POST) {
            if($this->producto->eliminar()) {
                header("Location: index.php?action=listar");
                exit; 
            }
        } else {
            $this->producto->leerUno(); 
        }
        require_once 'views/borrar.php';
    }
}
