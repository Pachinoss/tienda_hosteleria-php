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

function procesarImagenSubida($archivo, $nombre_base = 'producto') {
    if ($archivo['error'] !== UPLOAD_ERR_OK) return false;

    $directorio = __DIR__ . '/../views/public/img/productos/';
    if (!is_dir($directorio)) mkdir($directorio, 0755, true);

    $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $extensiones_permitidas)) return false;

    if ($archivo['size'] > 5 * 1024 * 1024) return false;

    $info = getimagesize($archivo['tmp_name']);
    if ($info === false) return false;

    list($ancho, $alto) = $info;
    $nuevo_ancho = min(400, $ancho);
    $nuevo_alto = intval($alto * ($nuevo_ancho / $ancho));

    $src = imagecreatefromstring(file_get_contents($archivo['tmp_name']));
    if ($src === false) return false;

    $dst = imagecreatetruecolor($nuevo_ancho, $nuevo_alto);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nuevo_ancho, $nuevo_alto, $ancho, $alto);

    if (function_exists('imagewebp')) {
        $ext = 'webp';
        $nombre_unico = $nombre_base . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $ruta_destino = $directorio . $nombre_unico;
        imagewebp($dst, $ruta_destino, 80);
    } else {
        $ext = 'jpg';
        $nombre_unico = $nombre_base . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $ruta_destino = $directorio . $nombre_unico;
        imagejpeg($dst, $ruta_destino, 85);
    }

    imagedestroy($src);
    imagedestroy($dst);

    return 'views/public/img/productos/' . $nombre_unico;
}

function obtenerUrlImagen($imagen) {
    if (empty($imagen)) {
        return 'views/public/img/sin_imagen.svg';
    }
    if (str_starts_with($imagen, 'http://') || str_starts_with($imagen, 'https://')) {
        return $imagen;
    }
    return $imagen;
}

function formatoPrecio($n) {
    return number_format((float)$n, 2, ',', '.') . ' €';
}
