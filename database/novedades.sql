-- NOVEDADES.SQL — Actualización consolidada sobre buen_gusto.sql
-- Revisado: 14-09-2026. Único archivo de CAMBIOS para importación manual.
-- Seleccionar la base existente en phpMyAdmin. NO volver a importar buen_gusto.sql.
-- No incluye CREATE DATABASE, USE, productos, mesas ni datos ficticios.
-- No borra registros, no reinicia IDs, no reemplaza precios ni convierte motores.
-- Requiere MariaDB 10.4+ (ensayo: 10.4.28), tablas existentes InnoDB y
-- mesas.id INT con signo y PRIMARY KEY. Validar otras versiones por separado.
-- Conservar respaldo antes de importar. DDL confirma implícitamente: no hay
-- rollback global de una importación interrumpida. Detenerse ante cualquier error.
-- IF NOT EXISTS conserva las tablas ya creadas por la app; no corrige su esquema.
-- Revisar primero las consultas del bloque 0 y sus condiciones indicadas.
-- Las tablas V7 no activan por sí solas los futuros controladores.
-- No registra schema_migrations: no mezclar con migrate_v7.php sin conciliación.
-- Fuentes revisadas: buen_gusto.sql, schema_v6_baseline.sql, inventario_v7.sql,
-- fixtures_v6.sql y migrations/001_v7_orders.php. Ningún PHP se modifica.
-- fixtures_v6.sql NO se fusiona: contiene datos de prueba, no del negocio.

-- RESUMEN CONTRA buen_gusto.sql ACTUAL (no es una lectura de la base remota):
-- YA INCLUIDO / APLICADO SEGÚN EL PROPIETARIO:
--   productos, mesas, pedidos_mesas, carrito_mesas, ventas y sus datos originales.
--   pedidos_mesas.origen, comentario y para_llevar ya figuran en ese archivo.
-- NO FIGURA EN EL ARCHIVO APLICADO:
--   productos.modelo_3d; v7_servicios; v7_pedidos; v7_lineas_pedido; v7_cobros.
-- Las creaciones condicionales de tablas antiguas se conservan como compatibilidad,
-- no como afirmación de que falten. Nunca volver a insertar los datos originales.
-- La consulta siguiente distingue lo que existe y lo que falta en la base elegida.

-- 0. COMPROBACIONES PREVIAS (solo lectura).
-- ESTADO POR CAMBIO: ejecutar SOLO este SELECT para saber qué falta.
-- EXISTE no acredita que tipos, índices y restricciones sean correctos.
-- NO_SELECCIONADA: seleccionar primero la base. No modifica datos.
SELECT e.elemento, e.origen,
       CASE WHEN DATABASE() IS NULL THEN 'NO_SELECCIONADA'
            WHEN e.columna = '' AND t.TABLE_NAME IS NOT NULL THEN 'EXISTE_REVISAR_ESTRUCTURA'
            WHEN e.columna <> '' AND c.COLUMN_NAME IS NOT NULL THEN 'EXISTE_REVISAR_TIPO'
            ELSE 'FALTA_POR_APLICAR' END AS estado_real,
       COALESCE(c.COLUMN_TYPE,t.ENGINE,'') AS tipo_o_motor
