<?php require_once 'layouts/layout_header.php'; ?>
<h2>Añadir Nuevo Plato</h2>
<form action="index.php?role=admin&action=nuevo" method="POST">
    <div class="mb-3">
        <label class="form-label">Nombre del Plato</label>
        <input type="text" name="nombre" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Descripción</label>
        <textarea name="descripcion" class="form-control" rows="3" required></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label">Precio (€)</label>
        <input type="number" step="0.01" name="precio" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">URL de la Imagen</label>
        <input type="text" name="imagen" class="form-control" placeholder="https://...">
    </div>
    <button type="submit" class="btn btn-success">Guardar Plato</button>
    <a href="index.php?role=admin&action=listar" class="btn btn-secondary">Cancelar</a>
</form>
<?php require_once 'layouts/layout_footer.php'; ?>