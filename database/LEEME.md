# SQL de la aplicación

**Para actualizar la base existente, el único archivo de cambios es `novedades.sql`.** No importar todos los archivos de esta carpeta.

| Archivo | Uso |
|---|---|
| `buen_gusto.sql` | Referencia de lo ya aplicado, según el propietario. Conservado intacto; no volver a importarlo. |
| `novedades.sql` | Actualización consolidada: campos que faltan, tablas de la app y estructura inicial V7. Incluye el inventario. |
| `schema_v6_baseline.sql` | Instalación de una base vacía para pruebas automatizadas. No importar sobre el negocio. |
| `fixtures_v6.sql` | Datos ficticios de pruebas. No importar sobre el negocio. |
| `inventario_v7.sql` | Diagnóstico independiente de solo lectura usado también por las pruebas PHP. No es otra migración pendiente. |
| `internet.sql` | SQL adaptado al esquema comprobado en el phpMyAdmin activo el 14-09-2026. Crea solo las cuatro tablas `v7_*` ausentes. |

Los tres auxiliares se conservan porque los PHP existentes los cargan por nombre. Eliminarlos o moverlos obligaría a modificar esos PHP, expresamente fuera del alcance solicitado. `migrations/001_v7_orders.php`, `MigrationRunner.php` y `migrate_v7.php` no se han modificado.

## Qué está incluido y qué falta respecto al archivo aplicado

La versión actual de `buen_gusto.sql` contiene cinco tablas, incluyendo las tres operativas añadidas al final. Esta comparación sustituye la revisión anterior que solo encontraba dos. El archivo original se conserva intacto.

| Elemento | En `buen_gusto.sql` actual | Situación |
|---|---|---|
| Productos y mesas | Sí | Aplicados según el propietario; conservar datos |
| Pedidos, carrito y ventas | Sí | Aplicados según el propietario; no recrear si existen |
| Origen, comentario y para llevar del pedido | Sí | Incluidos; solo completar si una instalación antigua carece de ellos |
| `productos.modelo_3d` | No | Pendiente respecto al archivo; podría haber sido añadido por otra vía |
| Las cuatro tablas `v7_*` | No | Pendientes respecto al archivo; no se ha confirmado el estado remoto |

Para conocer el estado real, ejecutar **solo el SELECT «ESTADO POR CAMBIO» del bloque 0 de `novedades.sql`** en la base seleccionada. Devuelve `FALTA_POR_APLICAR`, `EXISTE_REVISAR_ESTRUCTURA` o `EXISTE_REVISAR_TIPO`. La presencia por nombre no demuestra compatibilidad completa. Importar el archivo completo sí ejecuta los cambios condicionales y repite el diagnóstico al final.

No se ha conseguido conexión a la base activa: no se afirma que estos cambios estén aplicados ni que falten realmente en ella.

## Qué se ha consolidado

- No se recrean `productos` ni `mesas`, ni se repiten los INSERT del archivo original.
- `modelo_3d` se añade únicamente si no existe.
- Pedidos, carrito y ventas se crean solo si faltan; se conservan las tablas que la app haya creado automáticamente.
- Los campos `origen`, `comentario` y `para_llevar` se añaden a pedidos antiguos solo cuando faltan.
- Se crean las cuatro tablas V7 respetando la definición de la migración PHP existente.
- No se copian productos ficticios ni instrucciones para crear/cambiar de base.

## Comprobación antes de importar

Seleccionar la base correcta en phpMyAdmin y ejecutar primero el bloque 0 del archivo. Las tablas existentes deben ser InnoDB; `mesas.id` debe ser INT con signo y clave primaria. La importación no transforma motores ni corrige estructuras existentes incompatibles.

El archivo histórico escribe `precio DECIMAL(10.2)`, que no es una definición SQL válida. Como la base está en funcionamiento, no se puede inferir de ese texto el tipo que realmente tiene la columna. Comprobar `productos.precio` con el bloque 0: debe admitir dos decimales. El consolidado no modifica precios ni intenta reconstruir céntimos históricos. Si el tipo real no es adecuado, hace falta revisar sus datos antes de convertirlo.

El SQL se ha probado con MariaDB 10.4.28 y datos ficticios en tres escenarios: estructura original (corrigiendo solo en la copia de ensayo la sintaxis decimal), pedidos antiguos ya creados por la app y baseline V6. La doble importación conserva filas, precios, cantidades y estado de mesas. No se ha accedido a la base en funcionamiento.

Conservar respaldo antes de una importación real y detenerse si aparece un error. El DDL no ofrece rollback global. Importar este SQL no activa las funciones nuevas de V7. La vía PHP y la importación SQL manual tienen registros diferentes; no ejecutar ambas sin conciliar previamente el registro de migración.
