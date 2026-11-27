<?php
/** Instalación explícita: php database/migrate_avisos.php */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../config/database.php';
$db = (new Database())->getConnection();
if (!$db instanceof PDO) { fwrite(STDERR, "No hay conexión de base de datos. Revisa la configuración.\n"); exit(1); }
$db->exec("CREATE TABLE IF NOT EXISTS avisos_mesa (
    id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    mesa_id INT NOT NULL,
    tipo VARCHAR(20) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'solicitado',
    creado_en DATETIME NOT NULL,
    KEY idx_avisos_pendientes (estado, creado_en),
    KEY idx_avisos_mesa (mesa_id, tipo, estado),
    CONSTRAINT fk_avisos_mesa FOREIGN KEY (mesa_id) REFERENCES mesas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "OK: avisos_mesa instalada; pedidos y ventas conservados.\n";
