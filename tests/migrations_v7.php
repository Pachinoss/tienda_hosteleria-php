<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$socket = $argv[1] ?? '';
$user = $argv[2] ?? '';
if (!preg_match('~^/(?:private/)?tmp/tienda-v7-db\.[a-zA-Z0-9]+/mysql\.sock$~D', $socket) || $user === '') {
    throw new RuntimeException('Se requiere socket V7 temporal y usuario explícitos');
}
require __DIR__ . '/../database/MigrationRunner.php';
$db = new PDO('mysql:unix_socket=' . $socket . ';charset=utf8mb4', $user, '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$name = 'tienda_v7_test_' . bin2hex(random_bytes(6));
$db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
$db->exec("USE `$name`");
$db->exec(file_get_contents(__DIR__ . '/../database/sql/schema_v6_baseline.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/sql/fixtures_v6.sql'));
$before = $db->query('SELECT * FROM productos ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
if (MigrationRunner::apply($db) !== ['001_v7_orders']) throw new RuntimeException('Primera aplicación incorrecta');
if (MigrationRunner::apply($db) !== []) throw new RuntimeException('Migración repetida');
if ($before !== $db->query('SELECT * FROM productos ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)) throw new RuntimeException('Datos originales modificados');
function expectConstraint(PDO $db, string $sql): void {
    try { $db->exec($sql); } catch (PDOException $e) { return; }
    throw new RuntimeException('Restricción no aplicada');
}
$mesa = (int)$db->query('SELECT id FROM mesas LIMIT 1')->fetchColumn();
$db->exec("INSERT INTO v7_servicios(mesa_id) VALUES ($mesa)");
$id = (int)$db->lastInsertId();
expectConstraint($db, "INSERT INTO v7_servicios(mesa_id) VALUES ($mesa)");
$db->exec("INSERT INTO v7_pedidos(servicio_id,clave,huella,version_carrito,total) VALUES ($id,'intento','huella',1,0.10)");
$pedido = (int)$db->lastInsertId();
expectConstraint($db, "INSERT INTO v7_pedidos(servicio_id,clave,huella,version_carrito,total) VALUES ($id,'otro','huella',1,0.10)");
expectConstraint($db, "INSERT INTO v7_pedidos(servicio_id,clave,huella,version_carrito,total) VALUES ($id,'intento','huella',2,0.10)");
expectConstraint($db, "INSERT INTO v7_lineas_pedido(pedido_id,producto_id,nombre,precio,cantidad,opciones_json) VALUES ($pedido,1,'muestra',0.10,0,'[]')");
$db->beginTransaction();
$db->exec("INSERT INTO v7_cobros(servicio_id,clave,huella,version_pedido,total) VALUES ($id,'cobro','huella',1,0.10)");
$db->rollBack();
if ((int)$db->query('SELECT COUNT(*) FROM v7_cobros')->fetchColumn() !== 0) throw new RuntimeException('Rollback fallido');
$db->exec("INSERT INTO v7_cobros(servicio_id,clave,huella,version_pedido,total) VALUES ($id,'cobro','huella',1,0.10)");
expectConstraint($db, "INSERT INTO v7_cobros(servicio_id,clave,huella,version_pedido,total) VALUES ($id,'otro','huella',1,0.10)");
$db->exec("UPDATE v7_servicios SET activo=NULL, cerrado_en=NOW(6) WHERE id=$id");
$db->exec("INSERT INTO v7_servicios(mesa_id) VALUES ($mesa)");
if (MigrationRunner::apply($db) !== []) throw new RuntimeException('Cambios de datos invalidaron migración');
$db->exec("UPDATE schema_migrations SET checksum=REPEAT('0',64) WHERE version='001_v7_orders'");
try { MigrationRunner::apply($db); throw new LogicException('Checksum no validado'); } catch (RuntimeException $e) {}
$db->exec("UPDATE schema_migrations SET checksum='" . hash_file('sha256', __DIR__ . '/../database/migrations/001_v7_orders.php') . "' WHERE version='001_v7_orders'");
$db->exec('ALTER TABLE v7_cobros ADD COLUMN cambio_ajeno INT NULL');
try { MigrationRunner::apply($db); throw new LogicException('Alteración de esquema aceptada'); } catch (RuntimeException $e) {}
$db->exec('ALTER TABLE v7_cobros DROP COLUMN cambio_ajeno');
// Simula interrupción tras el registro del último paso, antes del cierre global.
$db->exec("DELETE FROM schema_migrations WHERE version='001_v7_orders'");
if (MigrationRunner::apply($db) !== ['001_v7_orders']) throw new RuntimeException('No reanuda pasos registrados');
// Una tabla existente sin registro no puede aceptarse solo por su nombre.
$db->exec("DELETE FROM schema_migrations WHERE version='001_v7_orders:v7_cobros'");
try { MigrationRunner::apply($db); throw new LogicException('Tabla no registrada aceptada'); } catch (RuntimeException $e) {}
echo "OK: $name; repetición, datos conservados, unicidad, cantidades, rollback, checksum, deriva e interrupción.\n";
