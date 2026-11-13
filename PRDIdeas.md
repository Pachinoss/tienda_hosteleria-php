# PRDIdeas — Experimentos e innovación

**Fecha:** 9 de noviembre de 2026.  
**Versión:** 1.0.  
**Estado:** ejecución iniciada el 11 de noviembre de 2026; base técnica local de I-03, desactivada hasta validar contenido. Véase [estado de ejecución](docs/PRDIdeas_ESTADO.md).

**Origen:** [mejoras.md](mejoras.md), apartado «Ideas innovadoras que probaría».

## 1. Objetivo y enfoque

Probar cinco ideas con alcance limitado, medir utilidad y coste operativo y decidir si ampliarlas. Ningún experimento debe comprometer la integridad de pedidos, cobros ni información alimentaria.

Dependen de la base fiable de [V7](docs/PRD_V7.md), [PRDUser.md](PRDUser.md) y [PRDAdmin.md](PRDAdmin.md). Sus pendientes deben comprobarse antes de activar pruebas. No es necesario implementar todas las ideas ni incorporar IA para probar su valor.

Cada piloto tendrá responsable, fechas, grupo participante, línea base, coste máximo acordado y mecanismo de desactivación. Conservar pedidos ya aceptados al desactivar una función.

## 2. I-01 — Pedido colaborativo por mesa

**Hipótesis:** distinguir aportaciones personales y compartidas reduce confusiones cuando varias personas piden desde su móvil.

**MVP:** identificador o alias temporal opcional por comensal dentro del servicio; líneas personales/compartidas; vista «lo mío / toda la mesa»; separación clara entre borrador y rondas enviadas. No requiere cuenta personal ni genera cuentas de cobro automáticamente.

**Requisitos y aceptación:**

- Vincular dispositivos al servicio autorizado; conocer el número de mesa no concede acceso.
- Mostrar quién aportó cada línea sin publicar datos personales; definir quién puede editar líneas ajenas.
- Versionar el carrito; ante cambios simultáneos, preservar aportaciones o pedir revisión explícita, sin sobrescribir en silencio.
- La confirmación consume una versión una sola vez, aunque dos dispositivos envíen a la vez.
- Al cerrar el servicio, los dispositivos antiguos pierden acceso y no ven al siguiente grupo.

**Piloto:** mesas de grupo participantes y personal informado; comparar con mesas de tamaño y franja semejantes.

**Métricas:** correcciones por pedido, tiempo para confirmar, conflictos de edición y solicitudes de ayuda. Ampliar solo si reduce confusión sin añadir fricción; cualquier acceso entre servicios o duplicado bloquea el piloto.

## 3. I-02 — Recomendaciones según el servicio

**Hipótesis:** una sugerencia pertinente puede mejorar el pedido y el margen sin empeorar la espera.

**MVP:** reglas configurables para sugerir un único complemento por ocasión, según producto elegido, horario, disponibilidad y carga operativa. Empezar con reglas comprensibles, por ejemplo bebida compatible o acompañamiento rápido.

**Requisitos y aceptación:**

- Mostrar precio completo y añadir solo por acción expresa; permitir descartar sin insistencia.
- Excluir agotados y combinaciones incompatibles con restricciones declaradas; no inferir seguridad alimentaria con IA.
- Revalidar disponibilidad y precio al confirmar; no alterar pedidos aceptados.
- Si la carga no está actualizada, usar reglas conservadoras o no mostrar sugerencia; registrar por qué se recomendó.
- Activar por franja o grupo para comparar con un control equivalente.

**Métricas:** aceptación de sugerencias, importe y margen incremental estimado, espera, cancelaciones y coste de configuración. Ampliar cuando el beneficio medido compense mantenimiento y no deteriore el servicio; definir umbrales con la línea base antes del piloto.

## 4. I-03 — Ayuda para descubrir la gastronomía

**Hipótesis:** explicar términos poco conocidos aumenta comprensión y confianza al elegir cocina colombiana y española.

**MVP:** botón «¿Qué es?» en términos como hogao, lulo o sobrebarriga, con texto breve revisado por cocina: ingredientes, sabor, intensidad y ración. Español e inglés según disponibilidad de contenido revisado.

**Requisitos y aceptación:**

- Asociar cada explicación al producto real, no a una receta genérica que pueda diferir.
- Diferenciar información descriptiva de los alérgenos validados; no prometer ausencia de trazas.
- Abrir y cerrar sin perder filtros, posición ni configuración del producto; operable con teclado.
- Mantener un responsable y fecha de revisión; retirar información obsoleta al cambiar la receta.

**Piloto:** selección pequeña de platos y términos que generen preguntas frecuentes.

**Métricas:** consultas de ayuda, comprensión en pruebas breves, preguntas al personal y añadidos tras consulta. La relación consulta-compra es indicativa; no demuestra por sí sola causalidad. Ampliar si mejora comprensión con mantenimiento razonable.

## 5. I-04 — Recogida programada de desayunos y panadería

