<?php require_once './tienda-hosteleria/views/layouts/layout_header.php'; ?>
<h2 class="mb-4"><i class="fas fa-receipt"></i> Resumen de tu Pedido</h2>

<?php if(!isset($_SESSION['carrito']) || empty($_SESSION['carrito'])): ?>
    <div class="alert alert-warning text-center">
        <h4>Tu carrito está vacío</h4>
        <a href="index.php?role=cliente&action=menu" class="btn btn-primary mt-3">Ver Menú</a>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-bordered bg-white">
            <thead class="table-dark">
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
                        <td class="fw-bold"><?php echo htmlspecialchars($item['nombre']); ?></td>
                        <td>€<?php echo number_format($item['precio'], 2); ?></td>
                        <td class="text-center fs-5"><?php echo $item['cantidad']; ?></td>
                        <td class="text-success fw-bold fs-5">€<?php echo number_format($subtotal, 2); ?></td>
                        <td class="text-center">
                            <a href="index.php?role=cliente&action=eliminarDeCarrito&id=<?php echo $item['id']; ?>" class="btn btn-outline-danger btn-sm" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-success">
                    <td colspan="4" class="text-end fw-bold fs-4">TOTAL A PAGAR:</td>
                    <td class="fw-bold fs-4">€<?php echo number_format($total_general, 2); ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="d-flex justify-content-between mt-3">
        <div>
            <a href="index.php?role=cliente&action=menu" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Seguir Comprando</a>
            <a href="index.php?role=cliente&action=vaciarCarrito" class="btn btn-outline-danger" onclick="return confirm('¿Vaciar todo el carrito?')"><i class="fas fa-times"></i> Vaciar Carrito</a>
        </div>
        <button class="btn btn-success btn-lg" onclick="alert('¡Pedido procesado con éxito! (Aquí iría el checkout real)')">
            <i class="fas fa-credit-card"></i> Confirmar Pedido
        </button>
    </div>
<?php endif; ?>
<br>

<?php require_once './tienda-hosteleria/views/layouts/layout_footer.php'; ?>