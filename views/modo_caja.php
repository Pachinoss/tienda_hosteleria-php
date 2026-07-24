<?php
/**
 * Controlador y Vista del Modo Caja (POS)
 * Maneja tanto las peticiones AJAX en segundo plano como el renderizado de la interfaz HTML.
 */

ob_start();

if (isset($_GET['pos_action'])) {
    require_once 'config/database.php';
    require_once 'models/MesaModel.php';
    require_once 'controllers/productoController.php';
    
    $database = new Database();
    $db = $database->getConnection(); 

    $mesaModel = new MesaModel($db);
    $controller = new ProductoController();
    $productoModel = $controller->getProducto();

    /**
     * ACCIÓN: Seleccionar Mesa
     */
    if ($_GET['pos_action'] == 'seleccionar_mesa') {
        $mesa_id = $_GET['id'];
        $stmt = $db->prepare("SELECT estado FROM mesas WHERE id = ?");
        $stmt->execute([$mesa_id]);
        if ($stmt->fetchColumn() == 'libre') {
            $mesaModel->cambiarEstado($mesa_id, 'ocupada');
        }
        $_SESSION['mesa_id'] = $mesa_id; 
        
        ob_end_clean(); 
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }

    /**
     * ACCIÓN: Liberar o Cobrar Mesa
     */
    if ($_GET['pos_action'] == 'liberar_mesa' || $_GET['pos_action'] == 'cobrar_mesa') {
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        
        ob_end_clean();
        header('Content-Type: application/json');
        
        if ($mesa_id) {
            $mesaModel->liberar($mesa_id);
            unset($_SESSION['pedidos_mesas'][$mesa_id]);
            unset($_SESSION['mesa_id']);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No hay mesa seleccionada']);
        }
        exit;
    }

    /**
     * ACCIÓN: Añadir a Mesa
     */
    if ($_GET['pos_action'] == 'add_a_mesa') {
        $producto_id = $_GET['id'];
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        
        if (!$mesa_id) { 
            ob_end_clean();
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Selecciona mesa']); 
            exit; 
        }

        $productoModel->id = $producto_id;
        $productoModel->leerUno();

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
                'nombre' => $productoModel->nombre, 
                'precio' => $productoModel->precio, 
                'cantidad' => 1
            ];
        }

        $total_mesa = 0;
        foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $item) {
            $total_mesa += ($item['precio'] * $item['cantidad']);
        }
        
        $mesaModel->actualizarTotal($mesa_id, $total_mesa); 

        ob_start();
        foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $item): ?>
            <tr>
                <td class="small ps-2"><?php echo htmlspecialchars($item['nombre']); ?></td>
                <td class="text-center">x<?php echo $item['cantidad']; ?></td>
                <td class="text-end pe-2">€<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?></td>
                <td class="text-center"><button class="btn btn-sm btn-outline-danger quitar-item" data-id="<?php echo $item['id']; ?>"><i class="fas fa-times"></i></button></td>
            </tr>
        <?php endforeach;
        $ticket_html = ob_get_clean(); 
        
        ob_end_clean(); 
        header('Content-Type: application/json');
        echo json_encode(['ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2) ]);
        exit;
    }

    /**
     * ACCIÓN: Quitar de Mesa
     */
    if ($_GET['pos_action'] == 'quitar_de_mesa') {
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
            
            $mesaModel->actualizarTotal($mesa_id, $total_mesa);

            ob_start();
            if (!empty($_SESSION['pedidos_mesas'][$mesa_id])) {
                foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $item): ?>
                    <tr>
                        <td class="small ps-2"><?php echo htmlspecialchars($item['nombre']); ?></td>
                        <td class="text-center">x<?php echo $item['cantidad']; ?></td>
                        <td class="text-end pe-2">€<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?></td>
                        <td class="text-center"><button class="btn btn-sm btn-outline-danger quitar-item" data-id="<?php echo $item['id']; ?>"><i class="fas fa-times"></i></button></td>
                    </tr>
                <?php endforeach;
            } else {
                echo '<tr><td colspan="4" class="text-center text-secondary small py-3">Mesa vacía</td></tr>';
            }
            $ticket_html = ob_get_clean();
            
            ob_end_clean();
            header('Content-Type: application/json');
            echo json_encode(['ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2)]);
        }
        exit;
    }
}

