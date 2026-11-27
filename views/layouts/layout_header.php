<?php
/**
 * ============================================================================
 * LAYOUT HEADER — cabecera comun de todas las paginas publicas
 * ============================================================================
 * - Resuelve el contador del carrito: si hay mesa activa lo lee de
 *   carrito_mesas (compartido); si no, de $_SESSION['carrito'].
 * - Carga config/settings.php y genera el <head> completo: title dinamico
 *   segun ?action, meta description, canonical, Open Graph, Twitter Cards
 *   y el JSON-LD Schema.org del restaurante (fase 12 del PRD_V3).
 * - Pinta la barra de navegacion: marca, Inicio, Menu, Nosotros, Contacto,
 *   y segun sesion el boton de carrito/Acceso o el panel de administracion
 *   (Añadir, QR, Salir) para el propietario.
 * - Abre el contenedor <div class="container"> que layout_footer cierra.
 * ============================================================================
 */
 $current_action = isset($_GET['action']) ? $_GET['action'] : 'inicio';
 $mostrar_carrito = in_array($current_action, ['listar', 'ver'], true) && http_response_code() !== 503;
 $cantidad_carrito = 0;
 $mesa_cliente = $_SESSION['mesa_cliente'] ?? null;
 $url_base_mesa = $mesa_cliente ? 'index.php?mesa=' . $mesa_cliente . '&amp;action=' : 'index.php?action=';
if(isset($_SESSION['carrito'])) {
    foreach($_SESSION['carrito'] as $item) {
        $cantidad_carrito += $item['cantidad'];
    }
}
if ($mesa_cliente && $mostrar_carrito && http_response_code() !== 503) {
    try {
        require_once __DIR__ . '/../../config/database.php';
        require_once __DIR__ . '/../../models/CarritoMesaModel.php';
        $db_header = (new Database())->getConnection();
        if (!$db_header) {
            throw new RuntimeException('Servicio de carrito no disponible');
        }
        $stmt_mesa = $db_header->prepare("SELECT id FROM mesas WHERE numero = ? LIMIT 1");
        $stmt_mesa->execute([$mesa_cliente]);
        $mesa_db_id = $stmt_mesa->fetchColumn();
        if ($mesa_db_id) {
            $cantidad_carrito = (new CarritoMesaModel($db_header))->contar((int)$mesa_db_id);
        }
    } catch (Throwable $e) {
        error_log("layout_header carrito mesa: " . $e->getMessage());
    }
}

$settings = require __DIR__ . '/../../config/settings.php';
$es_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? '') == 443);
$protocolo = $es_https ? 'https' : 'http';
$base_url = $protocolo . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/';
$url_canonica = $base_url . 'index.php' . ($current_action !== 'inicio' ? '?action=' . $current_action : '');
$url_logo = $base_url . $settings['logo'];

$titulos = [
    'inicio' => $settings['nombre'] . ' - Panadería y Restaurante de Comida Tradicional en Madrid',
    'listar' => 'Nuestra Carta - ' . $settings['nombre'],
    'mesa' => 'Tu mesa - ' . $settings['nombre'],
    'ver' => 'Detalle del Producto - ' . $settings['nombre'],
    'login' => 'Acceso Propietario - ' . $settings['nombre'],
    'modo_caja' => 'Modo Caja - ' . $settings['nombre'],
    'generar_qrs' => 'Códigos QR - ' . $settings['nombre'],
    'privacidad' => 'Política de Privacidad - ' . $settings['nombre'],
    'cookies' => 'Política de Cookies - ' . $settings['nombre'],
    'devoluciones' => 'Política de Devoluciones y Reembolsos - ' . $settings['nombre'],
    'terminos' => 'Términos y Condiciones de Uso - ' . $settings['nombre'],
];
$titulo_pagina = $titulos[$current_action] ?? $settings['nombre'] . ' - Restaurante';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($titulo_pagina); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($settings['descripcion']); ?>">
    <meta name="robots" content="index, follow">
    <meta name="author" content="<?php echo htmlspecialchars($settings['nombre_comercial']); ?>">
    <meta name="theme-color" content="#173c32">
    <link rel="canonical" href="<?php echo htmlspecialchars($url_canonica); ?>">
    <link rel="icon" type="image/svg+xml" href="<?php echo htmlspecialchars($settings['logo_compacto']); ?>">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($settings['nombre']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($titulo_pagina); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($settings['descripcion']); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($url_canonica); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($url_logo); ?>">
    <meta property="og:locale" content="es_ES">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($titulo_pagina); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($settings['descripcion']); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($url_logo); ?>">

    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Restaurant",
        "name": "<?php echo htmlspecialchars($settings['nombre']); ?>",
        "image": "<?php echo htmlspecialchars($url_logo); ?>",
        "servesCuisine": "Tradicional",
        <?php if (!empty($settings['telefono'])): ?>
        "telephone": "<?php echo htmlspecialchars($settings['telefono']); ?>",
        <?php endif; ?>
        "email": "<?php echo htmlspecialchars($settings['email']); ?>",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "<?php echo htmlspecialchars($settings['direccion_calle']); ?>",
            "addressLocality": "<?php echo htmlspecialchars($settings['ciudad']); ?>",
            <?php if (!empty($settings['codigo_postal'])): ?>
            "postalCode": "<?php echo htmlspecialchars($settings['codigo_postal']); ?>",
            <?php endif; ?>
            "addressCountry": "ES"
        },
        <?php if (!empty($settings['geo'])): ?>
        "geo": {
            "@type": "GeoCoordinates",
            "latitude": <?php echo $settings['geo']['lat']; ?>,
            "longitude": <?php echo $settings['geo']['lng']; ?>
        },
        <?php endif; ?>
        "openingHoursSpecification": [
            { "@type": "OpeningHoursSpecification", "dayOfWeek": ["Monday","Tuesday","Wednesday","Thursday","Friday"], "opens": "08:00", "closes": "21:00" },
            { "@type": "OpeningHoursSpecification", "dayOfWeek": ["Saturday"], "opens": "09:00", "closes": "22:00" },
            { "@type": "OpeningHoursSpecification", "dayOfWeek": ["Sunday"], "opens": "09:00", "closes": "15:00" }
        ],
        "sameAs": <?php echo json_encode(array_values(array_filter($settings['redes'])), JSON_UNESCAPED_SLASHES); ?>
    }
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="views/public/style.css">
    <link rel="stylesheet" href="views/public/design.css?v=10">
    <?php if ($current_action === 'inicio'): ?>
        <link rel="stylesheet" href="views/public/inicio.css?v=2">
    <?php endif; ?>
