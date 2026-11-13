# Ejecución de PRDUser

**Inicio:** 11 de noviembre de 2026.

**Referencia:** [PRDUser.md](../PRDUser.md).

**Estado:** primer incremento local de carta y presentación. No desplegado.

## Inventario inicial

- La carta ya ofrece buscador normalizado sin acentos, categorías fijas, estado sin resultados y carrito lateral. Se conserva esta base.
- El contexto actual utiliza `mesa_cliente` en sesión y número de mesa; no equivale a autorización temporal de servicio. U-02 sigue pendiente en su parte de seguridad y recuperación entre servicios.
- La confirmación existente incluye una transacción, pero no acredita idempotencia ni coordinación concurrente según V7. U-07 no está completado.
- El catálogo actual no ofrece aún el conjunto revisado de ingredientes, alérgenos, opciones, traducciones y etiquetas necesario para las fases siguientes.
- Faltan datos comerciales confirmados: teléfono real, dirección completa y textos definitivos de marca/propuesta gastronómica. No se inventan ni se editan productos reales.

## Primer incremento

| Requisito | Trabajo realizado | Límite de la entrega |
|---|---|---|
| U-01 | Cabecera compacta «Nuestra carta», menor espacio en herramientas y tarjetas móviles, descripción resumida a dos líneas en móvil. | Verificación con catálogo ficticio; pendiente revisión con catálogo real y QR/servicio autorizado. |
| U-02 | Diferencia textual entre consulta y carrito compartido; botón de envío desactivado en interfaz sin mesa. | No sustituye la autorización en servidor ni resuelve caducidad. El control existente del servidor sin mesa se conserva. |
| U-03 | Teléfono de ejemplo retirado de configuración y enlaces; omisión de redes vacías; contacto telefónico ausente también se omite en caja, ticket y datos estructurados. | No hay teléfono alternativo confirmado. No se alteran dirección, marca, recetas ni datos de productos sin confirmación. |
| U-06 | «Enviar pedido a cocina», icono de envío y explicación de que no cobra; resumen accesible con unidades e importe y total cero visible. | Se conserva el flujo de pedido existente; la entrega no certifica integridad del backend. |
| U-08 | Estado pulsado accesible en categorías, resultados anunciados, selección de categoría limpia búsqueda y desplazamiento ajustado a altura real de herramientas; respeta movimiento reducido. | Falta revisión integral de teclado/zoom y catálogo representativo en producción. |
| Accesibilidad | Foco visible en carta y controles de categoría de al menos 44 px; botones de pedido ocultos dejan de recibir foco mediante `inert`. | No constituye una auditoría completa de accesibilidad. |

Los cambios de teléfono en caja y ticket son únicamente adaptaciones para omitir correctamente un dato sin confirmar; no implementan PRDAdmin.

## Verificación

- Prueba de arranque `php tests/startup.php`: superada, con configuración aislada y puerto de BD cerrado; no utiliza la base del negocio.
- Sintaxis JavaScript comprobada con `node --check views/public/main.js`.
- Sintaxis PHP de los archivos modificados y `git diff --check`: comprobación registrada al cerrar el incremento.
- Vista previa temporal de solo lectura con tres productos ficticios y respuesta de carrito simulada, sin cargar `.env` ni conectar a la BD del negocio.
- En navegador: comprobadas anchuras de 320, 375 y 390 px con alto 844, sin desbordamiento horizontal. A 390 px se vio nombre, precio y acción inicial por encima de la barra de pedido con el catálogo de muestra; no extrapolar a todos los nombres y descripciones reales.
- Búsqueda «CAFE» encuentra «Café», consulta sin coincidencias muestra recuperación, «Ver toda la carta» restaura productos y seleccionar categoría limpia la búsqueda anterior.
- Carrito simulado: tres unidades y 25 €; envío desactivado sin mesa y aclaración sobre pago visibles. No se enviaron pedidos ni se probaron cobros.

## Siguiente incremento

1. Confirmar contenido comercial y comprobar catálogo real sin modificarlo: completar U-F0 y la validación de U-03.
2. Revisar teclado, zoom al 200 %, textos largos, variante de mesa y estado vacío; cerrar U-01/U-08 solo con evidencia suficiente.
3. Resolver e implementar las dependencias P0 de V7 (autorización de servicio, concurrencia e idempotencia) antes de activar funciones que las necesiten.
4. Diseñar metadatos de carta y su mantenimiento para U-04/U-05, con información validada por cocina y migraciones aisladas.

U-F0 y U-F1 permanecen en curso. U-F2, U-F3 y U-F4 siguen pendientes. No se marca el PRD completo ni se publica esta entrega automáticamente.
