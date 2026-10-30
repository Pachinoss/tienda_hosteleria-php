<?php require_once 'views/layouts/layout_header.php'; ?>
<section class="home-hero">
    <div class="hero-copy">
        <span class="eyebrow">PANADERÍA & RESTAURANTE · MADRID</span>
        <h1>La buena mesa<br>empieza <em>aquí.</em></h1>
        <p>Un momento para disfrutar de la comida tradicional, de los sabores de siempre y de la compañía.</p>
        <div class="hero-actions">
            <a href="<?php echo $url_base_mesa; ?>listar" class="btn btn-warning">Explorar la carta <i class="fas fa-arrow-right ms-3" aria-hidden="true"></i></a>
            <a href="#contacto" class="hero-secondary">Ven a conocernos</a>
        </div>
        <div class="hero-location"><i class="fas fa-location-dot" aria-hidden="true"></i> <?php echo htmlspecialchars($settings['direccion_calle'] . ' · ' . $settings['ciudad']); ?></div>
    </div>
    <div class="hero-photo">
        <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?q=80&w=1000&auto=format&fit=crop" alt="Ambiente de restaurante" width="1000" height="1100" fetchpriority="high">
        <div class="hero-caption"><span>SABORES QUE NOS REÚNEN</span><strong>Tradición en cada encuentro.</strong></div>
    </div>
</section>
<div class="home-service-strip">
    <span><i class="fas fa-utensils" aria-hidden="true"></i> Comida tradicional</span>
    <span><i class="fas fa-bread-slice" aria-hidden="true"></i> Panadería y restaurante</span>
    <span><i class="fas fa-qrcode" aria-hidden="true"></i> Tu carta, siempre a mano</span>
</div>
<section id="nosotros" class="container story-section">
    <div><span class="eyebrow">NUESTRA ESENCIA</span><h2>El sabor de nuestras raíces.<br>Tu sitio en Madrid.</h2></div>
    <div class="story-copy"><p>En <?php echo htmlspecialchars($settings['nombre']); ?>, la comida tradicional es el punto de encuentro. Una mesa para compartir, conversar y volver a los sabores de siempre.</p><p>Descubre los platos, desayunos y propuestas de panadería en nuestra carta. Si ya estás en el local, escanea el código QR de tu mesa para preparar tu pedido.</p><a href="<?php echo $url_base_mesa; ?>listar" class="text-link">Descubre la carta <span aria-hidden="true">↗</span></a></div>
</section>
<section id="contacto" class="container visit-section">
    <div class="visit-details"><span class="eyebrow">TE ESPERAMOS</span><h2>Nos vemos<br>en la mesa.</h2>
        <address><?php echo htmlspecialchars($settings['direccion_completa']); ?></address>
        <a class="contact-phone" href="tel:<?php echo htmlspecialchars(preg_replace('/[^+0-9]/', '', $settings['telefono'])); ?>"><?php echo htmlspecialchars($settings['telefono']); ?></a>
        <a class="contact-email" href="mailto:<?php echo htmlspecialchars($settings['email']); ?>"><?php echo htmlspecialchars($settings['email']); ?></a>
        <dl class="opening-hours"><div><dt>Lunes a viernes</dt><dd><?php echo htmlspecialchars($settings['horarios']['lun_vie']); ?></dd></div><div><dt>Sábado</dt><dd><?php echo htmlspecialchars($settings['horarios']['sab']); ?></dd></div><div><dt>Domingo</dt><dd><?php echo htmlspecialchars($settings['horarios']['dom']); ?></dd></div></dl>
        <a class="btn btn-dark" href="https://www.google.com/maps/search/?api=1&amp;query=<?php echo rawurlencode($settings['direccion_completa']); ?>" target="_blank" rel="noopener noreferrer">Cómo llegar <i class="fas fa-arrow-up-right-from-square ms-2" aria-hidden="true"></i></a>
    </div>
    <div class="visit-map"><iframe title="Ubicación del restaurante" src="https://maps.google.com/maps?q=<?php echo rawurlencode($settings['direccion_completa']); ?>&amp;z=16&amp;output=embed" width="100%" height="540" style="border:0" loading="lazy" allowfullscreen></iframe></div>
</section>
<?php require_once 'views/layouts/layout_footer.php'; ?>
