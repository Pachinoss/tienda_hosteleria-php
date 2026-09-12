# PRD V6 — Estabilización para producción y mejoras funcionales

**Versión:** 6.0  
**Fecha:** 11 de septiembre de 2026  
**Estado:** Ejecución iniciada el 12 de septiembre de 2026 — fase V6-F0 en curso  
**Base revisada:** repositorio local, commit `1d6a67f`, sin cambios previos detectados.

## 1. Objetivo y límites

Corregir los defectos del sistema actual de carta, pedidos por QR y caja, proteger la integridad de pedidos y ventas, y simplificar los elementos que generan errores o mantenimiento innecesario. La revisión inicial entregó únicamente este documento. El 12 de septiembre de 2026 se autorizó iniciar su ejecución; el progreso y las verificaciones se registran en `docs/V6_ESTADO.md`. No se ha autorizado aquí un despliegue automático.

La evidencia procede del código local. No se ha verificado que esta revisión coincida con la versión desplegada, ni se han consultado registros, configuración, tráfico o datos reales del hosting. Una condición defectuosa comprobada en el código no demuestra que ya haya provocado una incidencia en producción. Las pruebas propuestas se ejecutarán con datos ficticios en un entorno aislado.

No se incorporan funciones de negocio inventadas: pagos en línea, cuentas de clientes, reparto, reservas, fidelización, inventario y nuevas integraciones quedan fuera. Las mejoras se limitan a los flujos existentes. Las decisiones que requieren criterio del propietario aparecen como pendientes y no como requisitos ya acordados.

## 2. Referencias funcionales actuales

| Referencia | Flujo existente | Entradas y código principal |
|---|---|---|
| RF-01 | Inicio, información del local y navegación | `index.php?action=inicio`; `views/inicio.php`; `config/settings.php`; layouts |
| RF-02 | Carta, búsqueda, categorías y detalle | `action=listar/ver`; `controllers/productoController.php:30–38`; `views/listar.php`; `views/ver.php` |
| RF-03 | Carrito compartido por mesa y carrito sin mesa | `action=add/quitar/eliminarDeCarrito/vaciarCarrito/obtener_carrito`; `controllers/CarritoController.php:42–243` |
| RF-04 | Confirmación con comentario y opción para llevar | `action=confirmar_pedido`; `controllers/CarritoController.php:246–302`; `models/PedidoModel.php:110–124` |
| RF-05 | Selección de mesa, ticket y ajustes de caja | `action=modo_caja`; `controllers/PosController.php:104–217`; `views/modo_caja.php` |
| RF-06 | Cobrar o liberar sin cobrar | `pos_action=cobrar_mesa/liberar_mesa`; `controllers/PosController.php:121–154` |
| RF-07 | Avisos de nuevos pedidos y comandas | `pos_action=estado_pos/comanda_pdf`; `controllers/PosController.php:52–101,466–495`; `views/public/main.js:890–988` |
| RF-08 | Informe Fin de Día y exportación | `pos_action=fin_de_dia`; `controllers/PosController.php:219–378`; `models/VentasModel.php` |
| RF-09 | Acceso y gestión del catálogo | `index.php:49–85,150–161`; `controllers/productoController.php:41–156` |
| RF-10 | Crear, eliminar e imprimir mesas/QR | `index.php:167–237`; `views/generar_qrs.php` |
| RF-11 | Contacto y páginas informativas | `index.php:248–308`; `views/legal/`; `views/layouts/layout_footer.php` |

Las referencias de líneas corresponden a esta revisión; al implementar, mantener la trazabilidad también por método, pues las líneas cambiarán.

## 3. Clasificación y prioridades

- **C — Comprobado:** la condición está presente en el código o en una comprobación local segura.
- **R — Riesgo derivado:** el código permite el escenario descrito, pero no se ha reproducido con sesiones concurrentes, BD o hosting.
- **M — Mejora propuesta:** mejora de un flujo existente, sin afirmar una incidencia observada.
- **P — Pendiente:** necesita datos o comprobación del entorno real.

**P0:** riesgo de pérdida de pedidos/ventas o acceso indebido; bloquea la siguiente entrega funcional. **P1:** defecto funcional importante. **P2:** calidad, operación o mantenimiento. **P3:** limpieza condicionada a comprobar ausencia de uso. Estas prioridades no prueban una explotación ni requieren interrumpir ahora el servicio.

## 4. Requisitos de seguridad e integridad

### V6-01 — Confirmación indivisible del pedido · P0 · C/R · RF-04

