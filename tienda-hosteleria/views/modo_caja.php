<?php
// Cargamos la base de datos y el modelo NUEVO de las mesas
require_once 'tienda-hosteleria/config/database.php';
require_once 'tienda-hosteleria/models/MesaModel.php';

 $database = new Database();
 $db = $database->getConnection();

// Magia para evitar el error de Mac: Solo cargamos Producto si no existe en memoria
if (!class_exists('Producto')) {
    require_once 'tienda-hosteleria/models/producto.php';
}

// Ahora sí, instanciamos los modelos de forma independiente y segura
 $productoModel = new Producto($db);
 $stmt = $productoModel->leerTodos();

 $mesaModel = new MesaModel($db);
 $stmtMesas = $mesaModel->leerTodas();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modo Caja - El Buen Gusto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body { margin:0; padding:0; height:100vh; display:flex; flex-direction:column; overflow:hidden; background:#1a1a1a; color:white; }

        /* BARRA SUPERIOR */
        .top-bar { background:#000; padding:8px 15px; display:flex; justify-content:space-between; align-items:center; height:45px; border-bottom: 2px solid #ffc107;}

        /* CONTENEDOR PRINCIPAL (3 COLUMNAS) */
        .pos-container { display:flex; flex:1; overflow:hidden; }

        /* COLUMNA IZQUIERDA: PRODUCTOS */
        .col-productos { flex:5; display:flex; flex-direction:column; background:#f4f6f9; color:#333; }
        .categorias-bar { background:#fff; padding:8px; border-bottom:1px solid #ddd; display:flex; gap:5px; overflow-x:auto; }
        .cat-btn { background:#e9ecef; border:none; padding:6px 12px; border-radius:15px; font-size:0.85rem; font-weight:600; white-space:nowrap; cursor:pointer; }
        .cat-btn.active { background:#212529; color:#ffc107; }
        .grid-productos { flex:1; padding:10px; overflow-y:auto; display:grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap:10px; align-content:start; }
        .card-caja { background:#fff; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1); cursor:pointer; transition:0.2s; border:none; }
        .card-caja:hover { transform:scale(1.03); box-shadow:0 5px 15px rgba(0,0,0,0.2); }
        .card-caja img { height:80px; object-fit:cover; border-radius:8px 8px 0 0; }
        .card-caja .card-body { padding:8px; text-align:center; }
        .card-caja .nombre { font-size:0.8rem; font-weight:700; margin:0; height:32px; overflow:hidden; }
        .card-caja .precio { color:#d32f2f; font-size:1.1rem; font-weight:800; margin:5px 0; }
        .card-caja .btn { font-size:0.75rem; border-radius:20px; }

        /* COLUMNA CENTRAL: TICKET Y CALCULADORA */
        .col-calculadora { flex:3; display:flex; flex-direction:column; background:#2c3e50; border-left:2px solid #ffc107; border-right:2px solid #ffc107; }
        .ticket-area { flex:1; padding:15px; overflow-y:auto; border-bottom:1px solid #34495e; }
        .calc-area { height:250px; padding:10px; display:flex; flex-direction:column; gap:8px; }
        .calc-display { background:#1a252f; color:#ffc107; text-align:right; font-size:2.5rem; padding:10px; border-radius:5px; border:1px solid #34495e; }
        .calc-grid { display:grid; grid-template-columns:repeat(4, 1fr); gap:5px; flex:1; }
        .calc-btn { background:#34495e; border:none; color:white; font-size:1.2rem; font-weight:bold; border-radius:4px; }
        .calc-btn:hover { background:#4a6785; }
        .calc-igual { background:#ffc107; color:#000; }
        .calc-borrar { background:#c0392b; }

        /* COLUMNA DERECHA: MESAS */
        .col-mesas { flex:2; padding:10px; overflow-y:auto; background:#212529; }
        .mesa-card { background:#34495e; border-radius:8px; padding:10px; margin-bottom:8px; text-align:center; border:2px solid transparent; cursor:pointer; transition:0.2s; }
        .mesa-card:hover { border-color:#ffc107; }
        .mesa-card.libre { border-left:5px solid #2ecc71; }
        .mesa-card.ocupada { border-left:5px solid #e74c3c; }
        .mesa-card.reservada { border-left:5px solid #f39c12; }
        .mesa-numero { font-size:1.5rem; font-weight:800; }
        .mesa-estado { font-size:0.75rem; text-transform:uppercase; letter-spacing:1px; }
    </style>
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
        
        <!-- IZQUIERDA: PRODUCTOS -->
        <div class="col-productos">
            <!-- BOTONES DE CATEGORÍA -->
            <div class="categorias-bar">
                <button class="cat-btn active" onclick="filtrarProductos('todos', this)">Todos</button>
                <button class="cat-btn" onclick="filtrarProductos('sancocho', this)">Sopas</button>
                <button class="cat-btn" onclick="filtrarProductos('carne', this)">Carnes</button>
                <button class="cat-btn" onclick="filtrarProductos('empanada', this)">Empanadas</button>
                <button class="cat-btn" onclick="filtrarProductos('arroz', this)">Arroces</button>
                <button class="cat-btn" onclick="filtrarProductos('patacón', this)">Acompañamientos</button>
            </div>

            <!-- CUADRÍCULA DE PRODUCTOS -->
            <div class="grid-productos">
                <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): 
                    extract($row); 
                    $url_imagen = empty($imagen) ? "https://via.placeholder.com/400x300?text=Sin+Img" : $imagen; 
                ?>
                    <div class="card card-caja" data-nombre="<?php echo strtolower($nombre); ?>">
                        <img src="<?php echo $url_imagen; ?>" class="card-img-top" alt="">
                        <div class="card-body">
                            <p class="nombre card-title"><?php echo htmlspecialchars($nombre); ?></p>
                            <div class="precio">€<?php echo $precio; ?></div>
                            <button type="button" data-id="<?php echo $id; ?>" class="btn btn-dark w-100 btn-add-cart">
                                <i class="fas fa-plus"></i> Añadir
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- CENTRO: CALCULADORA Y TICKET -->
        <div class="col-calculadora">
            <div class="ticket-area text-center">
                <h5 class="text-warning mb-3">Ticket Actual</h5>
                <p class="text-secondary small">Los productos añadidos se irán sumando aquí (Próximamente lista completa dinámica).</p>
                <hr class="border-secondary">
                <a href="index.php?action=verCarrito" target="_blank" class="btn btn-warning btn-sm mt-3"><i class="fas fa-receipt me-1"></i> Ver Resumen Completo</a>
            </div>
            
            <div class="calc-area">
                <input type="text" id="calc-display" class="calc-display" value="0" disabled>
                <div class="calc-grid">
                    <button class="calc-btn calc-borrar" onclick="limpiar()">C</button>
                    <button class="calc-btn" onclick="añadir('(')">(</button>
                    <button class="calc-btn" onclick="añadir(')')">)</button>
                    <button class="calc-btn" onclick="añadir('/')">/</button>
                    
                    <button class="calc-btn" onclick="añadir('7')">7</button>
                    <button class="calc-btn" onclick="añadir('8')">8</button>
                    <button class="calc-btn" onclick="añadir('9')">9</button>
                    <button class="calc-btn" onclick="añadir('*')">x</button>
                    
                    <button class="calc-btn" onclick="añadir('4')">4</button>
                    <button class="calc-btn" onclick="añadir('5')">5</button>
                    <button class="calc-btn" onclick="añadir('6')">6</button>
                    <button class="calc-btn" onclick="añadir('-')">-</button>
                    
                    <button class="calc-btn" onclick="añadir('1')">1</button>
                    <button class="calc-btn" onclick="añadir('2')">2</button>
                    <button class="calc-btn" onclick="añadir('3')">3</button>
                    <button class="calc-btn" onclick="añadir('+')">+</button>
                    
                    <button class="calc-btn" onclick="añadir('0')" style="grid-column: span 2;">0</button>
                    <button class="calc-btn" onclick="añadir('.')">.</button>
                    <button class="calc-btn calc-igual" onclick="calcular()">=</button>
                </div>
            </div>
        </div>

        <!-- DERECHA: MESAS REALES -->
        <div class="col-mesas">
            <h6 class="text-uppercase text-warning text-center mb-3" style="letter-spacing:2px;"><i class="fas fa-chair me-1"></i> Mesas</h6>
            <?php while ($mesa = $stmtMesas->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="mesa-card <?php echo $mesa['estado']; ?>">
                    <div class="mesa-numero">Mesa <?php echo $mesa['numero']; ?></div>
                    <div class="mesa-estado text-<?php echo $mesa['estado'] == 'libre' ? 'success' : ($mesa['estado'] == 'ocupada' ? 'danger' : 'warning') ?>">
                        <?php echo ucfirst($mesa['estado']); ?>
                    </div>
                    <?php if($mesa['estado'] == 'ocupada'): ?>
                        <div class="mt-1 fs-6 text-warning">€<?php echo number_format($mesa['pedido_total'], 2); ?></div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>

    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Reloj
        setInterval(() => { document.getElementById('reloj').innerText = new Date().toLocaleTimeString('es-ES'); }, 1000);

        // Filtrar Productos por Categoría (JavaScript puro)
        function filtrarProductos(palabra, btn) {
            document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            document.querySelectorAll('.card-caja').forEach(card => {
                const nombre = card.getAttribute('data-nombre');
                if (palabra === 'todos' || nombre.includes(palabra)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Calculadora
        const display = document.getElementById('calc-display');
        function añadir(v) { if(display.value === '0' && v !== '.') display.value = ''; display.value += v; }
        function limpiar() { display.value = '0'; }
        function calcular() {
            try { display.value = new Function('return ' + display.value)(); } 
            catch(e) { display.value = 'Error'; setTimeout(limpiar, 1000); }
        }

        // Botón Añadir al Carrito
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
