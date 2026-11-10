# Propuesta de mejoras para Local QR

**Fecha:** 9 de noviembre de 2026.  
**Estado:** propuesta; este documento no acredita implementación ni despliegue.  
**Web revisada:** https://hosteleriaqr.loveslife.biz/index.php?i=1

## 1. Objetivo y base de la revisión

Facilitar que el cliente elija y pida, reducir errores durante el servicio y dar al propietario información para gestionar disponibilidad, ventas y margen.

La revisión previa incluyó la web pública, la carta, una ficha de producto y el carrito. La administración se analizó a partir del código local, sin entrar al panel privado ni enviar pedidos. Las observaciones corresponden a esa revisión; deben comprobarse de nuevo antes de desarrollar. No se midieron conversión, rendimiento móvil ni resultados económicos reales.

La identidad verde y dorada, el buscador, las categorías y las funciones existentes de mesas, caja, QR, comentarios y cierre del día son una base que conservar.

## 2. Mejoras para clientes

| Mejora | Propuesta y motivo |
|---|---|
| Mostrar antes la comida | Compactar cabecera y espacios de la carta para mostrar antes nombre, precio y acción del primer producto. |
| Distinguir consulta y pedido | Mostrar «Estás viendo la carta» sin mesa y «Estás pidiendo para la mesa 4» cuando exista autorización vigente. Explicar desde el principio qué permite enviar un pedido. |
| Fichas completas | Incorporar ingredientes, alérgenos revisados por el local, ración, acompañamientos y opciones. |
| Personalización por producto | Asociar extras, exclusiones, punto de cocción y notas a cada línea; mostrar suplementos antes de añadir. |
| Pedido claro | Barra con cantidad e importe; confirmación con número de pedido y seguimiento basado en estados reales del personal. |
| Encontrar y elegir | Conservar búsqueda y categorías; añadir filtros de vegetarianos, picante, para compartir y precio con información validada. |
| Confianza | Sustituir el teléfono «1234567890», completar la dirección y retirar o configurar redes que apuntan a `#`. Corregir «Picada de la casaa» y «Batiudo». |
| Identidad gastronómica | Explicar la combinación de cocina española y colombiana que presenta la carta, con textos aprobados por el negocio. |
| Idiomas y accesibilidad | Español e inglés; búsqueda y categorías accesibles al desplazarse; controles táctiles, teclado, foco y contraste legibles. |
| Atención en mesa | Solicitar atención o la cuenta con acuse de recepción del personal. |
| Texto de confirmación | Si no hay pago en ese paso, usar «Enviar pedido a cocina» y explicar cómo se paga; evitar un icono de tarjeta que sugiera cobro. |

Desarrollo detallado: [PRDUser.md](PRDUser.md).

## 3. Mejoras para administración

| Mejora | Aplicación | Prioridad propuesta |
|---|---|---|
| Cocina y barra | Comandas por estación y estados recibido, preparando, listo y servido; alertas de espera. | Muy alta |
| Disponibilidad | Marcar agotados desde gestión y bloquear nuevos pedidos; después, inventario por receta. | Muy alta |
| Cobros flexibles | Separar por productos o personas, pagos parciales y registro de efectivo/tarjeta. | Alta |
| Rentabilidad | Ventas, coste de ingredientes y margen estimado por plato. | Alta |
| Panel de servicio | Mesas esperando, comandas pendientes, última atención y cuentas solicitadas. | Alta |
| Permisos y trazabilidad | Roles de camarero, cocina y gerente; registro de descuentos, anulaciones y precios. | Alta |
| Análisis de carta | Consultas, añadidos y compras para detectar interés y fricción. | Media |
| Fidelización | Recompensas opcionales para habituales sin exigir una cuenta para pedir. | Media |

Desarrollo detallado: [PRDAdmin.md](PRDAdmin.md).

## 4. Ideas innovadoras que probaría

1. **Pedido colaborativo:** cada comensal distingue sus líneas, las compartidas y lo ya enviado; controlar duplicados y edición simultánea.
2. **Recomendaciones según el servicio:** complementos compatibles y disponibles, teniendo en cuenta capacidad de cocina.
3. **Ayuda gastronómica:** explicar hogao, lulo o sobrebarriga con ingredientes, sabor y ración.
4. **Recogida programada:** reservar una franja para desayunos y panadería, ajustada a capacidad y disponibilidad.
5. **Valoración tras el servicio:** preguntas breves sobre comida y atención y aviso al responsable para incidencias recuperables.

Experimentos y criterios para ampliarlos: [PRDIdeas.md](PRDIdeas.md).

## 5. Apuestas de futuro

Son hipótesis de producto, no resultados garantizados ni compromisos de implementación inmediata.

- **Asistente del gerente:** consultas sobre ventas y márgenes sustentadas en datos reales, con cifras y periodos verificables.
- **Previsión de preparación y compras:** empezar con reglas e históricos y evaluar errores antes de incorporar modelos más complejos.
- **Carta en lenguaje natural:** consultas como «queremos compartir entre tres por unos 45 €», limitadas a catálogo, disponibilidad y precios reales. Alérgenos siempre procedentes de datos validados.
- **Descubrimiento mediante IA:** carta pública legible, información coherente y datos estructurados; sin prometer posicionamiento.

## 6. Orden recomendado

1. Revisar el estado efectivo de V7 y asegurar integridad de pedidos, cobros y acceso a mesas.
2. Claridad de carta y pedido, contenido fiable, fichas y personalización.
3. Cocina, agotados, atención y cobros.
4. Costes, márgenes y analítica.
5. Experimentos de recomendaciones, fidelización y previsión según evidencia.

Medir tiempo para pedir, errores por comanda, espera, ticket medio y margen estimado. Comparar periodos equivalentes y registrar una línea base antes de atribuir mejoras.

## 7. Relación con los documentos existentes

Los nuevos PRD complementan [PRD V7](docs/PRD_V7.md) y [su estado](docs/V7_ESTADO.md). No sustituyen sus requisitos ni dan por resueltos sus pendientes. V7 ya aborda carta móvil, autorización de mesa, integridad, disponibilidad, opciones, alérgenos y seguimiento; reutilizar esos requisitos y verificar su implementación antes de crear tareas duplicadas.

## 8. Referencias de mercado consultadas en la revisión

- [National Restaurant Association: panorama de 2026](https://restaurant.org/education-and-resources/resource-library/report-sales-to-hit-%241-55t-in-2026-despite-challenging-business-environment/?trk=article-ssr-frontend-pulse_little-text-block): pedidos, pagos, automatización y datos.
- [SevenRooms: tendencias de restauración 2026](https://sevenrooms.com/research/restaurant-trends/): personalización, conexión entre canales y descubrimiento mediante IA.
- [Toast: encuesta sectorial de 2026](https://pos.toasttab.com/blog/data/voice-of-the-restaurant-industry-2026): contexto operativo y tecnológico.

Son fuentes principalmente estadounidenses y, en algunos casos, de proveedores del sector. Orientan las hipótesis; no demuestran demanda ni retorno en este restaurante. Validar localmente.