**Evidencia:** `CarritoController.php:277–295` agrega líneas sin comprobar sus retornos y vacía el carrito después; `PedidoModel.php:121–123` transforma errores en `false`. No existe transacción en este flujo.

**Consecuencia:** puede responder éxito y perder el carrito aunque alguna línea no se haya guardado. Dos dispositivos también pueden confirmar el mismo contenido antes del vaciado.

**Requisito:** guardar pedido, consumir exclusivamente el carrito confirmado y actualizar mesa/total en una operación transaccional. Propagar errores de persistencia. Añadir identificación de confirmación y control de concurrencia para que repetir la misma solicitud no duplique líneas. Una adición posterior de otro dispositivo no debe desaparecer con el vaciado.

**Aceptación:** forzar fallo en la segunda línea deja todas las líneas originales en el carrito y ninguna confirmada; repetir la misma confirmación devuelve el mismo resultado sin duplicar; una adición concurrente se conserva o recibe un conflicto explícito, nunca se pierde.

### V6-02 — Cobro indivisible y repetible sin duplicación · P0 · C/R · RF-06, RF-08

**Evidencia:** `PosController.php:136–154` ignora el resultado de `VentasModel::registrar()` y llama a `liberarMesa()`; `VentasModel.php:41–48` devuelve `false` al fallar. Liberar elimina el pedido sin comprobar el resultado (`PosController.php:125–129`).

**Requisito:** registrar todas las ventas y cerrar el pedido en una transacción, con identificador único de cobro. Un fallo conserva el pedido cobrable. Coordinar cobro, confirmación y modificaciones de la misma mesa; una petición debe identificar la mesa y versión del pedido que el operador vio.

**Aceptación:** un fallo intermedio no registra ventas parciales ni libera la mesa; doble clic, reintento de red o dos cajas no generan doble venta; un cobro de una versión desactualizada se rechaza y refresca el ticket. El informe suma exactamente los cobros confirmados.

### V6-03 — Mutaciones con método y protección explícitos · P0 · C/R · RF-03 a RF-06, RF-09, RF-10

**Evidencia:** el router acepta mutaciones por GET (`index.php:81–84,107–115,131–144,167–237`); las operaciones POS y mesas carecen de validación CSRF, a diferencia del login y CRUD. Confirmar acepta parámetros GET además de POST.

**Requisito:** POST para modificaciones; autenticación estricta para administración; CSRF para solicitudes con sesión; comprobar tipos, identificadores, existencia y permisos en servidor. Las lecturas permanecen sin efectos de negocio. Los errores AJAX deben devolver JSON y estado HTTP, sin redirigir a HTML.

**Aceptación:** GET nunca modifica; una petición sin token o sesión válida no escribe; sesión caducada devuelve 401 en API y permite recuperar el acceso desde la interfaz; parámetros de tipo array o IDs inválidos no producen errores internos.

### V6-04 — Acceso administrativo sin credenciales de reserva · P0 · C/R · RF-09

**Evidencia:** `index.php:54–59` usa usuario y contraseña predeterminados si faltan variables; `.env.example` reproduce una contraseña trivial. No hay limitación de intentos en el flujo leído. No se han inspeccionado ni reproducido los secretos activos.

**Requisito:** bloquear login si no existe configuración válida, retirar la contraseña de reserva y documentar configuración segura; almacenar/verificar hash de contraseña; limitar intentos; regenerar sesión siempre tras autenticación correcta. Configurar atributos de cookies explícitos según HTTPS y documentar caducidad absoluta e inactividad.

**Aceptación:** ausencia de configuración nunca habilita acceso; contraseña errónea y usuario inexistente producen respuesta genérica; se comprueba limitación sin bloquear indefinidamente al operador legítimo; salir invalida la sesión.

### V6-05 — Mesa pública y cambio de servicio · P1 · C/R/P · RF-03, RF-04, RF-10

**Evidencia:** `index.php:96–98` asigna libremente `?mesa=N` a la sesión. `mesaIdActual()` devuelve `null` para mesa inexistente y activa el carrito de sesión (`CarritoController.php:60–71,87–101`). Cobrar/liberar no limpia ni invalida el carrito compartido o las sesiones de clientes anteriores.

**Requisito:** validar mesa antes de asociarla, mostrar la mesa activa y definir expiración al terminar el servicio. Resolver explícitamente qué ocurre con borradores al cobrar/liberar. Evaluar identificadores no enumerables o autorización temporal de mesa para reducir pedidos ajenos; un QR estático por sí solo no acredita presencia física.

**Aceptación:** mesa inexistente produce mensaje útil sin cambio silencioso de modalidad; tras cerrar un servicio, el cliente anterior no altera el siguiente; el carrito anterior no reaparece. **Decisión pendiente:** mecanismo de vinculación compatible con los QR impresos y política de borradores, antes de implementar.

