<?php
/** Piloto I-03. Cocina debe completar y validar cada entrada para cada producto.
 * No publicar definiciones genéricas como si describieran la receta del local.
 * Ejemplo de estructura (sin contenido alimentario publicado):
 * ['termino' => 'Hogao', 'explicacion' => '', 'producto_ids' => [],
 *  'validado' => false, 'revisado_por' => '', 'revisado_el' => '']
 * Desactivar «habilitado» retira toda la ayuda sin alterar pedidos ni productos.
 */
return [
    'habilitado' => false,
    'entradas' => [],
];
