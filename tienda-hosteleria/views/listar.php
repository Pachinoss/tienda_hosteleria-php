<?php require_once 'layouts/layout_header.php'; ?>

<!-- Mensaje de bienvenida si es Dueño -->
<?php if(isset($_SESSION['logueado']) && $_SESSION['logueado'] == true): ?>
    <div class="alert alert-dark border border-warning py-2 small">
        <i class="fas fa-user-shield text-warning me-2"></i> Has iniciado sesión como <strong>PROPIETARIO</strong>. Modo administración activado.
    </div>
<?php endif; ?>

<!-- Título de la sección con estilo Bootstrap -->
<div class="text-center mb-5 mt-3">
    <span class="text-warning text-uppercase fw-bold small" style="letter-spacing: 3px;">Descubre nuestros platos</span>
    <h2 class="fw-bold display-5 text-dark mt-2">Nuestra Carta</h2>
    <hr class="mx-auto w-25 text-warning border-3 opacity-100">
</div>

<div class="row g-4">
    <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
        <?php 
            extract($row); 
            $url_imagen = empty($imagen) ? "https://via.placeholder.com/400x300?text=Sin+Imagen" : $imagen; 
        ?>
        
        <!-- Columnas 100% Bootstrap: 2 en móvil, 3 en mediano, 4 en grande -->
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card h-100 border-0 shadow">
                <img src="<?php echo $url_imagen; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($nombre); ?>" style="height: 160px; object-fit: cover;">
                <div class="card-body d-flex flex-column">
                    <h6 class="card-title fw-bold text-dark text-uppercase small"><?php echo htmlspecialchars($nombre); ?></h6>
                    <p class="card-text text-muted flex-grow-1 small"><?php echo htmlspecialchars(substr($descripcion, 0, 60)) . "..."; ?></p>
                    
                    <!-- Precio destacado -->
                    <div class="mb-3 mt-auto border-top pt-2">
                        <span class="text-warning fw-bold fs-5">€<?php echo $precio; ?></span>
                    </div>
                    
                    <!-- Botones con paleta oscura/dorada -->
                    <div class="d-flex gap-2">
                        <?php if(!isset($_SESSION['logueado'])): ?>
                            <!-- CLIENTE -->
                            <a href="index.php?action=ver&id=<?php echo $id; ?>" class="btn btn-outline-dark btn-sm flex-grow-1 fw-semibold">Ver</a>
                            <button type="button" data-id="<?php echo $id; ?>" class="btn btn-warning btn-sm flex-grow-1 fw-semibold btn-add-cart"><i class="fas fa-cart-plus me-1"></i>Añadir</button>
                        <?php else: ?>
                            <!-- DUEÑO -->
                            <a href="index.php?action=ver&id=<?php echo $id; ?>" class="btn btn-outline-dark btn-sm flex-grow-1 fw-semibold">Ver</a>
                            <a href="index.php?action=editar&id=<?php echo $id; ?>" class="btn btn-dark btn-sm flex-grow-1 fw-semibold"><i class="fas fa-pen"></i></a>
                            <a href="index.php?action=borrar&id=<?php echo $id; ?>" class="btn btn-danger btn-sm flex-grow-1 fw-semibold"><i class="fas fa-trash"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php endwhile; ?>
</div>

<?php require_once 'layouts/layout_footer.php'; ?>