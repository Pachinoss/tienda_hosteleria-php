<?php
// Regresión del arranque: configuración aislada y puerto local cerrado.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

function startupRequest(array $query): array {
    $code = 'chdir(' . var_export(dirname(__DIR__), true) . ');'
        . 'foreach (["APP_ENV_FILE" => "", "APP_ENV" => "production", "OPERACIONES_ENABLED" => "0", "DB_HOST" => "127.0.0.1", "DB_PORT" => "1", "DB_SOCKET" => "", "DB_NAME" => "startup_unavailable", "DB_USER" => "fixture", "DB_PASS" => ""] as $key => $value) putenv("$key=$value");'
        . '$_GET = ' . var_export($query, true) . ';'
        . 'register_shutdown_function(function () { fwrite(STDERR, "\nSTATUS=" . (http_response_code() ?: 200)); });'
        . 'require "index.php";';
    $process = proc_open([PHP_BINARY, '-r', $code], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('No se pudo ejecutar PHP');
    fclose($pipes[0]);
    $html = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    if ($exit !== 0) throw new RuntimeException('Error al procesar la ruta');
    return [$html, $errors];
}

foreach ([[], ['mesa' => 2], ['action' => 'login'], ['action' => 'privacidad']] as $query) {
    [$html, $errors] = startupRequest($query);
    if (!str_contains($html, '</html>') || trim($errors) !== 'STATUS=200' || !str_contains($html, 'data-carrito-activo="0"')) {
        throw new RuntimeException('Una página informativa abrió la BD o no se renderizó: ' . json_encode($query) . ' ' . $errors);
    }
}
[$html, $errors] = startupRequest(['action' => 'listar', 'mesa' => 2]);
if (!str_contains($html, 'La carta no está disponible temporalmente') || !str_contains($errors, 'STATUS=503') || substr_count($errors, 'No se pudo abrir') !== 1 || str_contains($errors, 'on null')) {
    throw new RuntimeException('Fallo de BD sin página de aviso o con intentos repetidos');
}
[$json, $errors] = startupRequest(['action' => 'obtener_carrito']);
$data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
if (($data['success'] ?? null) !== false || !str_contains($errors, 'STATUS=503') || substr_count($errors, 'No se pudo abrir') !== 1) {
    throw new RuntimeException('El fallo AJAX no devolvió JSON y estado 503');
}
[$html, $errors] = startupRequest(['action' => 'modo_caja']);
if (trim($errors) !== 'STATUS=302') throw new RuntimeException('La ruta privada abrió la BD antes de autenticar');
[$html, $errors] = startupRequest(['action' => 'operaciones', 'view' => 'admin']);
if ($html !== '' || trim($errors) !== 'STATUS=302') throw new RuntimeException('Operaciones desactivadas no redirige sin abrir la BD');
[$json, $errors] = startupRequest(['action' => 'modo_caja', 'pos_action' => 'panel_servicio']);
$data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
if (($data['success'] ?? null) !== false || trim($errors) !== 'STATUS=401') {
    throw new RuntimeException('El panel de servicio abrió la BD o no rechazó una sesión ausente');
}
foreach (['fin_de_dia','ultimo_cierre','obtener_mapa','guardar_mapa'] as $posAction) {
    [$json,$errors]=startupRequest(['action'=>'modo_caja','pos_action'=>$posAction]);
    $data=json_decode($json,true,512,JSON_THROW_ON_ERROR);
    if (($data['success'] ?? null)!==false || trim($errors)!=='STATUS=401') throw new RuntimeException('Ruta de caja sin protección previa: '.$posAction);
}
echo "OK: portada, mesa, login y privacidad sin BD; carta y AJAX con 503; acceso privado sin conexión.\n";
