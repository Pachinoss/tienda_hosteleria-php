<?php
/** Selección del contenido validado para una receta concreta; sin consultas ni IA. */
function glosarioParaProducto(int $productoId, string $nombre, string $descripcion, array $config): array {
    if (($config['habilitado'] ?? false) !== true || $productoId < 1) return [];
    $normalizar = static function (string $texto): string {
        return strtr(mb_strtolower(html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'UTF-8'),
            ['á'=>'a', 'é'=>'e', 'í'=>'i', 'ó'=>'o', 'ú'=>'u', 'ü'=>'u']);
    };
    $texto = $normalizar($nombre . ' ' . $descripcion);
    $resultado = [];
    $vistos = [];
    foreach (($config['entradas'] ?? []) as $entrada) {
        if (!is_array($entrada) || ($entrada['validado'] ?? false) !== true
            || !in_array($productoId, $entrada['producto_ids'] ?? [], true)) continue;
        $termino = trim($entrada['termino'] ?? '');
        $explicacion = trim($entrada['explicacion'] ?? '');
        $fecha = $entrada['revisado_el'] ?? '';
        if ($termino === '' || $explicacion === '' || trim($entrada['revisado_por'] ?? '') === ''
            || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $partes)
            || !checkdate((int)$partes[2], (int)$partes[3], (int)$partes[1]) || $fecha > gmdate('Y-m-d')) continue;
        $clave = $normalizar($termino);
        if (isset($vistos[$clave]) || !preg_match('/(?<![\p{L}\p{N}])' . preg_quote($clave, '/') . '(?![\p{L}\p{N}])/u', $texto)) continue;
        $resultado[] = ['termino' => $termino, 'explicacion' => $explicacion];
        $vistos[$clave] = true;
        if (count($resultado) >= 6) break;
    }
    return $resultado;
}
