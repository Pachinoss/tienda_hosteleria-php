# PRD 4: Corrección de Errores, Incongruencias y Código Muerto — nombre de tu local

**Versión:** 4.0
**Fecha:** 2026-08-12
**Estado:** Borrador para análisis
**Origen:** Auditoría de código (index.php, controllers, views, JS, CSS) — bugs, incongruencias y código muerto detectados tras la fase V3.

---

## Objetivo

Purgar el código de defectos, incoherencias y restos sin uso detectados en la auditoría, **sin cambiar comportamiento visible** de la app (POS, carrito, login, CRUD, Fin de Día, SEO). Cada corrección se hace por fase y se verifica que no introduce regresiones.

---

## Fase 13 — Errores / Bugs (Prioridad Alta)

| # | Error | Estado Actual | Solución Propuesta | Esfuerzo |
|---|-------|---------------|--------------------|----------|
| 13.1 | **`session_regenerate_id()` antes de `session_start()`** | `index.php:21-29` llama a `session_regenerate_id()` cuando la sesión aún no está activa; PHP emite warning y, en la práctica, la regeneración no ocurre | Mover la regeneración **después** de `session_start()` y ejecutarla solo en el inicio de sesión (no en cada petición), manteniendo `cookie_httponly`/`use_only_cookies`/`use_strict_mode` | Bajo |
| 13.2 | **Credenciales BD commiteadas** | `config/database.php:18` contiene la contraseña real de la BD como fallback en un archivo del repo | Quitar el fallback con credenciales; leer exclusivamente de `.env` (o forzar `APP_ENV`/variables de hosting). Añadir `database.php` si se precisa o documentar el `.env` en hosting | Bajo |
| 13.3 | **HTML inválido en el footer** | `layout_footer.php:21-25`: un `<li>` suelto dentro de `<div class="d-flex">` (sin `<ul>`) pegando el botón de soporte al bloque de redes | Convertir el botón "Contactar con soporte" en un elemento válido (`<div>` o moverlo a una lista/fila propia), conservando su comportamiento | Bajo |
| 13.4 | **Fuga de info + riesgo XSS en mensajes** | `CarritoController::confirmarPedido()` devuelve `$e->getMessage()` del servidor al cliente y `main.js` lo inserta con `innerHTML` | Devolver siempre un mensaje genérico seguro (guardar el detalle del error en `error_log`), escapar cualquier texto antes de insertarlo en el DOM | Medio |

## Fase 14 — Incongruencias (Prioridad Media)

| # | Incongruencia | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------------|---------------|--------------------|----------|
| 14.1 | **Footer no coincide con el diseño acordado** | En disco es `col-lg-6` / `col-6 col-lg-3` / `col-6 col-lg-3`; se acordó Marca 5 / Legal 2 / Horario 5 | Revisar estado final del footer (local vs hosting) y dejarlo en la `col-lg-5` / `col-6 col-lg-2` / `col-6 col-lg-5` consensuada, sin restos de la columna Contacto | Bajo |
| 14.2 | **Texto del botón de confirmar, duplicado y distinto** | `layout_footer.php:142` → "Confirmar Pedido"; `main.js:397` restaura "Ver y Confirmar Pedido" | Unificar el texto del botón en un único literal (p. ej. "Ver y Confirmar Pedido") tanto en el HTML inicial como en los fallos/éxitos del JS | Bajo |
| 14.3 | **CSS muerto sobre un `<a>` inexistente** | `style.css:41,51` apunta a `#btn-ver-pedido-final a`, pero el elemento ahora es `<button>` (`#btn-ver-pedido-final-btn`); la transición/hover del botón final no aplica | Reapuntar los selectores al botón real (`#btn-ver-pedido-final-btn`) o unificar regla con `#btn-ver-pedido`, para no perder la animación al hacer hover | Bajo |
| 14.4 | **`obtenerUrlImagen()` es una función identidad** | `config/helpers.php:78-86`: los dos `return` devuelven el mismo valor sin transformar | Simplificar: un único `return $imagen;` (o eliminar el helper y usar `$imagen` directamente en las vistas), evitando falsa abstracción | Bajo |
| 14.5 | **Lógica de ticket duplicada** | `PosController::ticketHtml()` y el render inicial de `modo_caja.php:96-126` generan el mismo HTML del ticket por separado | Una única función PHP que emita el ticket (con comentario/para llevar) usada tanto en el render inicial como en las respuestas AJAX | Medio |
| 14.6 | **Datos del local duplicados** | `inicio.php:43-55` hardcodea dirección, teléfono, email y redes que ya viven en `config/settings.php` | Sustituir por lectura de `$settings` en `inicio.php` (una sola fuente de verdad) | Bajo |
| 14.7 | **Dos métodos casi idénticos** | `respuestaCarrito()` y `obtenerCarrito()` en `CarritoController.php` calculan count/total/cantidades duplicando lógica | Unificar en un único método privado que devuelva el agregado, y que ambos endpoints lo reutilicen | Bajo |

