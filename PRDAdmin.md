# PRDAdmin — Operación y gestión del restaurante

**Fecha:** 9 de noviembre de 2026.  
**Versión:** 1.0.  
**Estado:** ejecución iniciada el 11 de noviembre de 2026; primer incremento local del panel de servicio. Véase [estado de ejecución](docs/PRDAdmin_ESTADO.md).

**Origen:** [mejoras.md](mejoras.md).

## 1. Objetivo

Conectar sala, cocina, barra y caja para reducir errores y esperas, mantener una carta fiable y conocer ventas y margen estimado. Aprovechar la base de mesas, comandas, QR y cierre diario existente.

## 2. Usuarios y alcance

- Camarero: atención, mesas y servicio de platos.
- Cocina/barra: preparación de sus comandas y agotados autorizados.
- Caja: cuentas, cobros, reimpresión y cierre.
- Gerente: catálogo, permisos, costes e indicadores.

Incluye operación, disponibilidad, cobros parciales registrados, trazabilidad, métricas y fidelización opcional. No incluye inicialmente procesamiento bancario, contabilidad completa, compras autónomas ni predicción con IA. Las ideas experimentales se detallan en [PRDIdeas.md](PRDIdeas.md).

## 3. Base técnica y coordinación

Revisar [PRD V7](docs/PRD_V7.md) y [su estado](docs/V7_ESTADO.md) antes de implementar. Reutilizar sus invariantes de servicio, pedido, cobro, idempotencia y autorización. Las funciones de coste, inventario, fidelización y cobro parcial amplían el alcance de V7 y necesitan diseño y migraciones propios; no se presuponen disponibles.

Coordinar con [PRDUser.md](PRDUser.md): estados, agotados, opciones y avisos deben representar la misma información para cliente y personal.

## 4. Requisitos funcionales

| ID | Prioridad | Requisito | Criterio de aceptación |
|---|---|---|---|
| A-01 | P1 | Pantallas de cocina y barra con asignación por producto. | Cada línea llega a su estación; recibido, preparando, listo y servido tienen operador y fecha; estados parciales no marcan todo el pedido como servido; reconexión recupera pendientes sin duplicarlos. |
| A-02 | P1 | Gestión inmediata de disponibilidad. | Personal autorizado marca agotados; carta se actualiza y servidor rechaza nuevos envíos no disponibles; pedidos aceptados se conservan para gestionar la incidencia. |
| A-03 | P1 | Separación de cuenta y cobros parciales. | Por productos/cantidades o reparto entre personas; suma exacta en céntimos; residuo asignado explícitamente; saldo visible; la mesa solo se cierra al liquidar o aplicar una resolución autorizada y registrada. |
| A-04 | P1 | Panel de servicio y avisos. | Muestra pendientes, antigüedad, atención y cuentas solicitadas; acuse y resolución separados; color acompañado de texto; umbrales configurables por el gerente. |
| A-05 | P1 | Roles y trazabilidad. | Cuentas individuales y permisos comprobados en servidor; cocina no cobra ni ve datos ajenos a su función; cambios sensibles registran autor, fecha, motivo y valores necesarios. |
| A-06 | P2 | Costes y margen estimado por plato. | Receta con cantidades, unidades, rendimiento y coste vigente; muestra fecha/fuente; costes faltantes se indican; explica que margen de ingredientes no equivale a beneficio neto. |
| A-07 | P2 | Analítica del embudo de carta. | Consulta, añadido y compra diferenciados; reintentos y pruebas excluidos; compra procede de ventas confirmadas; filtros por periodo y categoría sin mezclar pedidos enviados con cobros. |
| A-08 | P3 | Fidelización opcional. | Pedir no exige alta; reglas, vigencia y saldo visibles; recompensa aplicada una vez; corrección de venta revierte el movimiento asociado; comunicaciones requieren elección expresa del cliente. |
| A-09 | P1 | Mantenimiento de catálogo enriquecido. | Editar ración, ingredientes, alérgenos, opciones, etiquetas, traducciones y estación; validar campos; historial de cambios; catálogo publicado distingue datos revisados de pendientes. |
| A-10 | P2 | Informes y cierre verificables. | Desglose por método de cobro, devoluciones y periodo; no sumar saldos pendientes como ingresos cobrados; reimpresión no repite cobro; totales concilian con movimientos. |
| A-11 | P3 | Inventario por recetas. | Descontar según evento operativo definido; registrar mermas y ajustes; cancelaciones compensan según elaboración; unidades coherentes y aviso de stock insuficiente. |

## 5. Reglas operativas

### Comandas y servicio

