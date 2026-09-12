<?php
// Comprobación de solo lectura: no carga .env ni instancia la aplicación.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$required = ['pdo_mysql', 'mbstring', 'fileinfo', 'gd', 'curl', 'iconv'];
$missing = array_values(array_filter($required, fn($extension) => !extension_loaded($extension)));
$result = [
    'php' => PHP_VERSION,
    'php_supported_by_code' => PHP_VERSION_ID >= 80000,
    'extensions_missing' => $missing,
    'timezone' => date_default_timezone_get(),
    'image_formats' => extension_loaded('gd') ? gd_info() : [],
    'database_connected' => false,
    'application_env_loaded' => false,
];
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
exit($missing || PHP_VERSION_ID < 80000 ? 1 : 0);