**Hipótesis:** franjas de recogida permiten captar pedidos y planificar preparación sin saturar el local.

**MVP:** catálogo limitado para recogida, franjas configurables con capacidad, resumen del pedido, referencia y estado de aceptación. Flujo independiente del pedido QR de mesa. Inicialmente, pago al recoger si el negocio confirma esa modalidad.

**Requisitos y aceptación:**

- Administrar capacidad, plazo mínimo, cierre de franjas, horarios y excepciones con zona Europe/Madrid.
- Dos confirmaciones concurrentes no superan capacidad ni disponibilidad; definir duración y liberación de reservas temporales.
- Distinguir solicitado, aceptado, preparando, listo, recogido y cancelado. Informar claramente cuándo la recogida está confirmada.
- Separar la cola de recogidas de las mesas, conservando visibilidad para cocina y caja.
- Definir cancelación, retrasos y no presentación; pedir solo datos de contacto necesarios. Mensajes externos son opcionales y requieren canal configurado y elección del cliente.
- No registrar un pago bancario inexistente ni liberar capacidad de un pedido en elaboración sin una resolución operativa.

**Piloto:** pocos productos, franjas y cupos; sin reparto ni pago en línea en el MVP.

**Métricas:** pedidos recogidos, puntualidad, espera, no presentaciones, ventas incrementales y efecto en el servicio de sala. Ampliar si la capacidad real lo permite y el margen cubre preparación y gestión adicionales.

## 6. I-05 — Valoración breve e incidencias recuperables

**Hipótesis:** una valoración corta durante o al finalizar el servicio permite resolver problemas y aprender con menos fricción.

**MVP:** valoración opcional de comida y atención con comentario voluntario. Si el servicio sigue activo y el cliente solicita ayuda, crear aviso interno al responsable.

**Requisitos y aceptación:**

- Presentar una invitación discreta, sin bloquear pedido, cuenta ni salida.
- Separar valoración de solicitud de intervención: valorar bajo no promete contacto si el cliente no lo solicita.
- Evitar envíos repetidos del mismo servicio; no exigir identificación para opinar.
- Registrar acuse y resolución del aviso; no comunicar «resuelto» solo por leerlo.
- No publicar comentarios ni enviar comunicaciones externas automáticamente. Si se ofrece reseña pública, la invitación no depende de que la valoración sea positiva.
- Limitar acceso a comentarios e informar de finalidad y conservación antes de activarlo.

**Métricas:** participación, tiempo de respuesta, incidencias resueltas antes de salir y comentarios accionables. Ampliar si el personal puede responder y la información produce mejoras; desactivar avisos si nadie puede atenderlos.

## 7. Orden y dependencias

| Orden propuesto | Idea | Dependencia principal | Complejidad relativa |
|---|---|---|---|
| 1 | I-03 Ayuda gastronómica | Catálogo y revisión de cocina | Baja |
| 2 | I-05 Valoración | Cola de atención y responsable | Media |
| 3 | I-02 Recomendaciones | Disponibilidad; carga y costes si se usan | Media |
| 4 | I-01 Colaboración | Servicio autorizado y carrito concurrente | Alta |
| 5 | I-04 Recogida | Capacidad, catálogo, cola y reglas propias | Alta |

La complejidad es orientativa, no una estimación de plazo. Preparar guion de prueba y criterios numéricos después de medir la línea base y antes de activar cada piloto.

## 8. Apuestas de futuro fuera de los MVP

| Idea | Primer paso de validación | Condición para avanzar |
|---|---|---|
| Asistente del gerente | Preguntas de ventas/margen con respuestas de solo lectura y enlaces a datos de origen. | Datos completos, cálculos reproducibles y ausencia de cifras inventadas. |
| Previsión de preparación/compras | Comparar reglas sencillas por día/franja con ventas reales; después evaluar un modelo. | Menor error que la referencia, con coste de merma y rotura de stock medido; gerente decide compras. |
| Carta en lenguaje natural | Búsqueda asistida sobre catálogo limitado con presupuesto, número de personas y preferencias. | Precios/configuraciones reales, respuesta útil y alérgenos de datos validados; cliente confirma cada selección. |
| Descubrimiento con IA | Publicar carta legible, horarios y ubicación coherentes y datos estructurados válidos. | Medir visibilidad y visitas atribuibles cuando sea posible, sin prometer posición ni recomendaciones externas. |

Estas apuestas no deben retrasar la fiabilidad operativa. Las referencias de mercado y sus limitaciones figuran en [mejoras.md](mejoras.md).

## 9. Cierre de cada experimento

Entregar evidencia funcional, comparación con línea base/control, coste operativo, incidencias y recomendación de ampliar, ajustar o retirar. Verificar importes, permisos, concurrencia, disponibilidad y accesibilidad en un entorno aislado antes del piloto real. Un piloto termina con una decisión documentada; una mejora aparente sin datos suficientes se registra como resultado inconcluso.
