<?php if (!empty($glosario_producto)): ?>
<section class="dish-glossary" aria-label="Conoce este plato">
    <h3>Conoce este plato</h3>
    <?php foreach ($glosario_producto as $entrada_glosario): ?>
    <details>
        <summary>¿Qué es <?php echo htmlspecialchars($entrada_glosario['termino'], ENT_QUOTES, 'UTF-8'); ?>?</summary>
        <p><?php echo htmlspecialchars($entrada_glosario['explicacion'], ENT_QUOTES, 'UTF-8'); ?></p>
    </details>
    <?php endforeach; ?>
    <p class="dish-glossary-note">Para consultar alérgenos o adaptaciones de la receta, habla con el personal.</p>
</section>
<?php endif; ?>
