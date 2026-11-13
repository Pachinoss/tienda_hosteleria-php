# Ejecución de PRDAdmin

**Inicio:** 11 de noviembre de 2026.

**Referencia:** [PRDAdmin.md](../PRDAdmin.md).

**Estado:** ampliación operativa desarrollada y probada en bases aisladas. La caja conserva su funcionamiento clásico. Instalación/activación del negocio bloqueada por cuentas reales abiertas y reservada al usuario mediante Workbench.

## Inventario inicial

- Existe una caja con mesas, selección de productos, ticket, impresión, cobro y cierre diario.
- La autenticación actual identifica al propietario con una sesión; todavía no hay cuentas individuales ni permisos de camarero/cocina/caja según A-05.
- `pedidos_mesas` agrupa productos y conserva un estado histórico `pendiente`. Este estado no acredita recepción en cocina, preparación ni servicio. La antigüedad de una línea tampoco mide la espera del último añadido a una línea ya agrupada.
- Hay modelos históricos que ejecutan DDL en su constructor. La nueva consulta de servicio no los instancia y no realiza DDL ni escrituras.
- Revisar las dependencias pendientes de [V7](V7_ESTADO.md) antes de ampliar confirmación, cobros, disponibilidad o autorización de mesas. No se ha inventariado ni modificado la base real.

## Primer incremento de A-04

Se incorpora a la caja un resumen de mesas ocupadas, cuentas con líneas pendientes y unidades pendientes de cierre, con detalle desplegable ordenado por incoherencias y antigüedad.

- La mesa libre con líneas pendientes se señala para revisión, sin corregirla automáticamente.
- La antigüedad se calcula desde el registro pendiente más antiguo usando el reloj de BD; una cuenta sin líneas no recibe una antigüedad inventada.
- No se muestran tiempos de cocina ni estados de preparación ficticios. La explicación aparece junto al detalle.
- Umbral de resaltado de 15, 30 o 60 minutos, guardado como preferencia de ese navegador; no es una alerta compartida ni modifica estados.
- Endpoint GET `index.php?action=modo_caja&pos_action=panel_servicio`, con comprobación de sesión antes de conectar, respuesta JSON y caché desactivada. Solicitud sin sesión: 401. Método distinto de GET con sesión: 405. Fallo de consulta: 503, sin detalles internos en respuesta.
- Actualización cada 10 segundos mientras la página está visible, botón manual y recuperación al volver a la pestaña o recuperar conexión. Evita peticiones simultáneas y cancela tras 8 segundos.
- Un fallo conserva la última captura y la identifica como desactualizada; no la sustituye por ceros. Un servicio vacío confirmado sí muestra sus ceros y mensaje de vacío.
- Tabla con desplazamiento horizontal propio en móvil y etiquetas textuales para las incidencias.

## Archivos principales

- [Modelo de lectura](../models/ServicioPanelModel.php), [controlador](../controllers/ServicioController.php) y ruta en [index.php](../index.php).
- [Componente del panel](../views/partials/panel_servicio.php), integrado en [modo_caja.php](../views/modo_caja.php).
- [Actualización del panel](../views/public/servicio.js) y estilos en [caja.css](../views/public/caja.css).

## Verificación del incremento

- `php tests/panel_servicio.php`: SQLite en memoria, sin `.env`. Comprueba vacío, ocupación, unidades frente a líneas, registros cerrados excluidos, antigüedad, incoherencias, ausencia de escrituras y propagación de errores SQL.
- `php tests/startup.php`: superada, incluida la nueva ruta sin sesión: 401 antes de conexión. Usa un puerto cerrado y configuración ficticia.
- Comprobación directa con sesión ficticia y método POST: 405 antes de conectar, con lectura de `.env` desactivada.
- `php tests/producto_sin_3d.php`: regresión de catálogo superada en memoria.
- Sintaxis PHP de los archivos incorporados/modificados y JavaScript del panel comprobada.
- Vista previa aislada de componentes con modelo real sobre SQLite efímero: dos mesas ocupadas, tres cuentas y seis unidades. Revisión del detalle y de un fallo 503: se conservan tres filas y seis unidades con aviso de datos desactualizados.
- A 375 px no hay desbordamiento de página; la tabla dispone de su propio desplazamiento horizontal.
- Recuperación tras fallo y servicio vacío confirmados en navegador: el aviso desaparece y el panel muestra ceros únicamente tras recibir una respuesta válida de servicio vacío.

Limitaciones: SQLite verifica lógica y consulta mediante una función compatible de fechas; no sustituye la prueba en MySQL/MariaDB del hosting ni el ensayo de carga con volumen real. La vista previa no carga la caja completa ni prueba impresoras, cobros o roles individuales. No se ha modificado ninguna base del negocio.

## Pendientes