ob_end_clean(); 

require_once 'config/database.php';
require_once 'models/MesaModel.php';
require_once 'controllers/productoController.php';

$controller = new ProductoController();
$productoModel = $controller->getProducto(); 

$stmt = $productoModel->leerTodos();
$stmtMesas = (new MesaModel((new Database())->getConnection()))->leerTodas();
$mesa_activa_id = $_SESSION['mesa_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modo Caja - El Buen Gusto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="views/public/style.css">
</head>
<body>

    <div class="top-bar">
        <div class="d-flex align-items-center gap-3">
            <span class="text-warning fw-bold fs-5"><i class="fas fa-cash-register"></i> CAJA</span>
            <span class="text-secondary" id="reloj"></span>
        </div>
        <a href="index.php" class="btn btn-outline-danger btn-sm"><i class="fas fa-sign-out-alt me-1"></i> Salir</a>
    </div>

    <div class="pos-container">
        
        <div class="col-productos">
            <div class="categorias-bar">
                <button class="cat-btn active" onclick="filtrar('todos', this)">Todos</button>
                <button class="cat-btn" onclick="filtrar('platos_principales', this)">Platos</button>
                <button class="btn btn-outline-secondary cat-btn" onclick="filtrar('desayunos', this)">Desayunos</button>
                <button class="btn btn-outline-secondary cat-btn" onclick="filtrar('sopas', this)">Sopas</button>
                <button class="btn btn-outline-secondary cat-btn" onclick="filtrar('arroces', this)">Arroces</button>
                <button class="btn btn-outline-secondary cat-btn" onclick="filtrar('refrescos', this)">Refrescos</button>
                <button class="btn btn-outline-secondary cat-btn" onclick="filtrar('jugos', this)">Jugos</button>
                <button class="btn btn-outline-secondary cat-btn" onclick="filtrar('postres', this)">Postres</button>
                <button class="btn btn-outline-secondary cat-btn" onclick="filtrar('panaderia', this)">Panadería</button>
            </div>
            <div class="grid-productos">
                <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): 
                    extract($row); 
                    $url_imagen = empty($row['imagen']) ? "https://via.placeholder.com/400x300?text=Sin+Img" : $row['imagen']; 
                ?>
                    <div class="card card-caja" data-categoria="<?php echo strtolower($row['categoria']); ?>">
                        <img src="<?php echo $url_imagen; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($row['nombre']); ?>">
                        <div class="card-body">
                            <p class="nombre card-title"><?php echo htmlspecialchars($row['nombre']); ?></p>
                            <div class="precio">€<?php echo number_format($row['precio'], 2); ?></div>
                            <button type="button" data-id="<?php echo $row['id']; ?>" class="btn btn-dark w-100 btn-add-caja">
                                <i class="fas fa-plus"></i> Añadir
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="col-calculadora">
            <div class="ticket-header">
                <i class="fas fa-receipt me-1"></i> MESA <?php echo $mesa_activa_id ? 'Nº ' . $mesa_activa_id : '(Selecciona una)' ?>
            </div>
            <div class="ticket-body">
                <table class="table table-sm mb-0">
                    <tbody id="ticket-items">
                        <?php 
                        if ($mesa_activa_id && isset($_SESSION['pedidos_mesas'][$mesa_activa_id])) {
                            foreach ($_SESSION['pedidos_mesas'][$mesa_activa_id] as $item): ?>
                                <tr>
                                    <td class="small ps-2"><?php echo htmlspecialchars($item['nombre']); ?></td>
                                    <td class="text-center">x<?php echo $item['cantidad']; ?></td>
                                    <td class="text-end pe-2">€<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?></td>
                                    <td class="text-center"><button class="btn btn-sm btn-outline-danger quitar-item" data-id="<?php echo $item['id']; ?>"><i class="fas fa-times"></i></button></td>
                                </tr>
                            <?php endforeach;
                        } else { ?>
                            <tr><td colspan="4" class="text-center text-secondary small py-5">Pulsa una mesa para comenzar</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <div class="ticket-total">
                <span>TOTAL:</span>
                <span id="ticket-total-amount">
                    <?php 
                        $total_inicio = 0;
                        if ($mesa_activa_id && isset($_SESSION['pedidos_mesas'][$mesa_activa_id])) {
                            foreach ($_SESSION['pedidos_mesas'][$mesa_activa_id] as $item) {
                                $total_inicio += ($item['precio'] * $item['cantidad']);
                            }
                        }
                        echo '€' . number_format($total_inicio, 2);
                    ?>
                </span>
            </div>

            <div class="p-2 bg-dark border-top border-secondary d-flex gap-2">
                <button type="button" id="btn-cobrar" class="btn btn-success flex-grow-1 fw-bold py-2 text-uppercase shadow-sm" style="font-size: 0.8rem;">
                    <i class="fas fa-cash-register me-1"></i> Cobrar
                </button>
                <button type="button" id="btn-liberar" class="btn btn-outline-danger flex-grow-1 fw-bold py-2 text-uppercase shadow-sm" style="font-size: 0.8rem;">
                    <i class="fas fa-chair me-1"></i> Liberar Mesa
                </button>
            </div>

            <div class="calc-area">
                <input type="text" id="calc-display" class="calc-display" value="0" disabled>
                <div class="calc-grid">
                    <button class="calc-btn calc-borrar" onclick="limpiar()">C</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('(')">(</button>
                    <button class="btn btn-outline-secondary" onclick="añadir(')')">)</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('/')">/</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('7')">7</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('8')">8</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('9')">9</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('*')">x</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('4')">4</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('5')">5</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('6')">6</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('-')">-</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('1')">1</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('2')">2</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('3')">3</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('+')">+</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('0')" style="grid-column: span 2;">0</button>
                    <button class="btn btn-outline-secondary" onclick="añadir('.')">.</button>
                    <button class="calc-btn calc-igual" onclick="calcular()">=</button>
                </div>
            </div>
        </div>

        <div class="col-mesas">
            <h6 class="text-uppercase text-warning text-center mb-3" style="letter-spacing:2px; font-size:0.8rem;"><i class="fas fa-chair me-1"></i> Mesas</h6>
            <?php while ($mesa = $stmtMesas->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="mesa-card <?php echo $mesa['estado']; ?> <?php echo ($mesa['id'] == $mesa_activa_id) ? 'seleccionada' : ''; ?>" data-id="<?php echo $mesa['id']; ?>">
                    <p class="mesa-numero">Mesa <?php echo $mesa['numero']; ?></p>
                    <p class="mesa-estado text-<?php echo $mesa['estado'] == 'libre' ? 'success' : 'danger'; ?>">
                        <?php echo ucfirst($mesa['estado']); ?>
                    </p>
                    <?php if($mesa['estado'] == 'ocupada'): ?>
                        <p class="mesa-total">€<?php echo number_format($mesa['pedido_total'], 2); ?></p>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- MODAL DE CONFIRMACIÓN POS -->
    <div class="modal fade" id="modalConfirmacionPos" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content text-center border-0 shadow-lg" style="background-color: #2c3e50; color: white;">
                <div class="modal-body p-4">
                    <i class="fas fa-question-circle text-warning mb-3" style="font-size: 3rem;"></i>
                    <h5 class="fw-bold mb-3" id="texto-confirmacion-pos">¿Estás seguro?</h5>
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <button type="button" class="btn btn-outline-light px-3" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-warning px-3 fw-bold" id="btn-confirmar-accion-pos">Sí, proceder</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL DE NOTIFICACIÓN POS -->
    <div class="modal fade" id="modalNotificacionPos" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content text-center border-0 shadow-lg" style="background-color: #2c3e50; color: white;">
                <div class="modal-body p-4">
                    <div id="notif-pos-icono" class="mb-3"></div>
                    <h5 class="fw-bold mb-4" id="notif-pos-mensaje"></h5>
                    <button type="button" class="btn btn-warning fw-bold px-4" data-bs-dismiss="modal">Aceptar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="views/public/main.js"></script>
</body>
</html>