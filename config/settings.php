<?php
/**
 * ============================================================================
 * SETTINGS — Configuracion del negocio (UNICA fuente de datos publicos)
 * ============================================================================
 * Array central con los datos del local usados por:
 * - layout_header.php  -> <title>, meta description, Open Graph, JSON-LD.
 * - layout_footer.php  -> nombre, redes y horarios del footer.
 * - views/inicio.php   -> direccion, telefono, email, redes de la seccion contacto.
 * - generar_qrs.php    -> base URL de los QR de mesa.
 * Cambiar aqui un dato actualiza toda la web.
 * ============================================================================
 */
return [
    'nombre' => 'El Buen Gusto',
    'nombre_comercial' => 'Panadería El Buen Gusto Paisa',
    'eslogan' => 'Cocina Colombiana',
    'descripcion' => 'Panadería y restaurante colombiano en Carabanchel, Madrid. Tradición, sabor y calidad artesanal desde nuestro origen hasta tu mesa.',
    'direccion_calle' => 'Calle del Halcón, 38',
    'ciudad' => 'Madrid',
    'codigo_postal' => '28025',
    'direccion_completa' => 'Calle del Halcón, 38, Carabanchel, 28025 Madrid',
    'telefono' => '+34 686 79 22 15',
    'email' => 'joanpabloorozco@gmail.com',
    'geo' => ['lat' => 40.3815, 'lng' => -3.7498],
    'horarios' => [
        'lun_vie' => '8:00 - 21:00',
        'sab' => '9:00 - 22:00',
        'dom' => '9:00 - 15:00',
    ],
    'redes' => [
        'tiktok' => 'https://www.tiktok.com/@elbuen_gusto0',
        'instagram' => 'https://www.instagram.com/elbuengusto_0/',
    ],
    'logo' => 'views/public/img/logoenpng.png',
];
