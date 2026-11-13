<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!isset($cajaTestDb))putenv('APP_ENV_FILE=');
require_once __DIR__.'/../models/CierreCajaModel.php';
require_once __DIR__.'/../models/MapaMesasModel.php';
require_once __DIR__.'/../controllers/PosController.php';
function cajaCheck(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
function cajaReject(callable $fn,string $class,int $status):void{try{$fn();}catch(Throwable $e){if(!$e instanceof $class||$e->status!==$status)throw $e;return;}throw new RuntimeException('Se aceptó una operación no válida');}
$db=$cajaTestDb??new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
if(!$mysql)$db->sqliteCreateFunction('UNIX_TIMESTAMP',fn($date)=>$date===null?null:strtotime($date.' UTC'),1);
$pk=$mysql?'INT AUTO_INCREMENT PRIMARY KEY':'INTEGER PRIMARY KEY AUTOINCREMENT';
$suffix=$mysql?' ENGINE=InnoDB':'';
$db->exec('CREATE TABLE ventas(id '.$pk.',mesa_id INT,producto_id INT,nombre VARCHAR(100),precio DECIMAL(10,2),cantidad INT,creado_en '.($mysql?'TIMESTAMP':'TEXT').')'.$suffix);
$db->exec('CREATE TABLE mesas(id INT PRIMARY KEY,numero INT,estado VARCHAR(20))'.$suffix);
if(!$mysql){
    $db->exec('CREATE TABLE cierres_caja(id '.$pk.',clave TEXT UNIQUE,fecha TEXT,total TEXT,pdf_base64 TEXT,detalle_json TEXT,creado_en TEXT DEFAULT CURRENT_TIMESTAMP)');
    $db->exec('CREATE TABLE mapa_mesas(id INT PRIMARY KEY,version INT,plano_json TEXT)');$db->exec("INSERT INTO mapa_mesas VALUES(1,0,'{}')");
}else $db->exec("SET time_zone='+00:00'");
$db->exec("INSERT INTO mesas VALUES(1,1,'libre'),(2,2,'ocupada')");
$insert=$db->prepare('INSERT INTO ventas(mesa_id,producto_id,nombre,precio,cantidad,creado_en) VALUES(1,1,?,?,?,?)');
$insert->execute(['Venta de ayer','2.00',1,'2026-11-11 12:00:00']);
$insert->execute(['Venta de hoy junto al límite UTC','4.05',2,'2026-11-11 23:30:00']);
$insert->execute(['Otra venta de hoy','1.99',3,'2026-11-12 10:00:00']);
$insert->execute(['Venta de mañana','8.00',1,'2026-11-12 23:30:00']);
$model=new CierreCajaModel($db);cajaCheck($model->ultimo()===null,'Existe un cierre ficticio inicial');
if($mysql){
    $db->exec('RENAME TABLE cierres_caja TO cierres_caja_pendiente');
    try{
        try{$model->cerrar('cierre_sin_tabla_001','2026-11-12',fn()=>throw new LogicException('Intentó generar PDF sin archivo'));throw new LogicException('Aceptó cierre sin tabla');}
        catch(CierreCajaError $e){cajaCheck($e->status===503&&str_contains($e->getMessage(),'Falta instalar la tabla cierres_caja'),'Diagnóstico incorrecto para tabla ausente');}
        cajaCheck((int)$db->query('SELECT COUNT(*) FROM ventas')->fetchColumn()===4,'La instalación incompleta alteró ventas');
    }finally{$db->exec('RENAME TABLE cierres_caja_pendiente TO cierres_caja');}
}
$renderer=(new ReflectionClass(PosController::class))->newInstanceWithoutConstructor();
$method=new ReflectionMethod(PosController::class,'generarPdfFinDeDia');$method->setAccessible(true);
$pdf=fn($items,$total,$date)=>$method->invoke($renderer,$items,$total,$date);
try{$model->cerrar('cierre_fallo_pdf_001','2026-11-12',fn()=>throw new RuntimeException('Fallo simulado de PDF'));throw new LogicException('No propagó fallo PDF');}catch(RuntimeException $e){if($e->getMessage()!=='Fallo simulado de PDF')throw $e;}
cajaCheck((int)$db->query('SELECT COUNT(*) FROM ventas')->fetchColumn()===4&&(int)$db->query('SELECT COUNT(*) FROM cierres_caja')->fetchColumn()===0,'Se retiraron ventas sin PDF');
cajaReject(fn()=>$model->cerrar('cierre_pdf_invalido_01','2026-11-12',fn()=>base64_encode('<html>error</html>')),CierreCajaError::class,503);
$first=$model->cerrar('cierre_correcto_001','2026-11-12',function($items,$total,$date)use($pdf,$insert){$encoded=$pdf($items,$total,$date);$insert->execute(['Venta posterior al snapshot','5.00',1,'2026-11-12 12:00:00']);return $encoded;});
cajaCheck($first['total']==='14.07'&&$first['ventas_retiradas']===2,'Importe o límites del día Madrid incorrectos');
cajaCheck(array_map('intval',$db->query('SELECT id FROM ventas ORDER BY id')->fetchAll(PDO::FETCH_COLUMN))===[1,4,5],'Se borró una venta de otro día o posterior al snapshot');
cajaCheck(str_starts_with(base64_decode($first['pdf_base64'],true),'%PDF-'),'No devolvió PDF');
$retry=$model->cerrar('cierre_correcto_001','2026-11-12',fn()=>throw new LogicException('Recalculó un cierre ya guardado'));
cajaCheck($retry['cierre_id']===$first['cierre_id']&&(int)$db->query('SELECT COUNT(*) FROM ventas')->fetchColumn()===3,'El reintento volvió a borrar ventas');
$second=$model->cerrar('cierre_segundo_0001','2026-11-12',$pdf);cajaCheck($second['total']==='5.00'&&$model->ultimo()['cierre_id']===$second['cierre_id'],'El segundo lote o la recuperación no funcionan');
cajaReject(fn()=>$model->cerrar('cierre_sin_ventas_001','2026-11-12',$pdf),CierreCajaError::class,409);
// Fallo de persistencia y fallo de borrado: ambos deben revertir toda la operación.
$insert->execute(['Venta protegida ante fallo','7.00',1,'2026-11-12 15:00:00']);
$archiveCount=(int)$db->query('SELECT COUNT(*) FROM cierres_caja')->fetchColumn();
foreach(['archive','delete']as$failure){
    $table=$failure==='archive'?'cierres_caja':'ventas';$event=$failure==='archive'?'INSERT':'DELETE';
    $db->exec($mysql?"CREATE TRIGGER fallo_caja BEFORE $event ON $table FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fallo simulado'":"CREATE TRIGGER fallo_caja BEFORE $event ON $table BEGIN SELECT RAISE(ABORT,'fallo simulado'); END");
    try{$model->cerrar('cierre_fallo_'.$failure.'_01','2026-11-12',$pdf);throw new LogicException('No falló la persistencia');}catch(PDOException $e){}
    $db->exec('DROP TRIGGER fallo_caja');
    cajaCheck((int)$db->query('SELECT COUNT(*) FROM ventas')->fetchColumn()===3&&(int)$db->query('SELECT COUNT(*) FROM cierres_caja')->fetchColumn()===$archiveCount,'Fallo sin rollback completo');
}
$last=$model->cerrar('cierre_tras_fallos_01','2026-11-12',$pdf);cajaCheck($last['total']==='7.00','No recuperó la venta tras los fallos');
if($mysql){
    // Una tabla sin transacciones debe bloquear el cierre antes de cualquier escritura.
    $db->exec('ALTER TABLE ventas ENGINE=MyISAM');
    try{
        cajaReject(fn()=>$model->cerrar('cierre_sin_transaccion_01','2026-11-12',$pdf),CierreCajaError::class,503);
        cajaCheck((int)$db->query('SELECT COUNT(*) FROM ventas')->fetchColumn()===2&&(int)$db->query('SELECT COUNT(*) FROM cierres_caja')->fetchColumn()===$archiveCount+1,'El motor incompatible permitió escrituras');
    }finally{$db->exec('ALTER TABLE ventas ENGINE=InnoDB');}
}
if(getenv('CIERRE_PDF_ARTIFACT'))file_put_contents(getenv('CIERRE_PDF_ARTIFACT'),base64_decode($first['pdf_base64'],true));
$map=new MapaMesasModel($db);$initial=$map->obtener();cajaCheck($initial['instalado']&&$initial['version']===0&&count($initial['mesas'])===2,'Mapa inicial incorrecto');
$layout=[['id'=>1,'x'=>.2,'y'=>.3,'sillas'=>6,'giro'=>90],['id'=>2,'x'=>.8,'y'=>.7,'sillas'=>2,'giro'=>0]];
$saved=$map->guardar(0,$layout);cajaCheck($saved['version']===1&&$saved['mesas'][0]['sillas']===6&&$saved['mesas'][1]['sillas']===2,'No guarda posiciones/sillas');
cajaCheck($map->obtener()['mesas']===$saved['mesas'],'No conserva el plano');
cajaReject(fn()=>$map->guardar(0,$layout),MapaMesasError::class,409);
$invalid=$layout;$invalid[0]['sillas']=3;cajaReject(fn()=>$map->guardar(1,$invalid),MapaMesasError::class,422);
$invalid=$layout;$invalid[0]['x']=1.1;cajaReject(fn()=>$map->guardar(1,$invalid),MapaMesasError::class,422);
$invalid=$layout;$invalid[1]['id']=1;cajaReject(fn()=>$map->guardar(1,$invalid),MapaMesasError::class,422);
cajaReject(fn()=>$map->guardar(1,[$layout[0]]),MapaMesasError::class,409);
cajaCheck($db->query('SELECT estado FROM mesas WHERE id=2')->fetchColumn()==='ocupada'&&(int)$db->query('SELECT COUNT(*) FROM ventas')->fetchColumn()===2,'El mapa modificó ocupación o ventas');
$db->exec("INSERT INTO mesas VALUES(3,3,'libre')");cajaReject(fn()=>$map->guardar(1,$layout),MapaMesasError::class,409);
cajaCheck(count($map->obtener()['mesas'])===3,'No aparecen las mesas nuevas');
echo "OK: cierre PDF real, Madrid/UTC, reintento, ventas posteriores, rollback de PDF/archivo/borrado y mapa versionado sin alterar ocupación.\n";
