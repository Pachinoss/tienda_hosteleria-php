<?php
// Lógica para saber en qué página estamos y mostrar/ocultar el carrito
 $current_action = isset($_GET['action']) ? $_GET['action'] : 'inicio';
// Mostramos el carrito en todo menos en el inicio y en el login
 $mostrar_carrito = !in_array($current_action, ['inicio', 'login', 'logout']);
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
<nav class="navbar navbar-expand-lg navbar-dark bg-danger">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="https://p16-common-sign.tiktokcdn-eu.com/tos-no1a-avt-0068c001-no/53390ff137b9f7ffc669cf69cac8cb28~tplv-tiktokx-cropcenter:1080:1080.jpeg?dr=10399&refresh_token=65d9dc43&x-expires=1783954800&x-signature=XGfsFdASTIdZTWmcBL58RzxMf28%3D&t=4d5b0474&ps=13740610&shp=a5d48078&shcp=81f88b70&idc=no1a" alt="Logo" width="40" height="40" class="rounded-circle me-2">
            <strong>El Buen Gusto</strong>
        </a>
        
        <!-- BOTÓN HAMBURGUESA PARA MÓVILES -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                
                <!-- 1. INICIO -->
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_action == 'inicio') ? 'active fw-bold' : ''; ?>" href="index.php">Inicio</a>
                </li>

                <!-- 2. MENÚ -->
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_action == 'listar') ? 'active fw-bold' : ''; ?>" href="index.php?action=listar">Menú</a>
                </li>

                <!-- 3. SOBRE NOSOTROS -->
                <li class="nav-item">
                    <a class="nav-link" href="index.php#nosotros">Sobre Nosotros</a>
                </li>
                
                <!-- Separador visual sutil (solo en pantallas grandes) -->
                <li class="nav-item d-none d-lg-block"><div class="vr text-white opacity-50 mx-2"></div></li>

                <!-- 4. CONTÁCTANOS (CAMBIADO DE SITIO) -->
                <li class="nav-item mt-2 mt-lg-0">
                    <a class="nav-link" href="index.php#contacto">Contáctanos</a>
                </li>

                <?php if(isset($_SESSION['logueado']) && $_SESSION['logueado'] == true): ?>
                    <!-- VISTA DE DUEÑO (Oculta Acceso y Carrito normal) -->
                    <li class="nav-item me-2 mt-2 mt-lg-0">
                        <a href="index.php?action=nuevo" class="btn btn-warning btn-sm w-100"><i class="fas fa-plus"></i> Añadir Plato</a>
                    </li>
                    <li class="nav-item mt-2 mt-lg-0">
                        <a href="index.php?action=logout" class="nav-link"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                    </li>
                <?php else: ?>
                    <!-- 5. ACCESO (CAMBIADO DE SITIO) -->
                    <li class="nav-item me-2 mt-2 mt-lg-0">
                        <a href="index.php?action=login" class="btn btn-outline-light btn-sm w-100"><i class="fas fa-user-shield"></i> Acceso</a>
                    </li>

                    <!-- 6. CARRITO (Solo aparece si NO estás en el Inicio) -->
                    <?php if($mostrar_carrito): ?>
                        <li class="nav-item mt-2 mt-lg-0">
                            <a class="nav-link position-relative" href="index.php?action=verCarrito">
                                <i class="fas fa-shopping-cart"></i> Carrito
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
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>
<?php if($mostrar_carrito): ?>
<div class="container mt-4">
<?php endif; ?>