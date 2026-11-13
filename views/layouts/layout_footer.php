<?php
/**
 * ============================================================================
 * LAYOUT FOOTER — pie comun, modales y carrito lateral (drawer)
 * ============================================================================
 * - Cierra el <div class="container"> que abrio layout_header.
 * - Footer con 3 columnas (Marca col-lg-5 / Legal col-lg-2 / Horario col-lg-5)
 *   alimentadas desde config/settings.php.
 * - Modal de soporte (formulario Web3Forms) + modal de notificacion usado
 *   por el carrito (confirmacion de pedido).
 * - Drawer lateral "Mi Pedido" (#carrito-drawer): se rellena por AJAX con
 *   obtener_carrito y contiene comentario para el personal, toggle "Para
 *   llevar" y el boton "Ver y Confirmar Pedido".
 * - Carga los CDN de Bootstrap y el JS principal (main.js).
 * ============================================================================
 */
 $current_action = isset($_GET['action']) ? $_GET['action'] : 'inicio';
 $mostrar_footer_container = !in_array($current_action, ['inicio', 'login', 'logout']);
 $settings = require __DIR__ . '/../../config/settings.php';
?>
</main>
<footer class="bg-dark text-white-50 pt-5 pb-2 small">
    <div class="container">
        <div class="row g-4">
            
            <div class="col-lg-6">
                <h4 class="mb-0"><img src="<?php echo htmlspecialchars($settings['logo_claro']); ?>" alt="<?php echo htmlspecialchars($settings['nombre']); ?>" class="footer-brand-logo" width="519" height="160"></h4>
                <p class="mt-3 lh-lg">
                    Panadería y restaurante de comida tradicional en el corazón de Madrid. Tradición, sabor y calidad artesanal desde nuestro origen hasta tu mesa.
                </p>
                <div class="d-flex gap-3 mt-3 fs-4">
                    <?php foreach (array_filter($settings['redes']) as $red => $url): ?>
                    <a href="<?php echo htmlspecialchars($url); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo htmlspecialchars(ucfirst($red) . ' de ' . $settings['nombre']); ?>" class="text-warning text-decoration-none me-3"><i class="fab fa-<?php echo htmlspecialchars($red); ?>"></i></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <h6 class="text-warning text-uppercase fw-bold mb-3" style="letter-spacing: 2px;">Legal</h6>
                <ul class="list-unstyled d-flex flex-column gap-2">
                    <li><a href="index.php?action=privacidad" class="text-decoration-none text-white-50">Política de Privacidad</a></li>
                    <li><a href="index.php?action=cookies" class="text-decoration-none text-white-50">Política de Cookies</a></li>
                    <li><a href="index.php?action=devoluciones" class="text-decoration-none text-white-50">Devoluciones y Reembolsos</a></li>
                    <li><a href="index.php?action=terminos" class="text-decoration-none text-white-50">Términos y Condiciones</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <h6 class="text-warning text-uppercase fw-bold mb-3" style="letter-spacing: 2px;">Horario</h6>
                <ul class="list-unstyled d-flex flex-column gap-1">
                    <li class="d-flex justify-content-between"><span>Lun - Vie:</span> <span class="text-white fw-bold"><?php echo htmlspecialchars($settings['horarios']['lun_vie']); ?></span></li>
                    <li class="d-flex justify-content-between"><span>Sábados:</span> <span class="text-white fw-bold"><?php echo htmlspecialchars($settings['horarios']['sab']); ?></span></li>
                    <li class="d-flex justify-content-between"><span>Domingos:</span> <span class="text-white fw-bold"><?php echo htmlspecialchars($settings['horarios']['dom']); ?></span></li>
                </ul>
                <div class="mt-3">
                    <button type="button" class="btn btn-link text-white-50 p-0 text-decoration-none border-0" data-bs-toggle="modal" data-bs-target="#modalSoporte">
                        <i class="fas fa-envelope text-warning me-2"></i>Contactar con soporte
                    </button>
                </div>
            </div>

        </div>
        
        <hr class="border-secondary mt-4 mb-3">
        <div class="text-center">
            <p class="mb-0">&copy; <?= date('Y') ?> GermaX. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>

