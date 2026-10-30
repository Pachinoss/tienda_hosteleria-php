<?php
// Prueba exclusivamente con bases nuevas ficticias y socket temporal.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$socket = $argv[1] ?? '';
$user = $argv[2] ?? '';
if (!preg_match('~^/(?:private/)?tmp/tienda-v7-db\.[a-zA-Z0-9]+/mysql\.sock$~D', $socket) || $user === '') {
    throw new RuntimeException('Se requiere socket V7 temporal y usuario explícitos');
}
require __DIR__ . '/../database/MigrationRunner.php';
$db = new PDO('mysql:unix_socket=' . $socket . ';charset=utf8mb4', $user, '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$base = 'tienda_v7_test_sql_' . bin2hex(random_bytes(6));
$manual = $base . '_manual';
$automatic = $base . '_php';
$restored = $base . '_restore';
foreach ([$manual, $automatic, $restored] as $name) $db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
foreach ([$manual, $automatic] as $name) {
    $db->exec("USE `$name`");
    $db->exec(file_get_contents(__DIR__ . '/../database/sql/schema_v6_baseline.sql'));
    $db->exec(file_get_contents(__DIR__ . '/../database/sql/fixtures_v6.sql'));
}
MigrationRunner::apply($db);
$db->exec("USE `$manual`");
$sql = file_get_contents(__DIR__ . '/../database/sql/novedades.sql');
$source = require __DIR__ . '/../database/migrations/001_v7_orders.php';
foreach ($source as $statement) {
    if (!str_contains($sql, $statement . ';')) throw new RuntimeException('SQL desincronizado con la migración');
}
$before = $db->query('SELECT * FROM productos ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$db->exec($sql);
$db->exec($sql);
if ($before !== $db->query('SELECT * FROM productos ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)) throw new RuntimeException('Importación alteró productos');
foreach (array_keys($source) as $table) {
    $a = $db->query("SHOW CREATE TABLE `$manual`.`$table`")->fetch(PDO::FETCH_NUM)[1];
    $b = $db->query("SHOW CREATE TABLE `$automatic`.`$table`")->fetch(PDO::FETCH_NUM)[1];
    if ($a !== $b) throw new RuntimeException('Definición distinta: ' . $table);
}
$mesa = (int)$db->query('SELECT id FROM mesas LIMIT 1')->fetchColumn();
$db->exec("INSERT INTO v7_servicios(mesa_id) VALUES ($mesa)");
$service = (int)$db->lastInsertId();
$db->exec("INSERT INTO v7_pedidos(servicio_id,clave,huella,version_carrito,total) VALUES ($service,'prueba','prueba',1,1234.56)");
$order = (int)$db->lastInsertId();
$db->exec("INSERT INTO v7_lineas_pedido(pedido_id,producto_id,nombre,precio,cantidad,opciones_json,nota) VALUES ($order,2,'Plato ficticio',1234.56,1,'[]','Sin cebolla')");
$db->exec("INSERT INTO v7_cobros(servicio_id,clave,huella,version_pedido,total) VALUES ($service,'prueba','prueba',1,1234.56)");
// Ejecutar el inventario de solo lectura y consumir todos sus resultados.
$inventory = $db->query(file_get_contents(__DIR__ . '/../database/sql/inventario_v7.sql'));
$sets = 0;
do { $inventory->fetchAll(PDO::FETCH_ASSOC); $sets++; } while ($inventory->nextRowset());
$inventory->closeCursor();
if ($sets < 5) throw new RuntimeException('Inventario incompleto');
$dumpPath = dirname($socket) . '/' . $base . '.sql';
$process = proc_open([
    '/Applications/XAMPP/xamppfiles/bin/mysqldump', '--no-defaults',
    '--socket=' . $socket, '--user=' . $user, '--single-transaction',
    '--skip-lock-tables', '--skip-comments', $manual,
], [0 => ['pipe','r'], 1 => ['file',$dumpPath,'w'], 2 => ['pipe','w']], $pipes);
if (!is_resource($process)) throw new RuntimeException('No se pudo iniciar respaldo');
fclose($pipes[0]);
$error = stream_get_contents($pipes[2]);
fclose($pipes[2]);
if (proc_close($process) !== 0) throw new RuntimeException('Respaldo de prueba fallido: ' . $error);
$db->exec("USE `$restored`");
$db->exec(file_get_contents($dumpPath));
$tables = $db->query("SHOW TABLES FROM `$manual`")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    $a = $db->query("SELECT * FROM `$manual`.`$table` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $b = $db->query("SELECT * FROM `$restored`.`$table` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    if ($a !== $b) throw new RuntimeException('Restauración distinta: ' . $table);
    $a = $db->query("SHOW CREATE TABLE `$manual`.`$table`")->fetch(PDO::FETCH_NUM)[1];
    $b = $db->query("SHOW CREATE TABLE `$restored`.`$table`")->fetch(PDO::FETCH_NUM)[1];
    if ($a !== $b) throw new RuntimeException('Estructura restaurada distinta: ' . $table);
}
if ($db->query('SELECT total FROM v7_cobros LIMIT 1')->fetchColumn() !== '1234.56') throw new RuntimeException('Decimal restaurado incorrecto');
echo json_encode(['result'=>'OK','manual'=>$manual,'restored'=>$restored,'tables'=>count($tables),'backup'=>$dumpPath,'checks'=>['importación doble','equivalencia SQL/PHP','inventario','respaldo/restauración','decimales y notas']], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
