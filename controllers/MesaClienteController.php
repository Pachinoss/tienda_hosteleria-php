<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../models/AvisoMesaModel.php';

final class MesaClienteController {
    public function panel(): void {
        header('Cache-Control: no-store');
        $numero = (int)($_GET['mesa'] ?? $_SESSION['mesa_cliente'] ?? 0);
        $mesaValida = false;
        try {
            $db = (new Database())->getConnection();
            if (!$db instanceof PDO) throw new RuntimeException();
            $q = $db->prepare('SELECT numero FROM mesas WHERE numero = ?');
            $q->execute([$numero]);
            $mesaValida = (bool)$q->fetchColumn();
            if (!$mesaValida) http_response_code(404);
        } catch (Throwable $e) { http_response_code(503); }
        require __DIR__.'/../views/mesa.php';
    }

    public function api(): void {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $op = $_GET['op'] ?? '';
        $privado = in_array($op, ['pendientes','atender'], true);
        try {
            if ($privado && ($_SESSION['logueado'] ?? false) !== true) { http_response_code(401); throw new InvalidArgumentException('Accede de nuevo a caja.'); }
            $method = $op === 'pendientes' ? 'GET' : 'POST';
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) { http_response_code(405); header('Allow: '.$method); throw new InvalidArgumentException('Método no permitido.'); }
            if ($method === 'POST' && !validarTokenCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { http_response_code(403); throw new InvalidArgumentException('Actualiza la página y vuelve a intentarlo.'); }
            $body = $method === 'POST' ? json_decode(file_get_contents('php://input'), true, 16, JSON_THROW_ON_ERROR) : [];
            if (!is_array($body)) throw new InvalidArgumentException('Solicitud no válida.');
            $db = (new Database())->getConnection();
            if (!$db instanceof PDO) throw new RuntimeException();
            $model = new AvisoMesaModel($db);
            $ops = OperacionesApp::enabled() && $privado ? OperacionesApp::domain() : null;
            $actor = $ops ? $ops->actor($_SESSION) : null;
            if ($actor && !in_array($actor['role'], ['gerente','caja','sala'], true)) { http_response_code(403); throw new InvalidArgumentException('No tienes permisos para gestionar avisos.'); }
            if ($op === 'pendientes') {
                $avisos = $model->pendientes();
                if ($ops) foreach ($ops->adminState($actor)['notices'] ?? [] as $aviso) {
                    if (in_array($aviso['state'], ['solicitado','recibido'], true)) $avisos[] = $aviso + ['source'=>'ops'];
                }
                $result = ['avisos'=>$avisos];
            } elseif ($op === 'solicitar') {
                $mesa = filter_var($body['mesa'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                if (!$mesa || $mesa !== (int)($_SESSION['mesa_cliente'] ?? 0)) throw new InvalidArgumentException('Escanea de nuevo el QR de tu mesa.');
                $result = $model->solicitar($mesa, (string)($body['tipo'] ?? ''));
            } elseif ($op === 'atender') {
                $id = (string)($body['id'] ?? '');
                if (($body['source'] ?? '') === 'ops' && $ops) {
                    $aviso = null;
                    foreach ($ops->adminState($actor)['notices'] ?? [] as $n) if ($n['id'] === $id) $aviso = $n;
                    if (!$aviso) throw new InvalidArgumentException('Aviso no encontrado.');
                    if ($aviso['state'] === 'solicitado') $ops->execute('notice.state', ['id'=>$id,'state'=>'recibido'], $actor, bin2hex(random_bytes(16)));
                    if (in_array($aviso['state'], ['solicitado','recibido'], true)) $ops->execute('notice.state', ['id'=>$id,'state'=>'resuelto'], $actor, bin2hex(random_bytes(16)));
                } elseif (($body['source'] ?? '') === 'mesa') $model->atender($id);
                else throw new InvalidArgumentException('Aviso no válido.');
                $result = [];
            } else throw new InvalidArgumentException('Acción no válida.');
            echo json_encode(['success'=>true] + $result, JSON_UNESCAPED_UNICODE);
        } catch (InvalidArgumentException|JsonException $e) {
            if (http_response_code() < 400) http_response_code(422);
            echo json_encode(['success'=>false,'error'=>$e instanceof JsonException ? 'Solicitud no válida.' : $e->getMessage()]);
        } catch (Throwable $e) {
            http_response_code(503);
            error_log('avisos_mesa: servicio no disponible; comprobar instalación');
            echo json_encode(['success'=>false,'error'=>'No se pudo confirmar la solicitud. Inténtalo de nuevo o avisa al personal.']);
        }
    }
}
