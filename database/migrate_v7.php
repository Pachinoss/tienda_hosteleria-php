<?php
// Primera entrega: habilitado exclusivamente en la base temporal de ensayo.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (getenv('APP_ENV') !== 'test' || getenv('APP_ENV_FILE') === false) {
    fwrite(STDERR, "Esta entrega requiere APP_ENV=test y APP_ENV_FILE explícito.\n");
    exit(1);
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/MigrationRunner.php';
try {
    $db = (new Database())->getConnection();
    if (!$db) throw new RuntimeException('Conexión temporal no disponible');
    $applied = MigrationRunner::apply($db);
    echo $applied ? implode("\n", $applied) . "\n" : "Esquema al día y verificado.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migración detenida. Revisar configuración y esquema temporal; no continuar automáticamente.\n");
    exit(1);
}
