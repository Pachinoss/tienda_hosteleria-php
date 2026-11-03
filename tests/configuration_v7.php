<?php
// Sin conexiones ni lectura del .env comercial.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('APP_ENV_FILE=');
require_once __DIR__ . '/../config/database.php';

function checkV7(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function rejectedV7(callable $operation): void {
    try { $operation(); } catch (RuntimeException $e) { return; }
    throw new RuntimeException('Se esperaba rechazo de configuración');
}
foreach (['DB_HOST', 'DB_PORT', 'DB_SOCKET', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $key) putenv($key);
putenv('APP_ENV=test');
rejectedV7(fn() => Database::connectionOptions());
putenv('DB_NAME=tienda_v7_test_config');
putenv('DB_USER=fixture');
putenv('DB_HOST=example.invalid');
rejectedV7(fn() => Database::connectionOptions());
putenv('DB_SOCKET=/tmp/tienda-v7-db.ABC123/mysql.sock');
[$dsn] = Database::connectionOptions();
checkV7($dsn === 'mysql:unix_socket=/tmp/tienda-v7-db.ABC123/mysql.sock;dbname=tienda_v7_test_config;charset=utf8mb4', 'DSN aislado incorrecto');
putenv('DB_NAME=negocio');
rejectedV7(fn() => Database::connectionOptions());
putenv('DB_NAME=tienda_v7_test_config');
putenv('DB_SOCKET=/tmp/mysql.sock');
rejectedV7(fn() => Database::connectionOptions());
putenv('APP_ENV=production');
putenv('DB_SOCKET=');
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=3306');
checkV7(str_starts_with(Database::connectionOptions()[0], 'mysql:host=127.0.0.1;port=3306;'), 'Configuración TCP explícita rechazada');
putenv('DB_HOST=127.0.0.1;dbname=otro');
rejectedV7(fn() => Database::connectionOptions());
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=99999');
rejectedV7(fn() => Database::connectionOptions());

$file = tempnam(sys_get_temp_dir(), 'v7-env-');
try {
    file_put_contents($file, "V7_KEEP=archivo\nV7_EMPTY=archivo\nV7_VALUE='a=b'\n# comentario\nINVALID-KEY=no\n");
    putenv('V7_KEEP=proceso');
    putenv('V7_EMPTY=');
    putenv('V7_VALUE');
    loadEnv($file);
    checkV7(appEnv('V7_KEEP') === 'proceso', 'El archivo sobrescribió el proceso');
    checkV7(appEnv('V7_EMPTY') === '', 'Se perdió una variable vacía explícita');
    checkV7(appEnv('V7_VALUE') === 'a=b', 'Valor con igual mal interpretado');
    rejectedV7(fn() => loadEnv($file . '.missing'));
} finally { unlink($file); }
echo "OK: aislamiento, precedencia, configuración incompleta, socket, nombre, DSN y puerto. Sin conexiones.\n";
