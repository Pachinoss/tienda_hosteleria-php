<?php
// Prueba HTTP aislada: recibe subidas reales y comprueba conversion y limpieza.
if (PHP_SAPI === 'cli-server') {
    require_once __DIR__ . '/../config/helpers.php';
    header('Content-Type: application/json');
    $temporalSubida = $_FILES['imagen']['tmp_name'] ?? '';
    $ruta = procesarImagenSubida($_FILES['imagen'] ?? []);
    $resultado = ['ruta' => $ruta, 'original_eliminado' => !is_file($temporalSubida)];
    if ($ruta !== false) {
        $archivo = __DIR__ . '/../' . $ruta;
        $resultado['mime'] = getimagesize($archivo)['mime'];
        $resultado['hash'] = hash_file('sha256', $archivo);
        $webp = imagecreatefromwebp($archivo);
        $resultado['alpha'] = imagecolorsforindex($webp, imagecolorat($webp, 0, 0))['alpha'];
        imagedestroy($webp);
        unlink($archivo);
    }
    echo json_encode($resultado);
    return;
}
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/helpers.php';
if (!function_exists('imagewebp')) throw new RuntimeException('Activa GD con soporte WebP antes de ejecutar la prueba.');

function comprobarImagen($condicion, $mensaje) {
    if (!$condicion) throw new RuntimeException($mensaje);
}

$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
comprobarImagen($socket !== false, 'No se pudo reservar puerto de prueba');
$direccion = stream_socket_get_name($socket, false);
fclose($socket);
$temporal = tempnam(sys_get_temp_dir(), 'imagen_test_');
$registro = tempnam(sys_get_temp_dir(), 'imagen_log_');
$proceso = proc_open([PHP_BINARY, '-d', 'upload_tmp_dir=' . sys_get_temp_dir(),
    '-d', 'upload_max_filesize=6M', '-d', 'post_max_size=8M', '-S', $direccion, __FILE__],
    [0 => ['pipe', 'r'], 1 => ['file', $registro, 'a'], 2 => ['file', $registro, 'a']], $pipes);
try {
    comprobarImagen(is_resource($proceso), 'No se pudo iniciar servidor de prueba');
    for ($intento = 0; $intento < 50; $intento++) {
        $conexion = @stream_socket_client('tcp://' . $direccion, $errno, $error, 0.1);
        if ($conexion) { fclose($conexion); break; }
        usleep(100000);
    }
    $subir = function ($contenido, $nombre, $mime) use ($temporal, $direccion) {
        file_put_contents($temporal, $contenido);
        $curl = curl_init('http://' . $direccion);
        curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10, CURLOPT_POSTFIELDS => ['imagen' => new CURLFile($temporal, $mime, $nombre)]]);
        $respuesta = curl_exec($curl);
        curl_close($curl);
        $datos = json_decode($respuesta ?: '', true);
        comprobarImagen(is_array($datos) && array_key_exists('ruta', $datos), 'Respuesta HTTP incorrecta: ' . $respuesta);
        return $datos;
    };
    $antes = glob(__DIR__ . '/../views/public/img/productos/*');
    $imagen = imagecreatetruecolor(2, 2);
    imagealphablending($imagen, false);
    imagesavealpha($imagen, true);
    imagefill($imagen, 0, 0, imagecolorallocatealpha($imagen, 0, 0, 0, 127));
    imagesetpixel($imagen, 1, 1, imagecolorallocate($imagen, 255, 0, 0));
    foreach (['jpeg', 'png', 'gif', 'bmp', 'avif', 'webp'] as $formato) {
        $escribir = 'image' . $formato;
        ob_start();
        $escribir($imagen);
        $contenido = ob_get_clean();
        // Ni la extension ni el MIME declarados por el navegador deciden el formato.
        $correcta = $subir($contenido, 'foto.php', 'application/octet-stream');
        comprobarImagen(is_string($correcta['ruta']) && str_ends_with($correcta['ruta'], '.webp'), 'No convirtió ' . $formato);
        comprobarImagen($correcta['mime'] === 'image/webp', 'La salida no es WebP real: ' . $formato);
        comprobarImagen($correcta['original_eliminado'], 'Se conservó el original: ' . $formato);
        if ($formato === 'png' || $formato === 'webp') comprobarImagen($correcta['alpha'] === 127, 'Se perdió transparencia: ' . $formato);
    }
    imagedestroy($imagen);
    $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    comprobarImagen($subir('<?php echo 1;', 'falsa.jpg', 'image/jpeg')['ruta'] === false, 'Aceptó un archivo que no es imagen');
    comprobarImagen($subir($gif . str_repeat('x', 5 * 1024 * 1024), 'grande.gif', 'image/gif')['ruta'] === false, 'Aceptó una imagen demasiado grande');
    comprobarImagen(procesarImagenSubida(['error' => UPLOAD_ERR_PARTIAL]) === false, 'Aceptó una subida incompleta');
    $grande = 'GIF89a' . pack('vv', 65535, 65535) . substr($gif, 10);
    comprobarImagen($subir($grande, 'enorme.gif', 'image/gif')['ruta'] === false, 'Aceptó dimensiones excesivas');
    foreach (['http://127.0.0.1/foto.jpg', 'http://192.168.1.1/foto.jpg', 'http://localhost/foto.jpg', 'file:///foto.jpg'] as $url) {
        comprobarImagen(procesarImagenDesdeUrl($url) === false, 'Descargó una URL no permitida: ' . $url);
    }
    comprobarImagen(validarUrlImagen('https://example.com/foto.jpg?size=800&format=webp'), 'Rechazó una URL HTTPS');
    comprobarImagen(validarUrlImagen('http://example.com/foto.png'), 'Rechazó una URL HTTP');
    foreach (['javascript:alert(1)', 'file:///foto.jpg', 'https://', 'foto.jpg'] as $url) {
        comprobarImagen(!validarUrlImagen($url), 'Aceptó URL incorrecta: ' . $url);
    }
    comprobarImagen($antes === glob(__DIR__ . '/../views/public/img/productos/*'), 'La prueba dejó archivos sobrantes');
    echo "OK: JPG, PNG, GIF, BMP, AVIF y WebP convertidos por HTTP a WebP real; transparencia, borrado del original, límites y rechazo de URL privadas.\n";
} finally {
    if (is_resource($proceso)) { proc_terminate($proceso); proc_close($proceso); }
    foreach ($pipes ?? [] as $pipe) { if (is_resource($pipe)) fclose($pipe); }
    unlink($temporal);
    unlink($registro);
}
