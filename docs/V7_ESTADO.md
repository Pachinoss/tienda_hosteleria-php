# Ejecución PRD V7

**Inicio autorizado:** 13 de septiembre de 2026.  
**Estado:** F0 en curso. No desplegado.

## Primer incremento — Configuración aislable

- El entorno del proceso prevalece sobre `.env`, incluidos valores vacíos explícitos.
- `APP_ENV_FILE` selecciona un archivo alternativo. Una cadena vacía evita leer el archivo del negocio; una ruta explícita inexistente falla sin recurrir al archivo comercial.
- Se retiran del conector los valores de respaldo que identificaban el hosting y la base del negocio. Nombre y usuario deben configurarse; TCP requiere host explícito.
- Soporte de conexión por socket, utf8mb4 y consultas preparadas nativas.
- `APP_ENV=test` exige selección explícita de configuración, socket temporal `/tmp/tienda-v7-db.XXXXXX/mysql.sock` (o equivalente V6) y nombre `tienda_v7_test_…` (o V6). No permite conectar por TCP.
- Los errores del conector no registran DSN ni credenciales.

El `.env` activo no se ha leído ni modificado. El cambio previo de `views/public/design.css` se conserva. Este incremento no cambia pedidos, cobros ni autorizaciones de mesa y no debe interpretarse como cierre de P0.

## Verificación

Ejecutar `php tests/configuration_v7.php`. Comprueba configuración válida/inválida y precedencia con datos inventados, sin abrir conexiones. Repetir con PHP XAMPP para comprobar la compatibilidad del entorno local.

Resultados del primer incremento: suite superada con PHP Homebrew y PHP XAMPP; sintaxis de los dos archivos de configuración correcta; `git diff --check` sin errores. No se abrió ninguna conexión de base de datos durante estas pruebas.

## Arranque aislado para el siguiente incremento

Tras preparar una instancia temporal con `--no-defaults --skip-networking` y el esquema ficticio, inyectar las variables desde el proceso, sin copiar secretos:

```sh
APP_ENV_FILE='' APP_ENV=test DB_SOCKET=/tmp/tienda-v7-db.XXXXXX/mysql.sock DB_NAME=tienda_v7_test_ejemplo DB_USER=usuario_temporal DB_PASS='' php -S 127.0.0.1:8778
```

La ruta, base y usuario son ejemplos: deben existir en la instancia aislada. El servidor integrado de PHP no es un servidor de producción. Las restricciones de prueba son una defensa frente a errores de configuración, no un aislamiento frente a un proceso local malicioso.

## Siguientes pasos y condiciones pendientes

1. Inventariar el esquema de una copia aislada y diseñar migraciones versionadas. Los modelos todavía ejecutan DDL al construirse; retirarlo coordinadamente con la instalación explícita, sin romper instalaciones existentes.
2. Introducir servicio de mesa, carrito versionado, cabecera de pedido e intentos idempotentes. Migrar datos sin reconstruir instrucciones históricas inexistentes.
3. Implementar V7-01/V7-02 y probar fallos intermedios y concurrencia con conexiones independientes.
4. Proteger las mutaciones y completar el acceso administrativo; la contraseña de reserva actual sigue pendiente de retirada coordinada con la configuración de hashes.
5. Definir activación temporal del servicio y transición de QR. El mecanismo operativo requiere la decisión del propietario antes de cerrar V7-05.

F0 no está completo: faltan migración diseñada, inventario del entorno efectivo y decisiones de negocio. F1–F5 siguen pendientes. Las pruebas de configuración no certifican transacciones, hosting, impresión ni disponibilidad de producción.

## Segundo incremento — Migración versionada de pedidos

Continuación autorizada el 13 de septiembre de 2026. Se añade:

- `database/migrations/001_v7_orders.php`: servicios de mesa, cabeceras de pedido, líneas con instantáneas y cobros. Migración aditiva sobre el baseline V6.
- `database/MigrationRunner.php`: preflight de motores y tipo de mesa, bloqueo por base, registro de pasos, checksum y verificación de deriva de estructura. Detecta tablas sin registro y se detiene de forma explícita.
- `database/migrate_v7.php`: comando CLI restringido en esta entrega al entorno temporal de pruebas.
- `tests/migrations_v7.php`: crea una base ficticia nueva por ejecución; instala baseline y fixtures; comprueba repetición, conservación de productos, unicidad de servicio/pedido/cobro, cantidades, rollback, checksum, alteración de esquema e interrupciones.
- [Diseño y procedimiento de migración](V7_MIGRACIONES.md), incluido corte de servicio y limitaciones de recuperación del DDL.

### Evidencia obtenida

MariaDB 10.4.28 se arrancó con `--no-defaults --skip-networking`, datadir y socket exclusivos en `/tmp/tienda-v7-db.K1R6Fu`. No se utilizó el datadir comercial ni se leyeron sus secretos.

| Verificación | Resultado |
|---|---|
| Suite de migración con PHP Homebrew | Superada; base `tienda_v7_test_78e35199ee55` |
| Suite de migración con PHP XAMPP | Superada; base `tienda_v7_test_e2099fccad83` |
| Regresión de configuración aislada | Superada |
| Sintaxis PHP de archivos nuevos | Correcta |
| `git diff --check` | Sin errores |

Las bases de prueba quedan con un paso deliberadamente sin registro al final del caso de interrupción; son evidencia desechable, no un entorno de demostración ni una copia de seguridad. El servidor temporal se apaga al terminar este incremento.

