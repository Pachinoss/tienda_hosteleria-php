<?php
/**
 * ============================================================================
 * HELPERS — Funciones auxiliares compartidas por toda la app
 * ============================================================================
 * - Token CSRF: generacion/validacion para formularios de administracion.
 * - Log de actividad: registra las acciones del propietario en logs/actividad.log.
 * - Redirecciones con mensaje flash (una sola lectura via obtenerError()).
 * - Conversion de imagenes subidas o remotas a WebP (maximo 5 MB de entrada).
 * - Formateo de precio en espanol: "3,80 €" (formatoPrecio).
 * - Render del ticket del modo caja (renderTicketHtml): linea compartida por
 *   PosController y por el render inicial de views/modo_caja.php.
 * ============================================================================
 */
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

function obtenerUrlImagen($imagen) {
    return ($imagen === '' || $imagen === null) ? 'views/public/img/sin_imagen.svg' : $imagen;
}

function validarUrlImagen($url) {
    return is_string($url) && filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true);
}

function procesarImagenSubida($archivo) {
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_string($archivo['tmp_name'] ?? null)
        || !is_uploaded_file($archivo['tmp_name'])) {
        return false;
    }

    $tamano = filesize($archivo['tmp_name']);
    if ($tamano === false || $tamano === 0 || $tamano > 5 * 1024 * 1024) {
        return false;
    }

    $contenido = file_get_contents($archivo['tmp_name']);
    $ruta = $contenido === false ? false : convertirImagenAWebp($contenido);
    if ($ruta !== false) {
        // El original solo existe en el temporal de PHP; nunca se publica.
        @unlink($archivo['tmp_name']);
    }
    return $ruta;
}

function convertirImagenAWebp($contenido) {
    if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')
        || strlen($contenido) === 0 || strlen($contenido) > 5 * 1024 * 1024) {
        return false;
    }
    $info = @getimagesizefromstring($contenido);
    // Limitar memoria antes de decodificar una imagen comprimida muy grande.
    if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 16000000) {
        return false;
    }
    $imagen = @imagecreatefromstring($contenido);
    if ($imagen === false) {
        return false;
    }

    $destino = null;
    $guardada = false;
    try {
        // PNG/GIF con paleta deben pasar a color real conservando transparencia.
        imagepalettetotruecolor($imagen);
        imagealphablending($imagen, false);
        imagesavealpha($imagen, true);
        $directorio = __DIR__ . '/../views/public/img/productos';
        if (!is_dir($directorio) && !@mkdir($directorio, 0755, true) && !is_dir($directorio)) {
            return false;
        }
        $ruta = 'views/public/img/productos/' . bin2hex(random_bytes(16)) . '.webp';
        $destino = __DIR__ . '/../' . $ruta;
        $guardada = @imagewebp($imagen, $destino, 82)
            && is_file($destino) && filesize($destino) > 0
            && (@getimagesize($destino)['mime'] ?? '') === 'image/webp';
        return $guardada ? $ruta : false;
    } catch (Throwable $error) {
        return false;
    } finally {
        imagedestroy($imagen);
        if (!$guardada && $destino !== null && is_file($destino)) @unlink($destino);
    }
}

function procesarImagenDesdeUrl($url) {
    if (!validarUrlImagen($url) || !function_exists('curl_init')) return false;
    $partes = parse_url($url);
    if (isset($partes['user']) || isset($partes['pass'])) return false;
    $host = $partes['host'];
    $puerto = $partes['port'] ?? (strtolower($partes['scheme']) === 'https' ? 443 : 80);
    if (!in_array($puerto, [80, 443], true)) return false;
    // Descargar solo de servidores publicos; fijar la IP evita cambios DNS.
    $direcciones = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : @gethostbynamel($host);
    if (!$direcciones) return false;
    foreach ($direcciones as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
    }
    $contenido = '';
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_PROXY => '',
        CURLOPT_RESOLVE => [$host . ':' . $puerto . ':' . $direcciones[0]],
        CURLOPT_WRITEFUNCTION => static function ($curl, $datos) use (&$contenido) {
            if (strlen($contenido) + strlen($datos) > 5 * 1024 * 1024) return 0;
            $contenido .= $datos;
            return strlen($datos);
        },
    ]);
    try {
        $correcta = curl_exec($curl);
        $estado = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        return $correcta !== false && $estado === 200 ? convertirImagenAWebp($contenido) : false;
    } finally {
        curl_close($curl);
    }
}

function formatoPrecio($n) {
    return number_format((float)$n, 2, ',', '.') . ' €';
}

function renderTicketHtml($items) {
    $html = '';
    foreach ($items as $item) {
        $html .= '<tr>' .
            '<td class="small ps-2">' . htmlspecialchars($item['nombre']) . '</td>' .
            '<td class="text-center">x' . $item['cantidad'] . '</td>' .
            '<td class="text-end pe-2">' . formatoPrecio($item['precio'] * $item['cantidad']) . '</td>' .
            '<td class="text-center"><button class="btn btn-sm btn-outline-danger quitar-item" data-id="' . htmlspecialchars($item['producto_id']) . '"><i class="fas fa-times"></i></button></td>' .
            '</tr>';
    }

    $comentario = '';
    $para_llevar = false;
    foreach ($items as $item) {
        $c = trim($item['comentario'] ?? '');
        if ($c !== '' && $comentario === '') $comentario = $c;
        if (!empty($item['para_llevar'])) $para_llevar = true;
    }
    if ($para_llevar || $comentario !== '') {
        $html .= '<tr><td colspan="4" class="small py-2" style="border-top:1px solid #34495e;">';
        if ($para_llevar) {
            $html .= '<span class="badge bg-warning text-dark mb-1"><i class="fas fa-shopping-bag me-1"></i> PARA LLEVAR</span>';
        }
        if ($comentario !== '') {
            $html .= '<div class="text-warning small mt-1"><i class="fas fa-comment-dots me-1"></i>' . htmlspecialchars($comentario) . '</div>';
        }
        $html .= '</td></tr>';
    }
    return $html;
}
