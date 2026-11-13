# PRDUser — Experiencia del cliente

**Fecha:** 9 de noviembre de 2026.  
**Versión:** 1.0.  
**Estado:** ejecución iniciada el 11 de noviembre de 2026; primer incremento de U-F1 implementado localmente. Véase [estado de ejecución](docs/PRDUser_ESTADO.md).

**Origen:** [mejoras.md](mejoras.md).

## 1. Objetivo

Permitir que un cliente encuentre platos, comprenda lo que va a recibir, configure su pedido y lo envíe sin dudas sobre mesa, precio o estado. Conservar la identidad visual actual y el acceso sin registro obligatorio.

## 2. Usuarios y recorridos

- Visitante externo: consulta carta, precios, ubicación y horarios sin poder enviar pedidos a una mesa no autorizada.
- Comensal: escanea el QR, reconoce la mesa, configura productos, revisa el carrito y envía el pedido.
- Cliente con necesidades de información: consulta ingredientes, alérgenos, raciones e idioma antes de decidir.
- Comensal durante el servicio: consulta el progreso, solicita atención o pide la cuenta.

## 3. Alcance y dependencias

Incluye presentación de carta, contenido, filtros, detalle, personalización, carrito, seguimiento, idiomas y avisos de atención. El administrador mantiene los datos y estados definidos en [PRDAdmin.md](PRDAdmin.md).

El [PRD V7](docs/PRD_V7.md) es la referencia para transacciones, idempotencia, permisos de mesa, horarios, disponibilidad, alérgenos y opciones. Verificar [su estado](docs/V7_ESTADO.md) antes de reutilizar o ampliar cada función. Una tabla creada no acredita un flujo terminado.

No incluye en esta entrega pagos bancarios en línea, reparto, reservas, instalación obligatoria de una app ni los experimentos de [PRDIdeas.md](PRDIdeas.md). «Para llevar» conserva su alcance actual; la recogida con franjas será un flujo independiente.

## 4. Requisitos funcionales

| ID | Prioridad | Requisito | Criterio de aceptación |
|---|---|---|---|
| U-01 | P1 | Compactar cabecera y acceso a productos. | A 390 × 844, carta cargada sin diálogos: nombre, precio y acción del primer producto visibles sin desplazamiento, con y sin mesa. |
| U-02 | P1 | Diferenciar consulta de carta y servicio de mesa autorizado. | El contexto se muestra antes de añadir; sin autorización no se envía el pedido; sesión vencida conserva el borrador para revisión sin reasignarlo a otro servicio. |
| U-03 | P1 | Revisar marca, contacto, dirección, redes y textos. | No aparecen datos de plantilla ni enlaces sociales vacíos; solo se publican datos aprobados; se explica la propuesta gastronómica real. |
| U-04 | P1 | Mostrar ingredientes, ración, acompañamientos y alérgenos. | Datos revisados por cocina; ausencia de información se indica sin presentar el plato como seguro; opciones muestran sus cambios de composición. |
| U-05 | P1 | Configurar cada producto con opciones, extras y nota. | Se validan selecciones obligatorias y límites; precio calculado en servidor; dos configuraciones distintas no se fusionan; instrucciones llegan a comanda y caja. |
| U-06 | P1 | Resumir el carrito y clarificar el envío. | Barra con cantidad definida como unidades e importe; permite revisar y editar; usa «Enviar pedido a cocina» si no cobra; explica pago y mesa de destino. |
| U-07 | P1 | Confirmación fiable y recuperable. | Se muestra número de pedido solo tras persistencia; doble clic y reintento no duplican; un error conserva el borrador; cambios de precio o disponibilidad exigen revisión. |
| U-08 | P1 | Conservar búsqueda y categorías accesibles. | Funcionan al desplazarse sin tapar contenido ni foco; búsqueda sin distinción de mayúsculas/acentos; estado vacío permite limpiar filtros. |
| U-09 | P2 | Filtrar por vegetariano, picante, compartir y precio. | Combina filtros con búsqueda; etiquetas proceden de datos mantenidos, no de inferencias por nombre; se explica información pendiente. |
| U-10 | P2 | Mostrar seguimiento real del pedido. | Presenta estados recibidos de administración y última actualización; distingue pérdida de conexión; no avanza mediante temporizadores ficticios. |
| U-11 | P2 | Solicitar atención y cuenta. | Solo servicio autorizado; acuse de recepción separado de resolución; repetición no genera avisos ilimitados; personal puede completar o rechazar con motivo. |
| U-12 | P2 | Ofrecer español e inglés. | Selector persistente; interfaz traducida; catálogo traducido y revisado; contenido no traducido tiene una alternativa explícita sin cambiar precios ni opciones. |
| U-13 | P2 | Mejorar fotografías y coherencia de fichas. | Imágenes aprobadas, alternativas legibles y dimensiones reservadas; volver desde detalle conserva búsqueda, categoría y posición cuando sea posible. |

