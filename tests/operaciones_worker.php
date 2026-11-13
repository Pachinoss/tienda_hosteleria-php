<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/../config/database.php';
require __DIR__.'/../modules/operaciones/Domain.php';
if (!preg_match('/^localqr_ops_test_[a-f0-9]{16}$/D',$argv[1] ?? '')) throw new RuntimeException('Solo admite bases efímeras de ensayo');
[$dsn,$user,$password]=Database::connectionOptions();
$dsn=preg_replace('/;dbname=[a-zA-Z0-9_]+;/',';dbname='.$argv[1].';',$dsn,1,$replacements);
if ($replacements!==1) throw new RuntimeException('No se pudo aislar el proceso');
$db=new PDO($dsn,$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$ops=new OperacionesDomain(new OperacionesStore($db));
try { $ops->execute('order.send',['version'=>(int)$argv[3]],null,bin2hex(random_bytes(16)),$argv[2]); echo '200'; }
catch (OperacionesError $e) { echo (string)$e->status; }
