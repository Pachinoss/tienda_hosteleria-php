<?php require_once 'views/layouts/layout_header.php'; ?>
<section class="home-hero">
    <div class="hero-copy">
        <span class="eyebrow">Panadería y restaurante · Madrid</span>
        <h1>Tu mesa te espera.</h1>
        <p>Un lugar para hacer una pausa, compartir y disfrutar de la comida tradicional.</p>
        <div class="hero-actions">
            <a href="<?php echo $url_base_mesa; ?>listar" class="btn btn-warning">Ver la carta <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
            <a href="#contacto" class="hero-secondary">Visítanos <i class="fas fa-arrow-down ms-1" aria-hidden="true"></i></a>
        </div>
        <div class="hero-location"><i class="fas fa-location-dot" aria-hidden="true"></i> <?php echo htmlspecialchars($settings['direccion_calle'] . ' · ' . $settings['ciudad']); ?></div>
    </div>
    <div class="hero-photo">
        <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&amp;fit=crop&amp;w=1800&amp;q=85" alt="Interior de un restaurante con mesas e iluminación cálida" width="1800" height="1200" fetchpriority="high">
    </div>
</section>
<div class="home-service-strip">
    <span><i class="fas fa-utensils" aria-hidden="true"></i> Cocina tradicional</span>
    <span><i class="fas fa-bread-slice" aria-hidden="true"></i> Panadería</span>
    <span><i class="fas fa-qrcode" aria-hidden="true"></i> Carta digital</span>
</div>
<section id="nosotros" class="container story-section">
    <div><span class="eyebrow">Sobre nosotros</span><h2>Los sabores de siempre, en buena compañía.</h2></div>
    <div class="story-copy"><p>En <?php echo htmlspecialchars($settings['nombre']); ?> te esperamos para desayunar, hacer una pausa o sentarte a comer. Nuestra carta reúne propuestas de panadería y platos tradicionales para compartir.</p><p>Si ya estás en el restaurante, escanea el QR de tu mesa para consultar la carta y hacer tu pedido.</p><a href="<?php echo $url_base_mesa; ?>listar" class="text-link">Explorar la carta <span aria-hidden="true">↗</span></a></div>
</section>
<section id="contacto" class="container visit-section">
    <div class="visit-details"><span class="eyebrow">Dónde estamos</span><h2>Ven a visitarnos.</h2>
        <address><?php echo htmlspecialchars($settings['direccion_completa']); ?></address>
        <?php if (!empty($settings['telefono'])): ?>
        <a class="contact-phone" href="tel:<?php echo htmlspecialchars(preg_replace('/[^+0-9]/', '', $settings['telefono'])); ?>"><?php echo htmlspecialchars($settings['telefono']); ?></a>
        <?php endif; ?>
        <a class="contact-email" href="mailto:<?php echo htmlspecialchars($settings['email']); ?>"><?php echo htmlspecialchars($settings['email']); ?></a>
        <dl class="opening-hours"><div><dt>Lunes a viernes</dt><dd><?php echo htmlspecialchars($settings['horarios']['lun_vie']); ?></dd></div><div><dt>Sábado</dt><dd><?php echo htmlspecialchars($settings['horarios']['sab']); ?></dd></div><div><dt>Domingo</dt><dd><?php echo htmlspecialchars($settings['horarios']['dom']); ?></dd></div></dl>
        <a class="btn btn-dark" href="https://www.google.com/maps/search/?api=1&amp;query=<?php echo rawurlencode($settings['direccion_completa']); ?>" target="_blank" rel="noopener noreferrer">Cómo llegar <i class="fas fa-arrow-up-right-from-square ms-2" aria-hidden="true"></i></a>
    </div>
    <div class="visit-map"><iframe title="Ubicación del restaurante" src="https://maps.google.com/maps?q=<?php echo rawurlencode($settings['direccion_completa']); ?>&amp;z=16&amp;output=embed" width="100%" height="540" style="border:0" loading="lazy" allowfullscreen></iframe></div>
</section>
<?php require_once 'views/layouts/layout_footer.php'; ?>