FROM (
    SELECT 'productos' AS elemento, 'productos' AS tabla, '' AS columna, 'buen_gusto.sql' AS origen
    UNION ALL SELECT 'mesas','mesas','','buen_gusto.sql'
    UNION ALL SELECT 'pedidos_mesas','pedidos_mesas','','buen_gusto.sql'
    UNION ALL SELECT 'carrito_mesas','carrito_mesas','','buen_gusto.sql'
    UNION ALL SELECT 'ventas','ventas','','buen_gusto.sql'
    UNION ALL SELECT 'productos.modelo_3d','productos','modelo_3d','NOVEDAD'
    UNION ALL SELECT 'pedidos_mesas.origen','pedidos_mesas','origen','buen_gusto.sql'
    UNION ALL SELECT 'pedidos_mesas.comentario','pedidos_mesas','comentario','buen_gusto.sql'
    UNION ALL SELECT 'pedidos_mesas.para_llevar','pedidos_mesas','para_llevar','buen_gusto.sql'
    UNION ALL SELECT 'v7_servicios','v7_servicios','','NOVEDAD'
    UNION ALL SELECT 'v7_pedidos','v7_pedidos','','NOVEDAD'
    UNION ALL SELECT 'v7_lineas_pedido','v7_lineas_pedido','','NOVEDAD'
    UNION ALL SELECT 'v7_cobros','v7_cobros','','NOVEDAD'
) AS e
LEFT JOIN information_schema.TABLES AS t
       ON t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME=e.tabla
LEFT JOIN information_schema.COLUMNS AS c
       ON c.TABLE_SCHEMA=DATABASE() AND c.TABLE_NAME=e.tabla AND c.COLUMN_NAME=e.columna
ORDER BY e.origen,e.elemento;

-- Deben existir productos y mesas; motor InnoDB en las tablas ya presentes.
SELECT VERSION() AS version_servidor;
SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE()
AND TABLE_NAME IN ('productos','mesas','pedidos_mesas','carrito_mesas','ventas');
-- mesas.id debe ser INT con signo y clave primaria.
-- productos.precio debe admitir dos decimales: el texto DECIMAL(10.2) del
-- archivo histórico no es SQL válido; NO se copia ni se intenta reparar datos.
SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,COLUMN_KEY,IS_NULLABLE
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
AND ((TABLE_NAME='mesas' AND COLUMN_NAME='id')
  OR (TABLE_NAME='productos' AND COLUMN_NAME='precio'));

-- 1. Campo del catálogo que no figura en buen_gusto.sql.
-- Añadir productos.modelo_3d únicamente si falta.
SET @v7_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'modelo_3d'),
    'SELECT 1 AS columna_ya_existente',
    'ALTER TABLE `productos` ADD COLUMN `modelo_3d` VARCHAR(255) DEFAULT NULL'
);
PREPARE v7_cambio FROM @v7_sql;
EXECUTE v7_cambio;
DEALLOCATE PREPARE v7_cambio;

-- 2. YA INCLUIDAS EN buen_gusto.sql: compatibilidad, crear solo si faltan.
CREATE TABLE IF NOT EXISTS pedidos_mesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mesa_id INT NOT NULL,
    producto_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cantidad INT NOT NULL DEFAULT 1,
    estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
    origen VARCHAR(10) NOT NULL DEFAULT 'cliente',
    comentario VARCHAR(255) DEFAULT NULL,
    para_llevar TINYINT(1) NOT NULL DEFAULT 0,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mesa (mesa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS carrito_mesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mesa_id INT NOT NULL,
    producto_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    imagen VARCHAR(255) DEFAULT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_mesa_producto (mesa_id, producto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mesa_id INT NOT NULL,
    producto_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cantidad INT NOT NULL DEFAULT 1,
    origen VARCHAR(10) NOT NULL DEFAULT 'caja',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ventas_fecha (creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. CAMPOS YA INCLUIDOS: compatibilidad con instalaciones antiguas.
-- Añadir pedidos_mesas.origen únicamente si falta.
SET @v7_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos_mesas' AND COLUMN_NAME = 'origen'),
    'SELECT 1 AS columna_ya_existente',
    'ALTER TABLE `pedidos_mesas` ADD COLUMN `origen` VARCHAR(10) NOT NULL DEFAULT ''cliente'''
);
PREPARE v7_cambio FROM @v7_sql;
EXECUTE v7_cambio;
DEALLOCATE PREPARE v7_cambio;

-- Añadir pedidos_mesas.comentario únicamente si falta.
SET @v7_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos_mesas' AND COLUMN_NAME = 'comentario'),
    'SELECT 1 AS columna_ya_existente',
    'ALTER TABLE `pedidos_mesas` ADD COLUMN `comentario` VARCHAR(255) DEFAULT NULL'
);
PREPARE v7_cambio FROM @v7_sql;
EXECUTE v7_cambio;
DEALLOCATE PREPARE v7_cambio;

-- Añadir pedidos_mesas.para_llevar únicamente si falta.
SET @v7_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos_mesas' AND COLUMN_NAME = 'para_llevar'),
    'SELECT 1 AS columna_ya_existente',
    'ALTER TABLE `pedidos_mesas` ADD COLUMN `para_llevar` TINYINT(1) NOT NULL DEFAULT 0'
);
PREPARE v7_cambio FROM @v7_sql;
EXECUTE v7_cambio;
DEALLOCATE PREPARE v7_cambio;