### V6-06 — Concurrencia de cantidades y administración de mesas · P1 · C/R · RF-03, RF-05, RF-10

**Evidencia:** `CarritoMesaModel.php:79–118` separa lectura de cantidad e incremento/decremento; el límite 99 no forma parte del UPDATE. `PedidoModel.php:110–120,156–161` combina búsqueda e inserción sin unicidad de línea. `index.php:176–178` usa MAX+1 y `204–227` comprueba estado y borra en pasos separados.

**Requisito:** operaciones atómicas y bloqueos/condiciones adecuados al motor real; mantener cantidades válidas y gestionar colisiones de creación de mesas. Borrar una mesa debe volver a comprobar que no tiene trabajo activo dentro de la operación protegida.

**Aceptación:** dos clientes suman/restan sin perder cambios, superar 99 en carrito ni dejar cantidades negativas; dos altas simultáneas se resuelven sin éxito ficticio; eliminar y confirmar a la vez no deja pedidos huérfanos.

## 5. Requisitos de pedidos y caja

### V6-07 — Conservar cada confirmación y sus instrucciones · P1 · C · RF-04, RF-05, RF-07

**Evidencia:** `PedidoModel.php:112–116,158` fusiona por mesa/producto y solo cambia cantidad, perdiendo comentario, para llevar y origen nuevos. `config/helpers.php:87–103` y `PosController.php:385–411` muestran solo el primer comentario; la comanda además lo recorta.

**Requisito:** identificar cada confirmación y conservar sus líneas/instrucciones. Permitir agregados visuales únicamente si no ocultan diferencias. Ajustar retirada de líneas en caja para identificar la línea concreta, no solo el producto.

**Aceptación:** pedir dos veces el mismo producto con notas distintas conserva ambas notas, origen y modalidad en pantalla y comanda. El texto completo legible se ajusta a varias líneas. **Decisión pendiente:** agrupación visual del ticket; nunca eliminar datos al agrupar.

### V6-08 — Detectar todas las comandas nuevas · P1 · C/R · RF-07

**Evidencia:** `PedidoModel.php:62–79` detecta MAX(id) y devuelve solo la última fila/mesa. Incrementar un producto existente no cambia ID. `main.js:961–975` consume el primer ID positivo como estado inicial y no avisa; dos mesas entre sondeos solo ofrecen la última comanda. El PDF generado contiene el pedido acumulado de la mesa (`PosController.php:73–77`).

**Requisito:** consultar confirmaciones posteriores a un cursor estable y devolver todas; distinguir sincronización inicial de primera llegada; conservar pendientes tras reconexión y separar comanda nueva de reimpresión acumulada.

**Aceptación:** con caja abierta sin pedidos, el primero avisa; dos mesas en el mismo intervalo producen dos avisos; repetir producto avisa; reconectar recupera pendientes sin imprimir de nuevo comandas ya atendidas. La impresión debe indicar solicitud enviada al navegador, sin prometer impresión física confirmada.

### V6-09 — Importes coherentes entre API e interfaz · P1 · C · RF-03 a RF-08

**Evidencia:** `CarritoController.php:192,297` y múltiples respuestas POS usan `number_format($total, 2)`, que devuelve `1,234.56`; `main.js:35,115` usa `Number()` o `parseFloat()`. El primero produce NaN y el segundo interpreta 1 para esa cadena.

**Requisito:** usar importes de API sin separadores de miles, con contrato único; formatear para español solo al mostrar. Definir precisión y redondeo compartidos y mantener totales autorizados por servidor.

**Aceptación:** 0, 0,10, 999,99, 1.000 y 1.234,56 se muestran y suman igual en carrito, ticket, respuesta de cobro e informe; nunca aparece NaN ni una cantidad truncada.

### V6-10 — Identidad y selección de mesa en caja · P1 · C/R · RF-05

**Evidencia:** `views/modo_caja.php:110,183–184` muestra ID en cabecera pero número en tarjeta; `main.js:455,877` repite el ID. La mesa operada reside en una variable de sesión compartida por pestañas (`PosController.php:111,137,159`).

**Requisito:** transportar ID interno y número visible por separado; enviar explícitamente la mesa objetivo de cada operación y verificar versión/estado. Refrescar o limpiar ticket cuando otra caja libere la mesa; el polling actual solo aplica ticket si `mesa_activa` tiene valor (`main.js:982–985`).

