<?php
// Iniciar sesión (Obligatorio para que el carrito funcione)
session_start();

// Mostrar errores (lo dejamos por si falla algo)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Cargar controladores
require_once 'tienda-hosteleria/controllers/productoController.php';
require_once 'tienda-hosteleria/controllers/carritoController.php';

// Instanciar controladores
 $controller = new ProductoController();
 $carritoController = new CarritoController();

// Obtener la acción y el ID de la URL
 $action = isset($_GET['action']) ? $_GET['action'] : 'index';
 $id = isset($_GET['id']) ? $_GET['id'] : null;

// Enrutamiento
switch ($action) {
    case 'index':
        $controller->index();
        break;
    case 'add_carrito':
        $carritoController->add($id); // Llama al nuevo controlador
        break;
    default:
        $controller->index();
        break;
}
?>