-- 4. Estructura nueva V7 (idéntica a la migración PHP 001).
CREATE TABLE IF NOT EXISTS v7_servicios (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        mesa_id INT NOT NULL,
        activo TINYINT NULL DEFAULT 1,
        version_carrito BIGINT UNSIGNED NOT NULL DEFAULT 0,
        version_pedido BIGINT UNSIGNED NOT NULL DEFAULT 0,
        abierto_en DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        cerrado_en DATETIME(6) NULL,
        UNIQUE KEY uq_servicio_activo (mesa_id, activo),
        CONSTRAINT ck_servicio_activo CHECK (activo IS NULL OR activo = 1),
        CONSTRAINT fk_v7_servicio_mesa FOREIGN KEY (mesa_id) REFERENCES mesas(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS v7_pedidos (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        servicio_id BIGINT UNSIGNED NOT NULL,
        clave VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        huella CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        version_carrito BIGINT UNSIGNED NOT NULL,
        total DECIMAL(12,2) NOT NULL,
        comentario VARCHAR(255) NOT NULL DEFAULT '',
        para_llevar TINYINT NOT NULL DEFAULT 0,
        estado VARCHAR(24) NOT NULL DEFAULT 'recibido',
        creado_en DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        UNIQUE KEY uq_pedido_intento (servicio_id, clave),
        UNIQUE KEY uq_pedido_version (servicio_id, version_carrito),
        CONSTRAINT fk_v7_pedido_servicio FOREIGN KEY (servicio_id) REFERENCES v7_servicios(id),
        CONSTRAINT ck_pedido_total CHECK (total >= 0)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS v7_lineas_pedido (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        pedido_id BIGINT UNSIGNED NOT NULL,
        producto_id INT NOT NULL,
        nombre VARCHAR(100) NOT NULL,
        precio DECIMAL(10,2) NOT NULL,
        cantidad INT NOT NULL,
        opciones_json LONGTEXT NOT NULL,
        nota VARCHAR(255) NOT NULL DEFAULT '',
        CONSTRAINT fk_v7_linea_pedido FOREIGN KEY (pedido_id) REFERENCES v7_pedidos(id),
        CONSTRAINT ck_linea_cantidad CHECK (cantidad BETWEEN 1 AND 99),
        CONSTRAINT ck_linea_precio CHECK (precio >= 0),
        CONSTRAINT ck_linea_opciones CHECK (JSON_VALID(opciones_json))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS v7_cobros (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        servicio_id BIGINT UNSIGNED NOT NULL,
        clave VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        huella CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        version_pedido BIGINT UNSIGNED NOT NULL,
        total DECIMAL(12,2) NOT NULL,
        creado_en DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        UNIQUE KEY uq_cobro_servicio (servicio_id),
        CONSTRAINT fk_v7_cobro_servicio FOREIGN KEY (servicio_id) REFERENCES v7_servicios(id),
        CONSTRAINT ck_cobro_total CHECK (total >= 0)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Inventario final de estructura. No lee filas del negocio.
-- F0: diagnóstico de SOLO LECTURA; seleccionar primero la base en phpMyAdmin.
-- No devuelve filas de negocio ni credenciales. No modifica tablas.
SELECT VERSION() AS version_servidor,
       @@character_set_database AS charset_base,
       @@collation_database AS collation_base;

SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('productos','mesas','carrito_mesas','pedidos_mesas','ventas',
                     'v7_servicios','v7_pedidos','v7_lineas_pedido','v7_cobros','schema_migrations')
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT,
       COLUMN_KEY, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('productos','mesas','carrito_mesas','pedidos_mesas','ventas',
                     'v7_servicios','v7_pedidos','v7_lineas_pedido','v7_cobros','schema_migrations')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('productos','mesas','carrito_mesas','pedidos_mesas','ventas',
                     'v7_servicios','v7_pedidos','v7_lineas_pedido','v7_cobros','schema_migrations')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME,
       REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND REFERENCED_TABLE_NAME IS NOT NULL
  AND TABLE_NAME IN ('mesas','carrito_mesas','pedidos_mesas','ventas',
                     'v7_servicios','v7_pedidos','v7_lineas_pedido','v7_cobros')
ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION;

-- 6. ESTADO TRAS LA IMPORTACIÓN (mismo diagnóstico; comprobar que no falte nada).
-- ESTADO POR CAMBIO: ejecutar SOLO este SELECT para saber qué falta.
-- EXISTE no acredita que tipos, índices y restricciones sean correctos.
-- NO_SELECCIONADA: seleccionar primero la base. No modifica datos.
SELECT e.elemento, e.origen,
       CASE WHEN DATABASE() IS NULL THEN 'NO_SELECCIONADA'
            WHEN e.columna = '' AND t.TABLE_NAME IS NOT NULL THEN 'EXISTE_REVISAR_ESTRUCTURA'
            WHEN e.columna <> '' AND c.COLUMN_NAME IS NOT NULL THEN 'EXISTE_REVISAR_TIPO'
            ELSE 'FALTA_POR_APLICAR' END AS estado_real,
       COALESCE(c.COLUMN_TYPE,t.ENGINE,'') AS tipo_o_motor
FROM (
    SELECT 'productos' AS elemento, 'productos' AS tabla, '' AS columna, 'buen_gusto.sql' AS origen
    UNION ALL SELECT 'mesas','mesas','','buen_gusto.sql'
    UNION ALL SELECT 'pedidos_mesas','pedidos_mesas','','buen_gusto.sql'
    UNION ALL SELECT 'carrito_mesas','carrito_mesas','','buen_gusto.sql'
    UNION ALL SELECT 'ventas','ventas','','buen_gusto.sql'
    UNION ALL SELECT 'productos.modelo_3d','productos','modelo_3d','NOVEDAD'
    UNION ALL SELECT 'pedidos_mesas.origen','pedidos_mesas','origen','buen_gusto.sql'
    UNION ALL SELECT 'pedidos_mesas.comentario','pedidos_mesas','comentario','buen_gusto.sql'
    UNION ALL SELECT 'pedidos_mesas.para_llevar','pedidos_mesas','para_llevar','buen_gusto.sql'
    UNION ALL SELECT 'v7_servicios','v7_servicios','','NOVEDAD'
    UNION ALL SELECT 'v7_pedidos','v7_pedidos','','NOVEDAD'
    UNION ALL SELECT 'v7_lineas_pedido','v7_lineas_pedido','','NOVEDAD'
    UNION ALL SELECT 'v7_cobros','v7_cobros','','NOVEDAD'
) AS e
LEFT JOIN information_schema.TABLES AS t
       ON t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME=e.tabla
LEFT JOIN information_schema.COLUMNS AS c
       ON c.TABLE_SCHEMA=DATABASE() AND c.TABLE_NAME=e.tabla AND c.COLUMN_NAME=e.columna
ORDER BY e.origen,e.elemento;
