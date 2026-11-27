<?php
/**
 * ============================================================================
 * Local QR — FRONT CONTROLLER (archivo de entrada único)
 * Autor del código: Germán Orozco Murcia (GermaX)
 * ============================================================================
 * Todas las peticiones de la web entran por este archivo (index.php).
 *
 * Flujo general:
 *   1. Carga la configuracion desde .env y define el entorno (dev/prod).
 *   2. Configura las directivas de sesion (httponly, cookies, duracion 16 h).
 *   3. Arranca la sesion (PHP session_start).
 *   4. Procesa el login del propietario (CSRF + regeneracion de id) y el logout.
 *   5. Comprueba la expiracion de sesion (16 h desde el login).
 *   6. Carga controladores y resuelve la ruta segun ?action:
 *      - Publico:     inicio, listar, ver, add, quitar, eliminarDeCarrito,
 *                     vaciarCarrito, confirmar_pedido, obtener_carrito, soporte.
 *      - Legal:       privacidad, cookies, devoluciones, terminos.
 *      - Propietario: login, logout, nuevo, editar, borrar, modo_caja,
 *                     generar_qrs (protegidas con $_SESSION['logueado']).
 * Las acciones AJAX se resuelven antes de generar cualquier HTML
 * para no corromper las respuestas JSON.
 * ============================================================================
 */
require_once __DIR__ . '/config/load_env.php';

$app_env = appEnv('APP_ENV') ?: 'production';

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
}
session_start();
require_once 'config/helpers.php';
require_once __DIR__ . '/modules/operaciones/App.php';


