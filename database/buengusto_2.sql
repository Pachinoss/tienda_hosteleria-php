-- BUENGUSTO_2.SQL — Cambios ausentes de buen_gusto.sql
-- Referencia revisada: 14-09-2026. No se ha confirmado el esquema remoto.
-- Aplicar sobre la base existente, seleccionada previamente en phpMyAdmin.
-- Incluye solamente productos.modelo_3d y las cuatro tablas nuevas V7.
-- No volver a importar buen_gusto.sql ni importar además novedades.sql:
-- esta es una variante de compatibilidad de novedades.sql, NO importar ambas.
-- No inserta productos, mesas, pedidos ni datos ficticios. No elimina registros.
-- Requiere mesas InnoDB con id INT con signo y PRIMARY KEY.
-- Compatibilidad exacta pendiente de conocer la versión del servidor.
-- Comprobar el esquema y conservar respaldo antes de importar en el negocio.
-- CREATE TABLE IF NOT EXISTS no verifica la estructura de tablas ya existentes.
-- DDL puede quedar aplicado parcialmente si hay un error; detenerse y revisarlo.
-- No registra schema_migrations ni activa los futuros controladores V7.
-- No combinar con el ejecutor PHP sin conciliar previamente su registro.

-- 1. COMPROBAR LA COLUMNA (solo lectura).
-- Ejecutar primero este bloque. Si devuelve una fila, la columna YA existe.


-- Ejecutar la siguiente sentencia POR SEPARADO solo si la consulta anterior
-- NO devuelve filas. Se deja comentada para evitar error de columna duplicada
-- tras una importación parcial. No necesita variables ni sentencias preparadas.
-- ALTER TABLE productos ADD COLUMN modelo_3d VARCHAR(255) DEFAULT NULL;

-- 2. Nuevas tablas, ordenadas según sus dependencias.
-- Variante SIN CHECK por los errores comunicados. Conserva claves foráneas
-- e índices únicos, pero NO impide cantidades/importes negativos, valores de
-- activo distintos de 1/NULL ni JSON inválido. Validaciones pendientes antes
-- de activar escrituras V7: no se han implementado en PHP en este cambio.
-- Las tablas que ya existan se conservan sin cambiar sus restricciones.
-- No equivale en garantías al esquema de migrations/001_v7_orders.php.
SHOW COLUMNS FROM productos LIKE 'modelo_3d';
CREATE TABLE IF NOT EXISTS v7_servicios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        mesa_id INT NOT NULL,
        activo TINYINT DEFAULT 1,
        version_carrito INT NOT NULL DEFAULT 0,
        version_pedido INT NOT NULL DEFAULT 0,
        abierto_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        cerrado_en TIMESTAMP NULL DEFAULT NULL,
        UNIQUE KEY uq_servicio_activo (mesa_id, activo),
        CONSTRAINT fk_v7_servicio_mesa FOREIGN KEY (mesa_id) REFERENCES mesas(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS v7_pedidos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        servicio_id INT NOT NULL,
        clave VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        huella CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        version_carrito INT NOT NULL,
        total DECIMAL(12,2) NOT NULL,
        comentario VARCHAR(255) NOT NULL DEFAULT '',
        para_llevar TINYINT NOT NULL DEFAULT 0,
        estado VARCHAR(24) NOT NULL DEFAULT 'recibido',
        creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_pedido_intento (servicio_id, clave),
        UNIQUE KEY uq_pedido_version (servicio_id, version_carrito),
        CONSTRAINT fk_v7_pedido_servicio FOREIGN KEY (servicio_id) REFERENCES v7_servicios(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS v7_lineas_pedido (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pedido_id INT NOT NULL,
        producto_id INT NOT NULL,
        nombre VARCHAR(100) NOT NULL,
        precio DECIMAL(10,2) NOT NULL,
        cantidad INT NOT NULL,
        opciones_json LONGTEXT NOT NULL,
        nota VARCHAR(255) NOT NULL DEFAULT '',
        CONSTRAINT fk_v7_linea_pedido FOREIGN KEY (pedido_id) REFERENCES v7_pedidos(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS v7_cobros (
        id INT AUTO_INCREMENT PRIMARY KEY,
        servicio_id INT NOT NULL,
        clave VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        huella CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        version_pedido INT NOT NULL,
        total DECIMAL(12,2) NOT NULL,
        creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_cobro_servicio (servicio_id),
        CONSTRAINT fk_v7_cobro_servicio FOREIGN KEY (servicio_id) REFERENCES v7_servicios(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
