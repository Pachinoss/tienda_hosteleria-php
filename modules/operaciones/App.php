<?php
declare(strict_types=1);
require_once __DIR__.'/Domain.php';
require_once __DIR__.'/../../config/database.php';

final class OperacionesApp {
    public static function enabled(): bool { return appEnv('OPERACIONES_ENABLED')==='1'; }
    public static function domain(): OperacionesDomain {
        // La conexión SQLite solo existe en el entorno explícito de ensayo.
        $testFile=appEnv('OPS_TEST_DB');
        if (appEnv('APP_ENV')==='test' && is_string($testFile) && $testFile!=='') {
            $parent=realpath(dirname($testFile)); $temp=realpath(sys_get_temp_dir());
            if (!$parent || !$temp || strcasecmp($parent,$temp)!==0 || !preg_match('/^localqr_ops_[a-z0-9_]+\.sqlite$/D',basename($testFile))) throw new OperacionesError('Base de ensayo no válida.',503);
            $db=new PDO('sqlite:'.$testFile); $db->exec('PRAGMA busy_timeout=8000');
        } else $db=(new Database())->getConnection();
        if (!$db instanceof PDO) throw new OperacionesError('La base de datos no está disponible.',503);
        $store=new OperacionesStore($db);
        if (!$store->ready()) throw new OperacionesError('Falta instalar la ampliación. La caja clásica sigue disponible.',503);
        return new OperacionesDomain($store);
    }
    public static function run(bool $api=false): void {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        if ($api) { self::api(); return; }
        if (!self::enabled()) {
            header('Location: index.php?action=modo_caja');
            return;
        }
        $title='Operaciones · Local QR';
        $admin=($_GET['view'] ?? '')==='admin';
        if ($admin && ($_SESSION['logueado'] ?? false)!==true) { header('Location: index.php?action=login'); return; }
        $token=generarTokenCsrf();
        require __DIR__.'/view.php';
    }
    private static function api(): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            if (!self::enabled()) throw new OperacionesError('La ampliación está preparada pero aún no se ha activado en la configuración.',503);
            $ops=self::domain();
            $_SESSION['qr_client'] ??= bin2hex(random_bytes(32));
            $method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
            if ($method==='GET') {
                if (($_GET['view'] ?? '')==='admin') $data=$ops->adminState($ops->actor($_SESSION));
                else {
                    try { $data=$ops->publicState($_SESSION['qr_member'] ?? ''); }
                    catch (OperacionesError $e) {
                        if (!in_array($e->status,[401,403],true)) throw $e;
                        unset($_SESSION['qr_member']); $data=$ops->publicState(''); $data['session_message']=$e->getMessage();
                    }
                }
                echo json_encode(['success'=>true,'data'=>$data],JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE); return;
            }
            if ($method!=='POST') { header('Allow: GET, POST'); throw new OperacionesError('Método no permitido.',405); }
            if (!validarTokenCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) throw new OperacionesError('Actualiza la página para renovar el formulario.',403);
            if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>65536) throw new OperacionesError('La solicitud es demasiado grande.',413);
            $body=json_decode(file_get_contents('php://input'),true,64,JSON_THROW_ON_ERROR);
            if (!is_array($body) || !is_string($body['command'] ?? null) || !is_array($body['data'] ?? null)) throw new OperacionesError('Solicitud no válida.');
            $now=time(); $rate=$_SESSION['qr_rate'] ?? ['start'=>$now,'count'=>0];
            if ($now-$rate['start']>=60) $rate=['start'=>$now,'count'=>0];
            $rate['count']++; $_SESSION['qr_rate']=$rate;
            if ($rate['count']>120) throw new OperacionesError('Demasiadas solicitudes. Espera un minuto.',429);
            $staffCommands=['staff.save','role.save','product.save','settings.save','stock.save','stock.adjust','slot.save','service.open','service.rotate','line.state','line.cancel','notice.state','pay','refund','customer.create','reward.redeem','pickup.state'];
            $actor=in_array($body['command'],$staffCommands,true) ? $ops->actor($_SESSION) : null;
            $result=$ops->execute($body['command'],$body['data'],$actor,(string)($body['key'] ?? ''),$_SESSION['qr_member'] ?? '',$_SESSION['qr_client']);
            if (isset($result['token'])) { $_SESSION['qr_member']=$result['token']; unset($result['token']); }
            echo json_encode(['success'=>true,'result'=>$result],JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (OperacionesError $e) { http_response_code($e->status); echo json_encode(['success'=>false,'error'=>$e->getMessage()]); }
        catch (JsonException $e) { http_response_code(422); echo json_encode(['success'=>false,'error'=>'Revisa los datos enviados.']); }
        catch (Throwable $e) { error_log('operaciones: fallo interno; revisar registro y entorno de ensayo'); http_response_code(503); echo json_encode(['success'=>false,'error'=>'No se pudo completar la operación. Se ha conservado el estado anterior.']); }
    }
}
