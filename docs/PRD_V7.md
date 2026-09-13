# PRD V7 — Pedidos fiables y mejora de la carta digital

**Versión:** 7.0  
**Fecha:** 13 de septiembre de 2026  
**Estado:** Ejecución iniciada el 13 de septiembre de 2026; F0 en curso. Véase [V7_ESTADO.md](V7_ESTADO.md).  
**Origen:** auditoría comparativa solicitada por el propietario.

## 1. Objetivo

Conservar la identidad visual actual y mejorar la seguridad, la fiabilidad y la facilidad de pedido. El cliente debe encontrar un plato rápidamente, conocer sus alérgenos y disponibilidad, personalizarlo y recibir una confirmación inequívoca. El personal debe recibir exactamente lo solicitado y registrar cada cobro una sola vez.

Este documento recoge los bloques seleccionados de la auditoría: problemas técnicos, mejoras prioritarias, comunicación de disponibilidad de pedidos y ventajas funcionales de la referencia. Crear el PRD no implica implementar ni desplegar sus requisitos.

## 2. Evidencia y relación con V6

Se revisaron el código local, las vistas actuales renderizadas con productos ficticios y la [carta pública de Sobre El Cielo](https://sobreelcielo.last.shop/qr/t/Mesa%202/l/sobre-el-cielo-madrid). En la referencia se observaron alérgenos, opciones obligatorias y suplementos por plato, detalle sobre la carta y aviso de cierre con bloqueo de añadir. No se realizaron pedidos ni se inspeccionó su administración.

La aplicación local no estaba arrancada. La revisión visual aislada no valida el catálogo real, el hosting, los pagos, la impresión ni el rendimiento de producción. Los riesgos identificados en código no demuestran incidentes ya ocurridos.

[PRD V6](PRD_V6.md) y [su estado de ejecución](V6_ESTADO.md) siguen siendo referencias de la base técnica. V7 consolida los requisitos coincidentes y amplía el alcance con horarios operativos, disponibilidad, alérgenos, personalización y seguimiento. No da por finalizados los trabajos de V6 ni sustituye sus pendientes ajenos a este alcance. Antes de desarrollar, verificar qué requisitos están ya resueltos en la rama efectiva para evitar duplicaciones.

## 3. Alcance y prioridades

- **P0 — Antes de producción:** integridad de pedidos/cobros y protección de operaciones y sesiones de mesa.
- **P1 — Núcleo funcional:** marca, carta móvil, disponibilidad, alérgenos y personalización.
- **P2 — Continuidad de experiencia:** navegación de detalle, fotografías y seguimiento.

Se preservan búsqueda, categorías, carrito compartido por mesa, caja, QR y opción para llevar. Esta última no se convierte en un servicio de reparto ni en un checkout independiente sin mesa.

Quedan fuera pagos en línea, reservas, fidelización, cuentas de clientes, inventario de ingredientes, nuevas integraciones y ampliación del visor 3D. El registro de cobro descrito aquí es el de caja existente; no ejecuta un pago bancario.

## 4. Seguridad e integridad

### V7-01 — Confirmación indivisible y sin duplicados · P0

**Problema:** el flujo actual guarda líneas y vacía el carrito sin una transacción global visible ni protección suficiente frente a confirmaciones concurrentes.

**Requisitos:**

- Guardar cabecera, líneas e instrucciones, consumir el borrador confirmado y actualizar la mesa dentro de una transacción.
- Identificar cada intento lógico con una clave de idempotencia. Reintentar el mismo intento devuelve el pedido original; reutilizar la clave con otro contenido se rechaza.
- Coordinar dos dispositivos de la misma mesa mediante versión del carrito y bloqueo o mecanismo equivalente. Dos claves distintas tampoco pueden confirmar dos veces la misma versión.
- Conservar cambios posteriores al borrador confirmado o rechazar el conflicto para revisión; nunca eliminarlos silenciosamente.
- Propagar errores de persistencia y recalcular precios, opciones y cantidades en servidor.

**Aceptación:** un fallo tras guardar una línea revierte toda la operación y conserva el carrito; un reintento tras perder la respuesta devuelve el mismo número de pedido; dos clientes confirmando simultáneamente no duplican líneas; un precio manipulado por el navegador no altera el importe autorizado.

### V7-02 — Cobro consistente y coordinado con el pedido · P0

**Requisitos:** registrar ventas, cerrar el servicio e invalidar sus permisos en una operación transaccional. El cobro identifica servicio, versión e intento lógico; no depende únicamente de la mesa seleccionada en la sesión del operador. Confirmación, edición y cobro deben coordinarse.

**Aceptación:** un fallo no deja ventas parciales ni libera la mesa; doble clic, dos cajas o reintento no duplican ventas; un ticket modificado desde que se abrió exige actualizarlo antes de cobrar; el informe diario suma únicamente cobros confirmados. Un fallo de impresión permite reimprimir sin repetir el cobro.

### V7-03 — Operaciones protegidas · P0

**Requisitos:** todas las modificaciones, incluido logout, usan POST y validación CSRF cuando se autentican por sesión. Verificar autorización, tipos, rangos, existencia y pertenencia al servicio en servidor. Las lecturas no alteran datos de negocio. Los endpoints AJAX devuelven JSON y estados HTTP coherentes.

**Aceptación:** GET no añade, elimina, confirma ni cobra; token ausente o inválido no escribe; una sesión administrativa caducada produce 401 en API; acceder a una mesa o recurso no autorizado se rechaza sin divulgar su contenido; datos inválidos no generan errores internos visibles.

### V7-04 — Acceso administrativo sin contraseña de reserva · P0

**Requisitos:** eliminar el fallback de contraseña `1234`; deshabilitar el acceso cuando la configuración sea incompleta; almacenar y verificar hashes; limitar intentos; regenerar la sesión tras login; configurar cookies y expiración adecuadamente. Migrar la configuración sin escribir secretos en código, documentos ni registros.

**Aceptación:** configuración ausente no habilita un acceso alternativo; respuestas de fallo son genéricas; la limitación se comprueba sin bloqueo indefinido del operador legítimo; logout invalida la sesión. No se presupone que la contraseña de reserva sea la activa en producción.

### V7-05 — Autorización y ciclo de vida de mesa · P0

**Problema:** el número de mesa modificable en una URL no debe bastar para autorizar cambios en su carrito.

**Requisitos:** separar número visible, identificador interno y autorización del servicio. Utilizar identificadores no enumerables y permisos temporales vinculados al servicio; invalidarlos al cerrarlo. Un QR estático puede identificar la mesa, pero no acredita presencia física ni debe conceder acceso perpetuo a servicios futuros. Definir el mecanismo de activación antes de implementar: validación del personal o código temporal del servicio, conservando una entrada sencilla desde el QR.

**Aceptación:** modificar el número de mesa no concede permisos sobre otra; la sesión de un servicio cerrado no puede leer ni modificar el siguiente; mesa inexistente o servicio vencido muestra una recuperación clara; los borradores pendientes se resuelven explícitamente al cerrar, sin reaparecer para los siguientes clientes.

**Dependencia:** acordar activación y transición de QR impresos. No mantener indefinidamente una vía antigua que permita escribir solo con `mesa=N`.

## 5. Carta y presentación

### V7-06 — Marca real y consistente · P1

**Requisitos:** sustituir «nombre de tu local» por la marca confirmada y centralizar nombre, contacto, dirección y horarios. Aplicar la misma identidad a portada, carta, títulos, metadatos, pie, QR y tickets. Conservar la paleta y tipografía actuales salvo ajustes de legibilidad.

**Aceptación:** no quedan textos de plantilla visibles en las rutas publicadas; tickets y web identifican el mismo negocio; datos pendientes no se rellenan con información inventada.

### V7-07 — Carta móvil centrada en los productos · P1

**Problema observado:** a 390 × 844, la cabecera de la vista pública sin mesa desplaza la primera tarjeta aproximadamente hasta los 670 px; su nombre y precio quedan fuera de la pantalla inicial.

**Requisitos:** compactar título y texto introductorio de la carta; mantener identidad y contexto de mesa; preservar buscador y categorías accesibles. Los QR actuales ya enlazan a la carta: conservar ese acceso directo. Reservar la presentación extensa para la portada.

**Aceptación:** a 390 × 844, con la carta cargada y sin diálogos, se ven nombre, precio y acción del primer producto sin desplazamiento; comprobar vistas con y sin mesa. A 320, 375 y 390 px no hay desbordamiento horizontal ni controles tapados. Botones táctiles de al menos 44 × 44 px y navegación por teclado operable.

### V7-08 — Carrito persistente y comprensible · P1

**Requisitos:** mostrar la barra fija cuando haya productos, con cantidad e importe; ocultarla cuando el carrito esté vacío. Reservar espacio inferior para no tapar contenido. Distinguir borrador compartido, pedido enviado y cuenta acumulada. El cliente sin mesa puede explorar/preparar su selección, pero debe conocer que necesita vincularse para enviarla.

**Aceptación:** carrito vacío sin barra innecesaria; cantidades y total coinciden con el servidor; cerrar el panel devuelve el foco al disparador; sin autorización de mesa no se envía un pedido. La confirmación muestra el importe de ese pedido, etiquetando por separado el acumulado si se presenta.

### V7-09 — Detalle sin perder el contexto · P2

**Requisitos:** abrir el detalle en un panel o diálogo accesible sobre la carta, con URL enlazable y alternativa de página completa. Conservar búsqueda, categoría y posición al cerrar o volver. El botón Atrás debe cerrar el detalle antes de abandonar la carta cuando se abrió desde ella.

**Aceptación:** abrir el tercer resultado de una búsqueda y cerrarlo vuelve al mismo contexto; enlace directo carga el producto; Escape, cierre visible, foco inicial y retorno de foco funcionan; el contenido de fondo no recibe foco mientras el diálogo está abierto.

### V7-10 — Fotografía auténtica · P2

**Requisitos:** sustituir la imagen genérica de portada por una fotografía autorizada del local e incorporar fotografías propias representativas de los platos. Definir proporciones consistentes, tamaños adaptados, carga diferida fuera del primer bloque y textos alternativos útiles. No atribuir al restaurante imágenes que no lo representan.

**Aceptación:** medios aprobados por el propietario; sin deformaciones ni saltos de disposición apreciables; un producto sin foto tiene una alternativa compacta. La auditoría no presupone que el catálogo real carezca de imágenes.

## 6. Comunicar si se puede pedir

### V7-11 — Horarios operativos y pausa de pedidos · P1

**Requisitos:**

- Separar horario informativo del local y horario de aceptación de pedidos; configurar ambos desde una fuente consistente.
- Admitir franjas por día, turnos partidos, intervalos que cruzan medianoche, excepciones por fecha y pausa manual con prioridad sobre la apertura ordinaria.
- Calcular disponibilidad con hora del servidor y zona `Europe/Madrid`, incluidos cambios de hora.
- Mostrar «Abierto para pedidos», «Cerrado — próxima apertura…» o «Pedidos pausados». No inventar una próxima apertura cuando no esté definida.
- Permitir consultar la carta al cerrar; bloquear añadir nuevas unidades y confirmar. Permitir revisar o quitar del borrador existente.
- Revalidar estado al confirmar y conservar el borrador si el servicio acaba de cerrar. La caja puede completar servicios ya aceptados; esto no reabre pedidos públicos.

**Aceptación:** acceso directo al endpoint fuera de horario también se rechaza; cierre mientras se prepara un pedido conserva la selección y explica el motivo; excepciones y pausa prevalecen correctamente; casos de medianoche y cambio horario tienen pruebas. No se aceptan pedidos programados para otra hora en esta versión.

### V7-12 — Disponibilidad por producto y opción · P1

**Requisitos:** el personal puede marcar productos y opciones como disponibles o agotados, independientemente de que el local esté abierto. Mantener visibles los agotados con etiqueta y acción deshabilitada. Revalidar al añadir y al confirmar; no retirar ni sustituir selecciones silenciosamente.

**Aceptación:** un agotado no puede pedirse manipulando la petición; si se agota una opción del carrito, se identifica la línea y se solicita corregirla; restaurar disponibilidad vuelve a habilitar el producto. Se trata de disponibilidad manual, no de inventario automático.

## 7. Información alimentaria y personalización

### V7-13 — Alérgenos por producto y opción · P1

**Requisitos:** modelar un catálogo estructurado de alérgenos y relaciones con productos/opciones. Mostrar nombres legibles junto a iconos en carta y detalle, y la información correspondiente a la selección configurada. Distinguir «información pendiente» de ausencia confirmada de un alérgeno. Las trazas se registran separadamente cuando el restaurante las declare.

**Aceptación:** cada producto publicado tiene información revisada o un estado pendiente explícito; los iconos tienen nombre accesible y no dependen solo del color; los extras actualizan la información aplicable; un campo vacío no se presenta como «sin alérgenos». El personal valida los datos alimentarios antes de publicarlos.

### V7-14 — Opciones y suplementos por plato · P1

**Referencia funcional:** la bandeja permite elegir base, principio, proteína y acompañantes, con suplementos de precio visibles.

**Requisitos:** configurar grupos de opciones con mínimo, máximo, obligatoriedad, orden y suplemento. Mostrar precio base y total de la selección, incluyendo el efecto de la cantidad. Validar reglas y precios en servidor. Un producto con elecciones obligatorias abre su configuración al pulsar Añadir; uno simple conserva el añadido rápido.

**Aceptación:** no se puede añadir sin completar las elecciones obligatorias ni superar máximos; un suplemento se multiplica correctamente por unidades; opciones ajenas al producto se rechazan; un cambio de precio antes de confirmar exige revisar el nuevo total; carrito, comanda y ticket muestran la configuración y el mismo importe.

### V7-15 — Notas y variantes conservadas por línea · P1

**Requisitos:** permitir notas por línea además del comentario general. Distinguir líneas por producto, opciones y nota; nunca fusionar preparaciones distintas. Conservar cada confirmación como pedido independiente y guardar una instantánea del nombre, precio, opciones e instrucciones aceptados.

**Aceptación:** dos unidades «sin cebolla» y una normal llegan diferenciadas a cocina; editar una configuración no modifica la otra; enviar otra ronda no sobrescribe notas previas; cambios futuros del catálogo no alteran pedidos históricos. Las notas no permiten omitir opciones obligatorias ni cambian automáticamente la información de alérgenos.

## 8. Confirmación y seguimiento

### V7-16 — Número de pedido y estados reales · P2

**Requisitos:** después de persistir el pedido mostrar número, mesa, líneas, importe y hora. Incorporar estados mínimos «Recibido», «En preparación» y «Servido», con actualización explícita por personal autorizado desde caja. «Recibido» significa guardado por el sistema, no aceptación humana. Separar estado de preparación y estado de cobro.

**Aceptación:** recargar mantiene el pedido; otro dispositivo autorizado del mismo servicio ve su estado; no se simula progreso por temporizador; una desconexión indica que el estado no está actualizado; cerrar el servicio impide a sus antiguos clientes acceder a datos del siguiente. Los fallos de confirmación conservan la selección y permiten reintentar sin duplicar.

## 9. Datos y arquitectura necesarios

El diseño definitivo debe ajustarse al esquema instalado, sin asumir que los SQL históricos lo reproducen. Entidades mínimas previstas:

| Entidad | Responsabilidad |
|---|---|
| Servicio de mesa y autorización temporal | Vinculación, vigencia y cierre independiente del número de mesa |
| Carrito versionado y líneas configuradas | Borrador compartido y control de conflictos |
| Pedido y líneas inmutables de venta | Confirmación, instantáneas e instrucciones por ronda |
| Intento idempotente y cobro | Evitar duplicados y conservar resultados recuperables |
| Grupos de opciones y opciones | Reglas de selección, suplementos y disponibilidad |
| Alérgenos y relaciones | Información estructurada de productos y opciones |
| Horarios, excepciones y pausa | Decisión operativa calculada por servidor |
| Historial de estados | Transiciones, operador y fecha para seguimiento |

Usar importes decimales exactos o céntimos enteros para cálculos monetarios. Aplicar restricciones e índices que respalden las invariantes de unicidad y pertenencia. Las migraciones serán explícitas y versionadas; no ejecutar cambios de esquema durante peticiones de clientes. Los cambios de estructura deben preservar pedidos, ventas y QR existentes mediante una transición definida.

## 10. Plan de entrega

| Fase | Alcance | Condición de salida |
|---|---|---|
| V7-F0 — Base y decisiones | Revisar estado V6, esquema efectivo, entorno aislado y decisiones de negocio | Datos ficticios, migración diseñada y decisiones bloqueantes resueltas |
| V7-F1 — Seguridad y fiabilidad | V7-01 a V7-05 | Pruebas de concurrencia, fallos y permisos superadas |
| V7-F2 — Carta y disponibilidad | V7-06 a V7-08, V7-11 y V7-12 | Carta móvil verificable y servidor rechaza pedidos no disponibles |
| V7-F3 — Información y configuración | V7-13 a V7-15 | Opciones, importes, alérgenos y notas consistentes hasta caja |
| V7-F4 — Continuidad | V7-09, V7-10 y V7-16 | Navegación accesible, medios aprobados y estados operables |
| V7-F5 — Preparación de publicación | Migración, respaldo/restauración, regresión y revisión del propietario | Evidencia registrada y entrega lista para despliegue autorizado |

No asignar fechas cerradas sin conocer volumen de catálogo, mecanismo de acceso a mesas y estado efectivo de V6. La maquetación puede avanzar con muestras; publicar información del negocio requiere datos confirmados.

## 11. Verificación y métricas de aceptación

- **Integridad:** cero pedidos/ventas duplicados en pruebas repetidas y concurrentes; rollback completo ante fallos intermedios. Probar con conexiones y sesiones independientes, no solo doble clic en una pestaña.
- **Autorización:** ninguna escritura mediante GET, sesión vencida, token inválido o permiso de otro servicio. Confirmar que lecturas tampoco divulgan pedidos de otro servicio.
- **Importes:** igualdad exacta entre selección, carrito, pedido, caja y venta en casos de suplementos, cantidades y cambios de precio.
- **Disponibilidad:** matriz de apertura, cierre, pausa, excepción, agotado y cambio durante el pedido; rechazo consistente en interfaz y servidor.
- **Usabilidad:** primer producto identificable en pantalla inicial a 390 × 844; sin solapamientos a 320, 375 y 390 px; revisión adicional de escritorio, teclado y zoom al 200 %.
- **Regresión:** conservar búsqueda sin acentos, categorías, carrito compartido, QR, comentarios, para llevar, gestión del catálogo e informe de caja.
- **Operación:** comprobar comanda/ticket con opciones y notas; validar impresión física en el equipo objetivo antes de certificarla.

Registrar evidencia por requisito y estado: pendiente, en curso, implementado o verificado. No marcar un requisito verificado solo porque exista su interfaz. Medir tiempos reales de carga antes y después con el mismo catálogo y condiciones; esta auditoría no proporciona una línea base de rendimiento ni tasas reales de conversión.

## 12. Decisiones pendientes y riesgos

| Decisión | Responsable | Bloquea |
|---|---|---|
| Marca definitiva y datos públicos | Propietario | Publicación de V7-06 |
| Activación del servicio, autorización temporal y transición de QR | Propietario y desarrollo | V7-05 y salida de F1 |
| Tratamiento de borradores al cerrar una mesa | Propietario | Cierre de servicio |
| Horarios de pedidos, excepciones y responsables de pausa | Propietario | Activación pública de V7-11 |
| Opciones, suplementos, alérgenos y trazas revisados | Responsable de carta/cocina | Publicación de V7-13 a V7-15 |
| Quién actualiza estados y en qué momento | Personal y propietario | Activación de V7-16 |
| Fotografías propias y autorización de uso | Propietario | V7-10 |

Riesgos principales: migración de líneas actualmente fusionadas, confusión entre pedido y cuenta, QR antiguos que eludan la autorización nueva y seguimiento desactualizado si nadie opera los estados. Mitigar con migraciones ensayadas, etiquetas explícitas, retirada controlada del acceso antiguo y un flujo de personal sencillo. No reconstruir retrospectivamente notas o variantes históricas que no se guardaron.

## 13. Trazabilidad con la auditoría

| Bloque solicitado | Requisitos |
|---|---|
| Problemas técnicos más importantes que el diseño | V7-01 a V7-05 |
| Mejoras que priorizaría | V7-01 a V7-16 y fases F0–F5 |
| Comunica si se puede pedir | V7-11 y V7-12 |
| Lo que hace mejor la referencia | V7-09 a V7-15: detalle, fotografías, horarios, alérgenos, opciones y notas |

**Resultado esperado:** conservar el estilo actual, mostrar antes los platos y conseguir que cada pedido autorizado llegue a cocina y caja completo, con instrucciones precisas e importes consistentes, una sola vez.
