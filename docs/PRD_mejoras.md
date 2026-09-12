# PRD Mejoras: Calidad, Robustez y Mantenimiento — nombre de tu local

**Versión:** 1.0
**Fecha:** 2026-08-12
**Estado:** Borrador para análisis
**Origen:** Recomendaciones de la auditoría de código (post PRD 4). Aquí se recogen **mejoras de diseño, robustez, accesibilidad y rendimiento** — no son bugs ni código muerto, sino refuerzos del código actual.

---

## Objetivo

Aumentar la calidad del código y la experiencia sin añadir funciones de negocio nuevas. Cada fase es independiente (se puede aplicar por separado) y no debe romper el comportamiento actual de la app.

---

## Fase M1 — Robustez y Seguridad (Prioridad Alta)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| M1.1 | **Proxy de soporte sin dependencia dura de cURL** | `index.php:175-189` usa `curl_init`/`curl_setopt_array`; si la extensión cURL no está en el hosting, el envío falla silenciosamente | Añadir fallback con `file_get_contents`/`stream_context` si cURL no está disponible; verificar respuesta de Web3Forms en ambos caminos | Medio |
| M1.2 | **CSRF en AJAX y logout** | El logout es por GET (`index.php:61`) y los endpoints AJAX del carrito/confirmar no validan token | Logout vía POST con token CSRF (o método POST); añadir token al cuerpo de los `fetch` de carrito/confirmar y validarlo con `validarTokenCsrf` | Medio |
| M1.3 | **Mensajes de error genéricos y escapados en JS** | `confirmarPedido` devuelve `$e->getMessage()` al cliente y `main.js` inserta errores/mensajes con `innerHTML` | En el servidor, errores genéricos (detalle solo en `error_log`); en el cliente, usar `escaparHtml()` (ya existe en el drawer) en todas las inserciones con `innerHTML` | Bajo |

## Fase M2 — Arquitectura / DRY (Prioridad Media)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| M2.1 | **Un único render del ticket POS** | `PosController::ticketHtml()` y el bloque inicial de `modo_caja.php:96-126` generan el mismo HTML por duplicado | Una sola función PHP emisora del ticket (con comentario/para llevar) usada en el render inicial y en las respuestas AJAX (`estado_pos`, `seleccionar_mesa`, `add_a_mesa`, `quitar_de_mesa`) | Medio |
| M2.2 | **Agregado del carrito centralizado** | `respuestaCarrito()` y `obtenerCarrito()` en `CarritoController` calculan lo mismo por separado | Un único método privado `agregadoCarrito()` que ambos endpoints reutilizan (count, total, cantidades, lista) | Bajo |
| M2.3 | **Una sola fuente de datos del local** | Dirección/teléfono/email/redes repetidos: `settings.php`, `inicio.php:43-55`, footer y JSON-LD | `inicio.php` y footer leen siempre de `$settings`; eliminar literales duplicados | Bajo |

## Fase M3 — Accesibilidad y UX (Prioridad Media)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| M3.1 | **Drawer accesible** | El carrito lateral se abre/cierra con `aria-hidden` y Escape, pero sin foco atrapado ni gestión del retorno de foco | Foco inicial al abrir, trampa de foco (Tab cíclico), `aria-modal="true"`, devolver el foco al elemento que abrió el drawer al cerrar | Medio |
| M3.2 | **Respetar `prefers-reduced-motion`** | Numerosas transiciones y desplazamiento suave (`smooth`) sin respetar la preferencia de movimiento reducido | `@media (prefers-reduced-motion: reduce)` que desactiva transiciones de `.btn`, `.card-producto`, drawer y `scroll-behavior: auto` | Bajo |
| M3.3 | **Anuncios `aria-live` para el carrito** | Badges y totals cambian sin anunciar el estado a lectores de pantalla | `aria-live="polite"` sobre el contador del carrito y el total del drawer | Bajo |

