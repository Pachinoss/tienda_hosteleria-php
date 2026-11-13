-- Ejecutar personalmente en MySQL Workbench, con la base correcta seleccionada.
-- Hacer Data Export antes. Solo añade tablas: no borra ni cierra ventas actuales.
SELECT DATABASE() AS base_seleccionada;

CREATE TABLE IF NOT EXISTS cierres_caja (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fecha DATE NOT NULL,
    total DECIMAL(14,2) NOT NULL,
    pdf_base64 LONGTEXT NOT NULL,
    detalle_json LONGTEXT NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cierre_clave (clave),
    KEY idx_cierre_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mapa_mesas (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    version BIGINT UNSIGNED NOT NULL DEFAULT 0,
    plano_json LONGTEXT NOT NULL,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO mapa_mesas (id,version,plano_json)
SELECT 1,0,'{}' WHERE NOT EXISTS (SELECT 1 FROM mapa_mesas WHERE id=1);

SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('ventas','cierres_caja','mapa_mesas');
SELECT id,version FROM mapa_mesas WHERE id=1;
-- No ejecutar DELETE FROM ventas manualmente: el botón Fin de día genera y
-- archiva primero su PDF y elimina solo las filas incluidas en ese cierre.
