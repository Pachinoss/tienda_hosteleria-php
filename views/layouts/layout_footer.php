<?php
 $current_action = isset($_GET['action']) ? $_GET['action'] : 'inicio';
 $mostrar_footer_container = !in_array($current_action, ['inicio', 'login', 'logout']);
 $settings = require __DIR__ . '/../../config/settings.php';
if ($mostrar_footer_container): ?>
</div> 
<?php endif; ?>
<br>
<footer class="bg-dark text-white-50 pt-5 pb-2 small">
    <div class="container">
        <div class="row g-4">
            
            <div class="col-lg-4">
                <h4 class="text-white fw-bold"><?php echo htmlspecialchars($settings['nombre']); ?></h4>
                <p class="mt-3 lh-lg">
                    Panadería y restaurante colombiano en el corazón de Madrid. Tradición, sabor y calidad artesanal desde nuestro origen hasta tu mesa.
                </p>
                <div class="d-flex gap-3 mt-3 fs-5">
                    <a href="<?php echo htmlspecialchars($settings['redes']['tiktok']); ?>" target="_blank" class="text-warning text-decoration-none"><i class="fab fa-tiktok"></i></a>
                    <a href="<?php echo htmlspecialchars($settings['redes']['instagram']); ?>" target="_blank" class="text-warning text-decoration-none"><i class="fab fa-instagram"></i></a>
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <h6 class="text-warning text-uppercase fw-bold mb-3" style="letter-spacing: 2px;">Menú</h6>
                <?php $mesa_cliente = $_SESSION['mesa_cliente'] ?? null; ?>
                <ul class="list-unstyled d-flex flex-column gap-2">
                    <li><a href="<?php echo $mesa_cliente ? 'index.php?mesa=' . $mesa_cliente : 'index.php'; ?>" class="text-decoration-none text-white-50">Inicio</a></li>
                    <li><a href="<?php echo $mesa_cliente ? 'index.php?mesa=' . $mesa_cliente . '&amp;action=listar' : 'index.php?action=listar'; ?>" class="text-decoration-none text-white-50">Nuestra Carta</a></li>
                    <li><a href="<?php echo $mesa_cliente ? 'index.php?mesa=' . $mesa_cliente . '#nosotros' : 'index.php#nosotros'; ?>" class="text-decoration-none text-white-50">Nosotros</a></li>
                    <li><a href="<?php echo $mesa_cliente ? 'index.php?mesa=' . $mesa_cliente . '#contacto' : 'index.php#contacto'; ?>" class="text-decoration-none text-white-50">Contacto</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <h6 class="text-warning text-uppercase fw-bold mb-3" style="letter-spacing: 2px;">Contacto</h6>
                <ul class="list-unstyled d-flex flex-column gap-2">
                    <li class="d-flex"><i class="fas fa-map-marker-alt text-warning me-2 mt-1"></i> <?php echo htmlspecialchars($settings['direccion_completa']); ?></li>
                    <li class="d-flex align-items-center"><i class="fas fa-phone-alt text-warning me-2"></i> <?php echo htmlspecialchars($settings['telefono']); ?></li>
                    <li class="d-flex align-items-center">
                        <i class="fas fa-envelope text-warning me-2"></i> 
                        <button type="button" class="btn btn-link text-white-50 p-0 text-decoration-none border-0 align-baseline text-start" data-bs-toggle="modal" data-bs-target="#modalSoporte">
                            Contactar con soporte
                        </button>
                    </li>
                </ul>
            </div>

            <div class="col-lg-3">
                <h6 class="text-warning text-uppercase fw-bold mb-3" style="letter-spacing: 2px;">Horario</h6>
                <ul class="list-unstyled d-flex flex-column gap-1">
                    <li class="d-flex justify-content-between"><span>Lun - Vie:</span> <span class="text-white fw-bold"><?php echo htmlspecialchars($settings['horarios']['lun_vie']); ?></span></li>
                    <li class="d-flex justify-content-between"><span>Sábados:</span> <span class="text-white fw-bold"><?php echo htmlspecialchars($settings['horarios']['sab']); ?></span></li>
                    <li class="d-flex justify-content-between"><span>Domingos:</span> <span class="text-white fw-bold"><?php echo htmlspecialchars($settings['horarios']['dom']); ?></span></li>
                </ul>
            </div>

        </div>
        
        <hr class="border-secondary mt-4 mb-3">
        <div class="text-center">
            <p class="mb-0">&copy; <?= date('Y') ?> <?php echo htmlspecialchars($settings['nombre_comercial']); ?> S.L. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>

<!-- MODAL DE SOPORTE WEB3FORMS -->
<div class="modal fade" id="modalSoporte" tabindex="-1" aria-labelledby="modalSoporteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-warning shadow-lg">
            <div class="modal-header bg-dark text-white border-bottom border-warning">
                <h5 class="modal-title" id="modalSoporteLabel"><i class="fas fa-headset text-warning me-2"></i> Enviar Mensaje a Soporte</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-dark p-4">
                <form id="form-soporte">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-bold">Tu Nombre</label>
                        <input type="text" class="form-control" name="name" required placeholder="Ej. Juan Pérez">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-bold">Tu Correo Electrónico</label>
                        <input type="email" class="form-control" name="email" required placeholder="ejemplo@correo.com">
                    </div>
                    <div class="mb-4">
                        <label for="message" class="form-label fw-bold">Mensaje</label>
                        <textarea class="form-control" name="message" rows="4" required placeholder="¿En qué te podemos ayudar?"></textarea>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning fw-bold shadow-sm">
                            <i class="fas fa-paper-plane me-1"></i> Enviar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- NUEVO: MODAL DE NOTIFICACIÓN (Sustituye al Alert) -->
<div class="modal fade" id="modalNotificacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center border-0 shadow-lg">
            <div class="modal-body p-4">
                <div id="notificacion-icono" class="mb-3"></div>
                <h5 class="fw-bold text-dark mb-4" id="notificacion-mensaje"></h5>
                <button type="button" class="btn btn-warning fw-bold px-4" data-bs-dismiss="modal">Aceptar</button>
            </div>
        </div>
    </div>
</div>

<div class="carrito-drawer-backdrop" id="carrito-drawer-backdrop"></div>
<aside class="carrito-drawer" id="carrito-drawer" aria-hidden="true" aria-label="Carrito de compras">
    <div class="carrito-drawer-header">
        <h5 class="mb-0"><i class="fas fa-shopping-bag me-2"></i> Mi Pedido</h5>
        <button type="button" class="btn-close btn-close-white" id="carrito-drawer-cerrar" aria-label="Cerrar carrito"></button>
    </div>
    <div class="carrito-drawer-body" id="carrito-drawer-body">
        <div class="text-center text-muted py-5">
            <i class="fas fa-shopping-cart fs-2 d-block mb-2"></i>
            Tu carrito está vacío
        </div>
    </div>
    <div class="carrito-drawer-footer">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="text-dark fw-bold">Total</span>
            <strong class="fs-5 text-warning" id="carrito-drawer-total">€0.00</strong>
        </div>
        <a id="carrito-drawer-ver" class="btn btn-warning w-100 fw-bold text-uppercase shadow-sm"
           href="<?php echo (isset($_SESSION['mesa_cliente']) ? 'index.php?mesa=' . (int)$_SESSION['mesa_cliente'] . '&amp;action=verCarrito' : 'index.php?action=verCarrito'); ?>">
            <i class="fas fa-credit-card me-1"></i> Ver y Confirmar Pedido
        </a>
    </div>
</aside>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="views/public/main.js"></script>

</body>
</html>