P1 es el primer alcance funcional, condicionado a los requisitos de integridad P0 de V7. P2 se incorpora por incrementos.

## 5. Requisitos de experiencia y calidad

- Validar anchuras de 320, 375 y 390 px y escritorio: sin desbordamientos ni botones ocultos por la barra del carrito.
- Controles táctiles de al menos 44 × 44 px; navegación por teclado, foco visible y zoom al 200 % sin perder acciones.
- Mantener texto alternativo útil, etiquetas de formulario y anuncios accesibles de cambios del carrito y errores.
- Cargar imágenes de forma progresiva y medir rendimiento antes/después con las mismas condiciones; no inventar una línea base.
- Mostrar errores accionables y estado de conexión; no afirmar que cocina recibió un pedido sin confirmación del servidor.
- Mantener acceso legible a la carta cuando no se pueda pedir, indicando el motivo operativo.

## 6. Datos e integración

Reutilizar productos, categorías, servicio de mesa, carrito versionado, pedidos y líneas de V7. Añadir de forma versionada los metadatos que falten para ración, etiquetas, traducciones y avisos de atención. Guardar en el pedido las instantáneas necesarias de nombre, configuración e importe; una edición posterior de catálogo no debe reescribir pedidos históricos.

Los avisos de U-11 requieren una cola operable y acuse por el personal (A-04). U-10 requiere estados operativos de A-01. U-04, U-05 y U-09 dependen del mantenimiento de catálogo de A-02/A-09.

## 7. Entrega por fases

1. **U-F0 — Inventario:** cotejar V7, confirmar datos comerciales, catálogo y recorrido real; registrar pendientes y línea base.
2. **U-F1 — Carta clara:** U-01 a U-03, U-08 y ajustes de accesibilidad; revisión con catálogo representativo.
3. **U-F2 — Elegir y enviar:** U-04 a U-07 y disponibilidad; verificar todo el recorrido hasta caja.
4. **U-F3 — Servicio:** U-10/U-11 coordinados con administración; ensayo del personal.
5. **U-F4 — Descubrimiento:** filtros, idiomas y fotografías; revisión de contenido y regresión.

## 8. Métricas

| Métrica | Definición y lectura |
|---|---|
| Tiempo para preparar pedido | Desde primera interacción con carta hasta envío correcto; comparar recorridos equivalentes con mesa. |
| Finalización | Servicios con envío correcto / servicios autorizados que comenzaron carrito; excluir pruebas. |
| Errores | Rechazos por disponibilidad, configuración o envío; separar causas y reintentos del mismo intento. |
| Atención | Tiempo entre solicitud y acuse y entre acuse y resolución. |
| Calidad | Incidencias de plato/opción incorrectos por pedido servido. |

Capturar línea base antes de fijar metas porcentuales. Evitar identificar personas para medir navegación básica. Cero duplicados y coherencia exacta de importes son condiciones de aceptación, no métricas experimentales.

## 9. Verificación y definición de terminado

Probar visita sin mesa, QR válido, permiso caducado, dos dispositivos, cierre de servicio, doble envío, respuesta perdida, agotado y cambio de precio. Verificar notas y variantes hasta cocina, caja y ticket. Revisar idiomas, filtros, teclado y tamaños indicados. Usar datos ficticios en entorno aislado para pruebas de escritura.

Una entrega está terminada cuando sus criterios están verificados y documentados, no rompe funciones existentes y el personal puede operar sus dependencias. Publicación y datos comerciales deben coordinarse con el propietario.

## 10. Decisiones pendientes

Confirmar marca y contacto, idiomas del catálogo, raciones y alérgenos, política de opciones, responsables de estados y avisos y mecanismo vigente de autorización de mesa. Resolver cada decisión antes de activar la función dependiente; no bloquea la maquetación con muestras identificadas.
