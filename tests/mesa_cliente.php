<?php
/** php tests/mesa_cliente.php; MESA_TEST_MYSQL=1 añade HTTP/MySQL aislados en XAMPP. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../models/AvisoMesaModel.php';
function checkMesa(bool $ok, string $why): void { if (!$ok) throw new RuntimeException($why); }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE mesas (id INTEGER PRIMARY KEY, numero INTEGER UNIQUE)');
$db->exec('CREATE TABLE avisos_mesa (id TEXT PRIMARY KEY, mesa_id INTEGER, tipo TEXT, estado TEXT, creado_en TEXT)');
$db->exec('INSERT INTO mesas VALUES (20,7),(21,8)');
$model = new AvisoMesaModel($db);
$first = $model->solicitar(7, 'atencion');
checkMesa($model->solicitar(7, 'atencion')['id'] === $first['id'], 'Se duplicó una llamada pendiente');
$model->solicitar(7, 'cuenta'); $model->solicitar(8, 'atencion');
$pending = $model->pendientes();
checkMesa(count($pending) === 3 && count(array_filter($pending, fn($a)=>$a['label']==='Mesa 7'))===2, 'Confunde número e ID de mesa o tipos de aviso');
$model->atender($first['id']); $model->atender($first['id']);
checkMesa(count($model->pendientes()) === 2, 'Atender no es persistente/idempotente');
checkMesa($model->solicitar(7, 'atencion')['id'] !== $first['id'], 'No permite llamar tras atender');
foreach ([[999,'cuenta'],[7,'pagar']] as [$mesa,$tipo]) {
    try { $model->solicitar($mesa,$tipo); throw new RuntimeException('Acepta mesa o tipo inválidos'); } catch (InvalidArgumentException $e) {}
}
checkMesa(!$db->inTransaction(), 'Dejó una transacción abierta');
echo "OK: tipos, mesa por número, duplicados entre móviles, persistencia y atención idempotente.\n";
if (getenv('MESA_TEST_MYSQL') !== '1') exit;

// Solo un esquema nuevo y desechable, sin leer la configuración del negocio.
$name = 'localqr_mesa_test_'.bin2hex(random_bytes(5));
$mysql = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$mysql->exec('CREATE DATABASE `'.$name.'`');
$process = null;
$temp = sys_get_temp_dir().'/'.$name;
$cookies = [$temp.'_client.cookie',$temp.'_admin.cookie'];
$out = $temp.'.log';
try {
    $mysql->exec('USE `'.$name.'`');
    $mysql->exec(file_get_contents(__DIR__.'/../database/sql/schema_v6_baseline.sql'));
    $mysql->exec("INSERT INTO mesas (id,numero) VALUES (20,7),(21,8)");
    $env = array_merge(getenv(), ['APP_ENV'=>'development','APP_ENV_FILE'=>'','DB_HOST'=>'127.0.0.1','DB_PORT'=>'3306','DB_NAME'=>$name,'DB_USER'=>'root','DB_PASS'=>'','ADMIN_USER'=>'testmesa','ADMIN_PASS'=>bin2hex(random_bytes(12)),'OPERACIONES_ENABLED'=>'0']);
    $migration = proc_open([PHP_BINARY, __DIR__.'/../database/migrate_avisos.php'], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, dirname(__DIR__), $env, ['bypass_shell'=>true]);
    fclose($pipes[0]); $migrationOut=stream_get_contents($pipes[1]); $migrationErr=stream_get_contents($pipes[2]); fclose($pipes[1]);fclose($pipes[2]);
    checkMesa(proc_close($migration)===0,'Falló la migración: '.$migrationOut.$migrationErr);
    $port = random_int(18000,22000);
    $process = proc_open([PHP_BINARY, '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)], [0=>['pipe','r'],1=>['file',$out,'a'],2=>['file',$out,'a']], $pipes, dirname(__DIR__), $env, ['bypass_shell'=>true]);
    fclose($pipes[0]);
    $base = 'http://127.0.0.1:'.$port.'/index.php?';
    $http = static function(string $query, int $client=0, ?array $body=null, string $token='', bool $form=false) use ($base,$cookies): array {
        $ch=curl_init($base.$query);
        $options=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$cookies[$client],CURLOPT_COOKIEJAR=>$cookies[$client],CURLOPT_TIMEOUT=>10];
        if ($body!==null) { $options[CURLOPT_POST]=true; $options[CURLOPT_POSTFIELDS]=$form?http_build_query($body):json_encode($body); $options[CURLOPT_HTTPHEADER]=$form?[]:['Content-Type: application/json','X-CSRF-Token: '.$token]; }
        curl_setopt_array($ch,$options);$text=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);return [$code,$text];
    };
    for($i=0;$i<30;$i++){[$code]=$http('action=mesa&mesa=7');if($code===200)break;usleep(100000);}
    [$code,$html]=$http('action=mesa&mesa=7');
    checkMesa($code===200 && str_contains($html,'Llamar al camarero') && str_contains($html,'Reseñas en Google') && str_contains($html,'Redes sociales'),'No renderiza el panel QR');
    preg_match('/data-token="([a-f0-9]+)"/',$html,$m);$token=$m[1]??'';
    checkMesa($http('action=listar&mesa=7')[0]===302,'Los QR antiguos no abren el panel');
    checkMesa($http('action=listar&carta=1&mesa=7')[0]===200,'Ver menú no abre la carta');
    checkMesa($http('action=mesa_api&op=pendientes')[0]===401,'Expone avisos sin sesión');
    checkMesa($http('action=mesa_api&op=solicitar',0,['mesa'=>7,'tipo'=>'atencion'])[0]===403,'Acepta POST sin CSRF');
    checkMesa($http('action=mesa_api&op=solicitar',0,['mesa'=>8,'tipo'=>'atencion'],$token)[0]===422,'Acepta avisar otra mesa sin abrir su QR');
    [$code,$json]=$http('action=mesa_api&op=solicitar',0,['mesa'=>7,'tipo'=>'atencion'],$token);$notice=json_decode($json,true);
    checkMesa($code===200 && $notice['success'],'No envía llamada');
    [$code,$json]=$http('action=mesa_api&op=solicitar',0,['mesa'=>7,'tipo'=>'atencion'],$token);
    checkMesa(json_decode($json,true)['id']===$notice['id'],'Duplica al reintentar HTTP');
    checkMesa($http('action=mesa_api&op=solicitar',0,['mesa'=>7,'tipo'=>'cuenta'],$token)[0]===200,'No solicita cuenta');
    [$code,$login]=$http('action=login',1);preg_match('/name="_token" value="([a-f0-9]+)"/',$login,$m);$adminToken=$m[1]??'';
    $http('action=login',1,['btn_login'=>'1','usuario'=>'testmesa','password'=>$env['ADMIN_PASS'],'_token'=>$adminToken],'',true);
    [$code,$json]=$http('action=mesa_api&op=pendientes',1);$state=json_decode($json,true);
    checkMesa($code===200 && count($state['avisos'])===2 && $state['avisos'][0]['label']==='Mesa 7','Caja no recibe los dos avisos de mesa');
    checkMesa($http('action=modo_caja',1)[0]===200,'Caja no renderiza');
    [$code]=$http('action=mesa_api&op=atender',1,['id'=>$notice['id'],'source'=>'mesa'],$adminToken);
    checkMesa($code===200,'Caja no puede marcar atendido');
    [$code,$json]=$http('action=mesa_api&op=pendientes',1);
    checkMesa(count(json_decode($json,true)['avisos'])===1,'La atención no persiste');
    checkMesa($http('action=mesa&mesa=999')[0]===404,'No rechaza QR inexistente');
    if (getenv('MESA_PLAYWRIGHT_PATH')) {
        $uiEnv = array_merge($env,['MESA_TEST_URL'=>$base]);
        $ui = proc_open(['node',__DIR__.'/mesa_cliente_ui.cjs'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$uiPipes,dirname(__DIR__),$uiEnv,['bypass_shell'=>true]);
        fclose($uiPipes[0]); checkMesa(proc_close($ui)===0,'Falló la comprobación del navegador');
    }
    // El mismo endpoint de caja recibe y resuelve los avisos de Operaciones.
    proc_terminate($process); proc_close($process); $process=null;
    require_once __DIR__.'/../modules/operaciones/Schema.php';
    require_once __DIR__.'/../modules/operaciones/Domain.php';
    OperacionesSchema::install($mysql);
    $ops=new OperacionesDomain(new OperacionesStore($mysql));
    $manager=['id'=>'propietario','role'=>'gerente','name'=>'Prueba'];
    $service=$ops->execute('service.open',['table'=>20],$manager,bin2hex(random_bytes(16)));
    $member=$ops->execute('join',['invite'=>$service['invite'],'alias'=>'Prueba'],null,bin2hex(random_bytes(16)));
    $opsNotice=$ops->execute('notice.create',['type'=>'cuenta'],null,bin2hex(random_bytes(16)),$member['token']);
    $env['OPERACIONES_ENABLED']='1';
    $process=proc_open([PHP_BINARY,'-S','127.0.0.1:'.$port,'-t',dirname(__DIR__)],[0=>['pipe','r'],1=>['file',$out,'a'],2=>['file',$out,'a']],$pipes,dirname(__DIR__),$env,['bypass_shell'=>true]);fclose($pipes[0]);
    for($i=0;$i<30;$i++){[$code]=$http('action=operaciones');if($code===200)break;usleep(100000);}
    [$code,$html]=$http('action=operaciones');
    checkMesa($code===200 && str_contains($html,'data-ops="1"'),'Falta panel en Operaciones');
    [$code,$json]=$http('action=mesa_api&op=pendientes',1);
    $opsPending=array_values(array_filter(json_decode($json,true)['avisos']??[],fn($n)=>$n['source']==='ops'));
    checkMesa($code===200 && count($opsPending)===1 && $opsPending[0]['label']==='Mesa 7','Caja no recibe aviso de Operaciones');
    checkMesa($http('action=mesa_api&op=atender',1,['id'=>$opsNotice['id'],'source'=>'ops'],$adminToken)[0]===200,'No atiende aviso de Operaciones');
    checkMesa($ops->store->get('notice',$opsNotice['id'])['state']==='resuelto','No persiste atención de Operaciones');
    if (getenv('MESA_PLAYWRIGHT_PATH')) {
        $uiEnv=array_merge($env,['MESA_TEST_URL'=>$base,'MESA_OPS_INVITE'=>$service['invite']]);
        $ui=proc_open(['node',__DIR__.'/mesa_cliente_ui.cjs'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$uiPipes,dirname(__DIR__),$uiEnv,['bypass_shell'=>true]);
        fclose($uiPipes[0]); checkMesa(proc_close($ui)===0,'Falló navegador de Operaciones');
    }
    echo "OK: panel de Operaciones y avisos integrados en caja con resolución persistente.\n";
    echo "OK: migración MySQL, QR nuevo/antiguo, carta, CSRF, login, avisos en caja y atención persistente por HTTP.\n";
} finally {
    if (is_resource($process)) { proc_terminate($process);proc_close($process); }
    if (preg_match('/^localqr_mesa_test_[a-f0-9]{10}$/D',$name)) $mysql->exec('DROP DATABASE `'.$name.'`');
    foreach (array_merge($cookies,[$out]) as $file) if(is_file($file))unlink($file);
}