**Aceptación:** mesa con ID 12 y número 3 siempre se presenta como Mesa 3; dos pestañas con mesas diferentes actúan sobre la mesa visible en cada una; un cierre externo no deja un ticket cobrable obsoleto.

### V6-11 — Liberar sin cobrar con trazabilidad · P1 · M · RF-06

**Evidencia:** `PosController.php:121–129` borra las líneas; el registro de actividad actual se utiliza en CRUD, no en este flujo.

**Requisito:** mantener confirmación del operador, registrar la anulación y su motivo sin confundirla con una venta. Conservar referencia y contenido suficiente para investigar errores, con política de conservación definida.

**Aceptación:** cancelar el diálogo no cambia nada; liberar genera un registro de anulación y cero ventas; un fallo no deja la mesa libre con un pedido inconsistente. Depende de V6-02 y V6-05.

### V6-12 — Día operativo e informe fiables · P2 · C/P/M · RF-08

**Evidencia:** `VentasModel.php:54–68` combina fecha PHP con TIMESTAMP de BD y filtra mediante DATE; no se ha encontrado configuración explícita de zona horaria en el arranque revisado. `PosController.php:223–250` consulta detalle y total por separado. Fin de Día genera un informe; no hay cierre contable persistente.

**Requisito:** acordar zona horaria y límite de jornada, alinear PHP/BD y producir detalle/total desde una misma lectura coherente. Evaluar filtro por intervalo sobre fecha indexada. Mantener la semántica de informe y aclararla en la interfaz; un cierre irreversible queda fuera salvo decisión expresa.

**Aceptación:** ventas alrededor de medianoche aparecen en la jornada acordada; detalle y total coinciden aun con actividad simultánea; informe largo y caracteres españoles se verifican en PDF y dispositivo de impresión disponible.

## 6. Catálogo, archivos y persistencia

### V6-13 — Recuperar la subida de imágenes · P1 · C · RF-09

**Evidencia:** `productoController.php:52,95` llama a `procesarImagenSubida()`, sin definición en el repositorio. Comprobación PHP aislada tras cargar helpers: `function_exists()` devuelve falso.

**Requisito:** restaurar una única implementación con validación de carga, contenido/tipo, tamaño y dimensiones; conservar el comportamiento prometido por los formularios y mensajes. Fallos deben devolver mensaje recuperable y conservar datos del formulario.

**Aceptación:** crear/editar con JPG, PNG, WEBP y GIF válidos funciona conforme a la política de conversión documentada; archivo inválido o excesivo no escribe un producto incompleto ni provoca error fatal. Comprobar extensiones PHP necesarias en el entorno de pruebas.

### V6-14 — Validar producto y archivos desde servidor · P1 · C/R · RF-02, RF-03, RF-05, RF-09

**Evidencia:** `productoController.php:46–49,89–92` acepta datos sin validación semántica; el modelo escapa HTML al guardar (`producto.php:63–68,85–91`) y las vistas vuelven a escaparlo. Los consumidores ignoran `leerUno() === false`. `views/ver.php:34` inserta el ID en un enlace sin escape ni validación previa.

**Requisito:** validar ID entero positivo, existencia, nombre, longitud, categoría y precio decimal no negativo; definir si se permite precio cero. Guardar texto sin entidades de presentación y escapar en cada salida. Validar rutas/URL de medios; no confiar en campos ocultos. Devolver 404 para producto inexistente y rechazar altas al carrito de productos inexistentes.

**Aceptación:** nombres con `&` y tildes no se degradan tras editar; precio negativo/no numérico y campos mal tipados se rechazan; IDs manipulados no se reflejan como HTML ni crean líneas sin producto. Planificar tratamiento de entidades ya guardadas sin decodificar a ciegas todos los datos.

### V6-15 — Ciclo de vida seguro de medios y 3D · P1/P2 · C/R · RF-02, RF-09

**Evidencia:** editar por POST no carga el producto anterior antes de intentar limpiar archivos (`productoController.php:82–130`); acepta `imagen_actual/modelo_actual`; borrar limpia imagen pero no modelo (`135–148`). `helpers.php:49–68` comprueba extensión/tamaño del modelo, no su estructura. `views/ver.php:15–27` sustituye imagen por visor sin alternativa de error.

**Requisito:** leer rutas anteriores desde BD, limitar borrado a directorios de medios autorizados, guardar cambios antes de eliminar archivos anteriores y limpiar huérfanos propios ante fallo. Validar modelos y establecer soporte concreto para GLTF con recursos asociados; proporcionar imagen alternativa si el visor falla.

