<?php
/**
 * ============================================================================
 * PAGINA LEGAL — Política de Privacidad
 * ============================================================================
 * Texto legal (14 secciones) conforme al RGPD, con responsable y datos del
 * local. Enlazada desde el pie de pagina. Actualizado: 8 de agosto de 2026.
 * ============================================================================
 */
require_once 'views/layouts/layout_header.php'; ?>
<div class="row justify-content-center">
    <div class="col-lg-9">

        <h1 class="fw-bold text-dark">Política de Privacidad</h1>
        <hr class="text-warning border-3 opacity-100 w-25">

        <h2 class="h5 fw-bold text-dark mt-4">1. Responsable del tratamiento</h2>
        <p>El responsable del tratamiento de los datos personales recogidos a través de este sitio web es:</p>
        <ul>
            <li><strong>Responsable:</strong> Germán Orozco Murcia</li>
            <li><strong>Sitio web:</strong> Local QR</li>
            <li><strong>Correo electrónico:</strong> <a href="mailto:joanpabloorozco@gmail.com">joanpabloorozco@gmail.com</a></li>
            <li><strong>Domicilio:</strong> <?php echo htmlspecialchars($settings['direccion_completa']); ?></li>
        </ul>
        <p>En adelante, el "Responsable".</p>

        <h2 class="h5 fw-bold text-dark mt-4">2. Datos personales que podemos recopilar</h2>
        <p>A través de este sitio web podemos recopilar diferentes datos personales dependiendo de las acciones que realice el usuario. Entre ellos pueden encontrarse:</p>
        <ul>
            <li>Nombre y apellidos.</li>
            <li>Dirección de correo electrónico.</li>
            <li>Número de teléfono, cuando sea necesario para gestionar un pedido.</li>
            <li>Dirección de entrega, cuando corresponda.</li>
            <li>Información relacionada con los pedidos realizados.</li>
            <li>Información asociada a la mesa desde la que se realiza un pedido mediante código QR.</li>
            <li>Datos de acceso a la cuenta de usuario, cuando exista registro.</li>
            <li>Mensajes enviados mediante formularios de contacto.</li>
            <li>Datos técnicos necesarios para el funcionamiento y seguridad del sitio web.</li>
        </ul>
        <p>El sitio web aplica el principio de minimización de datos y únicamente solicita aquellos datos que resulten necesarios para la finalidad correspondiente.</p>

        <h2 class="h5 fw-bold text-dark mt-4">3. Finalidades del tratamiento</h2>
        <p>Los datos personales podrán ser tratados para las siguientes finalidades:</p>
        <h3 class="h6 fw-bold text-dark mt-3">Gestión de pedidos</h3>
        <p>Gestionar los pedidos realizados a través de la plataforma, incluyendo la preparación, seguimiento y entrega de los mismos.</p>
        <h3 class="h6 fw-bold text-dark mt-3">Gestión de usuarios</h3>
        <p>Gestionar el registro, autenticación y acceso de los usuarios a las funcionalidades disponibles en la plataforma.</p>
        <h3 class="h6 fw-bold text-dark mt-3">Gestión de mesas mediante códigos QR</h3>
        <p>Cuando el usuario acceda mediante un código QR asociado a una mesa, determinados datos técnicos podrán utilizarse para identificar la mesa correspondiente y permitir la correcta gestión del pedido.</p>
        <h3 class="h6 fw-bold text-dark mt-3">Atención al usuario</h3>
        <p>Responder a consultas, solicitudes o mensajes enviados mediante los formularios o medios de contacto disponibles.</p>
        <h3 class="h6 fw-bold text-dark mt-3">Seguridad</h3>
        <p>Prevenir accesos no autorizados, usos fraudulentos, ataques y cualquier actividad que pueda comprometer la seguridad o integridad del servicio.</p>
        <h3 class="h6 fw-bold text-dark mt-3">Cumplimiento de obligaciones legales</h3>
        <p>Cumplir las obligaciones legales que resulten aplicables al Responsable del tratamiento.</p>

        <h2 class="h5 fw-bold text-dark mt-4">4. Base jurídica</h2>
        <p>El tratamiento de los datos personales se realizará sobre la base jurídica que corresponda en cada caso, incluyendo:</p>
        <ul>
            <li>La ejecución de un contrato o de medidas precontractuales cuando sea necesario para gestionar un pedido o servicio solicitado.</li>
            <li>El consentimiento del usuario cuando sea necesario.</li>
            <li>El cumplimiento de obligaciones legales.</li>
            <li>El interés legítimo del Responsable para garantizar la seguridad, funcionamiento y mantenimiento de la plataforma, siempre respetando los derechos y libertades del usuario.</li>
        </ul>
        <p>El usuario podrá retirar su consentimiento cuando el tratamiento se base en este.</p>

        <h2 class="h5 fw-bold text-dark mt-4">5. Conservación de los datos</h2>
        <p>Los datos personales se conservarán durante el tiempo necesario para cumplir la finalidad para la que fueron recopilados.</p>
        <p>Cuando exista una relación contractual, los datos podrán conservarse durante el tiempo necesario para gestionar dicha relación y, posteriormente, durante los plazos exigidos por la legislación aplicable.</p>
        <p>Los datos utilizados para atender consultas se conservarán durante el tiempo necesario para resolver la solicitud y, cuando corresponda, durante los plazos legales aplicables.</p>

        <h2 class="h5 fw-bold text-dark mt-4">6. Destinatarios de los datos</h2>
        <p>Los datos personales no se venderán ni se cederán a terceros con fines comerciales.</p>
        <p>Podrán tener acceso a determinados datos aquellos proveedores de servicios que resulten necesarios para el funcionamiento de la plataforma, como proveedores de alojamiento web, servicios tecnológicos, bases de datos, correo electrónico u otros servicios utilizados para prestar el servicio.</p>
        <p>Estos proveedores únicamente tratarán los datos cuando resulte necesario para prestar el servicio correspondiente y deberán cumplir las obligaciones establecidas por la normativa de protección de datos.</p>
        <p>Asimismo, los datos podrán comunicarse a organismos públicos, autoridades o tribunales cuando exista una obligación legal.</p>

        <h2 class="h5 fw-bold text-dark mt-4">7. Transferencias internacionales</h2>
        <p>En caso de utilizar servicios tecnológicos cuyos proveedores se encuentren fuera del Espacio Económico Europeo, podrán producirse transferencias internacionales de datos.</p>
        <p>En estos casos, el Responsable adoptará las medidas y garantías exigidas por el Reglamento General de Protección de Datos (RGPD).</p>

        <h2 class="h5 fw-bold text-dark mt-4">8. Derechos de los usuarios</h2>
        <p>El usuario puede ejercer los siguientes derechos:</p>
        <ul>
            <li>Derecho de acceso a sus datos personales.</li>
            <li>Derecho de rectificación de los datos inexactos.</li>
            <li>Derecho de supresión de sus datos.</li>
            <li>Derecho a solicitar la limitación del tratamiento.</li>
            <li>Derecho a oponerse al tratamiento.</li>
            <li>Derecho a la portabilidad de los datos cuando resulte aplicable.</li>
            <li>Derecho a retirar el consentimiento cuando el tratamiento se base en este.</li>
        </ul>
        <p>Para ejercer estos derechos, el usuario puede enviar una solicitud a: <a href="mailto:joanpabloorozco@gmail.com">joanpabloorozco@gmail.com</a></p>
        <p>La solicitud deberá indicar, cuando sea necesario, el derecho que desea ejercer y aportar información suficiente para verificar su identidad.</p>
        <p>El usuario también tiene derecho a presentar una reclamación ante la <strong>Agencia Española de Protección de Datos (AEPD)</strong> si considera que el tratamiento de sus datos personales infringe la normativa aplicable.</p>

        <h2 class="h5 fw-bold text-dark mt-4">9. Seguridad</h2>
        <p>El Responsable aplica medidas técnicas y organizativas destinadas a proteger los datos personales frente a pérdida, destrucción, acceso no autorizado, alteración o divulgación indebida.</p>
        <p>No obstante, ningún sistema conectado a Internet puede garantizar una seguridad absoluta.</p>

        <h2 class="h5 fw-bold text-dark mt-4">10. Cookies</h2>
        <p>Este sitio web puede utilizar cookies y tecnologías similares necesarias para garantizar el funcionamiento de determinadas funcionalidades.</p>
        <p>Cuando se utilicen cookies que requieran el consentimiento del usuario, este será solicitado mediante el mecanismo correspondiente.</p>
        <p>El usuario podrá consultar información adicional sobre las cookies utilizadas en la <strong>Política de Cookies</strong> del sitio web.</p>

        <h2 class="h5 fw-bold text-dark mt-4">11. Menores de edad</h2>
        <p>El sitio web no está destinado específicamente a menores de edad.</p>
        <p>Cuando el tratamiento de datos de un menor requiera legalmente el consentimiento de sus padres o representantes legales, dicho consentimiento deberá obtenerse de acuerdo con la legislación aplicable.</p>

        <h2 class="h5 fw-bold text-dark mt-4">12. Exactitud de los datos</h2>
        <p>El usuario garantiza que los datos proporcionados son verdaderos, exactos, completos y están actualizados.</p>
        <p>El usuario será responsable de cualquier daño o perjuicio que pueda ocasionar el suministro de información falsa, incorrecta o desactualizada.</p>

        <h2 class="h5 fw-bold text-dark mt-4">13. Modificaciones de la política de privacidad</h2>
        <p>El Responsable podrá modificar esta Política de Privacidad cuando sea necesario para adaptarla a cambios legislativos, técnicos o en los servicios ofrecidos por el sitio web.</p>
        <p>La versión vigente será la publicada en esta página.</p>
        <p>Se recomienda consultar periódicamente esta Política de Privacidad.</p>

        <h2 class="h5 fw-bold text-dark mt-4">14. Legislación aplicable</h2>
        <p>Esta Política de Privacidad se regirá por la legislación española y, en particular, por el Reglamento (UE) 2016/679 (Reglamento General de Protección de Datos) y la normativa española aplicable en materia de protección de datos personales.</p>

        <hr class="text-warning border-3 opacity-100 w-25">
        <ul>
            <li><strong>Responsable:</strong> Germán Augusto Orozco Murcia</li>
            <li><strong>Correo electrónico:</strong> <a href="mailto:joanpabloorozco@gmail.com">joanpabloorozco@gmail.com</a></li>
            <li><strong>Web:</strong> Local QR</li>
        </ul>
    </div>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>
