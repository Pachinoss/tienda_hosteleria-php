<?php
 $current_action = isset($_GET['action']) ? $_GET['action'] : 'inicio';
 $mostrar_carrito = !in_array($current_action, ['inicio', 'login', 'logout']);
// ---Calcular los items del carrito ---
 $cantidad_carrito = 0;
if(isset($_SESSION['carrito'])) {
    foreach($_SESSION['carrito'] as $item) {
        $cantidad_carrito += $item['cantidad'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>El Buen Gusto - Restaurante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="tienda-hosteleria/views/public/style.css">
</head>
<body>

<!-- bg-dark para fondo oscuro, border-bottom border-warning para la línea dorada -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom border-warning border-1 py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center text-decoration-none" href="index.php">
            <img src="https://p16-common-sign.tiktokcdn-eu.com/tos-no1a-avt-0068c001-no/53390ff137b9f7ffc669cf69cac8cb28~tplv-tiktokx-cropcenter:1080:1080.jpeg?dr=10399&refresh_token=65d9dc43&x-expires=1783954800&x-signature=XGfsFdASTIdZTWmcBL58RzxMf28%3D&t=4d5b0474&ps=13740610&shp=a5d48078&shcp=81f88b70&idc=no1a" alt="Logo" class="rounded-circle border border-warning me-3" width="50" height="50">
            <div class="lh-1">
                <span class="text-white fw-bold text-uppercase fs-5">El Buen Gusto</span>
                <br>
                <!-- text-warning para el dorado, text-uppercase y small para el subtítulo -->
                <span class="text-warning text-uppercase" style="font-size: 0.7rem; letter-spacing: 2px;">Cocina Colombiana</span>
            </div>
        </a>
        
        <button class="navbar-toggler border-warning" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                
                <li class="nav-item">
                    <a class="nav-link text-white-50 text-uppercase fw-semibold small <?php echo ($current_action == 'inicio') ? 'active text-white' : ''; ?>" href="index.php">Inicio</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white-50 text-uppercase fw-semibold small <?php echo ($current_action == 'listar') ? 'active text-white' : ''; ?>" href="index.php?action=listar">Menú</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white-50 text-uppercase fw-semibold small" href="index.php#nosotros">Nosotros</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white-50 text-uppercase fw-semibold small" href="index.php#contacto">Contacto</a>
                </li>

                <?php if(isset($_SESSION['logueado']) && $_SESSION['logueado'] == true): ?>
                    <li class="nav-item ms-2">
                        <a href="index.php?action=nuevo" class="btn btn-warning btn-sm fw-semibold shadow-sm"><i class="fas fa-plus me-1"></i>Añadir</a>
                    </li>
                    <li class="nav-item">
                        <a href="index.php?action=logout" class="nav-link text-warning small">Salir</a>
                    </li>
                <?php else: ?>
                    <!-- btn-outline-warning para el botón dorado -->
                    <li class="nav-item ms-2">
                        <a href="index.php?action=login" class="btn btn-outline-warning btn-sm text-uppercase fw-semibold small">Acceso</a>
                    </li>

                    <?php if($mostrar_carrito): ?>
                        <li class="nav-item">
                            <a class="nav-link text-warning fs-5 position-relative" href="index.php?action=verCarrito">
                                <i class="fas fa-shopping-bag"></i>
                                <span id="cart-count-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark" style="display: <?= $cantidad_carrito > 0 ? 'inline' : 'none' ?>;"><?= $cantidad_carrito ?></span>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>
<?php if($mostrar_carrito): ?>
<div class="container mt-5">
<?php endif; ?>
<br>