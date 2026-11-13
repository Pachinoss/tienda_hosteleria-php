<?php
declare(strict_types=1);

/** Agregados versionados. Todas las escrituras se serializan en una transacción. */
final class OperacionesStore {
    private bool $writing = false;
    public function __construct(public PDO $db) {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    public function ready(): bool {
        try { return $this->db->query("SELECT version FROM qr_state WHERE kind='schema' AND id='operaciones'")->fetchColumn() !== false; }
        catch (PDOException $e) { return false; }
    }
    public function get(string $kind, string $id): ?array {
        $q = $this->db->prepare('SELECT version, data FROM qr_state WHERE kind=? AND id=?');
        $q->execute([$kind, $id]); $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $data = json_decode($row['data'], true, 512, JSON_THROW_ON_ERROR);
        return array_merge($data, ['id'=>$id, 'version'=>(int)$row['version']]);
    }
    public function all(string $kind): array {
        $q = $this->db->prepare('SELECT id FROM qr_state WHERE kind=? ORDER BY id'); $q->execute([$kind]);
        return array_map(fn($id) => $this->get($kind, (string)$id), $q->fetchAll(PDO::FETCH_COLUMN));
    }
    public function put(string $kind, string $id, array $data): array {
        if (!$this->writing) throw new LogicException('Escritura fuera de transacción');
        $old = $this->get($kind, $id); $version = ($old['version'] ?? 0) + 1;
        unset($data['id'], $data['version']);
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if ($old) { $q = $this->db->prepare('UPDATE qr_state SET version=?, data=? WHERE kind=? AND id=?'); $q->execute([$version,$json,$kind,$id]); }
        else { $q = $this->db->prepare('INSERT INTO qr_state(kind,id,version,data) VALUES (?,?,?,?)'); $q->execute([$kind,$id,$version,$json]); }
        return array_merge($data, ['id'=>$id,'version'=>$version]);
    }
    public function transaction(callable $fn): mixed {
        if ($this->writing) throw new LogicException('Transacción anidada no permitida');
        $sqlite = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        if ($sqlite) $this->db->exec('BEGIN IMMEDIATE'); else $this->db->beginTransaction();
        try {
            $this->writing = true;
            if (!$sqlite) $this->db->query('SELECT id FROM qr_mutex WHERE id=1 FOR UPDATE')->fetchColumn();
            $result = $fn();
            if ($sqlite) $this->db->exec('COMMIT'); else $this->db->commit();
            $this->writing = false;
            return $result;
        } catch (Throwable $e) {
            if ($sqlite) $this->db->exec('ROLLBACK'); elseif ($this->db->inTransaction()) $this->db->rollBack();
            $this->writing = false;
            throw $e;
        }
    }
    public function request(string $scope, string $key): ?array {
        $q = $this->db->prepare('SELECT fingerprint, response FROM qr_requests WHERE scope=? AND request_key=?'); $q->execute([$scope,$key]);
        $r = $q->fetch(PDO::FETCH_ASSOC); return $r ?: null;
    }
    public function remember(string $scope, string $key, string $hash, array $response): void {
        // Los secretos se entregan una sola vez; no quedan en la caché de reintentos.
        unset($response['token'],$response['invite'],$response['card']);
        $q = $this->db->prepare('INSERT INTO qr_requests(scope,request_key,fingerprint,response) VALUES (?,?,?,?)');
        $q->execute([$scope,$key,$hash,json_encode($response, JSON_THROW_ON_ERROR)]);
    }
    public function audit(string $actor, string $command, string $entity, array $detail): void {
        unset($detail['password'], $detail['token'], $detail['secret'], $detail['hash']);
        $q = $this->db->prepare('INSERT INTO qr_audit(id,actor,command,entity,created_at,detail) VALUES (?,?,?,?,?,?)');
        $q->execute([bin2hex(random_bytes(16)),$actor,$command,$entity,gmdate('c'),json_encode($detail, JSON_THROW_ON_ERROR)]);
    }
}
