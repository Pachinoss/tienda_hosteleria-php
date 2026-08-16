<?php
/**
 * ============================================================================
 * VISTA BORRAR — confirmacion de eliminacion de producto (solo propietario)
 * ============================================================================
 * Pagina de confirmacion ANTES de borrar: pide confirmacion explicita via
 * POST con token CSRF. El borrado fisico (fila + imagen) lo ejecuta
 * ProductoController::borrar(); un GET a esta vista nunca elimina nada.
 * ============================================================================
 */
require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-6 text-center">
        <h2 class="text-danger">Confirmar Eliminación</h2>
        <p>¿Estás seguro de que deseas eliminar el plato: <strong><?php echo htmlspecialchars($this->producto->nombre); ?></strong>?</p>
        <img src="<?php echo htmlspecialchars(obtenerUrlImagen($this->producto->imagen)); ?>" class="img-thumbnail mb-3" style="max-height: 200px;" alt="<?php echo htmlspecialchars($this->producto->nombre); ?>" loading="lazy">
        
        <form action="index.php?action=borrar&id=<?php echo htmlspecialchars($this->producto->id); ?>" method="POST">
            <input type="hidden" name="_token" value="<?php echo generarTokenCsrf(); ?>">
            <button type="submit" class="btn btn-danger">Sí, Eliminar</button>
            <a href="index.php?action=listar" class="btn btn-secondary">Cancelar</a>        
        </form>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>