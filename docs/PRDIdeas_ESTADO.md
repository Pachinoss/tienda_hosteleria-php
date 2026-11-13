# Ejecución de PRDIdeas

**Inicio:** 11 de noviembre de 2026.

**Referencia:** [PRDIdeas.md](../PRDIdeas.md).

**Estado:** flujos de las cinco ideas implementados en el módulo aislado de Operaciones, con pruebas técnicas. Sin activar sobre el negocio ni medir un piloto comercial.

## Primer incremento — I-03: ayuda gastronómica

Se prepara «Conoce este plato» en la ficha de producto, con desplegables «¿Qué es …?» accesibles por teclado. Se usa contenido editorial validado por receta; no se generan explicaciones con IA ni se asumen ingredientes por el nombre del plato.

### Reglas de publicación

El archivo [config/glosario.php](../config/glosario.php) empieza con `habilitado: false` y una lista vacía. El [selector de contenido](../config/glosario_helpers.php) solo admite entradas que cumplan todas estas condiciones:

- Activación global explícita y `validado` igual a `true`.
- Identificador del producto incluido en `producto_ids` como entero.
- Término presente como palabra o expresión completa en nombre/descripción, normalizando mayúsculas y acentos.
- Explicación y responsable de revisión no vacíos; fecha válida y no futura en formato `AAAA-MM-DD`.
- Sin términos repetidos y con un máximo de seis ayudas por ficha.

Todo el texto se escapa como contenido, sin ejecutar HTML. Si falta contenido validado, no aparece un bloque vacío. Una nota dirige al personal las consultas de alérgenos y adaptaciones, sin atribuir al glosario garantías alimentarias.

### Preparación del piloto

1. Elegir una lista pequeña de platos y sus identificadores reales sin modificar pedidos.
2. Cocina redacta para cada receta una explicación fiel de sus términos, sabor y ración cuando proceda.
3. Registrar revisión y fecha, asignar productos y revisar traducciones por separado cuando se implementen idiomas.
4. Probar primero en una copia aislada, revisar en móvil y con teclado y acordar responsable, fechas y criterios del experimento.
5. Activar únicamente con contenido aprobado. Desactivar `habilitado` retira la ayuda sin alterar catálogo, carrito ni pedidos.

No hay textos alimentarios publicados ni aprobaciones simuladas en la configuración del negocio. Los textos de las pruebas son ficticios y no se copian al catálogo. El mantenimiento inicial se hace en configuración versionada; no existe todavía editor administrativo de glosario.

## Verificación

- `php tests/glosario.php`: prueba correspondencia por producto, normalización, límites de palabra, eliminación de duplicados, revisión obligatoria, fecha inválida, desactivación y escape HTML; no conecta a BD.
- Sintaxis PHP del selector, configuración, componente y ficha comprobada; regresión de catálogo en SQLite en memoria superada.
- Vista previa aislada con una entrada ficticia validada solo en memoria: apertura del desplegable y texto completo comprobados en navegador.
- Integración de la ficha mediante componente [glosario_producto.php](../views/partials/glosario_producto.php); no cambia precios, acciones del carrito ni ingredientes de productos.

## Estado del resto de ideas

| Idea | Estado |
|---|---|
| I-01 Pedido colaborativo | Pendiente; requiere servicio autorizado y concurrencia V7. |
| I-02 Recomendaciones | Pendiente; depende de catálogo y disponibilidad fiables. |
| I-03 Ayuda gastronómica | Base técnica local; falta contenido revisado y piloto medido. |
| I-04 Recogida programada | Pendiente; requiere capacidad y flujo operativo propios. |
| I-05 Valoración e incidencias | Pendiente; necesita cola de atención y responsable. |
| Apuestas de futuro | Sin activar; sujetas a validación y datos fiables. |

## Próximo paso y medidas

