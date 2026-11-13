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
require_once 'views/layouts/layout_header.php';
require_once __DIR__ . '/../config/glosario_helpers.php';
$glosario_producto = glosarioParaProducto(
    (int)$this->producto->id,
    (string)$this->producto->nombre,
    (string)$this->producto->descripcion,
    require __DIR__ . '/../config/glosario.php'
);
?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
                <img src="<?php echo htmlspecialchars(obtenerUrlImagen($this->producto->imagen)); ?>" class="card-img-top img-fluid" style="max-height: 450px; width: 100%; object-fit: contain; background-color: #f4f6f9;" alt="<?php echo htmlspecialchars($this->producto->nombre); ?>" loading="lazy">            

            
            <div class="card-body text-center">
                <h2 class="card-title"><?php echo htmlspecialchars($this->producto->nombre); ?></h2>
                <p class="card-text lead fs-5"><?php echo htmlspecialchars($this->producto->descripcion); ?></p>
                <?php require __DIR__ . '/partials/glosario_producto.php'; ?>
                <h3 class="text-success">Precio: <?php echo formatoPrecio($this->producto->precio); ?></h3>
                <hr>
                
                <?php if(!isset($_SESSION['logueado'])): ?>
                    <a href="<?php echo $url_base_mesa; ?>add&id=<?php echo $this->producto->id; ?>" class="btn btn-warning btn-lg"><i class="fas fa-cart-plus"></i> Añadir</a>
                <?php endif; ?>


                <a href="<?php echo $url_base_mesa; ?>listar" class="btn btn-outline-dark btn-lg">Volver a la Lista</a>
            </div>
        </div>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>
