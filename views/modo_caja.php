<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: index.php");
    exit;
}
$BASE_DIR = dirname(__DIR__);
require_once $BASE_DIR . '/config/load_env.php';
require_once $BASE_DIR . '/config/helpers.php';
require_once $BASE_DIR . '/config/database.php';
require_once $BASE_DIR . '/models/MesaModel.php';
require_once $BASE_DIR . '/models/PedidoModel.php';
require_once $BASE_DIR . '/controllers/productoController.php';

$controller = new ProductoController();
$productoModel = $controller->getProducto(); 

$stmt = $productoModel->leerTodos();
$db_mesas = (new Database())->getConnection();
$stmtMesas = (new MesaModel($db_mesas))->leerTodas();
$pedidoModel = new PedidoModel($db_mesas);
$mesa_activa_id = $_SESSION['mesa_id'] ?? null;
$pedidos_mesa_activa = $mesa_activa_id ? $pedidoModel->listarPorMesa($mesa_activa_id) : [];
$total_inicio = $mesa_activa_id ? $pedidoModel->totalPorMesa($mesa_activa_id) : 0;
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
                    $url_imagen = obtenerUrlImagen($row['imagen']); 
                ?>
                    <div class="card card-caja" data-categoria="<?php echo htmlspecialchars(strtolower($row['categoria'])); ?>">
                        <img src="<?php echo htmlspecialchars($url_imagen); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($row['nombre']); ?>" loading="lazy">
                        <div class="card-body">
                            <p class="nombre card-title"><?php echo htmlspecialchars($row['nombre']); ?></p>
                            <div class="precio"><?php echo formatoPrecio($row['precio']); ?></div>
                            <button type="button" data-id="<?php echo $row['id']; ?>" class="btn w-80 btn-add-caja">
                                <svg width="54px" height="54px" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg" fill="#ffffff">
                                        <g id="SVGRepo_bgCarrier" stroke-width="0"/>
                                        <g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"/>
                                        <g id="SVGRepo_iconCarrier">
                                                <defs>
                                                        <style> .cls-1 { fill: #198755; fill-rule: evenodd; } </style>
                                                </defs>
                                                <path class="cls-1" d="M1080,270a30,30,0,1,1,30-30A30,30,0,0,1,1080,270Zm14-34h-10V226a4,4,0,0,0-8,0v10h-10a4,4,0,0,0,0,8h10v10a4,4,0,0,0,8,0V244h10A4,4,0,0,0,1094,236Z" id="add" transform="translate(-1050 -210)"/>
                                        </g>
                                </svg>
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
                        if ($mesa_activa_id && !empty($pedidos_mesa_activa)) {
                            foreach ($pedidos_mesa_activa as $item): ?>
                                <tr>
                                    <td class="small ps-2"><?php echo htmlspecialchars($item['nombre']); ?></td>
                                    <td class="text-center">x<?php echo $item['cantidad']; ?></td>
                                    <td class="text-end pe-2"><?php echo formatoPrecio($item['precio'] * $item['cantidad']); ?></td>
                                    <td class="text-center"><button class="btn btn-sm btn-outline-danger quitar-item" data-id="<?php echo htmlspecialchars($item['producto_id']); ?>"><i class="fas fa-times"></i></button></td>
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
                <span id="ticket-total-amount"><?php echo formatoPrecio($total_inicio); ?></span>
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

            <div class="p-2 border-top border-secondary">
                <button type="button" id="btn-fin-dia" class="btn btn-warning w-100 fw-bold py-2 text-uppercase shadow-sm" style="font-size:0.8rem;">
                    <i class="fas fa-print me-1"></i> Fin de día
                </button>
            </div>
        </div>

        <div class="col-mesas">
            <h6 class="text-uppercase text-warning text-center mb-3" style="letter-spacing:2px; font-size:0.8rem;"><i class="fas fa-chair me-1"></i> Mesas</h6>
            <?php while ($mesa = $stmtMesas->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="mesa-card <?php echo htmlspecialchars($mesa['estado']); ?> <?php echo ($mesa['id'] == $mesa_activa_id) ? 'seleccionada' : ''; ?>" data-id="<?php echo htmlspecialchars($mesa['id']); ?>">
                    <p class="mesa-numero">Mesa <?php echo htmlspecialchars($mesa['numero']); ?></p>
                    <p class="mesa-estado text-<?php echo $mesa['estado'] == 'libre' ? 'success' : 'danger'; ?>">
                        <?php echo htmlspecialchars(ucfirst($mesa['estado'])); ?>
                    </p>
                    <?php if($mesa['estado'] == 'ocupada'): ?>
                        <p class="mesa-total"><?php echo formatoPrecio($mesa['pedido_total']); ?></p>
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

    <audio id="audio-comanda" src="views/public/Sonidos/comanda.mp3" preload="auto"></audio>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="views/public/main.js"></script>
</body>
</html>