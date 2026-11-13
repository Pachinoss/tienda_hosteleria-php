<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/../config/database.php';
$business=(new Database())->getConnection(); if (!$business) throw new RuntimeException('No hay conexión para preparar el ensayo.');
$testName='localqr_ops_test_'.bin2hex(random_bytes(8));
if (!preg_match('/^localqr_ops_test_[a-f0-9]{16}$/D',$testName)) throw new LogicException('Nombre de ensayo inválido');
$created=false;
try {
    $business->exec('CREATE DATABASE `'.$testName.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_bin'); $created=true;
    [$dsn,$user,$password]=Database::connectionOptions();
    $dsn=preg_replace('/;dbname=[a-zA-Z0-9_]+;/',';dbname='.$testName.';',$dsn,1,$replacements);
    if ($replacements!==1) throw new RuntimeException('No se pudo aislar la base de ensayo.');
    $opsDb=new PDO($dsn,$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    if ($opsDb->query('SELECT DATABASE()')->fetchColumn()!==$testName) throw new RuntimeException('Conexión de ensayo fuera de su base.');
    $workbench=file_get_contents(__DIR__.'/../database/sql/operaciones_workbench.sql');
    $workbench=substr($workbench,strpos($workbench,'CREATE TABLE IF NOT EXISTS qr_state'));
    $workbench=preg_replace('/^--.*$/m','',$workbench);
    for ($pass=0;$pass<2;$pass++) foreach (explode(';',$workbench) as $statement) if (trim($statement)!=='') {
        $statement=trim($statement);
        if (str_starts_with($statement,'SELECT')) { $statementResult=$opsDb->query($statement); $statementResult->fetchAll(); $statementResult->closeCursor(); }
        else $opsDb->exec($statement);
    }
    echo "OK: bloques de instalación y verificación de Workbench ejecutados dos veces en la base efímera.\n";
    require __DIR__.'/operaciones.php';
    $opened=$call('service.open',['table'=>2],$manager);
    $first=$call('join',['invite'=>$opened['invite'],'alias'=>'Primero'])['token'];
    $second=$call('join',['invite'=>$opened['invite'],'alias'=>'Segundo'])['token'];
    $s=$store->get('service',$opened['id']);
    $call('cart.set',['version'=>$s['version'],'product'=>'1','quantity'=>1],null,$first);
    $version=$store->get('service',$opened['id'])['version'];
    $children=[];
    foreach ([$first,$second] as $memberToken) {
        $process=proc_open([PHP_BINARY,__DIR__.'/operaciones_worker.php',$testName,$memberToken,(string)$version],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if (!is_resource($process)) throw new RuntimeException('No se pudo iniciar proceso de concurrencia');
        fclose($pipes[0]); $children[]=[$process,$pipes];
    }
    $statuses=[];
    foreach ($children as [$process,$pipes]) {
        $statuses[]=trim(stream_get_contents($pipes[1])); $errors=stream_get_contents($pipes[2]); fclose($pipes[1]);fclose($pipes[2]);
        if (proc_close($process)!==0 || trim($errors)!=='') throw new RuntimeException('Fallo del proceso de concurrencia');
    }
    sort($statuses);
    if ($statuses!==['200','409'] || count($store->get('service',$opened['id'])['lines'])!==1 || $store->get('stock',$stock)['quantity']!==7) throw new RuntimeException('La concurrencia duplicó pedido o consumo');
    echo "OK: dos procesos y conexiones independientes; una confirmación y un conflicto, sin doble consumo.\n";
    echo "OK: suite ejecutada también en MySQL/MariaDB, en una base nueva con datos ficticios.\n";
} finally {
    $opsDb=null;
    // Solo se retira la base aleatoria creada en este proceso, nunca la del negocio.
    if ($created) $business->exec('DROP DATABASE `'.$testName.'`');
}
