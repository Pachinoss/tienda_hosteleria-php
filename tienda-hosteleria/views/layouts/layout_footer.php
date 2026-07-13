</div> <!-- Cierra el container -->

<!-- Footer oscuro nativo de Bootstrap -->
 <br>
<footer class="bg-dark text-white-50 pt-5 pb-2 small">
    <div class="container">
        <div class="row g-4">
            
            <!-- Col 1: Info -->
            <div class="col-lg-4">
                <h4 class="text-white fw-bold">El Buen Gusto</h4>
                <p class="mt-3 lh-lg">
                    Panadería y restaurante colombiano en el corazón de Madrid. Tradición, sabor y calidad artesanal desde nuestro origen hasta tu mesa.
                </p>
                <div class="d-flex gap-3 mt-3 fs-5">
                    <a href="https://www.tiktok.com/@elbuen_gusto0" target="_blank" class="text-warning text-decoration-none"><i class="fab fa-tiktok"></i></a>
                    <a href="https://www.instagram.com/elbuengusto_0/" target="_blank" class="text-warning text-decoration-none"><i class="fab fa-instagram"></i></a>
                </div>
            </div>

            <!-- Col 2: Menú -->
            <div class="col-6 col-lg-2">
                <h6 class="text-warning text-uppercase fw-bold mb-3" style="letter-spacing: 2px;">Menú</h6>
                <ul class="list-unstyled d-flex flex-column gap-2">
                    <li><a href="index.php" class="text-decoration-none text-white-50">Inicio</a></li>
                    <li><a href="index.php?action=listar" class="text-decoration-none text-white-50">Nuestra Carta</a></li>
                    <li><a href="index.php#nosotros" class="text-decoration-none text-white-50">Nosotros</a></li>
                    <li><a href="index.php#contacto" class="text-decoration-none text-white-50">Contacto</a></li>
                </ul>
            </div>

            <!-- Col 3: Contacto -->
            <div class="col-6 col-lg-3">
                <h6 class="text-warning text-uppercase fw-bold mb-3" style="letter-spacing: 2px;">Contacto</h6>
                <ul class="list-unstyled d-flex flex-column gap-2">
                    <li class="d-flex"><i class="fas fa-map-marker-alt text-warning me-2 mt-1"></i> C/ Halcón 38, Madrid</li>
                    <li class="d-flex align-items-center"><i class="fas fa-phone-alt text-warning me-2"></i> +34 686 79 22 15</li>
                    <li class="d-flex align-items-center"><i class="fas fa-envelope text-warning me-2"></i> joanpabloorozco@gmail.com</li>
                </ul>
            </div>

            <!-- Col 4: Horario -->
            <div class="col-lg-3">
                <h6 class="text-warning text-uppercase fw-bold mb-3" style="letter-spacing: 2px;">Horario</h6>
                <ul class="list-unstyled d-flex flex-column gap-1">
                    <li class="d-flex justify-content-between"><span>Lun - Vie:</span> <span class="text-white fw-bold">9:00 - 23:00</span></li>
                    <li class="d-flex justify-content-between"><span>Sábados:</span> <span class="text-white fw-bold">9:00 - 23:00</span></li>
                    <li class="d-flex justify-content-between"><span>Domingos:</span> <span class="text-white fw-bold">9:00 - 23:00</span></li>
                </ul>
            </div>

        </div>
        
        <!-- Línea de copyright -->
        <hr class="border-secondary mt-4 mb-3">
        <div class="text-center">
            <p class="mb-0">&copy; <?= date('Y') ?> Panadería El Buen Gusto Paisa S.L. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="./tienda-hosteleria/views/public/main.js"></script>

</body>
</html>