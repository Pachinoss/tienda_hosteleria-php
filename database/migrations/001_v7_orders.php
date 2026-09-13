<?php
// Migración aditiva: no cambia ni reconstruye líneas históricas.
return [
    'v7_servicios' => "CREATE TABLE IF NOT EXISTS v7_servicios (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    'v7_pedidos' => "CREATE TABLE IF NOT EXISTS v7_pedidos (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    'v7_lineas_pedido' => "CREATE TABLE IF NOT EXISTS v7_lineas_pedido (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    'v7_cobros' => "CREATE TABLE IF NOT EXISTS v7_cobros (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];
