<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/MesaModel.php';
require_once __DIR__ . '/../models/producto.php';

class PosController {
    private $db;
    private $mesaModel;
    private $productoModel;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->mesaModel = new MesaModel($this->db);
        $this->productoModel = new Producto($this->db);
    }

    public function seleccionarMesa() {
        $mesa_id = $_GET['id'];
        $stmt = $this->db->prepare("SELECT estado FROM mesas WHERE id = ?");
        $stmt->execute([$mesa_id]);
        if ($stmt->fetchColumn() == 'libre') {
            $this->mesaModel->cambiarEstado($mesa_id, 'ocupada');
        }
        $_SESSION['mesa_id'] = $mesa_id;

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }

    public function liberarMesa() {
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        header('Content-Type: application/json');

        if ($mesa_id) {
            $this->mesaModel->liberar($mesa_id);
            unset($_SESSION['pedidos_mesas'][$mesa_id]);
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

        if (!isset($_SESSION['pedidos_mesas'][$mesa_id])) $_SESSION['pedidos_mesas'][$mesa_id] = array();

        $found = false;
        foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $key => $item) {
            if ($item['id'] == $producto_id) {
                $_SESSION['pedidos_mesas'][$mesa_id][$key]['cantidad']++;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $_SESSION['pedidos_mesas'][$mesa_id][] = [
                'id' => $producto_id,
                'nombre' => $this->productoModel->nombre,
                'precio' => $this->productoModel->precio,
                'cantidad' => 1
            ];
        }

        $total_mesa = 0;
        foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $item) {
            $total_mesa += ($item['precio'] * $item['cantidad']);
        }
        $this->mesaModel->actualizarTotal($mesa_id, $total_mesa);

        ob_start();
        foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $item): ?>
            <tr>
                <td class="small ps-2"><?php echo htmlspecialchars($item['nombre']); ?></td>
                <td class="text-center">x<?php echo $item['cantidad']; ?></td>
                <td class="text-end pe-2">€<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?></td>
                <td class="text-center"><button class="btn btn-sm btn-outline-danger quitar-item" data-id="<?php echo htmlspecialchars($item['id']); ?>"><i class="fas fa-times"></i></button></td>
            </tr>
        <?php endforeach;
        $ticket_html = ob_get_clean();

        header('Content-Type: application/json');
        echo json_encode(['ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2)]);
        exit;
    }

    public function quitarDeMesa() {
        $producto_id = $_GET['id'];
        $mesa_id = $_SESSION['mesa_id'] ?? null;

        if ($mesa_id && isset($_SESSION['pedidos_mesas'][$mesa_id])) {
            foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $key => $item) {
                if ($item['id'] == $producto_id) {
                    if ($item['cantidad'] > 1) {
                        $_SESSION['pedidos_mesas'][$mesa_id][$key]['cantidad']--;
                    } else {
                        unset($_SESSION['pedidos_mesas'][$mesa_id][$key]);
                    }
                    break;
                }
            }

            $total_mesa = 0;
            if (empty($_SESSION['pedidos_mesas'][$mesa_id])) {
                unset($_SESSION['pedidos_mesas'][$mesa_id]);
                $_SESSION['mesa_id'] = null;
            } else {
                foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $item) {
                    $total_mesa += ($item['precio'] * $item['cantidad']);
                }
            }
            $this->mesaModel->actualizarTotal($mesa_id, $total_mesa);

            ob_start();
            if (!empty($_SESSION['pedidos_mesas'][$mesa_id])) {
                foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $item): ?>
                    <tr>
                        <td class="small ps-2"><?php echo htmlspecialchars($item['nombre']); ?></td>
                        <td class="text-center">x<?php echo $item['cantidad']; ?></td>
                        <td class="text-end pe-2">€<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?></td>
                        <td class="text-center"><button class="btn btn-sm btn-outline-danger quitar-item" data-id="<?php echo htmlspecialchars($item['id']); ?>"><i class="fas fa-times"></i></button></td>
                    </tr>
                <?php endforeach;
            } else {
                echo '<tr><td colspan="4" class="text-center text-secondary small py-3">Mesa vacía</td></tr>';
            }
            $ticket_html = ob_get_clean();

            header('Content-Type: application/json');
            echo json_encode(['ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2)]);
        }
        exit;
    }
}
