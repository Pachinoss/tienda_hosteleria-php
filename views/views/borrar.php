<?php require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-6 text-center">
        <h2 class="text-danger">Confirmar Eliminación</h2>
        <p>¿Estás seguro de que deseas eliminar el plato: <strong><?php echo $this->producto->nombre; ?></strong>?</p>
        <img src="<?php echo $this->producto->imagen; ?>" class="img-thumbnail mb-3" style="max-height: 200px;">
        
        <form action="index.php?action=borrar&id=<?php echo $this->producto->id; ?>" method="POST">
            <button type="submit" class="btn btn-danger">Sí, Eliminar</button>
            <a href="index.php?action=listar" class="btn btn-secondary">Cancelar</a>        
        </form>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>