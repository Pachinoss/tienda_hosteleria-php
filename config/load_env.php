<?php
/** La configuración del proceso prevalece sobre el archivo .env.
 * APP_ENV_FILE permite un archivo aislado; una cadena vacía desactiva su lectura.
 * Nunca se toma una ruta de parámetros HTTP.
 */
function loadEnv($path) {
    if ($path === '') return;
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException('Archivo de configuración no disponible');
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) continue;
        $key = trim($parts[0]);
        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/D', $key)) continue;
        if (getenv($key) !== false) continue;
        $value = trim(trim($parts[1]), "\"'");
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}

$envFile = getenv('APP_ENV_FILE');
if ($envFile !== false) {
    loadEnv($envFile);
} elseif (is_file(__DIR__ . '/../.env')) {
    loadEnv(__DIR__ . '/../.env');
}