1. Verificar integración con esquema real en una copia aislada y probar el panel con volumen representativo y caja completa.
2. Resolver cuentas individuales y permisos A-05 e integridad V7 antes de añadir mutaciones de cocina, catálogo y cobros.
3. Introducir pedidos/rondas y estados por línea con historial para A-01; no reutilizar la edad de cuenta como tiempo de preparación.
4. Añadir avisos de atención/cuenta con acuse y resolución para completar A-04 junto a U-11.
5. Diseñar disponibilidad y catálogo A-02/A-09 con migraciones y mantenimiento verificables.

A-04 no está completo. A-F1 a A-F4 no se dan por finalizados. Se conservan los cambios previos de PRDUser y no se realiza despliegue.

## Ampliación posterior — 11 de noviembre de 2026

Este apartado actualiza el inventario y los pendientes del primer incremento; conserva el historial de lo que se verificó entonces.

Se incorpora un módulo separado en `modules/operaciones/`, con interfaz en `index.php?action=operaciones&view=admin`. Su activación exige `OPERACIONES_ENABLED=1`; no se ha escrito ese valor en el `.env` real.

| Bloque | Implementación añadida |
|---|---|
| A-01 | Rondas y líneas independientes, estaciones cocina/barra, recibido/preparando/listo/servido e historial con operador/fecha. |
| A-02 | Disponibilidad manual, revalidación al enviar, pausa, horarios por día y cierres excepcionales con zona Madrid. |
| A-03 | Cobros registrados por importe, productos o reparto del saldo entre personas; céntimos exactos, pagos parciales y devoluciones compensatorias. |
| A-04 | Solicitudes de atención/cuenta, acuse, resolución y rechazo con motivo; incidencias de valoraciones. |
| A-05 | Usuarios con contraseñas hash, perfiles operativos y roles nombrados creados por el administrador; cambios de credenciales/roles invalidan sesiones; datos financieros excluidos de cocina/barra. |
| A-06 | Recetas y coste por envase/unidad base; coste de ingredientes capturado al aceptar; margen orientativo marcado incompleto cuando faltan recetas o costes de extras. |
| A-07 | Contadores por producto y fecha Madrid: consultas, añadidos, unidades enviadas y liquidadas; no se presentan como visitantes únicos. |
| A-08 | Alta voluntaria, tarjeta opaca, puntos al liquidar, canje una vez y compensación de puntos al devolver. |
| A-09 | Editor de ingredientes, alérgenos, ración, estación, etiquetas, grupos/extras, explicaciones, inglés y revisión editorial. Nombre, imagen y precio base conservan su gestión original. |
| A-10 | Informe de los movimientos de la ampliación, efectivo/tarjeta netos, devoluciones, CSV y ticket reimprimible sin repetir cobro. El cierre clásico sigue siendo independiente. |
| A-11 | Existencias por unidad base, entradas/ajustes/mermas, reserva atómica al aceptar y reposición según elaboración/cancelación. |

### Control de cambios y límites

- Se añaden únicamente cuatro tablas `qr_*`; los agregados versionados guardan servicios, líneas, usuarios, roles, catálogo enriquecido, inventario y demás datos. No se mezclan ni reconstruyen pedidos históricos.
- Un bloqueo transaccional serializa escrituras; las versiones detectan conflictos. Los intentos de pedido/cobro se recuperan sin repetir operaciones; claves con otros datos se rechazan.
- El QR de servicio es temporal y su invitación se puede rotar. Cerrar la mesa impide nuevos pedidos y no da acceso al siguiente servicio. Los secretos no se conservan en la caché de reintentos.
- La API usa POST y CSRF para mutaciones, autorización en servidor y códigos HTTP. Los usuarios del personal acceden por el formulario existente; el propietario mantiene sus credenciales configuradas y no se crean cuentas de ejemplo.
- Al activar la ampliación se retiran las mutaciones del carrito público clásico. Una mesa abierta en Operaciones no puede cobrarse ni modificarse desde la caja clásica. No se unifican informes de ambos sistemas ni se supone que los históricos tienen un método de pago que nunca registraron.
- El pago bancario sigue fuera del alcance: se registran pagos ya comprobados por el personal. La mesa se liquida después de marcar sus platos servidos. Los movimientos son auditables.
- No se ha realizado piloto comercial, impresión física ni despliegue. Los resultados de negocio no se dan por demostrados por estas pruebas.

### Corrección solicitada de modo caja

- Vista fija de alto `100dvh`, sin desplazamiento del documento; productos, ticket y mesas conservan desplazamiento interno.
- El resumen del servicio pasa a una ventana modal para no consumir altura de la caja.
- Se retiran flechas y selectores de ancho/alto. Edición libre con arrastre de cabecera, cuatro bordes y cuatro esquinas, dentro del escritorio.
- Guardar, cancelar y restaurar; adaptación a dimensiones de pantalla y migración de preferencias antiguas, conservando tema y botones habilitados.
- Teclado: flechas para mover; Mayúsculas+flechas para tamaño; Alt para precisión; Escape cancela el arrastre actual.
- Ensayo con 80 productos, 30 líneas y 20 mesas: documento sin desplazamiento a 1280×720 y 375×844; prueba de esquina, movimiento, cancelación y persistencia tras recarga. Solo datos ficticios.

