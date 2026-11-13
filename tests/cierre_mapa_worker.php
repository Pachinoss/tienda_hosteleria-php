<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';require __DIR__.'/../models/CierreCajaModel.php';
if(!preg_match('/^localqr_caja_test_[a-f0-9]{16}$/D',$argv[1]??''))throw new RuntimeException('Solo bases efímeras de ensayo');
[$dsn,$user,$password]=Database::connectionOptions();$dsn=preg_replace('/;dbname=[a-zA-Z0-9_]+;/',';dbname='.$argv[1].';',$dsn,1,$replacements);
if($replacements!==1)throw new RuntimeException('No se pudo aislar el proceso');
$db=new PDO($dsn,$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
try{$result=(new CierreCajaModel($db))->cerrar($argv[2],'2026-11-12',fn()=>base64_encode("%PDF-1.4\nCierre ficticio de concurrencia\n%%EOF"));echo json_encode(['status'=>200,'id'=>$result['cierre_id']]);}
catch(CierreCajaError $e){echo json_encode(['status'=>$e->status]);}
