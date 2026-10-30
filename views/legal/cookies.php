<?php
/**
 * ============================================================================
 * PAGINA LEGAL — Política de Cookies
 * ============================================================================
 * Describe el uso de cookies (técnicas, preferencias, análisis), la tabla de
 * cookies y cómo gestionarlas. Enlazada desde el pie de pagina.
 * ============================================================================
 */
require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-lg-9">
        <h1 class="fw-bold text-dark">Política de Cookies</h1>
        <hr class="text-warning border-3 opacity-100 w-25">

        <h2 class="h5 fw-bold text-dark mt-4">1. ¿Qué son las cookies?</h2>
        <p>Las cookies son pequeños archivos de texto que se almacenan en el dispositivo del usuario cuando visita un sitio web.</p>
        <p>Estas tecnologías permiten que el sitio web recuerde determinada información y facilitan su funcionamiento, mejoran la experiencia de navegación y permiten mantener determinadas funcionalidades.</p>

        <h2 class="h5 fw-bold text-dark mt-4">2. Responsable del sitio web</h2>
        <p>El responsable del sitio web es:</p>
        <ul>
            <li><strong>Responsable:</strong> Germán Orozco Murcia</li>
            <li><strong>Sitio web:</strong> Local QR</li>
            <li><strong>Correo electrónico:</strong> <a href="mailto:joanpabloorozco@gmail.com">joanpabloorozco@gmail.com</a></li>
            <li><strong>Domicilio:</strong> <?php echo htmlspecialchars($settings['direccion_completa']); ?></li>
        </ul>

        <h2 class="h5 fw-bold text-dark mt-4">3. ¿Qué tipos de cookies puede utilizar Local QR?</h2>
        <p>El sitio web puede utilizar diferentes tipos de cookies dependiendo de las funcionalidades utilizadas.</p>

        <h3 class="h6 fw-bold text-dark mt-3">3.1. Cookies técnicas o necesarias</h3>
        <p>Son aquellas cookies imprescindibles para que el sitio web pueda funcionar correctamente. Pueden utilizarse, entre otras finalidades, para:</p>
        <ul>
            <li>Mantener la sesión del usuario.</li>
            <li>Gestionar el acceso a determinadas funcionalidades.</li>
            <li>Mantener información necesaria durante la realización de un pedido.</li>
            <li>Identificar la mesa asociada a un código QR cuando sea necesario para gestionar el pedido.</li>
            <li>Aplicar medidas de seguridad.</li>
            <li>Recordar determinadas preferencias técnicas.</li>
            <li>Garantizar el correcto funcionamiento de la plataforma.</li>
        </ul>
        <p>Estas cookies son necesarias para prestar determinados servicios solicitados por el usuario y, cuando corresponda, no requieren consentimiento.</p>

        <h3 class="h6 fw-bold text-dark mt-3">3.2. Cookies de preferencias</h3>
        <p>Estas cookies permiten recordar determinadas opciones seleccionadas por el usuario para mejorar su experiencia de navegación. Por ejemplo:</p>
        <ul>
            <li>Preferencias de navegación.</li>
            <li>Configuraciones seleccionadas.</li>
            <li>Determinadas opciones de funcionamiento de la aplicación.</li>
        </ul>
        <p>Cuando estas cookies no sean estrictamente necesarias para prestar el servicio solicitado, se solicitará el consentimiento del usuario.</p>

        <h3 class="h6 fw-bold text-dark mt-3">3.3. Cookies analíticas</h3>
        <p>En caso de que el sitio web incorpore herramientas de análisis estadístico, podrán utilizarse cookies para obtener información sobre la utilización del sitio web. Estas pueden permitir conocer, por ejemplo:</p>
        <ul>
            <li>Número de visitantes.</li>
            <li>Páginas visitadas.</li>
            <li>Tiempo de navegación.</li>
            <li>Forma en la que los usuarios interactúan con el sitio web.</li>
            <li>Errores que puedan producirse durante la navegación.</li>
        </ul>
        <p>Las cookies analíticas que no sean estrictamente necesarias se instalarán únicamente cuando el usuario haya otorgado su consentimiento.</p>

        <h3 class="h6 fw-bold text-dark mt-3">3.4. Cookies de terceros</h3>
        <p>El sitio web puede utilizar determinados servicios proporcionados por terceros que podrían establecer sus propias cookies. Estos servicios podrían incluir, dependiendo de la configuración de la plataforma:</p>
        <ul>
            <li>Servicios de alojamiento.</li>
            <li>Servicios de análisis.</li>
            <li>Servicios de mapas.</li>
            <li>Servicios de comunicación.</li>
            <li>Otros servicios tecnológicos integrados en la plataforma.</li>
        </ul>
        <p>El funcionamiento y tratamiento realizado mediante estas cookies estará sujeto también a las políticas de privacidad y cookies de sus respectivos proveedores.</p>

        <h2 class="h5 fw-bold text-dark mt-4">4. Cookies utilizadas en Local QR</h2>
        <p>Las cookies utilizadas pueden variar dependiendo de las funcionalidades activas en cada momento.</p>
        <div class="table-responsive">
            <table class="table table-bordered small">
                <thead class="table-dark">
                    <tr>
                        <th>Tipo</th>
                        <th>Finalidad</th>
                        <th>Necesaria</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>Técnicas</td><td>Funcionamiento de la plataforma</td><td>Sí</td></tr>
                    <tr><td>Sesión</td><td>Mantener la sesión del usuario</td><td>Sí, cuando sea necesaria</td></tr>
                    <tr><td>Pedido</td><td>Mantener información necesaria para gestionar el pedido</td><td>Sí, cuando sea necesaria</td></tr>
                    <tr><td>Mesa/QR</td><td>Asociar la navegación con una mesa</td><td>Sí, cuando sea necesaria</td></tr>
                    <tr><td>Preferencias</td><td>Recordar configuraciones del usuario</td><td>Depende de su finalidad</td></tr>
                    <tr><td>Analíticas</td><td>Obtener estadísticas de uso</td><td>No, requiere consentimiento cuando sea aplicable</td></tr>
                    <tr><td>Terceros</td><td>Servicios externos integrados</td><td>Depende del servicio</td></tr>
                </tbody>
            </table>
        </div>
        <p>El listado concreto de cookies deberá actualizarse cuando se incorporen nuevas herramientas o servicios al sitio web.</p>

        <h2 class="h5 fw-bold text-dark mt-4">5. Gestión y configuración de las cookies</h2>
        <p>El usuario puede aceptar, rechazar o configurar las cookies que no sean estrictamente necesarias mediante el mecanismo de consentimiento habilitado en el sitio web, cuando corresponda.</p>
        <p>Las cookies técnicas necesarias para el funcionamiento del servicio no podrán desactivarse cuando sean imprescindibles para proporcionar la funcionalidad solicitada.</p>

        <h2 class="h5 fw-bold text-dark mt-4">6. Cómo eliminar las cookies</h2>
        <p>El usuario también puede eliminar o bloquear las cookies desde la configuración de su navegador.</p>
        <p>Los procedimientos pueden variar dependiendo del navegador utilizado.</p>
        <p>Los navegadores más habituales permiten gestionar las cookies desde sus opciones de privacidad y seguridad.</p>
        <p>La desactivación de determinadas cookies puede provocar que algunas funcionalidades del sitio web no funcionen correctamente.</p>

        <h2 class="h5 fw-bold text-dark mt-4">7. Consentimiento</h2>
        <p>Cuando la legislación aplicable exija el consentimiento del usuario para la instalación de determinadas cookies, estas no se instalarán hasta que el usuario haya otorgado su consentimiento.</p>
        <p>El usuario podrá modificar o retirar su consentimiento posteriormente mediante las opciones habilitadas en el sitio web.</p>
        <p>El hecho de continuar navegando por el sitio web no se considerará, por sí mismo, un consentimiento válido cuando este sea legalmente necesario.</p>

        <h2 class="h5 fw-bold text-dark mt-4">8. Actualización de la Política de Cookies</h2>
        <p>Esta Política de Cookies podrá modificarse cuando se produzcan cambios en las cookies utilizadas, en los servicios integrados en el sitio web o en la legislación aplicable.</p>
        <p>La versión vigente será la publicada en esta página.</p>
        <p>Se recomienda consultar periódicamente esta Política de Cookies.</p>

        <h2 class="h5 fw-bold text-dark mt-4">9. Legislación aplicable</h2>
        <p>Esta Política de Cookies se regirá por la legislación española y europea aplicable en materia de protección de datos y comunicaciones electrónicas, incluyendo el Reglamento (UE) 2016/679 (RGPD), la normativa española aplicable y las disposiciones relativas al uso de dispositivos de almacenamiento y recuperación de datos.</p>

        <hr class="text-warning border-3 opacity-100 w-25">
        <ul>
            <li><strong>Responsable:</strong> Germán Orozco Murcia</li>
            <li><strong>Correo electrónico:</strong> <a href="mailto:joanpabloorozco@gmail.com">joanpabloorozco@gmail.com</a></li>
            <li><strong>Domicilio:</strong> <?php echo htmlspecialchars($settings['direccion_completa']); ?></li>
            <li><strong>Web:</strong> Local QR</li>
        </ul>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>