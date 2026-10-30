# V7 — Migración de la base de pedidos

## Estado y alcance

La migración `001_v7_orders` añade cuatro tablas a una base V6 de ensayo. No modifica las tablas antiguas, no vincula aún el router al nuevo esquema y no transforma datos históricos. El comando público de esta entrega solo permite configuración de pruebas por socket temporal; no está habilitado para migrar producción.

| Tabla | Invariante principal |
|---|---|
| `v7_servicios` | Un servicio activo por mesa; los cerrados usan `activo=NULL` y conservan su historial |
| `v7_pedidos` | Una confirmación por versión de carrito y una respuesta por clave idempotente dentro del servicio |
| `v7_lineas_pedido` | Instantánea por línea, precio decimal, cantidad entre 1 y 99, opciones JSON y nota |
| `v7_cobros` | Un registro de cobro por servicio con versión e importe exacto |

Las claves foráneas impiden pedidos, líneas y cobros huérfanos. No se enlaza la instantánea de producto mediante borrado en cascada: el historial debe sobrevivir a cambios del catálogo. Las restricciones son una base para la lógica transaccional, no sustituyen autorizaciones, bloqueos, idempotencia de API ni actualización de versiones.

## Ejecución de ensayo

### Archivo SQL solicitado para importación manual

[`database/sql/novedades.sql`](../database/sql/novedades.sql) es el único archivo de actualización manual, consolidado el 14-09-2026 tomando `buen_gusto.sql` como referencia indicada por el propietario. Conserva `productos` y `mesas`; añade `modelo_3d` si falta, crea `pedidos_mesas`, `carrito_mesas` y `ventas` si faltan, completa campos antiguos de pedido e incorpora las cuatro tablas V7 de `001_v7_orders.php`. Incluye comprobaciones previas e inventario final. No incluye inserciones del catálogo, mesas ni fixtures.

Antes de aplicarlo a una instalación real, seleccionar su base y ejecutar [`database/sql/inventario_v7.sql`](../database/sql/inventario_v7.sql), que solo consulta metadatos. Comparar motores, claves y tipos con las condiciones del encabezado. El ensayo local no acredita el esquema real. No importar si `mesas.id` no es un INT con signo y clave primaria, si las tablas existentes no son InnoDB o si ya hay tablas V7 cuya estructura no se ha conciliado.

En phpMyAdmin: seleccionar la base, conservar un respaldo verificable y usar Importar → `novedades.sql`. El archivo no incluye `USE` ni modifica credenciales. Si falla, detenerse y revisar el error: el DDL puede haberse aplicado parcialmente. Repetir `IF NOT EXISTS` no arregla estructuras incompatibles.

**Elegir una vía de instalación:** importación manual SQL o ejecutor PHP. El SQL no fabrica huellas de `SHOW CREATE TABLE` ni registros de migración. Por ello, ejecutar después `migrate_v7.php` sobre una importación manual se detendrá por tablas sin registro. La conciliación verificada de una instalación manual es un trabajo pendiente; no insertar checksums arbitrarios para evitar esa comprobación.

La app actual sigue utilizando sus tablas anteriores. No hace falta importar SQL en el negocio para continuar preparando y probando F0 en el entorno aislado. No activar los futuros controladores V7 hasta completar su integración y el procedimiento de migración efectivo.

### Prueba del SQL y recuperación

```sh
php tests/sql_v7.php /tmp/tienda-v7-db.XXXXXX/mysql.sock usuario_temporal
```

Esta prueba instala datos ficticios en bases nuevas, importa dos veces el SQL, compara sus tablas con el ejecutor PHP, consulta el inventario y usa `mysqldump` de XAMPP para restaurar en otra base nueva. Compara filas y definiciones de las nueve tablas, incluyendo importes decimales y notas. El ejecutable de dump está fijado al XAMPP local; adaptar su ruta al trasladar el ensayo a otro equipo.

### Ejecutor PHP

Preparar una instancia temporal sin red e instalar `schema_v6_baseline.sql` y `fixtures_v6.sql` en una base ficticia. No usar un volcado comercial para esta prueba. Con el socket, nombre y usuario reales del ensayo:

```sh
APP_ENV_FILE='' APP_ENV=test DB_SOCKET=/tmp/tienda-v7-db.XXXXXX/mysql.sock DB_NAME=tienda_v7_test_ejemplo DB_USER=usuario_temporal DB_PASS='' php database/migrate_v7.php
```

Para la prueba reproducible que crea una base nueva aleatoria e instala sus propios datos:

```sh
php tests/migrations_v7.php /tmp/tienda-v7-db.XXXXXX/mysql.sock usuario_temporal
```

La prueba incluye alteraciones deliberadas exclusivamente sobre esa base ficticia para comprobar detección de deriva e interrupciones. La base final se conserva con un paso deliberadamente sin registro; no usarla como vista previa. Ejecutar otra prueba siempre crea una base diferente.

## Registro, reanudación y fallos

`schema_migrations` registra versión, checksum y fecha. Cada tabla tiene un registro de paso con huella de la definición esperada y de `SHOW CREATE TABLE`; se ignora el contador de AUTO_INCREMENT porque cambia al insertar datos. Un bloqueo de migración por base serializa ejecutores cooperantes.

Una segunda ejecución verifica los pasos y no reinserta datos. Una migración ya aplicada cuyo archivo o estructura haya cambiado se rechaza. No editar migraciones aplicadas: crear una versión posterior.

MySQL/MariaDB confirma DDL implícitamente: no se promete rollback de creación de tablas. Si la ejecución se interrumpe después de registrar un paso, reanuda desde el siguiente. Si se interrumpe entre crear una tabla y registrar su paso, se detiene al detectar una tabla sin registro. Revisar su definición y resolver de forma explícita; nunca marcarla aplicada automáticamente solo porque exista. La herramienta no borra tablas para recuperarse.

## Integración pendiente

1. Inventariar una copia autorizada del esquema efectivo y verificar compatibilidad de columnas, índices, motores y versión del servidor; el ensayo actual valida el baseline V6, no todas las instalaciones históricas.
2. Añadir el borrador versionado y su vinculación al servicio, junto con autorización temporal, sin permitir acceso solo por número de mesa.
3. Implementar confirmación y cobro con bloqueo por servicio, chequeo de versiones, recuperación idempotente y rollback completo. Integrar caja y cliente de forma conjunta; no escribir simultáneamente en dos sistemas sin consistencia definida.
4. Definir corte de servicio: completar o resolver los borradores/pedidos antiguos antes de abrir servicios en el esquema nuevo. Conservar ventas históricas; no reconstruir notas que nunca se guardaron.
5. Sustituir el DDL de constructores por instalación/migraciones explícitas cuando la integración esté disponible. Por ahora los modelos antiguos mantienen su comportamiento.
6. Ensayar respaldo y restauración, desplegar primero cambios compatibles y cambiar el flujo de escrituras solo tras validar la nueva implementación. Revertir código tras comenzar nuevas ventas requiere un procedimiento de conciliación; no basta con eliminar tablas V7.

No se implementan aquí el mecanismo de activación de mesas, el panel de seguimiento, el catálogo de opciones ni los horarios.
