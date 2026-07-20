<?php
// NO SE PONE session_start() aquí, ya se hace en index.php

// --- CEREBRO AJAX DEL SISTEMA POS ---
if (isset($_GET['pos_action'])) {
    // 1. CORREGIDO: header mal escrito (instanciarTipo -> Content-Type)
    header('Content-Type: application/json');
    require_once 'tienda-hosteleria/config/database.php';
    // 2. CORREGIDO: la ruta tenía un prefijo extraño "truco:"
    require_once 'tienda-hosteleria/models/MesaModel.php';
    require_once 'tienda-hosteleria/controllers/productoController.php';
    
    $database = new Database();
    $db = $database->getConnection(); 

    // 3. AÑADIDO: Faltaba instanciar el modelo de la mesa para poder usar $mesaModel->cambiarEstado()
    $mesaModel = new MesaModel($db);

    $controller = new ProductoController();
    // 4. CORREGIDO: la variable era $controller, no $controlador
    $productoModel = $controller->producto;

    // 1. ABRIR/SELECCIONAR MESA
    if ($_GET['pos_action'] == 'seleccionar_mesa') {
        $mesa_id = $_GET['id'];
        $stmt = $db->prepare("SELECT estado FROM db_tienda.mesas WHERE id = ?");
        $stmt->execute([$mesa_id]);
        // 5. CORREGIDO: Error de sintaxis en las comillas
        if ($stmt->fetchColumn() == 'libre') {
            $mesaModel->cambiarEstado($mesa_id, 'ocupada');
        }
        $_SESSION['mesa_id'] = $mesa_id; 
        echo json_encode(['success' => true]);
        exit;
    }

    // 2. AÑADIR PLATO
    if ($_GET['pos_action'] == 'add_a_mesa') {
        // 6. CORREGIDO: Estaba asignando $mesa_id al $producto_id, ignorando el id del producto
        $producto_id = $_GET['id'];
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        if (!$mesa_id) { echo json_encode(['error' => 'Selecciona mesa']); exit; }

        $productoModel->id = $producto_id;
        $productoModel->leerUno();

        // 7. CORREGIDO: Error tipográfico pedido_mesas a pedidos_mesas
        if (!isset($_SESSION['pedidos_mesas'][$mesa_id])) $_SESSION['pedidos_mesas'][$mesa_id] = array();

        $found = false;
        foreach ($_SESSION['pedidos_mesas'][$mesa_id] as &$item) {
            if ($item['id'] == $producto_id) { $item['cantidad']++; $found = true; break; }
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
        // 8. CORREGIDO: array mal cerrado pedidos_mesa_id][
        foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $item) $total_mesa += ($item['precio'] * $item['cantidad']);
        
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
        
        // 9. CORREGIDO: La lógica de la variable en el total estaba rota ($mesa_id en vez de $total_mesa)
        echo json_encode(['ticket_html' => ob_get_clean(), 'total_mesa' => number_format($total_mesa, 2) ]);
        exit;
    }

    // 3. QUITAR PLATO
    if ($_GET['pos_action'] == 'quitar_de_mesa') {
        $producto_id = $_GET['id'];
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        
        if ($mesa_id && isset($_SESSION['pedidos_mesas'][$mesa_id])) {
            foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $key => $item) {
                if ($item['id'] == $producto_id) {
                    // 10. CORREGIDO: Para restar del array de sesión hay que apuntar a la llave exacta, no a la copia "$item"
                    if ($item['cantidad'] > 1) {
                        $_SESSION['pedidos_mesas'][$mesa_id][$key]['cantidad']--; 
                    } else {
                        // 11. CORREGIDO: Typo en el nombre del array "mesas" en vez de "pedidos_mesas"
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
                foreach ($_SESSION['pedidos_mesas'][$mesa_id] as $item) $total_mesa += ($item['precio'] * $item['cantidad']); 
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
            echo json_encode(['ticket_html' => ob_get_clean(), 'total_mesa' => number_format($total_mesa, 2)]);
        }
        exit;
    }
}

// --- CARGA INICIAL DE LA PÁGINA ---
require_once 'tienda-hosteleria/config/database.php';
require_once 'tienda-hosteleria/models/MesaModel.php';
require_once 'tienda-hosteleria/controllers/productoController.php';

$controller = new ProductoController();
$productoModel = $controller->producto; 

$stmt = $productoModel->leerTodos();
// 12. CORREGIDO: Falta un paréntesis de cierre en el constructor.
$stmtMesas = (new MesaModel((new Database())->getConnection()))->leerTodas();
$mesa_activa_id = $_SESSION['mesa_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <!-- 13. CORREGIDO: viewport con sintaxis extraña '1. };' -> '1.0' -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modo Caja - El Buen Gusto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/all.min.css">
    <style>
        body { margin:0; padding:0; height:100vh; display:flex; flex-direction:column; overflow:hidden; background:#1a1a1a; color:white; font-size:12px; }
        .top-bar { background:#000; padding:8px 15px; display:flex; justify-content:space-between; align-items:center; height:45px; border-bottom: 2px solid #ffc107;}
        .pos-container { display:flex; flex:1; overflow:hidden; }
        
        /* IZQUIERDA */
        .col-productos { flex:5; display:flex; flex-direction:column; background:#f4f6f9; color:#333; }
        .categorias-bar { background:#fff; padding:8px; border-bottom:1px solid #ddd; display:flex; gap:5px; overflow-x:auto; }
        .cat-btn { background:#e9ecef; border:none; padding:6px 12px; border-radius:15px; font-size:0.8rem; font-weight:600; white-space:nowrap; cursor:pointer; }
        .cat-btn.active { background:#212529; color:#ffc107; }
        /* 14. CORREGIDO: Faltaba un parentesis de cierre en repeat(auto-fill, minmax(130px, 1fr)) */
        .grid-productos { flex:1; padding:10px; overflow-y:auto; display:grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap:8px; align-content:start; }
        .card-caja { background:#fff; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1); cursor:pointer; transition:0.2s; border:none; }
        .card-caja:hover { transform:scale(1.03); box-shadow:0 5px 15px rgba(0,0,0,0.2); }
        .card-caja img { height:70px; object-fit:cover; border-radius:8px 8px 0 0; }
        .card-caja .card-body { padding:6px; text-align:center; }
        .card-caja .nombre { font-size:0.7rem; font-weight:700; margin:0; height:28px; overflow:hidden; }
        .card-caja .precio { color:#d32f2f; font-size:1rem; font-weight:800; margin:3px 0; }
        .card-caja .btn { font-size:0.7rem; border-radius:20px; }

        /* CENTRO */
        .col-calculadora { flex:3; display:flex; flex-direction:column; background:#2c3e50; border-left:2px solid #ffc107; border-right:2px solid #ffc107; }
        .ticket-header { background:#1a252f; padding:10px; font-weight:bold; color:#ffc107; text-align:center; border-bottom:1px solid #34495e; font-size:0.9rem;}
        .ticket-body { flex:1; overflow-y:auto; padding:0; }
        .ticket-body table { margin-bottom:0; color:white; }
        .ticket-total { background:#1a252f; padding:10px 15px; display:flex; justify-content:space-between; align-items:center; color:white; font-size:1.2rem; font-weight:bold; border-top:2px solid #ffc107;}
        .calc-area { height:200px; padding:8px; display:flex; flex-direction:column; gap:5px; }
        .calc-display { background:#1a252f; color:#ffc107; text-align:right; font-size:2rem; padding:8px 15px; border-radius:4px; border:1px solid #34495e; }
        .calc-grid { display:grid; grid-template-columns:repeat(4, 1fr); gap:4px; flex:1; }
        .calc-btn { background:#34495e; border:none; color:white; font-size:1.1rem; font-weight:bold; border-radius:4px; }
        .calc-btn:hover { background:#4a6785; }
        .calc-igual { background:#ffc107; color:#000; }
        .calc-borrar { background:#c0392b; }

        /* DERECHA */
        .col-mesas { flex:2; padding:8px; overflow-y:auto; background:#212529; }
        .mesa-card { background:#34495e; border-radius:8px; padding:8px; margin-bottom:6px; text-align:center; border-left:5px solid #666; cursor:pointer; transition:0.2s; }
        .mesa-card:hover { background:#3d566e; }
        .mesa-card.libre { border-left-color:#2ecc71; }
        .mesa-card.ocupada { border-left-color:#e74c3c; }
        .mesa-card.seleccionada { background:#1a252f; border:2px solid #ffc107 !important; border-left:5px solid #ffc107 !important; transform: scale(1.05); border-radius:8px; box-shadow: 0 0 15px rgba(255, 193, 7, 0.3); }
        .mesa-numero { font-size:1.2rem; font-weight:800; margin:0; }
        .mesa-estado { font-size:0.65rem; text-transform:uppercase; letter-spacing:1px; }
        .mesa-total { font-size:0.8rem; color:#ffc107; margin:0; font-weight:bold;}
    </style>
</head>
<body>

    <!-- 15. CORREGIDO: className erróneo: "traje_top-bar" -> "top-bar" -->
    <div class="top-bar">
        <div class="d-flex align-items-center gap-3">
            <span class="text-warning fw-bold fs-5"><i class="fas fa-cash-register"></i> CAJA</span>
            <span class="text-secondary" id="reloj"></span>
        </div>
        <a href="index.php" class="btn btn-outline-danger btn-sm"><i class="fas fa-sign-out-alt me-1"></i> Salir</a>
    </div>

    <div class="pos-container">
        
        <!-- IZQUIERDA -->
        <div class="col-productos">
            <div class="categorias-bar">
                <button class="cat-btn active" onclick="filtrar('todos', this)">Todos</button>
                <button class="cat-btn" onclick="filtrar('platos_principales', this)">Platos</button>
                <button class="btn btn-outline-secondary" onclick="filtrar('desayunos', this)">Desayunos</button>
                <button class="btn btn-outline-secondary" onclick="filtrar('sopas', this)">Sopas</button>
                <button class="btn btn-outline-secondary" onclick="filtrar('arroces', this)">Arroces</button>
                <button class="btn btn-outline-secondary" onclick="filtrar('refrescos', this)">Refrescos</button>
                <button class="btn btn-outline-secondary" onclick="filtrar('jugos', this)">Jugos</button>
                <!-- 16. CORREGIDO: Estructura HTML de los botones onclick rota -->
                <button class="btn btn-outline-secondary" onclick="filtrar('postres', this)">Postres</button>
                <button class="btn btn-outline-secondary" onclick="filtrar('panaderia', this)">Panadería</button>
            </div>
            <div class="grid-productos">
                <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): 
                    extract($row); 
                    $url_imagen = empty($row['imagen']) ? "https://via.placeholder.com/400x300?text=Sin+Img" : $row['imagen']; 
                ?>
                    <div class="card card-caja" data-categoria="<?php echo strtolower($row['categoria']); ?>">
                        <!-- 17. CORREGIDO: Falta cerrar paréntesis de htmlspecialchars() -->
                        <img src="<?php echo $url_imagen; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($row['nombre']); ?>">
                        <div class="card-body">
                            <p class="nombre card-title"><?php echo htmlspecialchars($row['nombre']); ?></p>
                            <div class="precio">€<?php echo $row['precio']; ?></div>
                            <button type="button" data-id="<?php echo $row['id']; ?>" class="btn btn-dark w-100 btn-add-caja">
                                <i class="fas fa-plus"></i> Añadir
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- CENTRO -->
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
                <span id="ticket-total-amount">€0.00</span>
            </div>

            <div class="calc-area">
                <input type="text" id="calc-display" class="calc-display" value="0" disabled>
                <!-- 18. CORREGIDO: Los atributos onclick de esta seccion estaban rotos -->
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

        <!-- DERECHA -->
        <div class="col-mesas">
            <h6 class="text-uppercase text-warning text-center mb-3" style="letter-spacing:2px; font-size:0.8rem;"><i class="fas fa-chair me-1"></i> Mesas</h6>
            <?php while ($mesa = $stmtMesas->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="mesa-card <?php echo $mesa['estado']; ?> <?php echo ($mesa['id'] == $mesa_activa_id) ? 'seleccionada' : ''; ?>" data-id="<?php echo $mesa['id']; ?>">
                    <p class="mesa-numero">Mesa <?php echo $mesa['numero']; ?></p>
                    <p class="mesa-estado text-<?php echo $mesa['estado'] == 'libre' ? 'success' : 'danger'; ?>">
                        <?php echo ucfirst($mesa['estado']); ?>
                    </p>
                    <!-- 19. CORREGIDO: Falta cerrar comilla simple en 'ocupada' -->
                    <?php if($mesa['estado'] == 'ocupada'): ?>
                        <p class="mesa-total">€<?php echo $mesa['pedido_total']; ?></p>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="tienda-hosteleria/views/public/main.js"></script>
</body>
</html>