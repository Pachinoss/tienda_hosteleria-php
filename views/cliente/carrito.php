<?php require_once 'views/layouts/layout_header.php'; ?>

<h2 class="mb-4 text-dark fw-bold"><i class="fas fa-receipt text-warning me-2"></i> Resumen de tu Pedido</h2>

<?php if ($es_mesa_compartida): ?>
    <div class="alert alert-warning border-warning small py-2">
        <i class="fas fa-users me-2"></i> Carrito compartido de la mesa: todos los comensales ven y actualizan este pedido en tiempo real.
    </div>
<?php endif; ?>

<div id="carrito-vacio" class="<?php echo empty($carrito_items) ? '' : 'd-none'; ?>">
    <div class="alert alert-dark text-center border border-warning">
        <i class="fas fa-shopping-cart fs-1 text-muted d-block mb-3"></i>
        <h4 class="text-dark">Tu carrito está vacío</h4>
        <a href="<?php echo (isset($_SESSION['mesa_cliente']) ? 'index.php?mesa=' . $_SESSION['mesa_cliente'] . '&amp;action=listar' : 'index.php?action=listar'); ?>" class="btn btn-warning mt-3 fw-semibold text-uppercase">Ver Menú</a>
    </div>
</div>

<div id="carrito-contenido" class="<?php echo empty($carrito_items) ? 'd-none' : ''; ?>">
    <div class="table-responsive bg-white shadow rounded">
        <table class="table table-bordered mb-0">
            <thead class="bg-dark text-white">
                <tr>
                    <th width="10%">Imagen</th>
                    <th>Plato</th>
                    <th width="15%">Precio Unidad</th>
                    <th width="10%">Cantidad</th>
                    <th width="20%">Subtotal</th>
                    <th width="10%">Acción</th>
                </tr>
            </thead>
            <tbody id="carrito-tbody">
                <?php
                foreach ($carrito_items as $item):
                    $subtotal = $item['precio'] * $item['cantidad'];
                ?>
                    <tr class="align-middle">
                        <td><img src="<?php echo htmlspecialchars(obtenerUrlImagen($item['imagen'] ?? '')); ?>" class="img-fluid rounded" style="width: 50px; height: 50px; object-fit: cover;" alt="<?php echo htmlspecialchars($item['nombre']); ?>" loading="lazy">
                        <td class="fw-bold text-dark"><?php echo htmlspecialchars($item['nombre']); ?></td>
                        <td class="text-muted"><?php echo formatoPrecio($item['precio']); ?></td>
                        <td class="text-center fs-5 fw-bold text-dark"><?php echo $item['cantidad']; ?></td>
                        <td class="text-warning fw-bold fs-5"><?php echo formatoPrecio($subtotal); ?></td>
                        <td class="text-center">
                            <a href="<?php echo (isset($_SESSION['mesa_cliente']) ? 'index.php?mesa=' . $_SESSION['mesa_cliente'] . '&amp;action=eliminarDeCarrito&amp;id=' : 'index.php?action=eliminarDeCarrito&id='); ?><?php echo $item['producto_id'] ?? $item['id']; ?>" class="btn btn-outline-danger btn-sm" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <td colspan="4" class="text-end fw-bold fs-4 text-dark">TOTAL A PAGAR:</td>
                    <td class="fw-bold fs-4 text-warning" id="carrito-total-general"><?php echo formatoPrecio($total_general); ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-md-7">
            <label for="pedido-comentario" class="form-label fw-bold text-dark">
                <i class="fas fa-comment-dots text-warning me-1"></i> Comentario para el personal
            </label>
            <textarea id="pedido-comentario" class="form-control" rows="2" maxlength="255"
                      placeholder="Ej. sin cebolla, poco sal, al punto..."></textarea>
        </div>
        <div class="col-md-5 d-flex align-items-end">
            <div class="form-check form-switch form-check-lg w-100 p-3 border rounded bg-white shadow-sm">
                <input class="form-check-input" type="checkbox" id="pedido-para-llevar">
                <label class="form-check-label fw-bold text-dark" for="pedido-para-llevar">
                    <i class="fas fa-shopping-bag text-warning me-1"></i> Para llevar
                </label>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-4">
        <div class="d-flex gap-2">
            <a href="<?php echo (isset($_SESSION['mesa_cliente']) ? 'index.php?mesa=' . $_SESSION['mesa_cliente'] . '&amp;action=listar' : 'index.php?action=listar'); ?>" class="btn btn-outline-dark fw-semibold">
                <i class="fas fa-arrow-left me-1"></i> Seguir Comprando
            </a>
        </div>
        
        <button id="btn-confirmar-pedido" class="btn btn-warning btn-lg text-uppercase fw-bold shadow">
            <i class="fas fa-credit-card me-2"></i> Confirmar Pedido
        </button>
    </div>

    <!-- VENTANA MODAL VACIAR CARRITO -->
    <div class="modal fade" id="modalVaciarCarrito" tabindex="-1" aria-labelledby="modalVaciarCarritoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-dark shadow-lg">
                <div class="modal-header bg-dark text-white border-bottom border-warning">
                    <h5 class="modal-title" id="modalVaciarCarritoLabel">
                        <i class="fas fa-exclamation-triangle text-warning me-2"></i>Confirmar Acción
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <i class="fas fa-shopping-cart text-muted mb-3 d-block" style="font-size: 4rem;"></i>
                    <h4 class="fw-bold text-dark">¿Estás seguro?</h4>
                    <p class="text-muted mt-2 mb-0">Esta acción eliminará todos los productos de tu pedido actual y no se podrá deshacer.</p>
                </div>
                <div class="modal-footer d-flex justify-content-center border-0 pt-0 pb-4">
                    <button type="button" class="btn btn-outline-dark px-4 fw-semibold" data-bs-dismiss="modal">
                        No, cancelar
                    </button>
                    <a href="<?php echo (isset($_SESSION['mesa_cliente']) ? 'index.php?mesa=' . $_SESSION['mesa_cliente'] . '&amp;action=vaciarCarrito' : 'index.php?action=vaciarCarrito'); ?>" class="btn btn-danger px-4 fw-semibold">
                        Sí, vaciar todo
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const contenedor = document.getElementById('carrito-contenido');
    const vacio = document.getElementById('carrito-vacio');
    const tbody = document.getElementById('carrito-tbody');
    const totalEl = document.getElementById('carrito-total-general');
    if (!contenedor || !vacio || !tbody || !totalEl) return;

    const urlBase = '<?php echo (isset($_SESSION['mesa_cliente']) ? 'index.php?mesa=' . (int)$_SESSION['mesa_cliente'] : 'index.php'); ?>';
    const escapar = (s) => String(s).replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[c]);
    const fmtPrecio = (n) => Number(n).toFixed(2).replace('.', ',') + ' €';

    function renderizar(data) {
        const items = data.items || [];
        const hayItems = items.length > 0;
        contenedor.classList.toggle('d-none', !hayItems);
        vacio.classList.toggle('d-none', hayItems);

        if (hayItems) {
            tbody.innerHTML = items.map(item => {
                const subtotal = (item.precio * item.cantidad).toFixed(2);
                const eliminarHref = urlBase + '&action=eliminarDeCarrito&id=' + item.id;
                return '<tr class="align-middle">' +
                    '<td><img src="' + escapar(item.imagen_url) + '" class="img-fluid rounded" style="width: 50px; height: 50px; object-fit: cover;" alt="' + escapar(item.nombre) + '" loading="lazy"></td>' +
                    '<td class="fw-bold text-dark">' + escapar(item.nombre) + '</td>' +
                    '<td class="text-muted">' + fmtPrecio(item.precio) + '</td>' +
                    '<td class="text-center fs-5 fw-bold text-dark">' + item.cantidad + '</td>' +
                    '<td class="text-warning fw-bold fs-5">' + fmtPrecio(subtotal) + '</td>' +
                    '<td class="text-center"><a href="' + eliminarHref + '" class="btn btn-outline-danger btn-sm" title="Eliminar"><i class="fas fa-trash"></i></a></td>' +
                    '</tr>';
            }).join('');
            totalEl.innerText = fmtPrecio(data.total);
        }
    }

    setInterval(() => {
        fetch('index.php?action=obtener_carrito')
            .then(r => r.json())
            .then(data => renderizar(data))
            .catch(() => {});
    }, 3000);
});
</script>
<br>

<?php require_once 'views/layouts/layout_footer.php'; ?>