### Estado actualizado y siguiente bloque

La primera migración está diseñada y verificada contra el baseline, superando ese pendiente parcial de F0. Falta inventario del esquema efectivo y acordar la activación de servicios/QR; F0 sigue en curso. F1 dispone de estructuras iniciales, pero ningún requisito de pedidos o cobros se marca completo.

El siguiente bloque es introducir el borrador versionado y la lógica transaccional de V7-01/V7-02, con conexiones independientes, antes de sustituir los controladores y retirar el DDL de los modelos antiguos. Las restricciones probadas no certifican la idempotencia de las API actuales ni corrigen aún los riesgos descritos en la auditoría. No se desplegó ni se modificaron datos comerciales.

## Tercer incremento — SQL entregable y recuperación de F0

El propietario solicita `novedades.sql` y continuar F0 sin depender de aplicar cambios a la base real. Se completa el trabajo independiente en la instancia aislada:

- [`database/sql/novedades.sql`](../database/sql/novedades.sql): cuatro tablas nuevas, equivalentes a la migración 001. Sin `USE`, borrados, datos ficticios ni credenciales; requiere la base V6 existente. Es la estructura inicial de F0, no todas las tablas de las futuras funciones V7.
- [`database/sql/inventario_v7.sql`](../database/sql/inventario_v7.sql): consultas de solo lectura de versión, motores, columnas, índices y claves foráneas. Permite revisar el esquema efectivo antes de decidir la importación.
- Excepciones concretas en `.gitignore` para incluir ambos SQL sin permitir volcados de datos comerciales.
- `tests/sql_v7.php`: comparación de SQL manual y ejecutor PHP, importación repetida, inventario y respaldo/restauración en bases ficticias nuevas.
- Actualizado [V7_MIGRACIONES.md](V7_MIGRACIONES.md) con instrucciones de importación, compatibilidad y separación entre instalación manual y registro del ejecutor.

### Resultados

| Comprobación | Resultado |
|---|---|
| Importación SQL dos veces | Correcta, productos originales conservados |
| SQL manual frente a migración PHP | Definiciones de las cuatro tablas idénticas |
| Inventario de solo lectura | Cinco conjuntos de metadatos obtenidos |
| Respaldo y restauración en base nueva | Nueve tablas; filas, importes y notas conservados |
| Definiciones de las tablas restauradas | Coinciden en la prueba final con PHP XAMPP |
| Regresión de configuración y diff | Correctos |

Prueba Homebrew: `tienda_v7_test_sql_41ba38fc256b_manual` → `tienda_v7_test_sql_41ba38fc256b_restore`. Prueba final XAMPP: `tienda_v7_test_sql_d57f35974933_manual` → `tienda_v7_test_sql_d57f35974933_restore`. Los backups ficticios están en `/tmp/tienda-v7-db.K1R6Fu/`; no son respaldos de la instalación comercial. Se apaga la instancia temporal después del ensayo.

### Situación de F0 tras este incremento

| Condición de F0 | Estado |
|---|---|
| Configuración y base de ensayo aisladas | Verificado |
| Estructura inicial de servicios/pedidos/cobros | Diseñada y probada sobre baseline V6 |
| SQL manual entregable | Creado y probado |
| Inventario del esquema de ensayo | Comprobado; herramienta preparada para esquema efectivo |
| Ensayo local de respaldo/restauración | Superado con datos ficticios |
| Inventario del hosting y esquema real | Pendiente; no se ha accedido a ellos |
| Respaldo/restauración de instalación real y medios | Pendiente; no sustituido por este ensayo |
| Activación temporal de mesa y transición de QR | Decisión de negocio pendiente |

No se necesita importar `novedades.sql` en la base del negocio para reproducir estas pruebas o desarrollar de forma aislada. F0 no se marca completo hasta resolver sus condiciones externas. No se avanza a activar funciones dependientes del esquema real. El ejecutor PHP rechaza deliberadamente tablas importadas manualmente sin registro: antes de usar ambas vías en la misma base hará falta conciliación verificada, no insertar huellas arbitrarias.

## Consolidación SQL — 14 de septiembre de 2026

El propietario identifica `buen_gusto.sql` como referencia aplicada y solicita consolidar los SQL sin modificar PHP. Se revisaron todos los SQL de `database` y la definición PHP de `migrations`.

`novedades.sql` pasa a ser el único archivo de cambios para importar: añade el campo de modelo 3D, crea las tres tablas operativas ausentes del original, completa los campos de pedidos antiguos y añade las cuatro tablas V7. Incluye comprobaciones previas e inventario final. No repite productos ni mesas ni mezcla fixtures. `buen_gusto.sql` y todos los PHP se comprobaron por hash antes/después: intactos en este incremento.

Pruebas con MariaDB aislada y datos ficticios: estructura original con sintaxis decimal corregida solo para el ensayo, estructura con pedidos antiguos creados por la app y baseline V6. Los tres escenarios alcanzan nueve tablas tras dos importaciones, conservando productos, precios, pedidos y estado de mesas. El archivo original contiene `DECIMAL(10.2)` inválido: la definición efectiva del precio sigue pendiente de comprobar en la base real, sin conversiones automáticas.

Se mantienen los tres SQL auxiliares que las pruebas PHP cargan por ruta, para no romperlas ni modificar PHP. Su función queda identificada en [database/LEEME.md](../database/LEEME.md); no son archivos adicionales que el propietario deba importar. No se ejecutó ningún cambio en la base del negocio.
