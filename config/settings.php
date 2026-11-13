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
    'nombre' => 'Local QR',
    'nombre_comercial' => 'Local QR',
    'eslogan' => 'comida tradicional',
    'descripcion' => 'Local QR, panadería y restaurante de comida tradicional en Madrid. Tradición, sabor y calidad artesanal desde nuestro origen hasta tu mesa.',
    'direccion_calle' => 'Calle Miguel Delibes',
    'ciudad' => 'Madrid',
    'codigo_postal' => '',
    'direccion_completa' => 'Calle Miguel Delibes, Madrid',
    // Mantener vacío hasta disponer de un teléfono confirmado por el negocio.
    'telefono' => '',
    'email' => 'joanpabloorozco@gmail.com',
    'web' => 'https://hosteleriaqr.loveslife.biz',
    'zona_horaria' => 'Europe/Madrid',
    'geo' => null,
    'horarios' => [
        'lun_vie' => '8:00 - 21:00',
        'sab' => '9:00 - 22:00',
        'dom' => '9:00 - 15:00',
    ],
    'redes' => [
        'tiktok' => '',
        'instagram' => '',
    ],
    'logo' => 'logo/local-qr-horizontal.svg',
    'logo_claro' => 'logo/local-qr-horizontal-claro.svg',
    'logo_compacto' => 'logo/local-qr-compacto.svg',
    'logo_ticket' => 'logo/local-qr-una-tinta.pbm',
];
