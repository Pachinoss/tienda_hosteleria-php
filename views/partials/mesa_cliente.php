<?php
$mesaOps = $mesaOps ?? false;
$settings = $settings ?? require __DIR__.'/../../config/settings.php';
$instagram = $settings['redes']['instagram'] ?? '';
if (!preg_match('~^https://(?:www\.)?instagram\.com/[^\s]*$~iD', $instagram)) $instagram = 'https://www.instagram.com/';
?>
<section class="mesa-bienvenida" id="mesa-panel" data-mesa="<?php echo (int)($numero ?? 0); ?>" data-ops="<?php echo $mesaOps ? '1' : '0'; ?>" data-token="<?php echo htmlspecialchars(generarTokenCsrf(), ENT_QUOTES, 'UTF-8'); ?>" <?php if ($mesaOps): ?>hidden<?php endif; ?> aria-labelledby="mesa-titulo">
    <span class="mesa-etiqueta" id="mesa-numero">Mesa <?php echo (int)($numero ?? 0); ?></span>
    <h1 id="mesa-titulo">Tu mesa.<br><em>Tu momento.</em></h1>
    <p class="mesa-intro">Bienvenido a <?php echo htmlspecialchars($settings['nombre']); ?>. Disfruta, nosotros nos encargamos del resto.</p>
    <div class="mesa-acciones">
        <a class="mesa-accion mesa-menu" id="mesa-ver-menu" href="index.php?action=listar&amp;carta=1&amp;mesa=<?php echo (int)($numero ?? 0); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h7v16H4zM11 4h9v16h-9M7 8h1m-1 4h1m6-4h3m-3 4h3m-3 4h3"/></svg><strong>Ver el menú</strong><small>Descubre nuestra carta y elige tu pedido</small></a>
        <button type="button" class="mesa-accion" data-mesa-aviso="atencion"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17h18M5 17a7 7 0 0 1 14 0M12 6v4m-2-4h4M2 21h20"/></svg><strong>Llamar al camarero</strong><small>Estamos para ayudarte</small></button>
        <button type="button" class="mesa-accion" data-mesa-aviso="cuenta"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3l2 1 2-1 3 1 3-1 2 1 2-1v18l-2-1-2 1-3-1-3 1-2-1-2 1zM9 8h6m-6 4h6m-6 4h4"/></svg><strong>Pedir la cuenta</strong><small>La llevamos a tu mesa</small></button>
        <button type="button" class="mesa-accion mesa-secundaria" id="mesa-google"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/></svg><strong>Reseñas en Google</strong><small>Comparte tu experiencia</small></button>
        <button type="button" class="mesa-accion mesa-secundaria" id="mesa-redes"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17 7h.01"/></svg><strong>Redes sociales</strong><small>Comparte tu momento en Instagram</small></button>
    </div>
    <p id="mesa-mensaje" class="mesa-mensaje" role="status" aria-live="polite"></p>
    <p class="mesa-pie">Buena comida. Buena compañía.</p>
</section>
<dialog id="mesa-social" class="mesa-social" aria-labelledby="mesa-social-titulo">
    <h2 id="mesa-social-titulo">Comparte tu momento</h2>
    <p>Haz una foto, abre Instagram y crea tu historia desde tu cuenta.</p>
    <?php if (empty($settings['redes']['instagram'])): ?><p>Pronto podrás etiquetar la cuenta del restaurante desde aquí.</p><?php endif; ?>
    <label for="mesa-social-texto">Texto para tu historia</label>
    <textarea id="mesa-social-texto" rows="3" readonly><?php echo htmlspecialchars('Disfrutando en '.$settings['nombre'].' 🍽️ '.($settings['redes']['instagram'] ?: '')); ?></textarea>
    <div class="mesa-social-acciones"><button type="button" id="mesa-copiar">Copiar texto</button><a href="<?php echo htmlspecialchars($instagram); ?>" target="_blank" rel="noopener noreferrer">Abrir Instagram</a><button type="button" id="mesa-social-cerrar">Cerrar</button></div>
    <p id="mesa-social-estado" role="status"></p>
</dialog>
<script src="views/public/mesa.js?v=1"></script>