## Fase M4 — Rendimiento (Prioridad Media)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| M4.1 | **Polling solo con pestaña visible** | Two `setInterval` de 3 s (carrito y POS) corren aunque la pestaña esté en segundo plano | Pausar/reanudar con `document.visibilitychange`; en `modo_caja` el poll del cliente ya se auto-excluye (badge/total ausentes) pero conviene confirmarlo con una guarda única | Bajo |
| M4.2 | **Portada fija con fallback móvil** | `.portada-infinita` usa `background-attachment: fixed` (ignorado/limitado en iOS Safari y costoso en móvil) | Fallback en móviles: fondo que se desplaza con `scroll` pero con min-height 100vh (o convertir a `<img>` con `object-fit: cover`) | Medio |
| M4.3 | **Evitar recarga innecesaria del drawer** | Con el drawer abierto, cada poll de 3 s vuelve a llamar `renderDrawer()` (fetch) aunque no haya cambios | Rendir `renderDrawer()` solo si hay cambios (comparar total) o refrescar únicamente tras acción del usuario | Bajo |

## Fase M5 — Mantenimiento / Calidad (Prioridad Baja)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| M5.1 | **Script de verificación local** | La validación actual es manual (`php -l` + conteo de llaves con python3 porque no hay node) | Pequeño script (`scripts/verificar.sh`) que recorre PHP con `php -l`, valida balance de `main.js` y lista archivos modificados | Bajo |
| M5.2 | **Migraciones al día** | Los `ALTER TABLE` de comentario/para_llevar (V3) no constan en `migraciones.sql`; quedan referencias a `verCarrito`/`.btn-add-cart` en el PRD_V3 | Documentar las migraciones V3 en `migraciones.sql` y anotar en los PRD que `carrito.php` y `.btn-add-cart` ya no existen | Bajo |
| M5.3 | **Eliminar la falsa abstracción** | `obtenerUrlImagen()` devuelve la entrada sin transformar | Simplificar (solo `$imagen`) para que el código no sugiera lógica que no existe; si se prevé una URL base distinta en el futuro, documentar cuándo añadirla | Bajo |

---

## Plan de Fases

```
Fase M1 (Robustez/Seguridad) → Fase M2 (DRY) → Fase M3 (Accesibilidad)
                                      ↓
                          M4 (Rendimiento) → M5 (Mantenimiento)
```

M1 y M2 son independientes entre sí; M3/M4 se apoyan en que las fases 13–15 (PRD 4) ya estén aplicadas. Cada fase se valida por separado.

---

## Criterios de Aceptación Generales

- Ninguna fase cambia el comportamiento visible de la app (regresión cero en POS, carrito, confirmación, login, CRUD, Fin de Día)
- El soporte (M1.1) funciona tanto con cURL como sin él
- Los mensajes mostrados al cliente nunca exponen trazas internas ni ejecutan HTML sin escapar (M1.3)
- El drawer: foco atrapado + `aria-modal` + retorno de foco al cerrar (M3.1)
- Con `prefers-reduced-motion`, las animaciones se desactivan (M3.2)
- En segundo plano, no se ejecutan los polls de 3 s (M4.1)
- `php -l` pasa en todo; PRD y `migraciones.sql` quedan al día (M5)

---

## Notas Técnicas

- **M2.1:** tras la unificación, `estado_pos`, `seleccionar_mesa`, `add_a_mesa` y `quitar_de_mesa` devuelven exactamente el mismo HTML que hoy (sin cambios de vista).
- **M4.1:** guarda única tipo `if (document.hidden) return;` al inicio del callback de ambos `setInterval`.
- **M5.2:** la única referencia restante a `verCarrito`/`carrito.php` es documental (PRD_V3) — marcar como obsoleta.
- **Verificación:** subir los archivos afectados al hosting real (`buengustopaisa.atwebpages.com`) tras cada fase y probar con Ctrl+F5.