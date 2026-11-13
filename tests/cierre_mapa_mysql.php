<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';
$business=(new Database())->getConnection();if(!$business)throw new RuntimeException('No se pudo preparar el ensayo');
$testName='localqr_caja_test_'.bin2hex(random_bytes(8));$created=false;
try{
    if(!preg_match('/^localqr_caja_test_[a-f0-9]{16}$/D',$testName))throw new LogicException('Nombre fuera del espacio de ensayo');
    $business->exec('CREATE DATABASE `'.$testName.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_bin');$created=true;
    [$dsn,$user,$password]=Database::connectionOptions();$dsn=preg_replace('/;dbname=[a-zA-Z0-9_]+;/',';dbname='.$testName.';',$dsn,1,$replacements);
    if($replacements!==1)throw new RuntimeException('No se pudo aislar la conexión');
    $cajaTestDb=new PDO($dsn,$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    if($cajaTestDb->query('SELECT DATABASE()')->fetchColumn()!==$testName)throw new RuntimeException('Base fuera del ensayo');
    $sql=preg_replace('/^--.*$/m','',file_get_contents(__DIR__.'/../database/sql/cierre_y_mapa_workbench.sql'));
    for($pass=0;$pass<2;$pass++)foreach(explode(';',$sql)as$statement)if(trim($statement)!==''){
        $statement=trim($statement);
        if(str_starts_with($statement,'SELECT')){$q=$cajaTestDb->query($statement);$q->fetchAll();$q->closeCursor();}else$cajaTestDb->exec($statement);
    }
    require __DIR__.'/cierre_mapa.php';
    $before=(int)$cajaTestDb->query('SELECT COUNT(*) FROM cierres_caja')->fetchColumn();
    $cajaTestDb->exec("INSERT INTO ventas(mesa_id,producto_id,nombre,precio,cantidad,creado_en) VALUES(1,1,'Venta ficticia concurrente',22.00,1,'2026-11-12 15:00:00')");
    $key='cierre_concurrente_0001';$children=[];
    for($i=0;$i<2;$i++){
        $process=proc_open([PHP_BINARY,__DIR__.'/cierre_mapa_worker.php',$testName,$key],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($process))throw new RuntimeException('No se pudo iniciar el proceso');fclose($pipes[0]);$children[]=[$process,$pipes];
    }
    $ids=[];foreach($children as[$process,$pipes]){
        $body=stream_get_contents($pipes[1]);$errors=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        if(proc_close($process)!==0||trim($errors)!=='')throw new RuntimeException('Fallo del proceso independiente');
        $response=json_decode($body,true,512,JSON_THROW_ON_ERROR);if($response['status']!==200)throw new RuntimeException('No recuperó el cierre concurrente');$ids[]=$response['id'];
    }
    cajaCheck($ids[0]===$ids[1]&&(int)$cajaTestDb->query('SELECT COUNT(*) FROM cierres_caja')->fetchColumn()===$before+1,'Dos cierres para el mismo intento');
    cajaCheck((int)$cajaTestDb->query('SELECT COUNT(*) FROM ventas')->fetchColumn()===2,'El cierre concurrente borró filas de otro día');
    echo "OK: SQL Workbench repetible y cierre concurrente en dos procesos MySQL/MariaDB, con un único PDF archivado.\n";
}finally{$cajaTestDb=null;if($created)$business->exec('DROP DATABASE `'.$testName.'`');}
