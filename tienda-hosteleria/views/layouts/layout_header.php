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
<nav class="navbar navbar-expand-lg navbar-dark bg-danger">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="https://p16-common-sign.tiktokcdn-eu.com/tos-no1a-avt-0068c001-no/53390ff137b9f7ffc669cf69cac8cb28~tplv-tiktokx-cropcenter:1080:1080.jpeg?dr=10399&refresh_token=3c442e32&x-expires=1783666800&x-signature=GBAAvk1LvBFAwECewUsnC0nYqfw%3D&t=4d5b0474&ps=13740610&shp=a5d48078&shcp=81f88b70&idc=no1a" alt="Logo" width="40" height="40" class="rounded-circle me-2">
            <strong>El Buen Gusto</strong>
        </a>
        
        <!-- ESTE ES EL BOTÓN HAMBURGUESA QUE FALTABA -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                
                <!-- Si el dueño está logueado, mostramos el botón de Añadir Plato -->
                <?php if(isset($_SESSION['logueado']) && $_SESSION['logueado'] == true): ?>
                    <li class="nav-item me-2 mt-2 mt-lg-0">
                        <a href="index.php?action=nuevo" class="btn btn-warning btn-sm w-100"><i class="fas fa-plus"></i> Añadir Plato</a>
                    </li>
                    <li class="nav-item">
                        <a href="index.php?action=logout" class="nav-link"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                    </li>
                <?php else: ?>
                    <!-- Si NO está logueado, mostramos Login y Carrito -->
                    <li class="nav-item me-2 mt-2 mt-lg-0">
                        <a href="index.php?action=login" class="btn btn-outline-light btn-sm w-100"><i class="fas fa-user-shield"></i> Acceso</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="index.php?action=verCarrito">
                            <i class="fas fa-shopping-cart"></i> Mi Pedido
                            <?php 
                            $cantidad_carrito = 0;
                            if(isset($_SESSION['carrito'])) {
                                foreach($_SESSION['carrito'] as $item) {
                                    $cantidad_carrito += $item['cantidad'];
                                }
                            }
                            if($cantidad_carrito > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark"><?= $cantidad_carrito ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>
<div class="container mt-4">