// Procesar Login
if (isset($_POST['btn_login'])) {
    if (!validarTokenCsrf($_POST['_token'] ?? '')) {
        $error_login = "Token de seguridad inválido";
    } else {
        $admin_user = appEnv('ADMIN_USER') ?: '';
        $admin_pass = appEnv('ADMIN_PASS') ?: '';
        $staff = null;
        if (OperacionesApp::enabled()) {
            try { $staff = OperacionesApp::domain()->login((string)($_POST['usuario'] ?? ''),(string)($_POST['password'] ?? '')); }
            catch (Throwable $e) { /* El propietario conserva su acceso configurado si la ampliación falla. */ }
        }
        $owner_ok = $admin_user !== '' && $admin_pass !== '' && ($_POST['usuario'] ?? '') === $admin_user
            && (password_get_info($admin_pass)['algoName'] !== 'unknown' ? password_verify((string)($_POST['password'] ?? ''),$admin_pass) : hash_equals($admin_pass,(string)($_POST['password'] ?? '')));

        if ($owner_ok || $staff) {
            session_regenerate_id(true);
            unset($_SESSION['qr_staff'],$_SESSION['qr_auth_version'],$_SESSION['qr_role_version']);
            if (!$owner_ok) { $_SESSION['qr_staff']=$staff['id']; $_SESSION['qr_auth_version']=$staff['auth_version']; $_SESSION['qr_role_version']=$staff['role_version'] ?? 0; }
            $_SESSION['logueado'] = true;
            $_SESSION['login_time'] = time();
            if (!$owner_ok) { header('Location: index.php?action=operaciones&view=admin'); exit; }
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

// La caducidad de sesión también se comprueba antes de las rutas ampliadas.
if (in_array($_GET['action'] ?? '', ['operaciones','ops_api'], true)) {
    OperacionesApp::run(($_GET['action'] ?? '')==='ops_api');
    exit;
}

// Cargar controladores (Rutas relativas limpiadas para el hosting)
require_once 'controllers/productoController.php';
require_once 'controllers/CarritoController.php';
require_once 'controllers/PosController.php';

if (isset($_GET['mesa'])) {
    $_SESSION['mesa_cliente'] = intval($_GET['mesa']);
}

 $action = isset($_GET['action']) ? $_GET['action'] : 'inicio'; 
 $id = isset($_GET['id']) ? $_GET['id'] : null;
// Los QR antiguos siguen entrando al panel; la carta tiene acceso explícito.
if ($action === 'listar' && isset($_GET['mesa']) && !isset($_GET['carta']) && ($_SESSION['logueado'] ?? false) !== true) {
    header('Location: index.php?action=mesa&mesa='.(int)$_GET['mesa']); exit;
}
if (in_array($action, ['mesa','mesa_api'], true)) {
    require_once __DIR__.'/controllers/MesaClienteController.php';
    $mesaController = new MesaClienteController();
    if ($action === 'mesa_api') $mesaController->api(); else $mesaController->panel();
    exit;
}
if ($action==='modo_caja' && in_array($_GET['pos_action'] ?? '',['obtener_mapa','guardar_mapa'],true)) {
    require_once __DIR__.'/controllers/MapaMesasController.php';
    (new MapaMesasController())->responder($_GET['pos_action']==='guardar_mapa'); exit;
}
if ($action==='modo_caja' && in_array($_GET['pos_action'] ?? '',['fin_de_dia','ultimo_cierre'],true)) {
    $cierre_escritura=$_GET['pos_action']==='fin_de_dia';
    $cierre_error=null;$cierre_status=200;
    if (($_SESSION['logueado'] ?? false)!==true) {$cierre_status=401;$cierre_error='Accede de nuevo a gestión.';}
    elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET')!==($cierre_escritura?'POST':'GET')) {$cierre_status=405;$cierre_error='Método no permitido.';header('Allow: '.($cierre_escritura?'POST':'GET'));}
    elseif ($cierre_escritura && !validarTokenCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {$cierre_status=403;$cierre_error='Actualiza la página para renovar el formulario.';}
    if ($cierre_error!==null) {http_response_code($cierre_status);header('Content-Type: application/json');echo json_encode(['success'=>false,'error'=>$cierre_error]);exit;}
}
if (OperacionesApp::enabled() && in_array($action,['add','quitar','eliminarDeCarrito','vaciarCarrito','confirmar_pedido','obtener_carrito'],true)) {
    http_response_code(409); header('Content-Type: application/json');
    echo json_encode(['success'=>false,'error'=>'Utiliza la carta actual y el QR temporal de tu mesa.']); exit;
}
if (OperacionesApp::enabled() && in_array($action,['listar','ver'],true) && !isset($_SESSION['logueado'])) {
    OperacionesApp::run(false); exit;
}
if (!empty($_SESSION['qr_staff']) && in_array($action,['nuevo','editar','borrar','modo_caja','anadir_mesa','eliminar_mesa','generar_qrs'],true)) {
    try { $es_admin_ampliado=OperacionesApp::domain()->actor($_SESSION)['role']==='gerente'; }
    catch (Throwable $e) { $es_admin_ampliado=false; }
    if (!$es_admin_ampliado) { header('Location: index.php?action=operaciones&view=admin'); exit; }
}

// Panel de solo lectura: autenticar antes de conectar y evitar modelos con DDL automático.
if ($action === 'modo_caja' && ($_GET['pos_action'] ?? '') === 'panel_servicio') {
    require_once __DIR__ . '/controllers/ServicioController.php';
    (new ServicioController())->estado();
    exit;
}

// Las páginas informativas no necesitan abrir la base de datos.
$acciones_privadas = ['nuevo', 'editar', 'borrar', 'modo_caja', 'anadir_mesa', 'eliminar_mesa', 'generar_qrs'];
if (in_array($action, $acciones_privadas, true) && !isset($_SESSION['logueado'])) {
    header('Location: index.php');
    exit;
}
$acciones_producto = ['listar', 'ver', 'nuevo', 'editar', 'borrar'];
$acciones_carrito = ['add', 'quitar', 'eliminarDeCarrito', 'vaciarCarrito', 'confirmar_pedido', 'obtener_carrito'];
$requiere_bd = in_array($action, array_merge($acciones_producto, $acciones_carrito, $acciones_privadas), true);
if ($requiere_bd && !(new Database())->getConnection()) {
    http_response_code(503);
    header('Retry-After: 30');
    if (in_array($action, $acciones_carrito, true) || isset($_GET['pos_action']) || in_array($action, ['anadir_mesa', 'eliminar_mesa'], true)) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'El servicio de pedidos no está disponible temporalmente. Inténtalo más tarde.']);
    } else {
        require __DIR__ . '/views/servicio_no_disponible.php';
    }
    exit;
}
if (in_array($action, $acciones_producto, true)) {
    $controller = new ProductoController();
}
if (in_array($action, $acciones_carrito, true)) {
    $carritoController = new CarritoController();
}
if ($action === 'modo_caja' && isset($_GET['pos_action'])) {
    if (OperacionesApp::enabled() && !in_array($_GET['pos_action'],['estado_pos','fin_de_dia','ultimo_cierre'],true)) {
        try {
            $ops=OperacionesApp::domain();
            $selected=(int)($_GET['pos_action']==='seleccionar_mesa'?($_GET['id'] ?? 0):($_SESSION['mesa_id'] ?? 0));
            foreach ($ops->store->all('service') as $service) if (!$service['closed'] && $service['table']===$selected) {
                http_response_code(409); header('Content-Type: application/json');
                echo json_encode(['success'=>false,'error'=>'Esta mesa está en Operaciones. Gestiónala desde el centro de operaciones para no mezclar cuentas.']); exit;
            }
        } catch (Throwable $e) {
            http_response_code(503); header('Content-Type: application/json');
            echo json_encode(['success'=>false,'error'=>'No se puede comprobar el estado de Operaciones. No se ha modificado la cuenta.']); exit;
        }
    }
    $posController = new PosController();
}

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
        case 'comanda_pdf': $posController->comandaPdf(); break;
        case 'fin_de_dia': $posController->finDeDia(); break;
        case 'ultimo_cierre': $posController->ultimoCierre(); break;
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

    case 'anadir_mesa':
        if (!isset($_SESSION['logueado'])) { header("Location: index.php"); exit; }
        header('Content-Type: application/json');
        try {
            $db = (new Database())->getConnection();
            if (!$db) {
                echo json_encode(['success' => false, 'error' => 'No se pudo conectar a la base de datos.']);
                exit;
            }
            $stmt = $db->query("SELECT COALESCE(MAX(numero), 0) + 1 FROM mesas");
            $numero = (int)$stmt->fetchColumn();
            $insert = $db->prepare("INSERT INTO mesas (numero, estado, pedido_total) VALUES (?, 'libre', 0.00)");
            if (!$insert->execute([$numero])) {
                echo json_encode(['success' => false, 'error' => 'No se pudo crear la mesa.']);
                exit;
            }
            echo json_encode(['success' => true, 'mesa' => ['id' => (int)$db->lastInsertId(), 'numero' => $numero]]);
        } catch (Throwable $e) {
            error_log("anadir_mesa: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Error interno al crear la mesa.']);
        }
        exit;

    case 'eliminar_mesa':
        if (!isset($_SESSION['logueado'])) { header("Location: index.php"); exit; }
        header('Content-Type: application/json');
        try {
            $db = (new Database())->getConnection();
            if (!$db) {
                echo json_encode(['success' => false, 'error' => 'No se pudo conectar a la base de datos.']);
                exit;
            }
            $id = filter_var(isset($_GET['id']) ? $_GET['id'] : null, FILTER_VALIDATE_INT);
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'Mesa no válida.']);
                exit;
            }
            $stmt = $db->prepare("SELECT estado FROM mesas WHERE id = ?");
            $stmt->execute([$id]);
            $mesa = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$mesa) {
                echo json_encode(['success' => false, 'error' => 'La mesa no existe.']);
                exit;
            }
            if ($mesa['estado'] !== 'libre') {
                echo json_encode(['success' => false, 'error' => 'No se puede eliminar una mesa ocupada.']);
                exit;
            }
            $stmt = $db->prepare("SELECT COUNT(*) FROM carrito_mesas WHERE mesa_id = ?");
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'error' => 'La mesa todavía tiene un pedido en curso.']);
                exit;
            }
            $stmt = $db->prepare("SELECT COUNT(*) FROM pedidos_mesas WHERE mesa_id = ? AND estado = 'pendiente'");
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'error' => 'La mesa todavía tiene un pedido en curso.']);
                exit;
            }
            $del = $db->prepare("DELETE FROM mesas WHERE id = ?");
            if (!$del->execute([$id])) {
                echo json_encode(['success' => false, 'error' => 'No se pudo eliminar la mesa.']);
                exit;
            }
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            error_log("eliminar_mesa: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Error interno al eliminar la mesa.']);
        }
        exit;

    case 'generar_qrs':
        if (!isset($_SESSION['logueado'])) { header("Location: index.php"); exit; }
        require_once 'views/generar_qrs.php';
        break;

    case 'login':
        require_once 'views/login.php';
        break;

    case 'privacidad':
        require_once 'views/legal/privacidad.php';
        break;
    case 'cookies':
        require_once 'views/legal/cookies.php';
        break;
    case 'devoluciones':
        require_once 'views/legal/devoluciones.php';
        break;
    case 'terminos':
        require_once 'views/legal/terminos.php';
        break;

    case 'soporte':
        // Validación y saneamiento de la entrada del formulario de soporte
        $nombre = filter_var(trim($_POST['name'] ?? ''), FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $mensaje = filter_var(trim($_POST['message'] ?? ''), FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if (!$email) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'El correo electrónico no es válido.']);
            exit;
        }
        if ($nombre === '' || $mensaje === '') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Rellena todos los campos del formulario.']);
            exit;
        }
        $nombre = mb_substr($nombre, 0, 100, 'UTF-8');
        $mensaje = mb_substr($mensaje, 0, 1000, 'UTF-8');

        $web3forms_key = appEnv('WEB3FORMS_KEY');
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
