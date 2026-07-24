<?php
function generarTokenCsrf() {
    if (empty($_SESSION['_token'])) {
        $_SESSION['_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_token'];
}

function validarTokenCsrf($token) {
    return !empty($_SESSION['_token']) && hash_equals($_SESSION['_token'], $token);
}

function logActividad($accion, $detalle = '') {
    $log_file = __DIR__ . '/../logs/actividad.log';
    $dir = dirname($log_file);
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $usuario = $_SESSION['logueado'] ?? false ? 'dueño' : 'anonimo';
    $linea = date('Y-m-d H:i:s') . " | $usuario | $accion | $detalle" . PHP_EOL;
    file_put_contents($log_file, $linea, FILE_APPEND | LOCK_EX);
}

function redirigirConError($url, $mensaje) {
    $_SESSION['_error'] = $mensaje;
    header("Location: $url");
    exit;
}

function obtenerError() {
    $msg = $_SESSION['_error'] ?? null;
    unset($_SESSION['_error']);
    return $msg;
}
