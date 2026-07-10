<?php require_once 'layouts/layout_header.php'; ?>

<!-- Mensaje de bienvenida si es Dueño -->
<?php if(isset($_SESSION['logueado']) && $_SESSION['logueado'] == true): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> Has iniciado sesión como <strong>PROPIETARIO</strong>. Ahora puedes administrar los platos.
    </div>
<?php endif; ?>

<div class="row">
    <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
        <?php 
            // Extraemos las variables de forma segura
            extract($row); 
            $url_imagen = empty($imagen) ? "https://via.placeholder.com/400x300?text=Sin+Imagen" : $imagen; 
        ?>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100 shadow-sm">
                <img src="<?php echo $url_imagen; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($nombre); ?>">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title"><?php echo htmlspecialchars($nombre); ?></h5>
                    <p class="card-text text-muted small"><?php echo htmlspecialchars(substr($descripcion, 0, 80)) . "..."; ?></p>
                    <h4 class="text-danger mt-auto">€<?php echo $precio; ?></h4>
                    
                    <div class="d-flex gap-2 mt-3 flex-wrap">
                        <?php if(!isset($_SESSION['logueado'])): ?>
                            <!-- Botones si es CLIENTE -->
                            <a href="index.php?action=ver&id=<?php echo $id; ?>" class="btn btn-outline-primary btn-sm flex-grow-1">Ver Detalle</a>
                            <a href="index.php?action=add&id=<?php echo $id; ?>" class="btn btn-success btn-sm flex-grow-1"><i class="fas fa-cart-plus"></i> Añadir</a>
                        <?php else: ?>
                            <!-- Botones si es DUEÑO -->
                            <a href="index.php?action=ver&id=<?php echo $id; ?>" class="btn btn-outline-info btn-sm flex-grow-1">Ver Detalle</a>
                            <a href="index.php?action=editar&id=<?php echo $id; ?>" class="btn btn-warning btn-sm flex-grow-1"><i class="fas fa-edit"></i> Editar</a>
                            <a href="index.php?action=borrar&id=<?php echo $id; ?>" class="btn btn-danger btn-sm flex-grow-1"><i class="fas fa-trash"></i> Borrar</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php endwhile; ?>
</div>

<?php require_once 'layouts/layout_footer.php'; ?>