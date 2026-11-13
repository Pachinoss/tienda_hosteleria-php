<?php
require_once __DIR__.'/../models/MapaMesasModel.php';

final class MapaMesasController {
    public function responder(bool $save): void {
        header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
        try {
            if(($_SESSION['logueado'] ?? false)!==true)throw new MapaMesasError('Accede de nuevo a gestión.',401);
            if(!empty($_SESSION['qr_staff'])) {
                $actor=OperacionesApp::domain()->actor($_SESSION);
                if($save && $actor['role']!=='gerente')throw new MapaMesasError('Solo el administrador puede editar el plano.',403);
            }
            if(($_SERVER['REQUEST_METHOD'] ?? 'GET')!==($save?'POST':'GET')){header('Allow: '.($save?'POST':'GET'));throw new MapaMesasError('Método no permitido.',405);}
            if($save && !validarTokenCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))throw new MapaMesasError('Actualiza la página para renovar el formulario.',403);
            $db=(new Database())->getConnection();if(!$db)throw new MapaMesasError('La base de datos no está disponible.',503);
            $model=new MapaMesasModel($db);
            if($save){
                if((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>65536)throw new MapaMesasError('El plano es demasiado grande.',413);
                $data=json_decode(file_get_contents('php://input'),true,64,JSON_THROW_ON_ERROR);
                if(!is_array($data)||!is_int($data['version'] ?? null)||!is_array($data['mesas'] ?? null))throw new MapaMesasError('Datos de mapa no válidos.');
                $answer=$model->guardar($data['version'],$data['mesas']);
            }else$answer=$model->obtener();
            echo json_encode($answer,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        }catch(MapaMesasError|OperacionesError $e){http_response_code($e->status);echo json_encode(['success'=>false,'error'=>$e->getMessage()]);}
        catch(JsonException $e){http_response_code(422);echo json_encode(['success'=>false,'error'=>'Datos de mapa no válidos.']);}
        catch(Throwable $e){error_log('mapa_mesas: operación no disponible');http_response_code(503);echo json_encode(['success'=>false,'error'=>'No se ha podido confirmar el mapa. Actualiza para comprobar la distribución guardada y revisa la instalación SQL si es la primera vez.']);}
    }
}
