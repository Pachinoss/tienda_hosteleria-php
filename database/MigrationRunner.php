<?php
/** Ejecutar explícitamente desde CLI. Nunca se carga desde el router HTTP. */
final class MigrationRunner {
    public static function apply(PDO $db): array {
        if (PHP_SAPI !== 'cli') throw new RuntimeException('Migración disponible solo en CLI');
        $lock = 'v7-migration-' . substr(hash('sha256', (string)$db->query('SELECT DATABASE()')->fetchColumn()), 0, 40);
        $stmt = $db->prepare('SELECT GET_LOCK(?, 5)');
        $stmt->execute([$lock]);
        if ((int)$stmt->fetchColumn() !== 1) throw new RuntimeException('Otra migración está en curso');
        try {
            // Preflight antes del primer DDL. Un esquema desconocido se rechaza.
            foreach (['productos', 'mesas', 'carrito_mesas', 'pedidos_mesas', 'ventas'] as $table) {
                $q = $db->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
                $q->execute([$table]);
                if ($q->fetchColumn() !== 'InnoDB') throw new RuntimeException('Base V6 ausente o motor incompatible: ' . $table);
            }
            $columns = $db->query('SHOW COLUMNS FROM mesas')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
            if (!isset($columns['id']) || !preg_match('/^int(?:\(\d+\))?$/', $columns['id']['Type'])) {
                throw new RuntimeException('Tipo de mesa no compatible con esta migración');
            }
            $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, checksum CHAR(64) NOT NULL, aplicado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
            $version = '001_v7_orders';
            $file = __DIR__ . '/migrations/' . $version . '.php';
            $checksum = hash_file('sha256', $file);
            $q = $db->prepare('SELECT checksum FROM schema_migrations WHERE version=?');
            $q->execute([$version]);
            $existing = $q->fetchColumn();
            if ($existing !== false) {
                if (!hash_equals($existing, $checksum)) throw new RuntimeException('Migración aplicada modificada');
            }
            foreach (require $file as $table => $sql) {
                $step = $version . ':' . $table;
                $q = $db->prepare('SELECT checksum FROM schema_migrations WHERE version=?');
                $q->execute([$step]);
                $recorded = $q->fetchColumn();
                $q = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
                $q->execute([$table]);
                $present = (int)$q->fetchColumn() === 1;
                if ($recorded === false && $present) {
                    throw new RuntimeException('Tabla sin registro de migración; revisar antes de continuar: ' . $table);
                }
                if ($recorded !== false && !$present) throw new RuntimeException('Falta una tabla migrada');
                if (!$present) $db->exec($sql);
                $definition = $db->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_NUM)[1];
                $definition = preg_replace('/ AUTO_INCREMENT=\d+/', '', $definition);
                $fingerprint = hash('sha256', $sql . "\n" . $definition);
                if ($recorded !== false) {
                    if (!hash_equals($recorded, $fingerprint)) throw new RuntimeException('Estructura migrada modificada: ' . $table);
                } else {
                    $q = $db->prepare('INSERT INTO schema_migrations(version, checksum) VALUES (?, ?)');
                    $q->execute([$step, $fingerprint]);
                }
            }
            if ($existing !== false) return [];
            $q = $db->prepare('INSERT INTO schema_migrations(version, checksum) VALUES (?, ?)');
            $q->execute([$version, $checksum]);
            return [$version];
        } finally {
            $q = $db->prepare('SELECT RELEASE_LOCK(?)');
            $q->execute([$lock]);
        }
    }
}
