<?php
// Cargar el controlador
require_once __DIR__ . '/controllers/productoController.php';

// Instanciar el controlador
 $controller = new ProductoController();

// Manejar la petición (Enrutamiento básico)
// Si no hay acción definida, mostrar la página principal
 $action = isset($_GET['action']) ? $_GET['action'] : 'index';

switch ($action) {
    case 'index':
        $controller->index();
        break;
    case 'crear': // Ejemplo de ruta CRUD: index.php?action=crear
        // Lógica para mostrar formulario de crear si lo necesitas
        break;
    default:
        $controller->index();
        break;
}
?>