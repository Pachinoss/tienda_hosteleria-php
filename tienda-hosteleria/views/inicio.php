<?php require_once 'layouts/layout_header.php'; ?>
</div> 

<!-- HERO SECTION CON BOOTSTRAP PURO -->
<!-- mt-n4 para compensar el margen del header y pegarlo -->
<div class="position-relative overflow-hidden mt-n4">
    <!-- Imagen que ocupa el 100% de la pantalla (vh-100) -->
    <img src="https://images.unsplash.com/photo-1551504734-5ee1c4a1479b?q=80&w=2000&auto=format&fit=crop" class="w-100 vh-100 object-fit-cover" alt="Comida Colombiana">
    
    <!-- Capa oscura superpuesta (bg-dark bg-opacity-50) y texto centrado (d-flex) -->
    <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 d-flex flex-column justify-content-center align-items-center text-center text-white p-4">
        <p class="text-warning text-uppercase fw-bold small mb-2" style="letter-spacing: 3px;">Tradición Colombiana en Madrid</p>
        <h1 class="display-1 fw-bold">El Buen Gusto</h1>
        <!-- Línea dorada decorativa -->
        <div class="bg-warning mx-auto my-4" style="width: 80px; height: 4px;"></div>
        <p class="lead fw-light mb-4">Sabores auténticos, recetas heredadas y la pasión por la buena mesa se unen en cada uno de nuestros platos.</p>
        <a href="index.php?action=listar" class="btn btn-outline-light btn-lg px-5 text-uppercase fw-semibold shadow-lg">
            Ver Nuestra Carta
        </a>
        
        <!-- Flecha animada (requiere un estilo mínimo en el CSS general) -->
        <a href="#nosotros" class="position-absolute bottom-0 text-white mb-4 text-decoration-none">
            <i class="fas fa-chevron-down fs-4 opacity-50"></i>
        </a>
    </div>
</div>

<div class="container my-5 py-5">
    <!-- SECCIÓN: SOBRE NOSOTROS -->
    <section id="nosotros" class="row align-items-center mb-5">
        <div class="col-lg-6 mb-4 mb-lg-0">
            <!-- Sombra y bordes con Bootstrap -->
            <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?q=80&w=1000&auto=format&fit=crop" class="img-fluid shadow-lg border border-dark border-4" alt="Cocina">
        </div>
        <div class="col-lg-6 ps-lg-5">
            <span class="text-warning text-uppercase fw-bold small" style="letter-spacing: 2px;">Nuestra Esencia</span>
            <h2 class="fw-bold mt-2 mb-4 display-5">Sobre Nosotros</h2>
            <!-- Línea con Bootstrap -->
            <hr class="w-25 text-warning border-3 opacity-100">
            <p class="text-muted fs-5 lh-lg">
                En <strong class="text-dark">Panadería El Buen Gusto Paisa</strong> no solo cocinamos comida, cocinamos tradición. Desde nuestros orígenes, nos hemos dedicado a rescatar las recetas de la abuela, utilizando ingredientes frescos y técnicas auténticas.
            </p>
            <p class="text-muted fs-5 lh-lg">
                Cada plato es una celebración de nuestra cultura, preparado con el cariño y el respeto que merece la verdadera gastronomía paisa, directamente desde Carabanchel para tu paladar.
            </p>
        </div>
    </section>

    <!-- SECCIÓN: CONTACTO -->
    <section id="contacto" class="row align-items-center">
        <div class="col-lg-5 mb-4 mb-lg-0 pe-lg-5">
            <span class="text-warning text-uppercase fw-bold small" style="letter-spacing: 2px;">Ven a Visitarnos</span>
            <h2 class="fw-bold mt-2 mb-4 display-5">Contáctanos</h2>
            
            <ul class="list-unstyled fs-5">
                <li class="mb-3 d-flex align-items-start text-muted">
                    <i class="fas fa-map-marker-alt text-warning me-3 mt-1"></i>
                    <span>Calle del Halcón, 38<br>Carabanchel, 28025 Madrid</span>
                </li>
                <li class="mb-3 d-flex align-items-center text-muted">
                    <i class="fas fa-phone-alt text-warning me-3"></i>
                    <span>+34 686 79 22 15</span>
                </li>
                <li class="mb-3 d-flex align-items-center text-muted">
                    <i class="fas fa-envelope text-warning me-3"></i>
                    <span>joanpabloorozco@gmail.com</span>
                </li>
                <li class="d-flex align-items-center gap-3 mt-4">
                    <a href="https://www.tiktok.com/@elbuen_gusto0" target="_blank" class="text-muted fs-4 text-decoration-none"><i class="fab fa-tiktok"></i></a>
                    <a href="https://www.instagram.com/elbuengusto_0/" target="_blank" class="text-muted fs-4 text-decoration-none"><i class="fab fa-instagram"></i></a>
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

<?php require_once 'layouts/layout_footer.php'; ?>