## Fase 15 — Código Muerto / Residual (Prioridad Baja)

| # | Código Muerto | Dónde | Solución Propuesta | Esfuerzo |
|---|--------------|-------|--------------------|----------|
| 15.1 | **Reloj `#current-date`** | `main.js:10-21` — el elemento no existe en ningún template | Eliminar el bloque del reloj (o añadir el elemento si se quiere la fecha en la UI) | Bajo |
| 15.2 | **Handler `.btn-add-cart`** | `main.js:47-89` — ninguna etiqueta usa esa clase (quedó solo en el PRD) | Eliminar el handler (y documentar la desaparición del patrón en el PRD) | Bajo |
| 15.3 | **`$qr_src` sin uso + API descontinuada** | `generar_qrs.php:55` apunta a `chart.googleapis.com` (servicio dado de baja) y la variable no se usa | Eliminar `$qr_src` y la URL de Google Charts; el QR ya se dibuja con la librería `qrcode` en canvas | Bajo |
| 15.4 | **`fetch('vaciarCarrito')` redundante** | `main.js:386` — el servidor ya vació mesa y sesión en `confirmarPedido()`; además el endpoint hace `header("Location")` | Eliminar la llamada; si se quiere limpiar el estado local, ajustar badges/steppers con la respuesta ya recibida | Bajo |
| 15.5 | **Línea comentada sin contexto** | `main.js:155` | Eliminar | Bajo |
| 15.6 | **Botón superior ocultado pero con JS activo** | `#btn-ver-pedido` (listar) con `display:none !important`, aunque el JS sigue calculando rect y badges | Decidir: o restaurarlo visible o eliminar su markup y dejar el cerebro en los botones flotante/final/drawer | Medio |

---

## Plan de Fases

```
Fase 13 (Errores) → Fase 14 (Incongruencias) → Fase 15 (Código muerto)
```

Cada fase elimina superficialidad antes de pasar a la siguiente; dentro de cada fase el orden mostrado es el sugerido (por riesgo/impacto). No se avanza hasta terminar la anterior.

---

## Criterios de Aceptación Generales

- La sesión se regenera correctamente (solo tras login) y sin warnings en el log PHP
- No quedan credenciales ni datos sensibles en el código fuente del repo
- `php -l` pasa en todos los archivos PHP tocados; no hay warnings de HTML (validación de `layout_footer.php` sin `<li>` huérfano)
- No hay llamadas a servicios externos caídos (Google Charts eliminado)
- El comportamiento visible de la app es **idéntico** al anterior en: POS/modo caja, carrito por mesa, confirmación de pedido, login 16 h, CRUD de productos y Fin de Día
- `main.js` y `style.css` no contienen selectores hacia elementos inexistentes (ruido eliminado)

---

## Notas Técnicas

- **13.1:** el bloque de `session_regenerate_id` debe ir tras `session_start()` (`index.php:29`) y ejecutarse únicamente en el `if` de login válido (junto a `$_SESSION['login_time']`).
- **16.1 (futuro, en PRD_mejoras):** centralizar la respuesta agregada del carrito para que `respuestaCarrito`/`obtenerCarrito` compartan código.
- **Verificación:** tras cada fase, subir los archivos afectados al hosting real (`buengustopaisa.atwebpages.com`) y comprobar con Ctrl+F5.