**Aceptación:** una edición fallida conserva medios anteriores; reemplazo/borrado limpia solo archivos propios sin referencias compartidas; rutas manipuladas no permiten borrar otros archivos; modelo roto o dispositivo incompatible mantiene un detalle utilizable. Mantener 3D existente; su retirada necesita evidencia de desuso y decisión del propietario.

### V6-16 — Esquema reproducible y migraciones controladas · P1 · C/P · RF-02 a RF-10

**Evidencia:** `buen_gusto.sql:14` declara `DECIMAL(10.2)` y su tabla productos no incluye `modelo_3d`, aunque el modelo lo usa. `migraciones.sql` no añade esa columna. Los constructores de Pedido, CarritoMesa y Ventas ejecutan DDL en solicitudes normales.

**Requisito:** definir esquema completo versionado, corregir declaración decimal e incluir cambios requeridos por código. Migrar fuera de las peticiones; verificar motor transaccional, índices y relaciones de acuerdo con la conservación de ventas. No introducir cascadas que borren históricos al eliminar catálogo/mesas.

**Aceptación:** instalar una BD vacía y actualizar una copia existente produce esquema compatible; migraciones repetidas no duplican datos; las lecturas y escrituras normales no ejecutan CREATE/ALTER/SHOW de migración. Respaldo y restauración comprobados antes de actualizar hosting.

### V6-17 — Fallos de BD y cookies sin estados ficticios · P1 · C/R · RF-01 a RF-11

**Evidencia:** `database.php:31–42` puede devolver null; múltiples modelos convierten fallo en `[]`, 0 o false. `CarritoController.php:51–56` restaura cualquier array JSON de cookie sin validar estructura; `guardarCookie()` usa Secure=false y almacena todos los campos del carrito.

**Requisito:** distinguir vacío real de error, devolver indisponibilidad recuperable y registrar detalle internamente. Validar cookie por estructura, límites e IDs y reconstruir información del catálogo; no tomar precio/nombre del navegador como autoridad. La conexión debe usar charset compatible con los datos, incluyendo caracteres de cuatro bytes si se admiten.

**Aceptación:** caída de BD no se presenta como carrito vacío, cero ventas o cobro correcto; cookie malformada no rompe página; precio de cookie alterado no cambia el precio autorizado; recuperación no pierde borradores válidos.

## 7. Experiencia, operación y simplificación

