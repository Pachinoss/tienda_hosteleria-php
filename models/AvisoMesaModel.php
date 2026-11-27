<?php
declare(strict_types=1);

/** Avisos persistentes, independientes del pedido y del cobro. Sin DDL en HTTP. */
final class AvisoMesaModel {
    public function __construct(private PDO $db) {}

    public function solicitar(int $numero, string $tipo): array {
        if (!in_array($tipo, ['atencion', 'cuenta'], true)) throw new InvalidArgumentException('Solicitud no válida.');
        // Bloquear la mesa serializa avisos de distintos móviles y evita duplicados.
        $sqlite = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('SELECT id FROM mesas WHERE numero = ?' . ($sqlite ? '' : ' FOR UPDATE'));
            $q->execute([$numero]);
            $mesa = $q->fetchColumn();
            if (!$mesa) throw new InvalidArgumentException('Esta mesa no existe. Escanea de nuevo su QR.');
            $q = $this->db->prepare("SELECT id FROM avisos_mesa WHERE mesa_id = ? AND tipo = ? AND estado IN ('solicitado','recibido')");
            $q->execute([$mesa, $tipo]);
            $id = $q->fetchColumn();
            if (!$id) {
                $id = bin2hex(random_bytes(16));
                $q = $this->db->prepare("INSERT INTO avisos_mesa (id, mesa_id, tipo, estado, creado_en) VALUES (?, ?, ?, 'solicitado', ?)");
                $q->execute([$id, $mesa, $tipo, gmdate('Y-m-d H:i:s')]);
            }
            $this->db->commit();
            return ['id' => $id, 'message' => $tipo === 'cuenta' ? 'Hemos enviado tu solicitud de cuenta a caja.' : 'Hemos avisado al camarero. Enseguida te atenderemos.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function pendientes(): array {
        $rows = $this->db->query("SELECT a.id, m.numero, a.tipo, a.estado, a.creado_en FROM avisos_mesa a JOIN mesas m ON m.id = a.mesa_id WHERE a.estado IN ('solicitado','recibido') ORDER BY a.creado_en, a.id")->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn($a) => ['id'=>$a['id'], 'label'=>'Mesa '.(int)$a['numero'], 'type'=>$a['tipo'], 'state'=>$a['estado'], 'created'=>str_replace(' ', 'T', $a['creado_en']).'Z', 'source'=>'mesa'], $rows);
    }

    public function atender(string $id): void {
        $q = $this->db->prepare("UPDATE avisos_mesa SET estado = 'resuelto' WHERE id = ? AND estado IN ('solicitado','recibido')");
        $q->execute([$id]);
    }
}
