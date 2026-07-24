<?php require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <img src="<?php echo $this->producto->imagen; ?>" class="card-img-top" style="height: 400px; object-fit: cover;" alt="Imagen">
            <div class="card-body text-center">
                <h2 class="card-title"><?php echo $this->producto->nombre; ?></h2>
                <p class="card-text lead fs-5"><?php echo $this->producto->descripcion; ?></p>
                <h3 class="text-success">Precio: €<?php echo $this->producto->precio; ?></h3>
                <hr>
                <a href="index.php?role=cliente&action=add&id=<?php echo $this->producto->id; ?>" class="btn btn-outline-warning btn-lg"><i class="fas fa-cart-plus"></i> Añadir al Pedido</a>
                <a href="index.php?role=cliente&action=menu" class="btn btn-secondary btn-lg">Volver al Menú</a>
            </div>
        </div>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>