| ID / prioridad / estado | Evidencia y referencia funcional | Requisito y aceptación |
|---|---|---|
| V6-18 · P1 · C/M | RF-03: sin mesa se permite añadir, pero confirmar exige mesa (`CarritoController.php:250–253`). | Explicar desde el inicio si se trata de consulta/borrador y que pedir requiere QR. Decidir si conservar borrador sin mesa y cómo transferirlo; no habilitar entrega/reparto implícitamente. Prueba: ningún usuario descubre la restricción solo al confirmar. |
| V6-19 · P1 · C/M | RF-03,05,07: múltiples `catch(() => {})` en `main.js:127–154,228–245,977–988`. | Mostrar fallo de conexión y estado de sincronización, permitir reintentar; evitar respuestas atrasadas que sobreescriban datos recientes. Prueba: desconexión, respuesta 500, HTML en vez de JSON y reconexión no simulan éxito ni borran estado. |
| V6-20 · P2 · C/M | RF-01,07: `index.php:92–94` instancia tres controladores siempre; header abre otra BD; `estadoPos():64–78` genera PDF en cada consulta con pedidos. | Cargar dependencias por ruta, compartir conexión por petición, eliminar consultas repetidas y generar PDF solo cuando se necesita. Polling con una solicitud activa, pausa cuando corresponda y recuperación gradual tras fallo. Medir consultas, tamaño de respuesta y latencia antes/después; no afirmar una mejora porcentual sin medir. |
| V6-21 · P2 · C/P | RF-01,08,11: `settings.php:15–16` contiene nombres de plantilla; PDFs usan otro nombre (`PosController.php:265,346,394`). Horarios JSON-LD están duplicados (`layout_header.php:111–114`). | Confirmar datos reales del local y centralizarlos en web, informes y metadatos. Revisar textos informativos frente a cookies/servicios realmente usados, sin inventar identidad ni obligaciones. Prueba: cambiar un dato de configuración lo actualiza en todas sus apariciones previstas. No constituye auditoría jurídica. |
| V6-22 · P2 · C/M | RF-01,02,09: canonical omite ID de producto y robots siempre index/follow (`layout_header.php:48,72`); JSON-LD se construye manualmente. Rutas desconocidas muestran inicio (`index.php:310–311`). | Canonical por producto sin mesa/sesión, metadatos pertinentes, noindex administrativo y 404 real; generar JSON-LD mediante serialización JSON. Prueba: dos productos tienen URL canónica distinta, estructura parseable y página desconocida devuelve 404. |
| V6-23 · P2 · C/P/M | RF-02,05,09: botones de editar/borrar solo con iconos (`listar.php:97–98`), selección de mesa mediante div (`modo_caja.php:183`), truncado con substr (`listar.php:90`). | Etiquetas accesibles, selección con teclado, foco visible y retorno de foco en drawer/modales, anuncios de cantidades/errores, corte multibyte y estado de búsqueda vacía. Revisar contraste y móviles visualmente antes de afirmar incumplimiento. Prueba: flujo completo con teclado y pantallas de 320/375/768 px sin acciones tapadas. |
| V6-24 · P2 · C/M | RF-02: visor 3D cargado en todas las páginas (`layout_header.php:126`) aunque se usa en detalle. | Cargar visor solo si hay modelo y ofrecer alternativa ante fallo. Inventariar dependencias externas y fijar sus versiones; revisar compatibilidad antes de actualizar. Medir peso/solicitudes en inicio y carta. No se afirma vulnerabilidad en una versión sin verificar. |
| V6-25 · P2 · C/R | RF-08,11: Fin de Día devuelve detalles de excepción (`PosController.php:238,254`); soporte solo comprueba HTTP 200 (`index.php:294–302`), sin verificar cuerpo de respuesta. | Mensajes públicos genéricos, correlación en logs sin secretos, comprobación de resultado del proveedor, timeout y control de abuso de soporte. Prueba: un 200 con fallo semántico no muestra mensaje enviado. Verificar contrato vigente del proveedor durante implementación, con servicio simulado en pruebas. |
| V6-26 · P2 · C/P | Operación: `vendor.zip` está versionado en raíz; `.htaccess` bloquea env/log/sql, pero no zip ni Markdown. Los docs contienen referencias de infraestructura. | Publicar solo archivos necesarios, excluir archivos de desarrollo, backups y documentación interna del directorio público, y comprobar reglas efectivas del hosting. No se ha verificado exposición HTTP. Prueba en staging: solo medios previstos son descargables; secretos, backups y documentación interna no lo son. |
| V6-27 · P2 · C/M | Operación: producción limita error_reporting a E_ERROR/E_PARSE (`index.php:31–33`); el cargador de entorno sobrescribe variables (`load_env.php:30–32`); no hay suite de pruebas/manifiesto de ejecución visible en raíz. | Registrar avisos útiles con display_errors desactivado, documentar precedencia de configuración y extensiones/runtime requeridos, y añadir pruebas focalizadas en los fallos de este PRD. Prueba: configuración inválida falla de forma controlada; no se muestran trazas y es posible relacionar una incidencia con su operación. |

## 8. Qué eliminar y qué conservar

Estas retiradas son propuestas futuras, no acciones realizadas durante esta revisión.

| Elemento | Tratamiento | Condición / dependencia |
|---|---|---|
| Credenciales predeterminadas de acceso | Eliminar | V6-04 y configuración alternativa validada |
| Escrituras por GET | Sustituir por POST protegido | V6-03; actualizar también enlaces y JS |
| DDL automático en modelos | Retirar del ciclo HTTP | V6-16; migraciones listas antes |
| PDF regenerado en cada sondeo | Eliminar trabajo redundante | V6-08,20; mantener descarga/reimpresión |
| Restauración ciega y datos autoritativos en cookie | Sustituir | V6-17; resolver borrador sin mesa |
| Errores técnicos entregados al cliente y fallos silenciados | Sustituir por errores visibles y logs internos | V6-19,25,27 |
| Carga global del visor 3D | Retirar de páginas que no lo usan | V6-24; conservar la función de detalle |
| `vendor.zip` en distribución pública | Excluir del despliegue; valorar borrado del repo tras inventario | V6-26; no se ha auditado contenido ni uso operativo |
| Mensaje sobre subir vendor ante fallo de red | Reemplazar por mensaje de conexión útil | `main.js:833`; el informe actual se genera sin librería externa |
| Código repetido de PDF y lógica de sesión/respuesta | Consolidar después de estabilizar comportamiento | `PosController.php:259–331,380–463`; V6-20 |
| PRD anteriores | Conservar como historial y marcar qué se ha superado | No usarlos como prueba de implementación |
| Soporte, calculadora, impresión, QR y 3D | Conservar por defecto | No hay métricas ni decisión que justifiquen eliminar funciones usadas |

No se propone un framework nuevo, una clase base genérica ni un autoloader como fin en sí mismo. La refactorización debe resolver duplicación demostrada y facilitar pruebas de estos flujos.

