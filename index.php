<?php
require_once __DIR__ . '/config/load_env.php';

$app_env = getenv('APP_ENV') ?: 'production';

if ($app_env === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(E_ERROR | E_PARSE);
}
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
$duracion_sesion = 16 * 3600;
ini_set('session.cookie_lifetime', $duracion_sesion);
ini_set('session.gc_maxlifetime', $duracion_sesion);
$es_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? '') == 443);
if ($es_https) {
    ini_set('session.cookie_secure', 1);
    if ($app_env === 'production') {
        session_regenerate_id(true);
    }
} elseif ($app_env === 'production') {
    session_regenerate_id(true);
}
session_start();
require_once 'config/helpers.php';

// Procesar Login
if (isset($_POST['btn_login'])) {
    if (!validarTokenCsrf($_POST['_token'] ?? '')) {
        $error_login = "Token de seguridad inválido";
    } else {
        $admin_user = getenv('ADMIN_USER') ?: 'dueño';
        $admin_pass = getenv('ADMIN_PASS') ?: '1234';

        if ($_POST['usuario'] === $admin_user && hash_equals($admin_pass, $_POST['password'])) {
            $_SESSION['logueado'] = true;
            $_SESSION['login_time'] = time();
        } else {
            $error_login = "Usuario o contraseña incorrectos";
        }
    }
}

// Comprobar expiración de sesión (16 horas desde el login)
if (isset($_SESSION['logueado']) && $_SESSION['logueado'] === true) {
    $login_time = $_SESSION['login_time'] ?? time();
    if (time() - $login_time > $duracion_sesion) {
        session_unset();
        session_destroy();
        header("Location: index.php?action=login");
        exit;
    }
}

// Procesar Logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Cargar controladores (Rutas relativas limpiadas para el hosting)
require_once 'controllers/productoController.php';
require_once 'controllers/CarritoController.php';
require_once 'controllers/PosController.php';

 $controller = new ProductoController();
 $carritoController = new CarritoController();
 $posController = new PosController();

if (isset($_GET['mesa'])) {
    $_SESSION['mesa_cliente'] = intval($_GET['mesa']);
}

 $action = isset($_GET['action']) ? $_GET['action'] : 'inicio'; 
 $id = isset($_GET['id']) ? $_GET['id'] : null;

// Rutas AJAX del POS (antes de la vista HTML para evitar conflictos de salida)
if ($action === 'modo_caja' && isset($_GET['pos_action'])) {
    if (!isset($_SESSION['logueado'])) { header("Location: index.php"); exit; }

    switch ($_GET['pos_action']) {
        case 'seleccionar_mesa': $posController->seleccionarMesa(); break;
        case 'liberar_mesa': $posController->liberarMesa(); break;
        case 'cobrar_mesa': $posController->cobrarMesa(); break;
        case 'add_a_mesa': $posController->addAMesa(); break;
        case 'quitar_de_mesa': $posController->quitarDeMesa(); break;
        case 'estado_pos': $posController->estadoPos(); break;
        case 'fin_de_dia': $posController->finDeDia(); break;
    }
}

switch ($action) {
    case 'inicio':
        require_once 'views/inicio.php';
        break;

    case 'listar':
        $controller->listar();
        break;
    case 'ver':
        $controller->ver($id);
        break;

    case 'add':
        $carritoController->add($id);
        break;
    case 'quitar':
        $carritoController->quitar($id);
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
    case 'confirmar_pedido':
        $carritoController->confirmarPedido();
        break;
    case 'obtener_carrito':
        $carritoController->obtenerCarrito();
        break;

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
        require_once 'views/modo_caja.php';
        break;

    case 'generar_qrs':
        if (!isset($_SESSION['logueado'])) { header("Location: index.php"); exit; }
        require_once 'views/generar_qrs.php';
        break;

    case 'login':
        require_once 'views/login.php';
        break;

    case 'soporte':
        $nombre = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $mensaje = $_POST['message'] ?? '';

        $web3forms_key = getenv('WEB3FORMS_KEY');
        if ($web3forms_key) {
            $ch = curl_init('https://api.web3forms.com/submit');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'access_key' => $web3forms_key,
                    'name' => $nombre,
                    'email' => $email,
                    'message' => $mensaje,
                ]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
            ]);
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            header('Content-Type: application/json');
            if ($http_code === 200) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al enviar el mensaje']);
            }
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Servicio no configurado']);
        }
        exit;

    default:
        require_once 'views/inicio.php';
        break;
}
