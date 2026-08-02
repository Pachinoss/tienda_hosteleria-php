<?php require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
                <img src="<?php echo htmlspecialchars(obtenerUrlImagen($this->producto->imagen)); ?>" class="card-img-top img-fluid" style="max-height: 450px; width: 100%; object-fit: contain; background-color: #f4f6f9;" alt="<?php echo htmlspecialchars($this->producto->nombre); ?>" loading="lazy">            
                <div class="card-body text-center">
                <h2 class="card-title"><?php echo htmlspecialchars($this->producto->nombre); ?></h2>
                <p class="card-text lead fs-5"><?php echo htmlspecialchars($this->producto->descripcion); ?></p>
                <h3 class="text-success">Precio: €<?php echo number_format($this->producto->precio, 2); ?></h3>
                <hr>
                
                <?php if(!isset($_SESSION['logueado'])): ?>
                    <a href="<?php echo $url_base_mesa; ?>add&id=<?php echo $this->producto->id; ?>" class="btn btn-warning btn-lg"><i class="fas fa-cart-plus"></i> Añadir al Pedido</a>
                <?php endif; ?>

                <a href="<?php echo $url_base_mesa; ?>listar" class="btn btn-outline-dark btn-lg">Volver a la Lista</a>
            </div>
        </div>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>