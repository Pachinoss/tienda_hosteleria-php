<?php require_once './tienda-hosteleria/views/layouts/layout_header.php'; ?>

<h2 class="mb-4 text-dark fw-bold"><i class="fas fa-receipt text-warning me-2"></i> Resumen de tu Pedido</h2>

<?php if(!isset($_SESSION['carrito']) || empty($_SESSION['carrito'])): ?>
    <div class="alert alert-dark text-center border border-warning">
        <i class="fas fa-shopping-cart fs-1 text-muted d-block mb-3"></i>
        <h4 class="text-dark">Tu carrito está vacío</h4>
        <a href="index.php?action=listar" class="btn btn-warning mt-3 fw-semibold text-uppercase">Ver Menú</a>
    </div>
<?php else: ?>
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
            <tbody>
                <?php 
                $total_general = 0;
                foreach ($_SESSION['carrito'] as $item): 
                    $subtotal = $item['precio'] * $item['cantidad'];
                    $total_general += $subtotal;
                ?>
                    <tr class="align-middle">
                        <td><img src="<?php echo $item['imagen']; ?>" class="img-fluid rounded" style="width: 50px; height: 50px; object-fit: cover;" alt=""></td>
                        <td class="fw-bold text-dark"><?php echo htmlspecialchars($item['nombre']); ?></td>
                        <td class="text-muted">€<?php echo number_format($item['precio'], 2); ?></td>
                        <td class="text-center fs-5 fw-bold text-dark"><?php echo $item['cantidad']; ?></td>
                        <td class="text-warning fw-bold fs-5">€<?php echo number_format($subtotal, 2); ?></td>
                        <td class="text-center">
                            <a href="index.php?action=eliminarDeCarrito&id=<?php echo $item['id']; ?>" class="btn btn-outline-danger btn-sm" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <td colspan="4" class="text-end fw-bold fs-4 text-dark">TOTAL A PAGAR:</td>
                    <td class="fw-bold fs-4 text-warning">€<?php echo number_format($total_general, 2); ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-4">
        <div class="d-flex gap-2">
            <a href="index.php?action=listar" class="btn btn-outline-dark fw-semibold">
                <i class="fas fa-arrow-left me-1"></i> Seguir Comprando
            </a>
            
            <!-- CAMBIO AQUÍ: Botón que abre la ventana modal -->
            <button type="button" class="btn btn-outline-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#modalVaciarCarrito">
                <i class="fas fa-trash me-1"></i> Vaciar Carrito
            </button>
        </div>
        
        <button class="btn btn-warning btn-lg text-uppercase fw-bold shadow" onclick="alert('¡Pedido procesado con éxito!')">
            <i class="fas fa-credit-card me-2"></i> Confirmar Pedido
        </button>
    </div>

    <!-- ========================================== -->
    <!-- VENTANA MODAL (TARJETA FLOTANTE)          -->
    <!-- ========================================== -->
    <div class="modal fade" id="modalVaciarCarrito" tabindex="-1" aria-labelledby="modalVaciarCarritoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-dark shadow-lg">
                
                <!-- Cabecera de la tarjeta -->
                <div class="modal-header bg-dark text-white border-bottom border-warning">
                    <h5 class="modal-title" id="modalVaciarCarritoLabel">
                        <i class="fas fa-exclamation-triangle text-warning me-2"></i>Confirmar Acción
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <!-- Cuerpo de la tarjeta -->
                <div class="modal-body text-center py-4">
                    <i class="fas fa-shopping-cart text-muted mb-3 d-block" style="font-size: 4rem;"></i>
                    <h4 class="fw-bold text-dark">¿Estás seguro?</h4>
                    <p class="text-muted mt-2 mb-0">Esta acción eliminará todos los productos de tu pedido actual y no se podrá deshacer.</p>
                </div>
                
                <!-- Pie de la tarjeta con los botones -->
                <div class="modal-footer d-flex justify-content-center border-0 pt-0 pb-4">
                    <!-- Botón NO -->
                    <button type="button" class="btn btn-outline-dark px-4 fw-semibold" data-bs-dismiss="modal">
                        No, cancelar
                    </button>
                    <!-- Botón SÍ (Este es el que realmente ejecuta la acción de vaciar) -->
                    <a href="index.php?action=vaciarCarrito" class="btn btn-danger px-4 fw-semibold">
                        Sí, vaciar todo
                    </a>
                </div>
                
            </div>
        </div>
    </div>

<?php endif; ?>
<br>

<?php require_once './tienda-hosteleria/views/layouts/layout_footer.php'; ?>