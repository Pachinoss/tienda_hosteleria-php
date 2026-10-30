<?php
// Solo CLI, socket temporal explícito; nunca usa configuración de producción.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$socket = $argv[1] ?? '';
$user = $argv[2] ?? '';
if (!preg_match('~^/(?:private/)?tmp/tienda-v6-db\.[a-zA-Z0-9]+/mysql\.sock$~D', $socket) || $user === '') {
    fwrite(STDERR, "Uso: php tests/baseline_database.php /tmp/tienda-v6-db.XXXXXX/mysql.sock usuario\n");
    exit(1);
}
$db = new PDO('mysql:unix_socket=' . $socket . ';charset=utf8mb4', $user, '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$name = 'tienda_v6_test_' . bin2hex(random_bytes(6));
$db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
$db->exec("USE `$name`");
foreach (['schema_v6_baseline.sql', 'fixtures_v6.sql'] as $file) {
    $db->exec(file_get_contents(__DIR__ . '/../database/sql/' . $file));
}
$tables = $db->query('SHOW TABLE STATUS')->fetchAll(PDO::FETCH_ASSOC);
if (count($tables) !== 5) throw new RuntimeException('Se esperaban cinco tablas');
foreach ($tables as $table) {
    if ($table['Engine'] !== 'InnoDB') throw new RuntimeException('Motor no transaccional');
}
$db->beginTransaction();
$db->exec("UPDATE productos SET precio = 99 WHERE id = 1");
$db->rollBack();
if ($db->query('SELECT precio FROM productos WHERE id = 1')->fetchColumn() !== '0.10') {
    throw new RuntimeException('Rollback incorrecto');
}
if ($db->query('SELECT precio FROM productos WHERE id = 2')->fetchColumn() !== '1234.56') {
    throw new RuntimeException('Precisión decimal incorrecta');
}
echo json_encode(['database' => $name, 'server' => $db->getAttribute(PDO::ATTR_SERVER_VERSION), 'tables' => count($tables), 'rollback' => 'OK', 'decimal' => 'OK'], JSON_PRETTY_PRINT), PHP_EOL;
// Se conserva la base ficticia para ensayo de backup/restauración.
