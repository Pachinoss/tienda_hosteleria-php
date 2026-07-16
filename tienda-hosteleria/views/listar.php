<?php
 $es_dueno = isset($_SESSION['logueado']) && $_SESSION['logueado'] == true;

if ($es_dueno) {
    // ====================================================
    // VISTA DEL PROPIETARIO (Con Header y Footer elegantes)
    // ====================================================
    require_once 'layouts/layout_header.php'; // El header premium se carga aquí
?>
    
    <!-- Mensaje de bienvenida -->
    <div class="alert alert-dark border border-warning py-2 small">
        <i class="fas fa-user-shield text-warning me-2"></i> Modo Administración activado.
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span class="text-warning text-uppercase fw-bold small" style="letter-spacing: 3px;">Gestión</span>
            <h2 class="fw-bold display-6 text-dark mt-1">Carta del Restaurante</h2>
        </div>
        <!-- NUEVO BOTÓN MODO CAJA -->
        <a href="index.php?action=modo_caja" class="btn btn-dark btn-lg fw-semibold shadow">
            <i class="fas fa-cash-register me-2"></i> Modo Caja
        </a>
    </div>

    <div class="row g-4">
        <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
            <?php extract($row); 
               $url_imagen = empty($imagen) ? "https://via.placeholder.com/400x300?text=Sin+Imagen" : $imagen; 
            ?>
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card h-100 border-0 shadow">
                    <img src="<?php echo $url_imagen; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($nombre); ?>" style="height: 160px; object-fit: cover;">
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title fw-bold text-dark text-uppercase small"><?php echo htmlspecialchars($nombre); ?></h6>
                        <p class="card-text text-muted flex-grow-1 small"><?php echo htmlspecialchars(substr($descripcion, 0, 60)) . "..."; ?></p>
                        <div class="mb-3 mt-auto border-top pt-2">
                            <span class="text-warning fw-bold fs-5">€<?php echo $precio; ?></span>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="index.php?action=ver&id=<?php echo $id; ?>" class="btn btn-outline-dark btn-sm flex-grow-1 fw-semibold">Ver</a>
                            <a href="index.php?action=editar&id=<?php echo $id; ?>" class="btn btn-dark btn-sm flex-grow-1 fw-semibold"><i class="fas fa-pen"></i></a>
                            <a href="index.php?action=borrar&id=<?php echo $id; ?>" class="btn btn-danger btn-sm flex-grow-1 fw-semibold"><i class="fas fa-trash"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

<?php 
    require_once 'layouts/layout_footer.php'; // El footer se carga aquí

} else {
    // ====================================================
    // VISTA DEL CLIENTE / KIOSCO (SIN HEADER, SIN FOOTER)
    // ====================================================
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedir - El Buen Gusto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="tienda-hosteleria/views/public/style.css">
    <style>body { background-color: #f8f9fa; }</style>
</head>
<body>

    <!-- Botón Flotante para SALIR -->
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 9999;">
        <a href="index.php" class="btn btn-danger btn-lg shadow-lg rounded-circle fw-bold" title="Salir al Inicio">
            <i class="fas fa-times fs-4"></i>
        </a>
    </div>

    <!-- Contenedor principal ajustado para no tener el margen del header -->
    <div class="container-fluid p-4 pt-5">
        <div class="text-center mb-4 mt-4">
            <h2 class="fw-bold text-dark">¿Qué vas a pedir hoy?</h2>
            <!-- Icono del carrito para ir al resumen -->
            <a href="index.php?action=verCarrito" class="btn btn-warning btn-lg mt-2 shadow fw-semibold">
                <i class="fas fa-shopping-bag me-2"></i> Ver mi Pedido 
                <span class="badge bg-dark ms-2" id="cart-count-badge-kiosko" style="display: none;">0</span>
            </a>
        </div>

        <div class="row g-3 justify-content-center">
            <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <?php extract($row); 
                   $url_imagen = empty($imagen) ? "https://via.placeholder.com/400x300?text=Sin+Imagen" : $imagen; 
                ?>
                <!-- Tarjetas más grandes para modo táctil -->
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card h-100 shadow border-0 bg-white">
                        <img src="<?php echo $url_imagen; ?>" class="card-img-top rounded-bottom-0" alt="<?php echo htmlspecialchars($nombre); ?>" style="height: 200px; object-fit: cover;">
                        <div class="card-body d-flex flex-column text-center p-2">
                            <h6 class="card-title fw-bold text-dark small"><?php echo htmlspecialchars($nombre); ?></h6>
                            <div class="mt-auto mb-2">
                                <span class="fw-bold text-dark fs-5">€<?php echo $precio; ?></span>
                            </div>
                            <!-- Botón grande tipo pantalla táctil -->
                            <button type="button" data-id="<?php echo $id; ?>" class="btn btn-warning w-100 fw-bold py-2 btn-add-cart">
                                <i class="fas fa-plus me-1"></i> Añadir
                            </button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Script del Carrito (Se pone aquí porque no cargamos el footer) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const cartBadge = document.getElementById('cart-count-badge-kiosko');
        
        document.querySelectorAll('.btn-add-cart').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopImmediatePropagation(); 
                
                const id = this.getAttribute('data-id');
                if(!id) return;

                const url = `index.php?action=add&id=${id}&ajax=true`;
                const originalHtml = this.innerHTML;
                const originalClass = this.className;
                
                this.innerHTML = '<i class="fas fa-check"></i> Añadido';
                this.disabled = true;
                this.classList.remove('btn-warning'); 
                this.classList.add('btn-success');
                
                fetch(url)
                    .then(response => {
                        if (!response.ok) return response.text().then(text => { throw new Error(text); });
                        return response.json();
                    })
                    .then(data => {
                        if (data.count > 0) { 
                            cartBadge.style.display = 'inline'; 
                            cartBadge.innerText = data.count; 
                        } else { 
                            cartBadge.style.display = 'none'; 
                        }
                        
                        setTimeout(() => { 
                            this.innerHTML = originalHtml; 
                            this.disabled = false;
                            this.className = originalClass;
                        }, 1000); // Volvió un poco más rápido para agilizar al cliente
                    })
                    .catch(error => {
                        console.error("Error:", error);
                        this.innerHTML = originalHtml; 
                        this.disabled = false;
                        this.className = originalClass;
                    });
            }, true);
        });
    });
    </script>
</body>
</html>
<?php } ?>