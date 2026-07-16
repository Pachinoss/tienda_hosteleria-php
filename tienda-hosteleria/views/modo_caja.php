<?php
// Simulamos la base de datos de mesas
 $mesas = [
    ['id' => 1, 'estado' => 'libre', 'pedido' => ''],
    ['id' => 2, 'estado' => 'ocupada', 'pedido' => '22.50€'],
    ['id' => 3, 'estado' => 'libre', 'pedido' => ''],
    ['id' => 4, 'estado' => 'reservada', 'pedido' => '21:00'],
    ['id' => 5, 'estado' => 'ocupada', 'pedido' => '15.00€'],
    ['id' => 6, 'estado' => 'libre', 'pedido' => ''],
    ['id' => 7, 'estado' => 'libre', 'pedido' => ''],
    ['id' => 8, 'estado' => 'ocupada', 'pedido' => '38.00€'],
];

// Cargamos los productos directamente desde el Modelo
require_once 'tienda-hosteleria/config/database.php';
require_once 'tienda-hosteleria/models/producto.php';

 $database = new Database();
 $db = $database->getConnection();
 $productoModel = new Producto($db);
 $stmt = $productoModel->leerTodos();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modo Caja - El Buen Gusto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS Ultra Compacto -->
    <style>
        body {
            margin: 0; padding: 0; height: 100vh;
            display: flex; flex-direction: column; overflow: hidden;
            background-color: #f4f6f9; font-size: 12px;
        }

        /* BARRA SUPERIOR */
        .top-bar {
            background-color: #212529; color: white;
            padding: 4px 15px; display: flex;
            justify-content: space-between; align-items: center;
            height: 40px; box-shadow: 0 2px 5px rgba(0,0,0,0.2); z-index: 10;
        }

        /* CONTENEDOR PRINCIPAL */
        .main-container { display: flex; flex-grow: 1; overflow: hidden; }

        /* ZONA DE PRODUCTOS */
        .product-zone { flex-grow: 1; padding: 8px; overflow-y: auto; background-color: #fff; }
        
        /* Tarjetas ultra compactas */
        .card-caja { border: none; transition: all 0.1s; cursor: pointer; font-size: 11px; }
        .card-caja:hover { background-color: #f8f9fa; }
        .card-caja img { height: 60px !important; object-fit: cover; }
        .card-caja .card-body { padding: 4px !important; }
        .card-caja .card-title { font-size: 0.7rem; margin-bottom: 2px !important; line-height: 1.1; }
        .card-caja .precio { font-size: 0.9rem; }
        .card-caja .btn { font-size: 0.7rem !important; padding: 2px 0 !important; }

        /* ZONA DE MESAS (Lateral más estrecho) */
        .table-zone {
            width: 160px; background-color: #343a40; color: white;
            padding: 8px; overflow-y: auto; border-left: 3px solid #ffc107;
        }
        .table-zone h5 { font-size: 0.75rem; margin-bottom: 8px; }
        
        .mesa-btn {
            width: 100%; margin-bottom: 6px; font-weight: bold; 
            font-size: 0.85rem; border-radius: 5px; padding: 6px;
        }
        .mesa-btn:active { transform: scale(0.95); }
        .mesa-libre { background-color: #198754; border: none; color: white; }
        .mesa-ocupada { background-color: #dc3545; border: none; color: white; }
        .mesa-reservada { background-color: #ffc107; border: none; color: #212529; }
        .mesa-info { font-size: 0.65rem; font-weight: normal; opacity: 0.8; }

        /* ZONA CALCULADORA (Más baja) */
        .calc-zone {
            height: 140px; background-color: #212529;
            border-top: 3px solid #ffc107; display: flex; padding: 6px; gap: 8px;
        }
        .calc-display {
            flex: 1; background-color: #495057; border-radius: 4px;
            color: #ffc107; text-align: right; font-size: 1.8rem;
            padding: 5px 15px; border: 1px solid #6c757d;
        }
        .calc-buttons { display: grid; grid-template-columns: repeat(4, 1fr); gap: 3px; flex: 2; }
        .calc-btn {
            background-color: #495057; border: 1px solid #6c757d; color: white;
            font-size: 1.1rem; font-weight: bold; border-radius: 4px; padding: 4px;
        }
        .calc-btn:hover { background-color: #6c757d; }
        .calc-btn-igual { background-color: #ffc107; color: #212529; }
        .calc-btn-limpiar { background-color: #dc3545; border-color: #dc3545; }
    </style>
</head>
<body>

    <!-- BARRA SUPERIOR -->
    <div class="top-bar">
        <div class="d-flex align-items-center gap-2">
            <span class="fw-bold text-warning"><i class="fas fa-cash-register"></i> CAJA</span>
            <span class="text-white-50" id="reloj"></span>
        </div>
        <a href="index.php" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 11px;">
            <i class="fas fa-sign-out-alt"></i> Salir
        </a>
    </div>

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="main-container">
        
        <!-- PRODUCTOS -->
        <div class="product-zone">
            <div class="row g-1">
                <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                    <?php extract($row); 
                       $url_imagen = empty($imagen) ? "https://via.placeholder.com/400x300?text=Sin+Img" : $imagen; 
                    ?>
                    <!-- Columnas más pequeñas para caber más (4 en móvil, 6 en grande) -->
                    <div class="col-3 col-md-2 col-xl-2">
                        <div class="card h-100 shadow-sm card-caja">
                            <img src="<?php echo $url_imagen; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($nombre); ?>">
                            <div class="card-body text-center">
                                <h6 class="card-title fw-bold text-dark text-uppercase"><?php echo htmlspecialchars($nombre); ?></h6>
                                <span class="fw-bold text-warning precio">€<?php echo $precio; ?></span>
                                <div class="mt-1">
                                    <button type="button" data-id="<?php echo $id; ?>" class="btn btn-dark w-100 fw-bold btn-add-cart">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- MESAS -->
        <div class="table-zone">
            <h5 class="text-uppercase text-warning text-center">
                <i class="fas fa-chair me-1"></i> Mesas
            </h5>
            <?php foreach($mesas as $mesa): 
                $clase_estado = 'mesa-libre'; $icono = 'fa-check-circle';
                if($mesa['estado'] == 'ocupada') { $clase_estado = 'mesa-ocupada'; $icono = 'fa-utensils'; }
                if($mesa['estado'] == 'reservada') { $clase_estado = 'mesa-reservada'; $icono = 'fa-clock'; }
            ?>
                <button class="btn mesa-btn <?php echo $clase_estado; ?>">
                    <i class="fas <?php echo $icono; ?> me-1"></i>Mesa <?php echo $mesa['id']; ?>
                    <div class="mesa-info"><?php echo $mesa['pedido']; ?></div>
                </button>
            <?php endforeach; ?>
            <button class="btn btn-outline-warning w-100 mt-1" style="font-size: 0.7rem;"><i class="fas fa-plus"></i> Nueva Mesa</button>
        </div>

    </div>

    <!-- CALCULADORA -->
    <div class="calc-zone">
        <input type="text" id="calc-display" class="calc-display" value="0" disabled>
        <div class="calc-buttons">
            <button class="calc-btn calc-btn-limpiar" onclick="limpiarCalc()">C</button>
            <button class="calc-btn" onclick="añadirCalc('(')">(</button>
            <button class="calc-btn" onclick="añadirCalc(')')">)</button>
            <button class="calc-btn" onclick="añadirCalc('/')">/</button>
            <button class="calc-btn" onclick="añadirCalc('7')">7</button>
            <button class="calc-btn" onclick="añadirCalc('8')">8</button>
            <button class="calc-btn" onclick="añadirCalc('9')">9</button>
            <button class="calc-btn" onclick="añadirCalc('*')">x</button>
            <button class="calc-btn" onclick="añadirCalc('4')">4</button>
            <button class="calc-btn" onclick="añadirCalc('5')">5</button>
            <button class="calc-btn" onclick="añadirCalc('6')">6</button>
            <button class="calc-btn" onclick="añadirCalc('-')">-</button>
            <button class="calc-btn" onclick="añadirCalc('1')">1</button>
            <button class="calc-btn" onclick="añadirCalc('2')">2</button>
            <button class="calc-btn" onclick="añadirCalc('3')">3</button>
            <button class="calc-btn" onclick="añadirCalc('+')">+</button>
            <button class="calc-btn" onclick="añadirCalc('0')" style="grid-column: span 2;">0</button>
            <button class="calc-btn" onclick="añadirCalc('.')">.</button>
            <button class="calc-btn calc-btn-igual" onclick="calcularTotal()">=</button>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Reloj
        function actualizarReloj() {
            const ahora = new Date();
            document.getElementById('reloj').innerText = ahora.toLocaleTimeString('es-ES');
        }
        setInterval(actualizarReloj, 1000);
        actualizarReloj();

        // Calculadora
        const display = document.getElementById('calc-display');
        function añadirCalc(v) { if(display.value === '0' && v !== '.') display.value = ''; display.value += v; }
        function limpiarCalc() { display.value = '0'; }
        function calcularTotal() {
            try { display.value = new Function('return ' + display.value)(); } 
            catch (e) { display.value = 'Error'; setTimeout(limpiarCalc, 1000); }
        }

        // Botón Añadir (Ultra rápido)
        document.querySelectorAll('.btn-add-cart').forEach(b => {
            b.addEventListener('click', function(e) {
                e.stopImmediatePropagation(); 
                const id = this.getAttribute('data-id');
                if(!id) return;
                const url = `index.php?action=add&id=${id}&ajax=true`;
                const original = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check text-success"></i>';
                this.disabled = true;
                fetch(url).then(r => r.json()).then(data => {
                    setTimeout(() => { this.innerHTML = original; this.disabled = false; }, 300);
                }).catch(() => { this.innerHTML = original; this.disabled = false; });
            }, true);
        });
    </script>
</body>
</html>