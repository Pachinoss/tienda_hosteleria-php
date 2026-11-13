-- LOCAL QR · AMPLIACIÓN DE OPERACIONES · MySQL Workbench
-- No se ha ejecutado este archivo en la base del negocio.
-- Selecciona la base correcta en SCHEMAS y haz primero un Data Export privado.
-- Ejecuta por bloques. Si Workbench muestra un error, detente: el DDL no tiene
-- rollback global. No se borran ni modifican tablas históricas ni sus pedidos.

-- BLOQUE 1 · Comprobación de solo lectura.
SELECT DATABASE() AS base_seleccionada;
SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN
('productos','mesas','carrito_mesas','pedidos_mesas','ventas',
 'qr_state','qr_mutex','qr_requests','qr_audit') ORDER BY TABLE_NAME;
SELECT COUNT(*) AS mesas_ocupadas FROM mesas WHERE estado='ocupada';
SELECT COUNT(*) AS lineas_historicas_abiertas FROM pedidos_mesas;
-- Antes de activar: las dos cuentas anteriores deben ser 0.
-- Si ya existen tablas qr_ de otra instalación, revisa SHOW CREATE TABLE antes
-- de continuar. CREATE IF NOT EXISTS no corrige tablas de estructura distinta.

-- BLOQUE 2 · Tablas nuevas. Ejecutar tras revisar el bloque 1 y el respaldo.
CREATE TABLE IF NOT EXISTS qr_state (
    kind VARCHAR(32) NOT NULL,
    id VARCHAR(64) NOT NULL,
    version BIGINT NOT NULL,
    data LONGTEXT NOT NULL,
    PRIMARY KEY (kind,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE IF NOT EXISTS qr_mutex (
    id INT NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE IF NOT EXISTS qr_requests (
    scope VARCHAR(96) NOT NULL,
    request_key VARCHAR(64) NOT NULL,
    fingerprint CHAR(64) NOT NULL,
    response LONGTEXT NOT NULL,
    PRIMARY KEY (scope,request_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE IF NOT EXISTS qr_audit (
    id CHAR(32) NOT NULL PRIMARY KEY,
    actor VARCHAR(64) NOT NULL,
    command VARCHAR(64) NOT NULL,
    entity VARCHAR(64) NOT NULL,
    created_at VARCHAR(32) NOT NULL,
    detail LONGTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- BLOQUE 3 · Inicialización idempotente, sin usuarios ni contraseñas de prueba.
START TRANSACTION;
INSERT INTO qr_mutex (id)
SELECT 1 WHERE NOT EXISTS (SELECT 1 FROM qr_mutex WHERE id=1);
INSERT INTO qr_state (kind,id,version,data)
SELECT 'schema','operaciones',1,'{"schema_version":1}'
WHERE NOT EXISTS (SELECT 1 FROM qr_state WHERE kind='schema' AND id='operaciones');
COMMIT;

-- BLOQUE 4 · Verificación. Deben aparecer cuatro tablas InnoDB, un mutex y
-- un registro schema_version=1. No modifica tablas del sistema anterior.
SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('qr_state','qr_mutex','qr_requests','qr_audit')
ORDER BY TABLE_NAME;
SELECT id FROM qr_mutex WHERE id=1;
SELECT kind,id,version,data FROM qr_state WHERE kind='schema' AND id='operaciones';

-- No introducir OPERACIONES_ENABLED en Workbench: es configuración de PHP.
-- Tras verificar SQL, con las cuentas clásicas cerradas y el código revisado,
-- configurar OPERACIONES_ENABLED=1 en el .env del entorno que se vaya a usar.
-- Después abrir: index.php?action=operaciones&view=admin
-- El administrador crea sus usuarios/roles y revisa catálogo, horarios y cupos.
-- No copiar fixtures ni bases de ensayo a producción.
