# Ejecución PRD V6

Inicio: 12/09/2026. Base: `1d6a67fe49f83b193241989f8a16f77b7c3d3e86`.

## V6-F0 — Base local preparada; validación de hosting pendiente

Trabajo realizado:

- `tests/preflight.php`: inventario CLI de PHP, extensiones, zona horaria y capacidades de imagen. No carga `.env` ni conecta a BD. El mínimo PHP 8.0 refleja sintaxis utilizada, no una certificación de compatibilidad de toda la aplicación.
- `database/sql/schema_v6_baseline.sql`: esquema para una base vacía, con cinco tablas InnoDB/utf8mb4, precio DECIMAL(10,2) y columna modelo_3d. No modifica los SQL históricos ni sustituye una migración de una instalación existente.
- `database/sql/fixtures_v6.sql`: dos productos ficticios y mesas cuyos números difieren del ID; permite probar céntimos, miles e identidad de mesa.
- `tests/baseline_database.php`: instala una base de nombre aleatorio exclusivamente mediante socket temporal explícito, comprueba motor, precisión decimal y rollback. Conserva la base ficticia para pruebas posteriores. No acepta host TCP ni carga credenciales de la aplicación.
- Excepciones concretas en `.gitignore` para versionar los dos SQL sin permitir volcados comerciales.

Resultados comprobados:

| Prueba | Resultado |
|---|---|
| Preflight PHP Homebrew 8.5.7 | Extensiones requeridas presentes; zona UTC; GD con WebP |
| Preflight PHP XAMPP 8.2.4 | Extensiones requeridas presentes; zona Europe/Berlin; GD sin WebP |
| Instalación en MariaDB 10.4.28 aislada | Cinco tablas; todas InnoDB |
| Rollback de actualización de precio | Restaura 0.10 |
| Conservación decimal | 1234.56 exacto |
| Volcado y restauración en otra BD ficticia | Cinco tablas, dos productos, suma 1234.66 |

La instancia temporal se creó con `--no-defaults` y `--skip-networking`, fuera de los datos de XAMPP, y se apagó al finalizar. Los archivos de ensayo quedan en `/tmp/tienda-v6-db.m2p6Z4`; son temporales, no un respaldo de producción.

## Reproducir la base

Desde la raíz del proyecto:

```sh
php tests/preflight.php
/Applications/XAMPP/xamppfiles/bin/php tests/preflight.php
```

Para la comprobación de esquema, inicializar una instancia MariaDB independiente con `mysql_install_db --no-defaults`, un directorio creado con `mktemp -d /tmp/tienda-v6-db.XXXXXX`, su propio datadir y socket `mysql.sock`, y arrancar con `--skip-networking`. Nunca reutilizar el datadir o socket del servicio comercial. Pasar el socket y el usuario local autorizado al script:

```sh
php tests/baseline_database.php /tmp/tienda-v6-db.XXXXXX/mysql.sock usuario_local
```

El script crea un nombre `tienda_v6_test_…` nuevo en cada ejecución. No es una prueba de migración repetida sobre producción. Para ensayo de recuperación, volcar esa base con `mysqldump --no-defaults --socket=… --user=…`, crear otra base ficticia y restaurar allí; comprobar tablas, filas e importes. Apagar exclusivamente la instancia temporal mediante `mysqladmin` con su socket explícito.

## Pendientes antes de cerrar F0

- Confirmar dominio y commit desplegados, PHP/extensiones y motor/esquema efectivos del hosting.
- Obtener y ensayar el procedimiento de respaldo de la instalación real, incluyendo medios; el ensayo actual solo cubre datos ficticios.
- Preparar el arranque HTTP aislado de la aplicación: el cargador actual lee `.env` de raíz y los modelos ejecutan DDL. No apuntar la aplicación de trabajo a la instancia temporal cambiando el `.env` comercial.
- Inventario desplegado y diferencias de esquema para diseñar una migración aditiva, sin asumir que el SQL histórico reproduce producción.

## Siguiente bloque

V6-F1: primero aislamiento de configuración y migración explícita; después transacciones, control de concurrencia e idempotencia de confirmación/cobro, con pruebas de fallos intermedios en conexiones independientes. Los requisitos V6-01 a V6-27 siguen pendientes de implementación funcional; esta entrega prepara y verifica su base local.

No se han cambiado los controladores, vistas, configuración activa ni datos comerciales. No se ha desplegado nada. F0 permanece en curso y las fases F1–F6 no se marcan completadas.


## Rediseño autorizado — 12/09/2026

El usuario priorizó mejorar el diseño de toda la web y su experiencia de uso. Se implementó una capa de identidad compartida en `views/public/design.css`, portada nueva, ajustes de carta, detalle, acceso, CRUD, información legal, QR, carrito y caja. Se conservan las rutas y los datos del negocio configurados; el nombre de plantilla de settings no se ha sustituido por una marca inventada. La fotografía reutiliza el recurso genérico que ya aparecía en inicio y no acredita el aspecto real del local.

Mejoras funcionales incluidas: búsqueda sin distinción de acentos y con recuperación cuando no hay resultados; navegación y controles con etiquetas; selección de mesa con teclado; foco y cierre del carrito, atributo inert cuando está cerrado; importes de API sin separador de miles y formato visual español; número visible de mesa correcto tanto al cargar como al actualizar el ticket. Se limita el visor 3D a la página de detalle. Sin nuevas dependencias ni cambios de esquema.

Verificación: sintaxis de todos los PHP y main.js, diff sin errores de espacios; revisión visual de inicio, carta, acceso, formulario y caja; navegación por las diez vistas complementarias a 375 px, sin errores PHP visibles ni desbordamiento horizontal. Inicio/carta/caja/detalle también comprobados a 320 px y caja a 768 px, además de revisión de escritorio. Búsqueda vacía/restablecer, añadir producto, total de 1.234,56 €, abrir/cerrar carrito y selección de mesa con Enter comprobados en copia aislada con datos ficticios. La mesa ID 12 se presenta como Mesa 3.

Vista previa desechable: `http://127.0.0.1:8766`, copia en `/tmp/tienda-v6-design-preview`, instancia MariaDB temporal sin red. La copia tiene acceso de gestión exclusivo de ensayo mediante router local; ese router y su configuración no forman parte del proyecto ni deben desplegarse. Se mantienen activos para revisar el resultado. No se ha accedido a BD comercial ni desplegado. No se certifican aquí el cobro, las transacciones, impresión física ni la compatibilidad completa del visor 3D; el resto del PRD continúa pendiente.
