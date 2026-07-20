<?php require_once 'layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
                <!-- Se cambió object-fit: cover por contain y se añadió un fondo sutil -->
                <img src="<?php echo $this->producto->imagen; ?>" class="card-img-top img-fluid" style="max-height: 450px; width: 100%; object-fit: contain; background-color: #f4f6f9;" alt="Imagen del plato">            
                <div class="card-body text-center">
                <h2 class="card-title"><?php echo $this->producto->nombre; ?></h2>
                <p class="card-text lead fs-5"><?php echo $this->producto->descripcion; ?></p>
                <h3 class="text-success">Precio: €<?php echo number_format($this->producto->precio, 2); ?></h3>
                <hr>
                
                <!-- Si es cliente, botón de añadir al carrito -->
                <?php if(!isset($_SESSION['logueado'])): ?>
                    <a href="index.php?action=add&id=<?php echo $this->producto->id; ?>" class="btn btn-warning btn-lg"><i class="fas fa-cart-plus"></i> Añadir al Pedido</a>
                <?php endif; ?>

                <a href="index.php?action=listar" class="btn btn-outline-dark btn-lg">Volver a la Lista</a>
            </div>
        </div>
    </div>
</div>
<?php require_once 'layouts/layout_footer.php'; ?>