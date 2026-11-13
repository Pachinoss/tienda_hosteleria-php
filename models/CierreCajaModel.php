<?php
declare(strict_types=1);

final class CierreCajaError extends RuntimeException {
    public function __construct(string $message, public int $status=422) { parent::__construct($message); }
}

/** Cierre atómico de la caja clásica. No crea tablas ni elimina ventas ajenas al PDF. */
final class CierreCajaModel {
    public function __construct(private PDO $db) {}

    public function ultimo(): ?array {
        $row=$this->db->query('SELECT * FROM cierres_caja ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->respuesta($row) : null;
    }

    public function cerrar(string $clave,string $fecha,callable $crearPdf): array {
        if (!preg_match('/^[a-zA-Z0-9_-]{16,64}$/D',$clave)) throw new CierreCajaError('Identificador de cierre no válido.');
        $zone=new DateTimeZone('Europe/Madrid');
        $day=DateTimeImmutable::createFromFormat('!Y-m-d',$fecha,$zone);
        if (!$day || $day->format('Y-m-d')!==$fecha) throw new CierreCajaError('Fecha de cierre no válida.');
        $sqlite=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'; $locked=false; $started=false;
        try {
            if (!$sqlite) {
                $engines=$this->db->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('ventas','cierres_caja')")->fetchAll(PDO::FETCH_KEY_PAIR);
                foreach (['ventas','cierres_caja'] as $table) {
                    if (!isset($engines[$table])) throw new CierreCajaError('Falta instalar la tabla '.$table.'. Aplica database/sql/cierre_y_mapa_workbench.sql en la base de datos de la aplicación. Las ventas se conservan.',503);
                    if (strcasecmp((string)($engines[$table] ?? ''),'InnoDB')!==0) throw new CierreCajaError('El cierre necesita las tablas ventas y cierres_caja en InnoDB. Revisa la instalación en Workbench; las ventas se conservan.',503);
                }
                $lock='cierre-caja-'.substr(hash('sha256',(string)$this->db->query('SELECT DATABASE()')->fetchColumn()),0,32);
                $q=$this->db->prepare('SELECT GET_LOCK(?, 8)');$q->execute([$lock]);
                if ((int)$q->fetchColumn()!==1) throw new CierreCajaError('Otro cierre está en curso. Espera y reintenta.',409);
                $locked=true;
            }
            if ($sqlite) $this->db->exec('BEGIN IMMEDIATE'); else $this->db->beginTransaction();
            $started=true;
            // Si falta la tabla de cierres, falla antes de seleccionar o borrar ventas.
            $q=$this->db->prepare('SELECT * FROM cierres_caja WHERE clave=?');$q->execute([$clave]);$previous=$q->fetch(PDO::FETCH_ASSOC);
            if ($previous) {
                if ($previous['fecha']!==$fecha) throw new CierreCajaError('Este cierre pertenece a otra fecha.',409);
                $answer=$this->respuesta($previous);
            } else {
                $sql='SELECT * FROM ventas WHERE UNIX_TIMESTAMP(creado_en)>=? AND UNIX_TIMESTAMP(creado_en)<? ORDER BY id';
                if (!$sqlite) $sql.=' FOR UPDATE';
                $q=$this->db->prepare($sql);
                $q->bindValue(1,$day->getTimestamp(),PDO::PARAM_INT);$q->bindValue(2,$day->modify('+1 day')->getTimestamp(),PDO::PARAM_INT);
                $q->execute();$items=$q->fetchAll(PDO::FETCH_ASSOC);
                if (!$items) throw new CierreCajaError('No hay ventas pendientes de cierre para hoy. Puedes recuperar el último PDF.',409);
                $cents=0;
                foreach ($items as $item) {
                    $price=(string)$item['precio'];$qty=filter_var($item['cantidad'],FILTER_VALIDATE_INT);
                    if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D',$price) || $qty===false || $qty<1) throw new CierreCajaError('Hay una venta con precio o cantidad no válidos. No se ha retirado ninguna venta.');
                    [$whole,$decimals]=array_pad(explode('.',$price),2,'');$unit=(int)$whole*100+(int)str_pad($decimals,2,'0');
                    if ($unit>intdiv(PHP_INT_MAX,$qty) || $cents>PHP_INT_MAX-$unit*$qty) throw new CierreCajaError('Importe fuera de rango.');
                    $cents+=$unit*$qty;
                }
                $total=intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT);
                $pdf=$crearPdf($items,$total,$fecha);$decoded=is_string($pdf)?base64_decode($pdf,true):false;
                if ($decoded===false || !str_starts_with($decoded,'%PDF-') || !str_contains($decoded,'%%EOF')) throw new CierreCajaError('No se ha generado un PDF válido. Las ventas se conservan.',503);
                $q=$this->db->prepare('INSERT INTO cierres_caja(clave,fecha,total,pdf_base64,detalle_json) VALUES (?,?,?,?,?)');
                $q->execute([$clave,$fecha,$total,$pdf,json_encode($items,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
                $id=(int)$this->db->lastInsertId();
                // Solo los identificadores efectivamente incluidos en el PDF.
                foreach (array_chunk(array_column($items,'id'),400) as $ids) {
                    $q=$this->db->prepare('DELETE FROM ventas WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')');$q->execute($ids);
                    if ($q->rowCount()!==count($ids)) throw new CierreCajaError('Las ventas han cambiado durante el cierre. Reintenta.',409);
                }
                $answer=['success'=>true,'cierre_id'=>$id,'fecha'=>$fecha,'total'=>$total,'pdf_base64'=>$pdf,'ventas_retiradas'=>count($items)];
            }
            if ($sqlite) $this->db->exec('COMMIT'); else $this->db->commit();$started=false;
            return $answer;
        } catch (Throwable $e) {
            if ($started) { if ($sqlite) $this->db->exec('ROLLBACK'); elseif ($this->db->inTransaction()) $this->db->rollBack(); }
            throw $e;
        } finally {
            if ($locked) { $q=$this->db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]); }
        }
    }
    private function respuesta(array $row): array {
        return ['success'=>true,'cierre_id'=>(int)$row['id'],'fecha'=>$row['fecha'],'total'=>(string)$row['total'],'pdf_base64'=>$row['pdf_base64'],'ventas_retiradas'=>count(json_decode($row['detalle_json'],true,512,JSON_THROW_ON_ERROR))];
    }
}