## 9. Reconciliación con PRD anteriores

PRD_4 y V5 usan fases 13–15 con significados distintos. V6 emplea fases **V6-F0 a V6-F6** para evitar colisiones. Los documentos anteriores son antecedentes; prevalece la evidencia actual.

| Antecedente | Estado en código revisado |
|---|---|
| Regeneración antes de session_start (PRD_4 13.1) | Ya no aparece: sesión en `index.php:46`, regeneración tras login en 59. Queda hacerla independiente del entorno. |
| Contraseña BD como fallback (PRD_4 13.2) | El fallback actual de contraseña BD es vacío. No repetir como hallazgo vigente ni afirmar limpieza del historial. El fallback de contraseña administrativa sigue presente. |
| Fuga del error de confirmar y HTML sin escape (PRD_4 13.4) | Confirmación ahora devuelve mensaje genérico y JS escapa error (`CarritoController.php:298–300`; `main.js:345`). Persisten otras fugas en Fin de Día. |
| Helper de imagen identidad (PRD_4 14.4) | Ahora devuelve `sin_imagen.svg` cuando falta imagen; no eliminarlo como identidad. |
| Ticket y agregado de carrito duplicados (PRD_4 14.5/14.7) | Ya existen `renderTicketHtml()` y `agregadoCarrito()`. Mantenerlos y corregir pérdida de instrucciones, no volver a unificarlos. |
| Reloj inexistente, handler btn-add-cart, qr_src y vaciado redundante | Las búsquedas revisadas no encuentran esos restos en código actual. No trasladarlos como pendientes. |
| Selector final roto | CSS actual apunta a `#btn-ver-pedido-final-btn`; no mantener ese defecto antiguo. |
| Migraciones en modelos y estructura sobrecargada (V5) | Siguen presentes; V6-16/20 los priorizan después de proteger operaciones críticas. |

## 10. Fases de ejecución propuestas

No se fijan fechas ni estimaciones cerradas sin validar hosting, datos y decisiones pendientes. Cada fase termina con evidencia de aceptación; no basta con completar cambios de código.

| Fase | Alcance / requisitos | Dependencia y salida |
|---|---|---|
| **V6-F0 — Base reproducible** | Confirmar revisión desplegada, dominio, runtime, extensiones, motor/esquema, zona horaria; copia anonimizada o datos ficticios; inventario de activos. Preparar V6-16 y plan de restauración. | Entorno aislado funcional, respaldo restaurable y diferencias local/hosting documentadas. No probar escrituras contra producción. |
| **V6-F1 — Integridad y acceso** | V6-01,02,03,04,06,17; esquema mínimo de V6-16. | F0. Cero pérdidas/duplicados en pruebas de fallo y concurrencia; autenticación y CSRF verificados. Bloquea siguiente entrega funcional. |
| **V6-F2 — Servicio de mesa y cocina** | V6-05,07,08,10,11,18. | F1 y decisiones de mesa/borrador. Confirmaciones identificables, notas preservadas, todos los avisos recuperables y cierre de servicio coherente. |
| **V6-F3 — Catálogo e importes** | V6-09,13,14,15. V6-09/13 pueden adelantarse una vez disponible F0. | CRUD con medios y validación probado; importes iguales en todos los flujos; catálogo inexistente o medios rotos tienen respuesta controlada. |
| **V6-F4 — Interfaz e información** | V6-19,21,22,23,24. | Contratos API y comportamientos estabilizados; datos del local confirmados; pruebas móvil/teclado y fallos de red documentadas. |
| **V6-F5 — Operación y mantenimiento** | V6-12,20,25,26,27; retirar DDL restante y duplicaciones de V6-16. | Informes consistentes, paquete público mínimo, logs útiles y medidas comparables de rendimiento sin regresiones. |
| **V6-F6 — Validación y entrega** | Regresión de RF-01 a RF-11, ensayo de migración y reversión, revisión del documento frente a lo implementado. | Todos los P0/P1 resueltos; P2 pendientes identificados con motivo; despliegue supervisado y comprobaciones de solo lectura tras publicación. |

## 11. Casos de aceptación y trazabilidad