### Evidencia adicional

- `node tests/caja_layout.cjs`: límites del escritorio, ocho bordes/esquinas, mínimos, migración y serialización.
- `php tests/operaciones.php`: suite en SQLite efímero, permisos y revocación de roles personalizados, opciones/suplementos, versiones, idempotencia, reservas y rollback, pagos parciales, puntos, devoluciones, avisos, valoración, recogida y horarios nocturnos/cierres.
- `php tests/operaciones_mysql.php`: misma suite en una base MySQL/MariaDB nueva, borrada al acabar; dos procesos/conexiones compiten por confirmar el mismo borrador: una confirmación y un 409, sin doble consumo.
- Los bloques de instalación/verificación de `operaciones_workbench.sql` se ejecutan dos veces en esa base de ensayo antes de la suite.
- Navegador sobre SQLite aislado: acuse de aviso, recibido→preparando→listo→servido, formulario de catálogo, QR temporal y cobro parcial ficticio de 4 € sobre 8 € con saldo correcto.
- La conexión real solo se ha utilizado para inventario, preflight y lecturas de catálogo; las pruebas de escritura MySQL utilizaron bases nuevas con nombre aleatorio. No se han modificado las cinco tablas del negocio.

### Paso del usuario — Workbench

El usuario confirma que las cuentas abiertas son reales y las cerrará en caja. También solicita ejecutar personalmente los cambios de BD en Workbench.

1. Cerrar/conciliar las cuentas reales desde la caja existente; no eliminarlas como si fueran fixtures.
2. En Workbench seleccionar la base correcta y exportar un respaldo privado.
3. Abrir [operaciones_workbench.sql](../database/sql/operaciones_workbench.sql), ejecutar el bloque 1 y revisar sus resultados; después ejecutar los bloques 2–4. Detenerse ante cualquier error.
4. Comunicar el resultado. Solo entonces activar la configuración de la ampliación, crear usuarios/roles desde administración y revisar horarios, catálogo y cupos.

El diagnóstico `php database/comprobar_operaciones.php` es de solo lectura. No hay un instalador web ni un comando CLI que cambie la base real.

### Instrucciones posteriores del propietario

- El administrador crea los usuarios y también los roles. Se añade un editor de roles nombrados con perfiles heredados (administración, sala, cocina, barra y caja); ningún perfil no administrativo puede crear usuarios o roles. Los cambios revocan las sesiones del rol afectado.
- El usuario confirma que utiliza MySQL Workbench y ejecutará personalmente el SQL. No se instala automáticamente la ampliación ni se modifica el `.env` real.
- Se confirma que las cuentas abiertas son servicios reales: quedan intactas para que el usuario las cierre/concilié desde la caja.
- La búsqueda web se entrega como 66 borradores editoriales con referencias, solo en el editor administrativo y sin aprobación automática. El nombre del producto debe coincidir antes de ofrecer un borrador; los datos dietéticos no revisados no se publican en la API de clientes.

### Cierre de caja y mapa de mesas — 12/11/2026

- Fin de día entrega exclusivamente PDF. Se elimina la descarga adicional `.bin`.
- El cierre toma las ventas del día en Europe/Madrid, genera y archiva el PDF con su detalle y retira únicamente las filas incluidas, en una transacción. No altera pedidos abiertos, carrito ni ocupación de mesas. Un fallo al generar, archivar o borrar revierte la operación; motores sin transacciones bloquean el cierre.
- Cada intento tiene una clave para que un reintento no duplique el cierre ni retire ventas posteriores. «Último cierre · PDF» recupera el informe sin realizar otro cierre. La impresión física depende del navegador/impresora; si falla, el informe permanece archivado.
- La cabecera incorpora «Mapa de mesas», con las mesas reales y sus estados. Administración puede arrastrar, mover con flechas, girar y elegir 2, 4 o 6 sillas por mesa. Guardar comparte el plano entre equipos; cancelar descarta cambios. Las versiones evitan sobrescribir cambios de otro equipo sin aviso.
- Instalación manual: abrir [cierre_y_mapa_workbench.sql](../database/sql/cierre_y_mapa_workbench.sql) en Workbench, seleccionar la base correcta y ejecutar tras exportar un respaldo. Añade `cierres_caja` y `mapa_mesas`; no elimina ventas al importar. El resultado de motores debe mostrar InnoDB, incluida `ventas`. No se ha ejecutado este SQL sobre la base del negocio.
- Verificación: sintaxis PHP/JavaScript, arranque sin BD y acceso privado, suite SQLite y suite MySQL/MariaDB en base efímera. Se comprueban límites Madrid/UTC, reintentos, ventas posteriores, rollback por fallos de PDF/archivo/borrado, rechazo de MyISAM, doble importación del SQL y cierre simultáneo en dos procesos con un solo archivo.
- Navegador con datos ficticios aislados: arrastrar, guardar y recargar conserva posiciones y sillas; flechas desplazan y cancelar restaura. Sin scroll exterior a 1280×720 y 375×844. No se han cerrado ni borrado ventas reales.
