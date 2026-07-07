<?php
// Mostrar todos los errores de PHP (Solo para desarrollo)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Cargar el controlador
require_once 'tienda-hosteleria/controllers/productoController.php';

// Instanciar el controlador
 $controller = new ProductoController();

// Manejar la petición
 $action = isset($_GET['action']) ? $_GET['action'] : 'index';

switch ($action) {
    case 'index':
        $controller->index();
        break;
    default:
        $controller->index();
        break;
}
?>