<?php
/**
 * ============================================================================
 * VISTA INICIO — pagina de inicio (portada + nosotros + contacto)
 * ============================================================================
 * - Portada "infinita": div con imagen de fondo fija (ver .portada-infinita
 *   en style.css), texto de marca y boton "Ver Nuestra Carta" (mantiene la
 *   mesa si el cliente entro por QR, ?mesa=N).
 * - Seccion "nosotros": texto de marca e imagen.
 * - Seccion "contacto": direccion, telefono, email y redes leidos de
 *   config/settings.php (fuente unica), y mapa de Google embebido.
 * ============================================================================
 */
require_once 'views/layouts/layout_header.php'; ?>

<div class="portada-infinita position-relative overflow-hidden mt-n4">
    <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 d-flex flex-column justify-content-center align-items-center text-center text-white p-4">
        <p class="text-warning text-uppercase fw-bold small mb-2" style="letter-spacing: 3px;">comida tradicional en Madrid</p>
        <h1 class="display-1 fw-bold">nombre de tu local</h1>
        <div class="bg-warning mx-auto my-4" style="width: 80px; height: 4px;"></div>
        <p class="lead fw-light mb-4">Sabores auténticos, recetas heredadas y la pasión por la buena mesa se unen en cada uno de nuestros platos.</p>
        <a href="<?php echo (isset($_SESSION['mesa_cliente']) ? 'index.php?mesa=' . $_SESSION['mesa_cliente'] . '&amp;action=listar' : 'index.php?action=listar'); ?>" class="btn btn-outline-light btn-lg px-5 text-uppercase fw-semibold shadow-lg">
            Ver Nuestra Carta
        </a>
        <a href="#nosotros" class="position-absolute bottom-0 text-white mb-4 text-decoration-none">
            <i class="fas fa-chevron-down fs-4 opacity-50"></i>
        </a>
    </div>
</div>

<div class="container my-5 py-5">
    <section id="nosotros" class="row align-items-center mb-5">
        <div class="col-lg-6 mb-4 mb-lg-0">
            <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?q=80&w=1000&auto=format&fit=crop" class="img-fluid shadow-lg border border-dark border-4" alt="Cocina">
        </div>
        <div class="col-lg-6 ps-lg-5">
            <span class="text-warning text-uppercase fw-bold small" style="letter-spacing: 2px;">Nuestra Esencia</span>
            <h2 class="fw-bold mt-2 mb-4 display-5">Sobre Nosotros</h2>
            <hr class="w-25 text-warning border-3 opacity-100">
            <p class="text-muted fs-5 lh-lg">
                En <strong class="text-dark">Panadería "nombre de tu local" </strong> no solo cocinamos comida, cocinamos tradición. Desde nuestros orígenes, nos hemos dedicado a rescatar las recetas de la abuela, utilizando ingredientes frescos y técnicas auténticas.
            </p>
            <p class="text-muted fs-5 lh-lg">
                Cada plato es una celebración de nuestra cultura, preparado con el cariño y el respeto que merece la verdadera gastronomía paisa, directamente desde Carabanchel para tu paladar.
            </p>
        </div>
    </section>

    <section id="contacto" class="row align-items-center">
        <div class="col-lg-5 mb-4 mb-lg-0 pe-lg-5">
            <span class="text-warning text-uppercase fw-bold small" style="letter-spacing: 2px;">Ven a Visitarnos</span>
            <h2 class="fw-bold mt-2 mb-4 display-5">Contáctanos</h2>
            <ul class="list-unstyled fs-5">
                <li class="mb-3 d-flex align-items-start text-muted">
                    <i class="fas fa-map-marker-alt text-warning me-3 mt-1"></i>
                    <span><?php echo htmlspecialchars($settings['direccion_calle']); ?><br><?php echo htmlspecialchars($settings['ciudad'] . ', ' . $settings['codigo_postal']); ?></span>
                </li>
                <li class="mb-3 d-flex align-items-center text-muted">
                    <i class="fas fa-phone-alt text-warning me-3"></i>
                    <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^+0-9]/', '', $settings['telefono'])); ?>" class="text-muted text-decoration-none"><?php echo htmlspecialchars($settings['telefono']); ?></a>
                </li>
                <li class="mb-3 d-flex align-items-center text-muted">
                    <i class="fas fa-envelope text-warning me-3"></i>
                    <a href="mailto:<?php echo htmlspecialchars($settings['email']); ?>" class="text-muted text-decoration-none"><?php echo htmlspecialchars($settings['email']); ?></a>
                </li>
                <li class="d-flex align-items-center gap-3 mt-4">
                    <a href="<?php echo htmlspecialchars($settings['redes']['tiktok']); ?>" target="_blank" class="text-muted fs-4 text-decoration-none"><i class="fab fa-tiktok"></i></a>
                    <a href="<?php echo htmlspecialchars($settings['redes']['instagram']); ?>" target="_blank" class="text-muted fs-4 text-decoration-none"><i class="fab fa-instagram"></i></a>
                </li>
            </ul>
        </div>
        <div class="col-lg-7">
            <div class="shadow-lg border border-dark border-4 overflow-hidden">
                <iframe 
                    src="https://maps.google.com/maps?q=Calle+del+Halcon+38,+Carabanchel,+28025+Madrid&t=&z=16&ie=UTF8&iwloc=&output=embed" 
                    width="100%" height="400px" style="border:0;" allowfullscreen="" loading="lazy">
                </iframe>
            </div>
        </div>
    </section>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>