Validar contenido con cocina y registrar línea base de preguntas frecuentes y comprensión de platos. Antes del piloto, acordar cómo observar consultas de ayuda y preguntas al personal sin exigir identificación. La entrega no incorpora analítica ni declara mejoras de conversión: el experimento sigue pendiente de ejecución y evaluación.

## Ampliación posterior — 11 de noviembre de 2026

Este apartado actualiza el estado anterior. Los siguientes flujos se incorporan en el módulo de Operaciones; no se han activado sobre el negocio.

| Idea | Flujo técnico añadido |
|---|---|
| I-01 | Invitación temporal por servicio, alias de comensal, selección propia/compartida, vista de toda la mesa o propia, edición solo de líneas propias, rondas y control de concurrencia. |
| I-02 | Complemento definido por el administrador, disponibilidad y límite de carga de la estación; nunca se añade automáticamente. Contadores de consulta/añadido/venta, sin atribuir causalidad comercial. |
| I-03 | Explicaciones por producto en el editor, revisión explícita antes de publicar y acceso desde detalle. Se añaden 66 borradores con ingredientes orientativos, alérgenos posibles, texto vigente del catálogo y enlaces de referencia. |
| I-04 | Catálogo habilitado para recoger, franjas con cupo, mínimo de 15 minutos, solicitud/aceptación/listo/recogido, cancelación/no presentación y pago registrado al recoger. Sin reparto ni mensajes externos. |
| I-05 | Valoración voluntaria de comida/atención una vez por participante y servicio; ayuda opcional crea incidencia, con acuse y resolución por el personal. No se publica automáticamente ni filtra reseñas según puntuación. |

### Referencias de ingredientes y explicaciones

El usuario solicita buscar ingredientes, alérgenos y explicaciones en la web. Se prepara [catalogo_borradores.php](../config/catalogo_borradores.php), sin insertar ni aprobar datos en la BD. Los borradores se ofrecen solo al administrador cuando el identificador y el nombre coinciden con el catálogo; no se aplican a otro plato por reutilizar un ID.

Las referencias incluyen turismo oficial de Colombia y España, inventario culinario del Ministerio de Cultura de Colombia, recetas de sus autores/fabricantes y páginas de bebidas. Cada ficha lleva enlaces y señala que la formulación real, las etiquetas, los caldos, salsas, mezclas y la contaminación cruzada deben revisarse en el establecimiento. Las explicaciones reutilizan el texto vigente de la carta como punto de partida; no se atribuyen a una fuente que no las haya proporcionado.

La [información de ACSA sobre restauración](https://acsa.gencat.cat/es/detall/publicacio/Informacion-sobre-alergenos-en-los-establecimientos-de-restauracion-00002) y la [guía de AESAN](https://www.aesan.gob.es/AECOSAN/docs/documentos/noticias/2013/GUIA_ALERGENOS.pdf) respaldan que el análisis debe considerar ingredientes reales y contaminación cruzada. Una receta de internet no valida esos extremos.

No se publican listas de alérgenos o etiquetas dietéticas de fichas sin revisar. Una lista de candidatos vacía no significa ausencia de alérgenos. El administrador es quien crea usuarios/roles y confirma los datos de la carta, según la instrucción posterior del usuario.

### Verificación y activación

Los recorridos están cubiertos por `tests/operaciones.php` y su ejecución MySQL/MariaDB aislada, incluyendo dos procesos independientes. Se ha comprobado también la interfaz en navegador con datos ficticios. No se afirman resultados comerciales: falta una operación real posterior a la instalación y evaluación del piloto.

La instalación se entrega para Workbench, como solicita el usuario: [SQL de operaciones](../database/sql/operaciones_workbench.sql). Las cuentas actuales son reales y el usuario las cerrará antes del cambio. Véanse los pasos y límites de integración en [PRDAdmin_ESTADO.md](PRDAdmin_ESTADO.md).

Las apuestas de futuro (asistente del gerente, previsión, lenguaje natural y descubrimiento por IA) siguen siendo hipótesis fuera de los MVP de este PRD. No se anuncian como funciones implementadas ni como resultados garantizados.