<!-- MODAL DE SOPORTE WEB3FORMS -->
<div class="modal fade" id="modalSoporte" tabindex="-1" aria-labelledby="modalSoporteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-warning shadow-lg">
            <div class="modal-header bg-dark text-white border-bottom border-warning">
                <h5 class="modal-title" id="modalSoporteLabel"><i class="fas fa-headset text-warning me-2"></i> Enviar Mensaje a Soporte</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-dark p-4">
                <form id="form-soporte">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-bold">Tu Nombre</label>
                        <input type="text" class="form-control" id="name" name="name" autocomplete="name" required placeholder="Ej. Juan Pérez">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-bold">Tu Correo Electrónico</label>
                        <input type="email" class="form-control" id="email" name="email" autocomplete="email" required placeholder="ejemplo@correo.com">
                    </div>
                    <div class="mb-4">
                        <label for="message" class="form-label fw-bold">Mensaje</label>
                        <textarea class="form-control" id="message" name="message" rows="4" required placeholder="¿En qué te podemos ayudar?"></textarea>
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

<!-- MODAL DE CONFIRMACIÓN GENÉRICO (Sustituye al confirm/alert del navegador) -->
<div class="modal fade" id="modalConfirmacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center border-0 shadow-lg" style="background-color: #2c3e50; color: white;">
            <div class="modal-body p-4">
                <i class="fas fa-question-circle text-warning mb-3" style="font-size: 3rem;"></i>
                <h5 class="fw-bold mb-3" id="confirmacion-titulo">¿Estás seguro?</h5>
                <p class="text-white-50 mb-4" id="confirmacion-mensaje"></p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-outline-light px-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-warning px-3 fw-bold" id="btn-confirmar-accion">Confirmar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="carrito-drawer-backdrop" id="carrito-drawer-backdrop"></div>
<aside class="carrito-drawer" id="carrito-drawer" aria-hidden="true" aria-label="Mi pedido" role="dialog" aria-modal="true" inert>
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
        <p class="order-context"><?php echo $mesa_cliente ? 'Pedido para la mesa ' . (int)$mesa_cliente : 'Para enviar tu pedido, escanea el QR de tu mesa.'; ?></p>
        <div class="mb-3">
            <label for="pedido-comentario-drawer" class="form-label small fw-bold text-dark mb-1">
                <i class="fas fa-comment-dots text-warning me-1"></i> Comentario para el personal
            </label>
            <textarea id="pedido-comentario-drawer" class="form-control form-control-sm" rows="2" maxlength="255"
                      placeholder="Ej. sin cebolla, poco sal, al punto..."></textarea>
        </div>
        <div class="card border rounded shadow-sm mb-3">
            <div class="card-body py-2 d-flex align-items-center justify-content-between gap-3">
                <span class="fw-bold text-dark small">
                    <i class="fas fa-shopping-bag text-warning me-1"></i> Para llevar
                </span>
                <div class="form-check form-switch mb-0 flex-shrink-0">
                    <input class="form-check-input" type="checkbox" id="pedido-para-llevar-drawer" role="switch">
                    <label class="form-check-label" for="pedido-para-llevar-drawer">
                        <span class="visually-hidden">Para llevar</span>
                    </label>
                </div>
            </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="text-dark fw-bold">Total</span>
            <strong class="fs-5 text-warning" id="carrito-drawer-total" aria-live="polite">0,00 €</strong>
        </div>
        <p class="small text-muted mb-2">Enviar el pedido no realiza ningún cobro. El pago se gestiona con el personal.</p>
        <button type="button" id="carrito-drawer-ver" class="btn btn-warning w-100 fw-bold shadow-sm" <?php if (!$mesa_cliente): ?>disabled<?php endif; ?>>
            <i class="fas fa-paper-plane me-1" aria-hidden="true"></i> Enviar pedido a cocina
        </button>
    </div>
</aside>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="views/public/main.js?v=10"></script>

</body>
</html>
