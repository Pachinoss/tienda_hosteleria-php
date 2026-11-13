<?php
declare(strict_types=1);

final class MapaMesasError extends RuntimeException {
    public function __construct(string $message,public int $status=422) { parent::__construct($message); }
}

/** Distribución compartida de las mesas reales, separada de su ocupación y pedidos. */
final class MapaMesasModel {
    public function __construct(private PDO $db) {}
    private function mesas(): array { return $this->db->query('SELECT id,numero,estado FROM mesas ORDER BY numero,id')->fetchAll(PDO::FETCH_ASSOC); }
    public function obtener(): array {
        $installed=true; $row=false;
        try { $row=$this->db->query('SELECT version,plano_json FROM mapa_mesas WHERE id=1')->fetch(PDO::FETCH_ASSOC); }
        catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0)===1146 || str_contains($e->getMessage(),'no such table')) $installed=false;
            else throw $e;
        }
        $positions=$row?json_decode($row['plano_json'],true,512,JSON_THROW_ON_ERROR):[];
        $tables=$this->mesas();$columns=max(1,(int)ceil(sqrt(max(1,count($tables))*1.5)));$rows=max(1,(int)ceil(count($tables)/$columns));
        foreach ($tables as $i=>&$table) {
            $saved=$positions[(string)$table['id']] ?? [];
            $table=['id'=>(int)$table['id'],'numero'=>(int)$table['numero'],'estado'=>(string)$table['estado'],
                'x'=>$saved['x'] ?? (($i%$columns)+.5)/$columns,'y'=>$saved['y'] ?? (intdiv($i,$columns)+.5)/$rows,
                'sillas'=>$saved['sillas'] ?? 4,'giro'=>$saved['giro'] ?? 0];
        }unset($table);
        return ['success'=>true,'instalado'=>$installed,'version'=>$row?(int)$row['version']:0,'mesas'=>$tables];
    }
    public function guardar(int $version,array $tables): array {
        if (count($tables)>500) throw new MapaMesasError('Demasiadas mesas para guardar un plano.');
        $positions=[];
        foreach ($tables as $t) {
            if (!is_array($t) || !is_int($t['id'] ?? null) || $t['id']<1 || isset($positions[(string)$t['id']])) throw new MapaMesasError('Mesa no válida o repetida.');
            foreach (['x','y'] as $axis) if ((!is_int($t[$axis] ?? null) && !is_float($t[$axis] ?? null)) || !is_finite((float)$t[$axis]) || $t[$axis]<0 || $t[$axis]>1) throw new MapaMesasError('Posición fuera del mapa.');
            if (!in_array($t['sillas'] ?? null,[2,4,6],true) || !in_array($t['giro'] ?? null,[0,90,180,270],true)) throw new MapaMesasError('Elige 2, 4 o 6 sillas y un giro válido.');
            $positions[(string)$t['id']]=['x'=>$t['x'],'y'=>$t['y'],'sillas'=>$t['sillas'],'giro'=>$t['giro']];
        }
        $sqlite=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';$started=false;
        try {
            if($sqlite)$this->db->exec('BEGIN IMMEDIATE');else$this->db->beginTransaction();$started=true;
            $currentIds=array_map('intval',array_column($this->mesas(),'id'));$sentIds=array_map('intval',array_keys($positions));sort($currentIds);sort($sentIds);
            if($currentIds!==$sentIds)throw new MapaMesasError('Las mesas han cambiado. Actualiza el mapa antes de guardar.',409);
            $q=$this->db->query('SELECT version FROM mapa_mesas WHERE id=1'.($sqlite?'':' FOR UPDATE'));$current=$q->fetchColumn();
            if(($current===false?0:(int)$current)!==$version)throw new MapaMesasError('Otro administrador ha modificado el mapa. Actualiza antes de guardar.',409);
            $json=json_encode($positions,JSON_THROW_ON_ERROR);
            if($current===false){$q=$this->db->prepare('INSERT INTO mapa_mesas(id,version,plano_json) VALUES (1,?,?)');$q->execute([$version+1,$json]);}
            else{$q=$this->db->prepare('UPDATE mapa_mesas SET version=?,plano_json=? WHERE id=1');$q->execute([$version+1,$json]);}
            if($sqlite)$this->db->exec('COMMIT');else$this->db->commit();$started=false;
            return $this->obtener();
        } catch(Throwable $e) {if($started){if($sqlite)$this->db->exec('ROLLBACK');elseif($this->db->inTransaction())$this->db->rollBack();}throw $e;}
    }
}
