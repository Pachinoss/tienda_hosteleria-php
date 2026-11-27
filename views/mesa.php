<?php require __DIR__.'/layouts/layout_header.php'; ?>
<link rel="stylesheet" href="views/public/mesa.css?v=1">
<?php if ($mesaValida): ?>
<?php require __DIR__.'/partials/mesa_cliente.php'; ?>
<?php else: ?>
<div class="alert alert-warning" role="alert"><h1 class="h3">No podemos abrir tu mesa</h1><p>Escanea un QR válido de la mesa o consulta al personal.</p><a href="index.php?action=listar" class="btn btn-dark">Consultar la carta</a></div>
<?php endif; ?>
<?php require __DIR__.'/layouts/layout_footer.php'; ?>
