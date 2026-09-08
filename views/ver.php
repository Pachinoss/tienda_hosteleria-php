<?php
/**
 * ============================================================================
 * VISTA VER — detalle de un producto (pagina publica)
 * ============================================================================
 * Muestra la imagen, nombre, descripcion y precio (formato espanol) del
 * producto ya cargado por ProductoController::ver($id). Si el visitante no
 * es el propietario ofrece "Añadir al Pedido" (mantiene la mesa si aplica).
 * ============================================================================
 */
require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <?php if(!empty($this->producto->modelo_3d)): ?>
                <model-viewer 
                    src="<?php echo htmlspecialchars($this->producto->modelo_3d); ?>" 
                    alt="Modelo 3D de <?php echo htmlspecialchars($this->producto->nombre); ?>"
                    ar
                    ar-modes="webxr scene-viewer quick-look"
                    camera-controls
                    style="width: 100%; height: 400px; background-color: #f4f6f9;"
                    shadow-intensity="1">
                </model-viewer>
            <?php else: ?>
                <img src="<?php echo htmlspecialchars(obtenerUrlImagen($this->producto->imagen)); ?>" class="card-img-top img-fluid" style="max-height: 450px; width: 100%; object-fit: contain; background-color: #f4f6f9;" alt="<?php echo htmlspecialchars($this->producto->nombre); ?>" loading="lazy">            
            <?php endif; ?>
            
            <div class="card-body text-center">
                <h2 class="card-title"><?php echo htmlspecialchars($this->producto->nombre); ?></h2>
                <p class="card-text lead fs-5"><?php echo htmlspecialchars($this->producto->descripcion); ?></p>
                <h3 class="text-success">Precio: <?php echo formatoPrecio($this->producto->precio); ?></h3>
                <hr>
                
                <?php if(!isset($_SESSION['logueado'])): ?>
                    <a href="<?php echo $url_base_mesa; ?>add&id=<?php echo $this->producto->id; ?>" class="btn btn-warning btn-lg"><i class="fas fa-cart-plus"></i> Añadir</a>
                <?php endif; ?>

                <?php if(!empty($this->producto->modelo_3d)): ?>
                    <button class="btn btn-outline-info btn-lg" onclick="document.querySelector('model-viewer').activateAR()"><i class="fas fa-cube"></i> Ver en 3D</button>
                <?php endif; ?>

                <a href="<?php echo $url_base_mesa; ?>listar" class="btn btn-outline-dark btn-lg">Volver a la Lista</a>
            </div>
        </div>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>