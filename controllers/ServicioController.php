<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ServicioPanelModel.php';

class ServicioController {
    public function estado(): void {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (($_SESSION['logueado'] ?? false) !== true) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'La sesión de gestión ha caducado.']);
            return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            echo json_encode(['success' => false, 'error' => 'Método no permitido.']);
            return;
        }
        try {
            $db = (new Database())->getConnection();
            if (!$db instanceof PDO) throw new RuntimeException('Conexión no disponible');
            echo json_encode((new ServicioPanelModel($db))->obtener(), JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            error_log('panel_servicio: consulta no disponible');
            http_response_code(503);
            echo json_encode(['success' => false, 'error' => 'No se pudo actualizar el servicio.']);
        }
    }
}
