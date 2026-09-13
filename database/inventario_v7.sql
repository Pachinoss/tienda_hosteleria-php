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
