<?php
declare(strict_types=1);

final class OperacionesSchema {
    public static function install(PDO $db): void {
        if (PHP_SAPI !== 'cli') throw new RuntimeException('Instalación disponible solo desde CLI');
        $mysql = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin' : '';
        // Solo tablas nuevas. Nunca se altera ni se borra una tabla histórica.
        foreach ([
            'qr_state' => '(kind VARCHAR(32) NOT NULL, id VARCHAR(64) NOT NULL, version BIGINT NOT NULL, data LONGTEXT NOT NULL, PRIMARY KEY(kind,id))',
            'qr_mutex' => '(id INT PRIMARY KEY)',
            'qr_requests' => '(scope VARCHAR(96) NOT NULL, request_key VARCHAR(64) NOT NULL, fingerprint CHAR(64) NOT NULL, response LONGTEXT NOT NULL, PRIMARY KEY(scope,request_key))',
            'qr_audit' => '(id CHAR(32) PRIMARY KEY, actor VARCHAR(64) NOT NULL, command VARCHAR(64) NOT NULL, entity VARCHAR(64) NOT NULL, created_at VARCHAR(32) NOT NULL, detail LONGTEXT NOT NULL)',
        ] as $name => $definition) $db->exec('CREATE TABLE IF NOT EXISTS ' . $name . ' ' . $definition . $suffix);
        $q = $db->query('SELECT COUNT(*) FROM qr_mutex WHERE id=1');
        if ((int)$q->fetchColumn() === 0) $db->exec('INSERT INTO qr_mutex(id) VALUES (1)');
        require_once __DIR__ . '/Store.php';
        $store = new OperacionesStore($db);
        if (!$store->ready()) $store->transaction(fn() => $store->put('schema','operaciones',['schema_version'=>1]));
    }
}
