<?php
/**
 * ============================================================================
 * VISTA LOGIN — acceso del propietario
 * ============================================================================
 * Formulario que envia POST a index.php?action=login con un token CSRF
 * oculto. El procesado (validacion de credenciales y sesion) ocurre en el
 * front controller; aqui solo se muestra el formulario y, si existe,
 * el mensaje de error recibido ($error_login).
 * ============================================================================
 */
require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="card shadow border-0">
            <div class="card-header bg-dark text-white text-center">
                <h4 class="mb-0">Acceso Propietario</h4>
            </div>
            <div class="card-body p-4">
                <?php if(isset($error_login)): ?>
                    <div class="alert alert-danger"><?= $error_login ?></div>
                <?php endif; ?>
                
                <form action="index.php?action=login" method="POST" autocomplete="off">
                    <input type="hidden" name="_token" value="<?php echo generarTokenCsrf(); ?>">
                    <div class="mb-3">
                        <label class="form-label">Usuario</label>
                        <input type="text" name="usuario" class="form-control" required autofocus autocomplete="off">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Contraseña</label>
                        <input type="password" name="password" class="form-control" required autocomplete="new-password">
                    </div>
                    <button type="submit" name="btn_login" class="btn btn-warning w-100">Iniciar Sesión</button>
                </form>
                <div class="text-center mt-3">
                    <a href="index.php" class="text-muted small">← Volver al menú público</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>