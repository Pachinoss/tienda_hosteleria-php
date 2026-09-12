<?php
/**
 * ============================================================================
 * VISTA EDITAR — modificacion de un producto (solo propietario)
 * ============================================================================
 * Precarga los valores actuales ($this->producto) en el formulario. Envia
 * POST a index.php?action=editar&id=... con token CSRF; el controlador
 * valida, borra la imagen anterior si se sube una nueva y actualiza.
 * ============================================================================
 */
require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-9">
        <h2 class="mb-4">Editar Plato</h2>
        <form action="index.php?action=editar&id=<?php echo htmlspecialchars($this->producto->id); ?>" method="POST" enctype="multipart/form-data" class="bg-white p-4 shadow rounded">
            <input type="hidden" name="_token" value="<?php echo generarTokenCsrf(); ?>">
            <input type="hidden" name="imagen_actual" value="<?php echo htmlspecialchars($this->producto->imagen); ?>">
            <div class="mb-3">
                <label for="producto-categoria" class="form-label fw-bold">Categoría</label>
                <select id="producto-categoria" name="categoria" class="form-select" required>
                    <option value="platos_principales" <?php echo ($this->producto->categoria == 'platos_principales') ? 'selected' : ''; ?>>Platos Principales</option>
                    <option value="desayunos" <?php echo ($this->producto->categoria == 'desayunos') ? 'selected' : ''; ?>>Desayunos</option>
                    <option value="refrescos" <?php echo ($this->producto->categoria == 'refrescos') ? 'selected' : ''; ?>>Refrescos</option>
                    <option value="jugos" <?php echo ($this->producto->categoria == 'jugos') ? 'selected' : ''; ?>>Jugos</option>
                    <option value="postres" <?php echo ($this->producto->categoria == 'postres') ? 'selected' : ''; ?>>Postres</option>
                    <option value="panaderia" <?php echo ($this->producto->categoria == 'panaderia') ? 'selected' : ''; ?>>Panadería</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Nombre del Plato</label>
                <input type="text" name="nombre" class="form-control" value="<?php echo htmlspecialchars($this->producto->nombre); ?>" required>
            </div>
            <div class="mb-3">
                <label for="producto-descripcion" class="form-label fw-bold">Descripción</label>
                <textarea id="producto-descripcion" name="descripcion" class="form-control" rows="3" required><?php echo htmlspecialchars($this->producto->descripcion); ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Precio (€)</label>
                <input type="number" step="0.01" name="precio" class="form-control" value="<?php echo $this->producto->precio; ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Imagen Actual</label>
                <div>
                    <img src="<?php echo htmlspecialchars(obtenerUrlImagen($this->producto->imagen)); ?>" class="img-thumbnail" style="max-height: 120px;" alt="Imagen actual">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Cambiar Imagen (opcional)</label>
                <input type="file" name="imagen" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                <small class="text-muted">Formatos: JPG, PNG, WEBP, GIF. Máx 5MB. Se optimizará automáticamente.</small>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Modelo 3D Actual</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($this->producto->modelo_3d ?? 'No subido'); ?>" readonly>
                <input type="hidden" name="modelo_actual" value="<?php echo htmlspecialchars($this->producto->modelo_3d ?? ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Cambiar Modelo 3D (opcional)</label>
                <input type="file" name="modelo_3d" class="form-control" accept=".glb,.gltf">
                <small class="text-muted">Formatos: GLB, GLTF. Máx 10MB.</small>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-warning fw-bold">Actualizar Plato</button>
                <a href="index.php?action=listar" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>