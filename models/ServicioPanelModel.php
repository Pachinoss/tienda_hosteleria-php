<?php
/** Lectura del servicio actual sobre el esquema existente; no crea ni modifica tablas. */
class ServicioPanelModel {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function obtener(): array {
        // «pendiente» es el estado histórico de cuenta, no un estado de cocina.
        $sql = "SELECT m.id, m.numero, m.estado,
            COUNT(p.id) AS lineas,
            COALESCE(SUM(p.cantidad), 0) AS unidades,
            MIN(UNIX_TIMESTAMP(p.creado_en)) AS primer_registro,
            UNIX_TIMESTAMP(CURRENT_TIMESTAMP) AS reloj_bd
            FROM mesas m
            LEFT JOIN pedidos_mesas p ON p.mesa_id = m.id AND p.estado = 'pendiente'
            GROUP BY m.id, m.numero, m.estado
            ORDER BY m.numero ASC, m.id ASC";
        $stmt = $this->db->query($sql);
        if (!$stmt) throw new RuntimeException('No se pudo consultar el panel de servicio');
        $resumen = ['mesas_ocupadas' => 0, 'cuentas_con_lineas' => 0, 'unidades' => 0];
        $mesas = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $ocupada = $row['estado'] === 'ocupada';
            $lineas = (int)$row['lineas'];
            if ($ocupada) $resumen['mesas_ocupadas']++;
            if ($lineas > 0) $resumen['cuentas_con_lineas']++;
            $resumen['unidades'] += (int)$row['unidades'];
            if (!$ocupada && $lineas === 0) continue;
            $edad = $row['primer_registro'] !== null
                ? max(0, (int)$row['reloj_bd'] - (int)$row['primer_registro']) : null;
            $mesas[] = [
                'id' => (int)$row['id'], 'numero' => (int)$row['numero'],
                'estado' => (string)$row['estado'], 'lineas' => $lineas,
                'unidades' => (int)$row['unidades'], 'antiguedad_segundos' => $edad,
                'revisar' => !$ocupada && $lineas > 0,
            ];
        }
        usort($mesas, function ($a, $b) {
            if ($a['revisar'] !== $b['revisar']) return $a['revisar'] ? -1 : 1;
            return ($b['antiguedad_segundos'] ?? -1) <=> ($a['antiguedad_segundos'] ?? -1)
                ?: $a['numero'] <=> $b['numero'];
        });
        return ['success' => true, 'actualizado_en' => gmdate('c'), 'resumen' => $resumen, 'mesas' => $mesas];
    }
}