- Mantener identificador de pedido, ronda, mesa y servicio; no mezclar rondas enviadas con borradores.
- Notas y opciones acompañan a su línea en pantalla e impresión.
- Cocina marca listo; sala marca servido. Permitir correcciones autorizadas con historial.
- Cambiar una receta o estación afecta a nuevos pedidos; una comanda aceptada requiere una reasignación explícita si cambia de estación.
- Una estimación de espera se etiqueta como estimación; no sustituye el estado real.

### Cobros

- Registrar un cobro no equivale a ejecutar un cargo bancario. No mostrar una tarjeta como cobrada automáticamente por seleccionar ese método.
- Coordinar ediciones, confirmaciones y cobros mediante versión de servicio y transacciones. Un ticket desactualizado exige revisión.
- Repetir un intento lógico devuelve el resultado original; dos cajas no pueden consumir el mismo saldo simultáneamente.
- Separar líneas, asignaciones de cuenta y movimientos de cobro. Cada movimiento conserva importe, método, autor e identificador.
- No modificar ventas históricas para simular devoluciones: registrar movimientos compensatorios autorizados con motivo.
- Descuentos, anulaciones y diferencias de caja requieren permisos; conciliación e impresión pueden reintentarse sin cobrar otra vez.

### Disponibilidad, costes e inventario

- Empezar por agotados manuales antes de inventario automático.
- Definir si inventario se consume al aceptar o al preparar; cada evento descuenta una sola vez y su reversión se registra.
- Una modificación de coste no reescribe costes históricos; comparar periodos usando la versión correspondiente o indicar ausencia de datos.
- No generar recomendaciones de margen con recetas o costes incompletos.

## 6. Datos e implementación

Diseñar migraciones versionadas a partir del esquema realmente instalado, con respaldo y ensayo de restauración. Reutilizar entidades V7 y ampliar, según fase, con estaciones, historial de estados, avisos, usuarios/roles, asignaciones de cuenta, movimientos, recetas, costes, inventario y recompensas.

Importes en céntimos enteros o decimales exactos. Eventos con identificador estable para evitar duplicaciones. Índices para pendientes por estación/servicio y filtros temporales. El canal de actualización debe adaptarse al hosting: sondeo incremental o conexión persistente según capacidad comprobada; no imponer infraestructura antes de medir.

## 7. Entrega por fases

| Fase | Entrega | Condición de salida |
|---|---|---|
| A-F0 | Inventario de V7, permisos, servicio y esquema. | Mapa de funciones y dependencias verificadas; pruebas aisladas preparadas. |
| A-F1 | A-01, A-02, A-04, A-05 y A-09. | Simulación completa sala/cocina/barra, agotados y avisos; roles efectivos. |
| A-F2 | A-03 y A-10. | Concurrencia, redondeos, cobros parciales, correcciones y conciliación verificados. |
| A-F3 | A-06 y A-07. | Recetas piloto validadas, eventos fiables y panel con definiciones de métricas. |
| A-F4 | A-08 y A-11. | Piloto limitado y reglas operativas aprobadas; coste de mantenimiento asumible. |

## 8. Métricas

- Tiempo desde aceptación hasta listo y desde listo hasta servido, por estación y franja.
- Comandas corregidas o repetidas / comandas aceptadas.
- Tiempo de acuse y resolución de avisos.
- Diferencia entre movimientos registrados y cierre conciliado.
- Ticket medio: ventas netas / cuentas cerradas según definición documentada.
- Margen estimado de ingredientes y cobertura de recetas/costes completos.
- Merma y roturas de stock cuando exista inventario fiable.
- Repetición de clientes del programa voluntario, sin extrapolar al conjunto de visitantes.

Registrar línea base y comparar servicios equivalentes. Cero duplicados de cobro y conciliación exacta son requisitos de entrega.

## 9. Verificación y definición de terminado

Con datos ficticios, probar dos operadores sobre la misma mesa, envío simultáneo con cobro, caída de red, reimpresión, preparación parcial, cambio de estación, agotado durante edición, devolución y pago parcial con reparto no divisible. Comprobar restricciones por rol en interfaz y servidor, incluidos endpoints directos.

Validar el flujo con el personal y la impresión física en el dispositivo objetivo antes de certificarla. La entrega debe documentar migración, recuperación, uso y evidencia por requisito; no basta con una pantalla funcional.

## 10. Decisiones pendientes

Responsables por estación, umbrales de demora, permisos de descuento/devolución, medios de cobro y conciliación, política de cierre con saldo, catálogo y costes, consumo de stock y recompensa de fidelización. Resolver cada decisión antes de activar su bloque.
