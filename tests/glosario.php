<?php
// Contenido ficticio: prueba las barreras de publicación, no valida recetas.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../config/glosario_helpers.php';
function comprobarGlosario(bool $condicion, string $mensaje): void {
    if (!$condicion) throw new RuntimeException($mensaje);
}
$entrada = ['termino'=>'Término de prueba', 'explicacion'=>'Texto ficticio <script>alert(1)</script>',
    'producto_ids'=>[1], 'validado'=>true, 'revisado_por'=>'Cocina de prueba', 'revisado_el'=>'2026-01-01'];
$config = ['habilitado'=>true, 'entradas'=>[$entrada, $entrada]];
$seleccion = glosarioParaProducto(1, 'TERMINO DE PRUEBA', '', $config);
comprobarGlosario(count($seleccion) === 1, 'No normaliza o duplica términos');
comprobarGlosario(glosarioParaProducto(2, 'Término de prueba', '', $config) === [], 'Publica contenido de otra receta');
comprobarGlosario(glosarioParaProducto(1, 'Otro plato', '', $config) === [], 'Publica un término ausente');
comprobarGlosario(glosarioParaProducto(1, 'Término de pruebas', '', $config) === [], 'Acepta coincidencia parcial de palabra');
comprobarGlosario(glosarioParaProducto(1, 'Término de prueba', '', ['habilitado'=>false,'entradas'=>[$entrada]]) === [], 'Desactivación ignorada');
foreach (['validado'=>false, 'explicacion'=>'', 'producto_ids'=>[], 'revisado_por'=>'', 'revisado_el'=>'2026-02-30'] as $campo => $valor) {
    $invalida = array_replace($entrada, [$campo=>$valor]);
    comprobarGlosario(glosarioParaProducto(1, 'Término de prueba', '', ['habilitado'=>true,'entradas'=>[$invalida]]) === [], 'Publica entrada inválida: ' . $campo);
}
$glosario_producto = $seleccion;
ob_start(); require __DIR__ . '/../views/partials/glosario_producto.php'; $html = ob_get_clean();
comprobarGlosario(!str_contains($html, '<script>') && str_contains($html, '&lt;script&gt;'), 'No escapa la explicación');
$glosario_producto = [];
ob_start(); require __DIR__ . '/../views/partials/glosario_producto.php'; $html = ob_get_clean();
comprobarGlosario(trim($html) === '', 'Muestra panel vacío sin contenido validado');
comprobarGlosario((require __DIR__ . '/../config/glosario.php')['habilitado'] === false, 'Piloto activado sin contenido aprobado');
echo "OK: glosario por receta, validación, normalización, límites de palabra, desactivación y escape HTML.\n";
