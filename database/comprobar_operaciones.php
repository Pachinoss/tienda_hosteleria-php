<?php
declare(strict_types=1);
// Diagnóstico de solo lectura. La instalación se realiza en MySQL Workbench.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/../config/database.php';
$db=(new Database())->getConnection();
if (!$db) { fwrite(STDERR,"Base no disponible.\n"); exit(1); }
$tables=$db->query('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchAll(PDO::FETCH_KEY_PAIR);
foreach (['productos','mesas','pedidos_mesas','carrito_mesas','ventas'] as $table) if (($tables[$table] ?? '')!=='InnoDB') { fwrite(STDERR,"Falta una tabla base o su motor no es InnoDB. No activar.\n"); exit(1); }
$occupied=(int)$db->query("SELECT COUNT(*) FROM mesas WHERE estado='ocupada'")->fetchColumn();
$lines=(int)$db->query('SELECT COUNT(*) FROM pedidos_mesas')->fetchColumn();
echo json_encode(['mesas_ocupadas'=>$occupied,'lineas_historicas_abiertas'=>$lines,'tablas_ampliacion'=>array_values(array_intersect(['qr_state','qr_mutex','qr_requests','qr_audit'],array_keys($tables))),'sin_escrituras'=>true],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),PHP_EOL;
if ($occupied || $lines) { fwrite(STDERR,"Cerrar o conciliar cuentas reales desde la caja antes de activar. SQL: database/sql/operaciones_workbench.sql\n"); exit(2); }
