<?php
// Base efímera en memoria: no carga .env ni conecta al negocio.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../models/ServicioPanelModel.php';
function comprobarServicio(bool $condicion, string $mensaje): void {
    if (!$condicion) throw new RuntimeException($mensaje);
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->sqliteCreateFunction('UNIX_TIMESTAMP', static function ($fecha) {
    return $fecha === null ? null : strtotime($fecha . ' UTC');
}, 1);
$db->exec('CREATE TABLE mesas (id INTEGER PRIMARY KEY, numero INTEGER, estado TEXT)');
$db->exec('CREATE TABLE pedidos_mesas (id INTEGER PRIMARY KEY, mesa_id INTEGER, cantidad INTEGER, estado TEXT, creado_en TEXT)');
$model = new ServicioPanelModel($db);
$vacio = $model->obtener();
comprobarServicio($vacio['mesas'] === [] && $vacio['resumen']['unidades'] === 0, 'Vacío distinto de error');
$db->exec("INSERT INTO mesas VALUES (1, 1, 'ocupada'), (2, 2, 'libre'), (3, 3, 'ocupada'), (4, 4, 'libre')");
$insert = $db->prepare('INSERT INTO pedidos_mesas VALUES (?, ?, ?, ?, ?)');
$insert->execute([1, 1, 2, 'pendiente', gmdate('Y-m-d H:i:s', time() - 1800)]);
$insert->execute([2, 1, 3, 'pendiente', gmdate('Y-m-d H:i:s', time() - 60)]);
$insert->execute([3, 2, 1, 'pendiente', gmdate('Y-m-d H:i:s', time() - 300)]);
$insert->execute([4, 4, 8, 'cerrado', gmdate('Y-m-d H:i:s', time() - 3600)]);
$cambiosAntes = $db->query('SELECT total_changes()')->fetchColumn();
$snapshot = $model->obtener();
comprobarServicio($snapshot['resumen'] === ['mesas_ocupadas'=>2, 'cuentas_con_lineas'=>2, 'unidades'=>6], 'Resumen o cantidades incorrectos');
comprobarServicio(count($snapshot['mesas']) === 3 && $snapshot['mesas'][0]['id'] === 2 && $snapshot['mesas'][0]['revisar'], 'No prioriza estado incoherente');
comprobarServicio($snapshot['mesas'][1]['lineas'] === 2 && $snapshot['mesas'][1]['unidades'] === 5, 'Confunde líneas con unidades');
comprobarServicio(abs($snapshot['mesas'][1]['antiguedad_segundos'] - 1800) <= 3, 'No utiliza el registro más antiguo');
comprobarServicio($snapshot['mesas'][2]['antiguedad_segundos'] === null, 'Inventa antigüedad para mesa sin pedidos');
comprobarServicio($db->query('SELECT total_changes()')->fetchColumn() === $cambiosAntes, 'La lectura modificó registros');
comprobarServicio(strtotime($snapshot['actualizado_en']) !== false, 'Marca temporal inválida');
$db->exec('DROP TABLE pedidos_mesas');
try { $model->obtener(); throw new RuntimeException('Un fallo SQL se presentó como servicio vacío'); }
catch (PDOException $e) { /* El controlador debe convertirlo en 503. */ }
echo "OK: panel vacío, ocupación, cantidades, antigüedad, anomalías, lectura sin escrituras y errores SQL.\n";
