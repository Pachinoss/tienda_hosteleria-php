<?php require_once 'layouts/layout_header.php'; ?>

<!-- Cerramos el container del header para que la imagen sea ancha -->
</div> 

<!-- ========================================== -->
<!-- HERO SECTION (Imagen de Presentación)      -->
<!-- ========================================== -->
<section class="hero-section d-flex align-items-center justify-content-center text-center text-white">
    <div class="contenido-hero px-3">
        <p class="lead fs-5 mb-2 text-warning fw-bold">BIENVENIDOS A</p>
        <h1 class="display-2 fw-bold mb-4" style="font-family: 'Georgia', serif;">El Buen Gusto</h1>
        <p class="lead fs-4 mb-5 mx-auto" style="max-width: 600px;">Sabores auténticos de la cocina colombiana, tradición y calidad en cada bocado.</p>
        <a href="index.php?action=listar" class="btn btn-danger btn-lg px-5 py-3 fw-bold shadow-lg btn-carta">
            <i class="fas fa-book-open me-2"></i> Ver Nuestra Carta
        </a>
    </div>
</section>

<!-- Reabrimos el container para el contenido de abajo -->
<div class="container mt-5 mb-5">

    <!-- ========================================== -->
    <!-- SECCIÓN: SOBRE NOSOTROS                    -->
    <!-- ========================================== -->
    <section id="nosotros" class="row align-items-center mb-5 py-4">
        <div class="col-md-6 mb-4 mb-md-0">
            <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?q=80&w=1000&auto=format&fit=crop" class="img-fluid rounded shadow" alt="Cocina tradicional colombiana">
        </div>
        <div class="col-md-6">
            <span class="text-danger fw-bold text-uppercase" style="letter-spacing: 2px;">Nuestra Historia</span>
            <h2 class="fw-bold mt-2 mb-3">Sobre Nosotros</h2>
            <div style="width: 60px; height: 4px; background-color: #dc3545;" class="mb-4"></div>
            <p class="text-muted fs-5">
                En <strong>El Buen Gusto</strong> no solo cocinamos comida, cocinamos tradición. Desde nuestros orígenes, nos hemos dedicado a rescatar las recetas de la abuela, utilizando ingredientes frescos y técnicas auténticas.
            </p>
            <p class="text-muted">
                Cada plato es una celebración de nuestra cultura, preparado con el cariño y el respeto que merece la verdadera gastronomía paisa.
            </p>
        </div>
    </section>

    <!-- ========================================== -->
    <!-- SECCIÓN: CONTACTO                          -->
    <!-- ========================================== -->
    <section id="contacto" class="row mb-4">
        <div class="col-md-5 mb-4 mb-md-0">
            <span class="text-danger fw-bold text-uppercase" style="letter-spacing: 2px;">Estamos para ti</span>
            <h2 class="fw-bold mt-2 mb-3">Contáctanos</h2>
            <div style="width: 60px; height: 4px; background-color: #dc3545;" class="mb-4"></div>
            <p class="text-muted fs-5">¿Quieres reservar mesa o hacer un pedido especial? ¡Escríbenos!</p>
            
            <ul class="list-unstyled mt-4 fs-5">
                <li class="mb-3 text-muted">
                    <i class="fas fa-map-marker-alt text-danger me-3 fa-fw"></i> Av. Principal 123, Tu Ciudad
                </li>
                <li class="mb-3 text-muted">
                    <i class="fas fa-phone text-danger me-3 fa-fw"></i> +34 900 123 456
                </li>
                <li class="mb-3 text-muted">
                    <i class="fas fa-envelope text-danger me-3 fa-fw"></i> joanpabloorozco@gmail.com
                </li>
                <li class="mb-3">
                    <i class="fab fa-tiktok text-danger me-3 fa-fw"></i> 
                    <a href="https://www.tiktok.com/@elbuen_gusto0" target="_blank" class="text-muted text-decoration-none fw-bold">@elbuen_gusto0</a>
                </li>
            </ul>
        </div>
        <div class="col-md-7">
            <div class="rounded shadow overflow-hidden" style="height: 100%; min-height: 350px;">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3976.6!2d-74.072092!3d4.710989!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8e3f85c4f0b4b4b7%3A0x6b4b4b4b4b4b4b4b!2sBogot%C3%A1%2C%20Colombia!5e0!3m2!1ses!2ses!4v1689900000000!5m2!1ses!2ses" 
                    width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy">
                </iframe>
            </div>
        </div>
    </section>

</div>

<!-- ========================================== -->
<!-- ESTILOS CSS LIMPIOS                         -->
<!-- ========================================== -->
<style>
    /* Imagen principal más pequeña y limpia */
    .hero-section {
        background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), 
                    url('https://images.unsplash.com/photo-1551504734-5ee1c4a1479b?q=80&w=2000&auto=format&fit=crop') center/cover no-repeat;
        /* La hacemos más pequeña (70% de la pantalla en vez del 95%) */
        height: 70vh; 
        /* Restamos exactamente 16px (1rem) para eliminar el hueco blanco que deja el mt-4 del header */
        margin-top: -1rem; 
        /* Volvemos a sumar 16px para que el texto no se pegue al menú */
        padding-top: 1rem; 
    }

    /* Sombra en el texto para que se lea siempre */
    .contenido-hero h1, .contenido-hero p {
        text-shadow: 2px 2px 10px rgba(0,0,0,0.8);
    }

    /* Efecto hover elegante para el botón CARTA */
    .btn-carta {
        transition: all 0.3s ease-in-out;
        border: 2px solid white;
    }
    .btn-carta:hover {
        background-color: white !important;
        color: #dc3545 !important;
        transform: scale(1.05);
    }

    /* Suavizar scroll al pulsar en "Sobre nosotros" o "Contacto" */
    html {
        scroll-behavior: smooth;
    }
</style>

<?php require_once 'layouts/layout_footer.php'; ?>