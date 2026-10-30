-- Retirada de productos.modelo_3d, solicitada para Local QR.
-- Seleccionar primero la base correcta en phpMyAdmin y conservar respaldo.
-- Elimina únicamente esta columna y sus valores; conserva las demás columnas
-- y los productos. No borra los archivos de modelos que puedan existir.
-- La app debe estar actualizada antes de ejecutar este archivo.
-- Puede repetirse: si la columna no existe, no modifica la tabla.
SET @retirar_modelo_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'productos'
          AND COLUMN_NAME = 'modelo_3d'
    ),
    'ALTER TABLE `productos` DROP COLUMN `modelo_3d`',
    'SELECT ''Columna ausente o base no seleccionada: no se aplicaron cambios'' AS resultado'
);
PREPARE retirar_modelo FROM @retirar_modelo_sql;
EXECUTE retirar_modelo;
DEALLOCATE PREPARE retirar_modelo;