| Caso | Escenario mínimo | Requisitos |
|---|---|---|
| QA-01 | Fallo en segunda línea al confirmar; reintento con misma identidad; adición concurrente | 01,06,17 |
| QA-02 | Fallo en segunda venta, doble cobro y confirmación durante cobro | 02,06,11 |
| QA-03 | GET, CSRF ausente, sesión caducada, configuración admin ausente, entrada array | 03,04,14 |
| QA-04 | Mesa inválida, nueva visita tras cobro, dos pestañas con mesas diferentes, ID distinto de número | 05,10,18 |
| QA-05 | Dos pedidos del mismo producto con notas/modalidades distintas y retirada de una línea concreta | 07,15 |
| QA-06 | Primera comanda tras cero pedidos, dos mesas entre sondeos, reconexión y reimpresión | 08,19,20 |
| QA-07 | Totales con céntimos y más de 1.000 en todos los canales | 09,12 |
| QA-08 | Crear/editar/borrar con imagen, modelo, archivo inválido, ruta manipulada y fallo de BD | 13,14,15,17 |
| QA-09 | Instalar desde cero, actualizar copia, repetir migración y restaurar backup | 16,26,27 |
| QA-10 | Red caída, respuesta HTML/500, cookie malformada, recuperación sin perder datos | 17,19,25 |
| QA-11 | Teclado, lector de pantalla disponible, móvil, búsqueda sin resultados, visor fallido | 23,24 |
| QA-12 | Identidad y horarios consistentes; canonical por producto; 404; informe en cambio de día | 12,21,22 |
| QA-13 | Acceso HTTP a artefactos internos en staging; paquete de despliegue y logs sin secretos | 26,27 |

Para QA-01/02/06 usar sesiones y conexiones diferentes, no solo peticiones consecutivas desde una misma sesión PHP. Registrar estado inicial/final de tablas, respuesta y observación de interfaz. No usar cobros reales, impresiones operativas ni mensajes reales de soporte como pruebas.

## 12. Condiciones de despliegue y reversión

1. Registrar commit a desplegar y esquema requerido; comparar con hosting y conservar copia de archivos, BD y medios.
2. Ensayar migraciones sobre copia. Priorizar cambios aditivos compatibles; no eliminar columnas/datos en la misma entrega que introduce su sustitución.
3. Coordinar ventana de actualización para evitar pedidos/cobros durante operaciones de esquema incompatibles. Definir responsable y comprobación de pedidos abiertos.
4. Validar instalación y flujos con datos de prueba antes de producción. Tras publicar, comprobar páginas y salud sin crear operaciones comerciales ficticias.
5. Si falla, restaurar aplicación compatible con el esquema. No restaurar una BD antigua sobre ventas nuevas: preservar y conciliar operaciones posteriores al respaldo antes de cualquier recuperación de datos.
6. Mantener observación de errores de confirmación/cobro, discrepancias de total y comandas pendientes; definir los umbrales operativos tras medir la base real.

## 13. Decisiones pendientes y exclusiones de certeza

- Confirmar URL de producción y versión desplegada. El dominio mencionado en PRD anteriores no se ha asumido como destino vigente.
- Confirmar política de acceso a mesa, expiración y QR existentes; decidir borradores al cobrar/liberar y al entrar sin mesa.
- Confirmar presentación de notas y agrupación, precio cero, cambios de precio entre añadir y confirmar, y política al retirar un producto con pedidos activos.
- Confirmar identidad/horarios/contacto, zona horaria y jornada; no sustituirlos por datos inventados.
- Confirmar impresora/navegador usados, volumen de catálogo y concurrencia; no afirmar impresión garantizada, lentitud medida ni compatibilidad universal.
- Inventariar cookies, servicios externos y activos efectivamente desplegados. Los textos informativos se ajustarán a hechos verificados; no se concluye cumplimiento o incumplimiento legal en esta revisión.

Estas cuestiones no impiden redactar el PRD, pero las decisiones relevantes deben resolverse antes de implementar su fase.

## 14. Verificaciones realizadas durante la elaboración

- Lectura estática de router, configuración no secreta, controladores, modelos, vistas, JavaScript, referencias CSS, SQL y PRD anteriores relevantes.
- `php -l` en los **28 archivos PHP** del repositorio: sin errores de sintaxis. Esto no prueba funcionamiento con BD, librerías o navegador.
- Carga aislada de `config/helpers.php`: `procesarImagenSubida()` no existe.
- Comprobación aislada: `number_format(1234.56, 2)` devuelve `1,234.56`, incompatible con los consumidores numéricos revisados.
- Verificado que `vendor.zip` está versionado y `.env` no aparece en `git ls-files` para las rutas consultadas. No se auditó el historial de secretos.
- No se ejecutó la aplicación contra BD: sus constructores realizan DDL, incluso al entrar en rutas públicas. No se hicieron pruebas visuales ni peticiones al hosting.

**Definición de terminado de este encargo:** PRD V6 creado con evidencia, requisitos, fases, referencias funcionales, pruebas y límites explícitos; aplicación y datos sin cambios.
