<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="<?php echo htmlspecialchars($token,ENT_QUOTES,'UTF-8'); ?>"><title><?php echo htmlspecialchars($title); ?></title><link rel="stylesheet" href="views/public/operaciones.css?v=1"></head>
<body data-ops-view="<?php echo $admin?'admin':'public'; ?>">
<header class="ops-header"><a href="index.php">Local QR</a><nav><a href="index.php?action=operaciones">Carta</a><a href="index.php?action=operaciones&amp;view=admin">Gestión</a><a href="index.php?action=modo_caja">Caja clásica</a></nav></header>
<main><h1 id="ops-page-title"><?php echo $admin?'Centro de operaciones':'Nuestra carta'; ?></h1><p id="ops-status" role="status" aria-live="polite">Cargando…</p><div id="ops-result" role="status" aria-live="polite"></div>
<?php if (!$admin): ?><link rel="stylesheet" href="views/public/mesa.css?v=1"><?php $mesaOps=true; require __DIR__.'/../../views/partials/mesa_cliente.php'; ?><?php endif; ?>
<div id="ops-content"></div></main>
<dialog id="ops-dialog"><button type="button" id="ops-dialog-close" class="ops-close" aria-label="Cerrar">×</button><div id="ops-dialog-body"></div></dialog>
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script><script src="views/public/operaciones.js?v=2"></script></body></html>
