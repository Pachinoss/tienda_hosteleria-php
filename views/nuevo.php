<?php
/**
 * ============================================================================
 * VISTA NUEVO — alta de producto (solo propietario)
 * ============================================================================
 * Formulario multipart con token CSRF. Envia POST a index.php?action=nuevo;
 * ProductoController::nuevo() valida el token, procesa la imagen subida
 * (o la URL externa) y crea el producto. Sin campos obligatorios aqui el
 * navegador evita el envio, y el servidor vuelve a proteger cada operacion.
 * ============================================================================
 */
require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <h2 class="mb-4">Añadir Nuevo Plato</h2>
        <form action="index.php?action=nuevo" method="POST" enctype="multipart/form-data" class="bg-white p-4 shadow rounded">
            <input type="hidden" name="_token" value="<?php echo generarTokenCsrf(); ?>">
            <div class="mb-3">
                <label for="producto-categoria" class="form-label fw-bold">Categoría</label>
                <select id="producto-categoria" name="categoria" class="form-select" required>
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
                <label for="producto-descripcion" class="form-label fw-bold">Descripción</label>
                <textarea id="producto-descripcion" name="descripcion" class="form-control" rows="3" required></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Precio (€)</label>
                <input type="number" step="0.01" name="precio" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Imagen del Plato</label>
                <input type="file" name="imagen" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                <small class="text-muted">Formatos: JPG, PNG, WEBP, GIF. Máx 5MB. Se optimizará automáticamente.</small>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Modelo 3D (Opcional)</label>
                <input type="file" name="modelo_3d" class="form-control" accept=".glb,.gltf">
                <small class="text-muted">Formatos: GLB, GLTF. Máx 10MB.</small>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">O URL externa (opcional)</label>
                <input type="text" name="imagen_url" class="form-control" placeholder="https://...">
                <small class="text-muted">Si no subes archivo, puedes poner una URL.</small>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-success fw-bold">Guardar Plato</button>
                <a href="index.php?action=listar" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>