</head>
<body class="page-<?php echo htmlspecialchars($current_action); ?>" data-carrito-activo="<?php echo $mostrar_carrito ? '1' : '0'; ?>">
<a class="skip-link" href="#contenido">Saltar al contenido</a>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom border-warning border-1 py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center text-decoration-none" href="index.php">
            <img src="<?php echo htmlspecialchars($settings['logo_claro']); ?>" alt="<?php echo htmlspecialchars($settings['nombre'] . ' · ' . $settings['eslogan']); ?>" class="brand-logo" width="519" height="160">
        </a>
        
        <button class="navbar-toggler border-warning" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Abrir navegación">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                
                <?php if ($mesa_cliente): ?>
                    <li class="nav-item">
                        <a href="index.php?action=mesa&amp;mesa=<?php echo (int)$mesa_cliente; ?>" class="nav-link text-warning fw-bold small text-uppercase" aria-label="Abrir panel de mi mesa">
                            <i class="fas fa-chair me-1"></i> Mesa <?php echo $mesa_cliente; ?>
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link text-white-50 text-uppercase fw-semibold small <?php echo ($current_action == 'inicio') ? 'active text-white' : ''; ?>" href="<?php echo $mesa_cliente ? 'index.php?mesa=' . $mesa_cliente : 'index.php'; ?>">Inicio</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white-50 text-uppercase fw-semibold small <?php echo ($current_action == 'listar') ? 'active text-white' : ''; ?>" href="<?php echo $url_base_mesa; ?>listar">La carta</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white-50 text-uppercase fw-semibold small" href="<?php echo $mesa_cliente ? 'index.php?mesa=' . $mesa_cliente . '#nosotros' : 'index.php#nosotros'; ?>">Nosotros</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white-50 text-uppercase fw-semibold small" href="<?php echo $mesa_cliente ? 'index.php?mesa=' . $mesa_cliente . '#contacto' : 'index.php#contacto'; ?>">Contacto</a>
                </li>

                <?php if(isset($_SESSION['logueado']) && $_SESSION['logueado'] == true): ?>
                    <li class="nav-item ms-2">
                        <a href="index.php?action=nuevo" class="btn btn-warning btn-sm fw-semibold shadow-sm"><i class="fas fa-plus me-1"></i>Añadir</a>
                    </li>
                    <li class="nav-item">
                        <a href="index.php?action=generar_qrs" class="nav-link text-white-50 small" aria-label="Gestionar códigos QR"><i class="fas fa-qrcode"></i></a>
                    </li>
                    <li class="nav-item">
                        <a href="index.php?action=logout" class="nav-link text-warning small">Salir</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-2">
                        <a href="index.php?action=login" class="btn btn-outline-warning btn-sm text-uppercase fw-semibold small">Gestión</a>
                    </li>

                    <?php if($mostrar_carrito): ?>
                        <li class="nav-item">
                            <button type="button" class="btn btn-link nav-link text-warning fs-5 position-relative p-0 border-0" id="enlace-carrito-navbar" aria-label="Ver mi pedido">
                                <i class="fas fa-shopping-bag"></i>
                                <span id="cart-count-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark" style="display: <?= $cantidad_carrito > 0 ? 'inline' : 'none' ?>;"><?= $cantidad_carrito ?></span>
                            </button>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>
<?php 
 $error_msg = obtenerError();
if ($error_msg): ?>
    <div class="container mt-3">
        <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars($error_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
<?php endif; ?>

<main id="contenido" tabindex="-1" class="<?php echo $current_action === 'inicio' ? 'home-main' : 'container page-content'; ?>">
