-- INTERNET.SQL — Estructura que falta en 4776966_dbtienda
-- Comprobado en phpMyAdmin el 14-09-2026:
-- MySQL 8.0.32; tablas existentes: productos, mesas, pedidos_mesas,
-- carrito_mesas y ventas. Las cuatro tablas v7_* no existen.
--
-- Este archivo solo crea las tablas V7 ausentes. No altera productos,
-- mesas, pedidos, carrito, ventas ni filas existentes.
-- No contiene CHECK, FOREIGN KEY, PREPARE, EXECUTE ni procedimientos.
-- Puede importarse más de una vez: IF NOT EXISTS conserva las tablas creadas.
-- No incluye modelo_3d porque no se confirmó desde phpMyAdmin si esa columna
-- ya existe en productos. Verificarla antes de añadirla por separado.

CREATE TABLE IF NOT EXISTS v7_servicios (
    id INT NOT NULL AUTO_INCREMENT,
    mesa_id INT NOT NULL,
    activo TINYINT NOT NULL DEFAULT 1,
    version_carrito INT NOT NULL DEFAULT 0,
    version_pedido INT NOT NULL DEFAULT 0,
    abierto_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cerrado_en TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_servicio_activo (mesa_id, activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS v7_pedidos (
    id INT NOT NULL AUTO_INCREMENT,
    servicio_id INT NOT NULL,
    clave VARCHAR(64) NOT NULL,
    huella CHAR(64) NOT NULL,
    version_carrito INT NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    comentario VARCHAR(255) NOT NULL DEFAULT '',
    para_llevar TINYINT NOT NULL DEFAULT 0,
    estado VARCHAR(24) NOT NULL DEFAULT 'recibido',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pedido_intento (servicio_id, clave),
    UNIQUE KEY uq_pedido_version (servicio_id, version_carrito)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS v7_lineas_pedido (
    id INT NOT NULL AUTO_INCREMENT,
    pedido_id INT NOT NULL,
    producto_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    cantidad INT NOT NULL,
    opciones_json LONGTEXT NOT NULL,
    nota VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    KEY idx_linea_pedido (pedido_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS v7_cobros (
    id INT NOT NULL AUTO_INCREMENT,
    servicio_id INT NOT NULL,
    clave VARCHAR(64) NOT NULL,
    huella CHAR(64) NOT NULL,
    version_pedido INT NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cobro_servicio (servicio_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
