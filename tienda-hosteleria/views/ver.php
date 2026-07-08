
<?php require_once 'layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <img src="<?php echo $this->producto->imagen; ?>" class="card-img-top" style="height: 400px; object-fit: cover;" alt="Imagen">
            <div class="card-body text-center">
                <h2 class="card-title"><?php echo $this->producto->nombre; ?></h2>
                <p class="card-text lead"><?php echo $this->producto->descripcion; ?></p>
                <h3 class="text-success">Precio: $<?php echo $this->producto->precio; ?></h3>
                <a href="index.php" class="btn btn-secondary mt-3">Volver a la Lista</a>
            </div>
        </div>
    </div>
</div>
<?php require_once 'layouts/layout_footer.php'; ?>