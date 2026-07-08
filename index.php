<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'tienda-hosteleria/controllers/productoController.php';

 $controller = new ProductoController();

 $action = isset($_GET['action']) ? $_GET['action'] : 'listar';
 $id = isset($_GET['id']) ? $_GET['id'] : null;

switch ($action) {
    case 'listar':
        $controller->listar();
        break;
    case 'ver':
        $controller->ver($id);
        break;
    case 'nuevo':
        $controller->nuevo();
        break;
    case 'editar':
        $controller->editar($id);
        break;
    case 'borrar':
        $controller->borrar($id);
        break;
    default:
        $controller->listar();
        break;
}
?>