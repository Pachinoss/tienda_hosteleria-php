<?php require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <h2 class="mb-4">Añadir Nuevo Plato</h2>
        <form action="index.php?action=nuevo" method="POST" class="bg-white p-4 shadow rounded">
            <input type="hidden" name="_token" value="<?php echo generarTokenCsrf(); ?>">
            <div class="mb-3">
                <label class="form-label fw-bold">Categoría</label>
                <select name="categoria" class="form-select" required>
                    <option value="platos_principales">Platos Principales</option>
                    <option value="desayunos">Desayunos</option>
                    <option value="refrescos">Refrescos</option>
                    <option value="jugos">Jugos</option>
                    <option value="postres">Postres</option>
                    <option value="panaderia">Panadería</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Nombre del Plato</label>
                <input type="text" name="nombre" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="3" required></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Precio (€)</label>
                <input type="number" step="0.01" name="precio" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">URL de la Imagen</label>
                <input type="text" name="imagen" class="form-control" placeholder="https://...">
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-success fw-bold">Guardar Plato</button>
                <a href="index.php?action=listar" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>