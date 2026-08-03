<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/MesaModel.php';
require_once __DIR__ . '/../models/PedidoModel.php';
require_once __DIR__ . '/../models/producto.php';

class PosController {
    private $db;
    private $mesaModel;
    private $productoModel;
    private $pedidoModel;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->mesaModel = new MesaModel($this->db);
        $this->productoModel = new Producto($this->db);
        $this->pedidoModel = new PedidoModel($this->db);
    }

    private function ticketHtml($mesa_id) {
        ob_start();
        $items = $this->pedidoModel->listarPorMesa($mesa_id);
        if (!empty($items)) {
            foreach ($items as $item): ?>
                <tr>
                    <td class="small ps-2"><?php echo htmlspecialchars($item['nombre']); ?></td>
                    <td class="text-center">x<?php echo $item['cantidad']; ?></td>
                    <td class="text-end pe-2">€<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?></td>
                    <td class="text-center"><button class="btn btn-sm btn-outline-danger quitar-item" data-id="<?php echo htmlspecialchars($item['producto_id']); ?>"><i class="fas fa-times"></i></button></td>
                </tr>
            <?php endforeach;
        } else {
            echo '<tr><td colspan="4" class="text-center text-secondary small py-3">Mesa vacía</td></tr>';
        }
        return ob_get_clean();
    }

    public function estadoPos() {
        $mesas = [];
        $stmt = $this->mesaModel->leerTodas();
        while ($mesa = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $mesas[] = [
                'id' => (int)$mesa['id'],
                'numero' => (int)$mesa['numero'],
                'estado' => $mesa['estado'],
                'pedido_total' => $mesa['pedido_total'],
            ];
        }

        $mesa_id = $_SESSION['mesa_id'] ?? null;
        $ticket_html = null;
        $total_mesa = null;
        if ($mesa_id) {
            $items = $this->pedidoModel->listarPorMesa($mesa_id);
            $ticket_html = !empty($items) ? $this->ticketHtml($mesa_id) : null;
            $total_mesa = number_format($this->pedidoModel->totalPorMesa($mesa_id), 2);
        }

        header('Content-Type: application/json');
        echo json_encode([
            'mesas' => $mesas,
            'ticket_html' => $ticket_html,
            'total_mesa' => $total_mesa,
            'mesa_activa' => $mesa_id,
            'ultimo_pedido_cliente' => $this->pedidoModel->ultimoPedidoCliente(),
        ]);
        exit;
    }

    public function seleccionarMesa() {
        $mesa_id = $_GET['id'];
        $stmt = $this->db->prepare("SELECT estado FROM mesas WHERE id = ?");
        $stmt->execute([$mesa_id]);
        if ($stmt->fetchColumn() == 'libre') {
            $this->mesaModel->cambiarEstado($mesa_id, 'ocupada');
        }
        $_SESSION['mesa_id'] = $mesa_id;

        $ticket_html = $this->ticketHtml($mesa_id);
        $total_mesa = $this->pedidoModel->totalPorMesa($mesa_id);

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2)]);
        exit;
    }

    public function liberarMesa() {
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        header('Content-Type: application/json');

        if ($mesa_id) {
            $this->pedidoModel->eliminarPorMesa($mesa_id);
            $this->mesaModel->liberar($mesa_id);
            unset($_SESSION['mesa_id']);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No hay mesa seleccionada']);
        }
        exit;
    }

    public function cobrarMesa() {
        $this->liberarMesa();
    }

    public function addAMesa() {
        $producto_id = $_GET['id'];
        $mesa_id = $_SESSION['mesa_id'] ?? null;

        if (!$mesa_id) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Selecciona mesa']);
            exit;
        }

        $this->productoModel->id = $producto_id;
        $this->productoModel->leerUno();

        $this->pedidoModel->agregar(
            $mesa_id,
            (int)$producto_id,
            (string)$this->productoModel->nombre,
            (float)$this->productoModel->precio,
            1,
            'caja'
        );

        $this->mesaModel->cambiarEstado($mesa_id, 'ocupada');
        $total_mesa = $this->pedidoModel->totalPorMesa($mesa_id);
        $this->mesaModel->actualizarTotal($mesa_id, $total_mesa);

        $ticket_html = $this->ticketHtml($mesa_id);

        header('Content-Type: application/json');
        echo json_encode(['ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2)]);
        exit;
    }

    public function quitarDeMesa() {
        $producto_id = $_GET['id'];
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        header('Content-Type: application/json');

        if (!$mesa_id) {
            echo json_encode(['error' => 'No hay mesa seleccionada']);
            exit;
        }

        $this->pedidoModel->disminuir($mesa_id, (int)$producto_id);

        $items = $this->pedidoModel->listarPorMesa($mesa_id);
        if (empty($items)) {
            $this->pedidoModel->eliminarPorMesa($mesa_id);
            $this->mesaModel->liberar($mesa_id);
            $_SESSION['mesa_id'] = null;
            $ticket_html = '<tr><td colspan="4" class="text-center text-secondary small py-3">Mesa vacía</td></tr>';
            $total_mesa = 0;
        } else {
            $total_mesa = $this->pedidoModel->totalPorMesa($mesa_id);
            $this->mesaModel->actualizarTotal($mesa_id, $total_mesa);
            $ticket_html = $this->ticketHtml($mesa_id);
        }

        echo json_encode(['ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2)]);
        exit;
    }
}
