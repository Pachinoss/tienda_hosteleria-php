<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Credenciales fijas del dueño
define('USER_ADMIN', 'dueño');
define('PASS_ADMIN', '1234');

// Procesar Login
if (isset($_POST['btn_login'])) {
    if ($_POST['usuario'] === USER_ADMIN && $_POST['password'] === PASS_ADMIN) {
        $_SESSION['logueado'] = true;
    } else {
        $error_login = "Usuario o contraseña incorrectos";
    }
}

// Procesar Logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Cargar controladores
require_once 'tienda-hosteleria/controllers/productoController.php';
require_once 'tienda-hosteleria/controllers/carritoController.php';

 $controller = new ProductoController();
 $carritoController = new CarritoController();

// CAMBIO AQUÍ: Por defecto carga 'inicio'
 $action = isset($_GET['action']) ? $_GET['action'] : 'inicio'; 
 $id = isset($_GET['id']) ? $_GET['id'] : null;

switch ($action) {
    // --- NUEVA PÁGINA PRINCIPAL ---
    case 'inicio':
        require_once 'tienda-hosteleria/views/inicio.php';
        break;

    // --- VISTAS PÚBLICAS (CUALQUIERA PUEDE VER) ---
    case 'listar':
        $controller->listar();
        break;
    case 'ver':
        $controller->ver($id);
        break;

    // --- CARRITO (SOLO USUARIOS) ---
    case 'add':
        $carritoController->add($id);
        break;
    case 'verCarrito':
        $carritoController->verCarrito();
        break;
    case 'eliminarDeCarrito':
        $carritoController->eliminarDeCarrito($id);
        break;
    case 'vaciarCarrito':
        $carritoController->vaciarCarrito();
        break;

    // --- VISTAS DEL DUEÑO (REQUIEREN LOGIN) ---
    case 'nuevo':
        if (!isset($_SESSION['logueado'])) { header("Location: index.php"); exit; }
        $controller->nuevo();
        break;
    case 'editar':
        if (!isset($_SESSION['logueado'])) { header("Location: index.php"); exit; }
        $controller->editar($id);
        break;
    case 'borrar':
        if (!isset($_SESSION['logueado'])) { header("Location: index.php"); exit; }
        $controller->borrar($id);
        break;
    case 'modo_caja':
        if (!isset($_SESSION['logueado'])) { header("Location: index.php"); exit; }
        require_once 'tienda-hosteleria/views/modo_caja.php';
        break;
    // --- LOGIN ---
    case 'login':
        require_once 'tienda-hosteleria/views/login.php';
        break;

    default:
        require_once 'tienda-hosteleria/views/inicio.php';
        break;
}
?>