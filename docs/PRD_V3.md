# PRD V3: UX de Carta Digital, Carrito y SEO — nombre de tu local

**Versión:** 3.0
**Fecha:** 2026-08-08
**Estado:** Borrador para análisis
**Basado en:** Auditoría comparativa nombre de tu local vs sobreelcielo.last.shop (Last.app) — debilidades 2, 3, 4, 6, 7, 8 y 9

---

## Objetivo

Cerrar la brecha de experiencia de usuario frente a Last.app en la carta digital, sin perder las ventajas diferenciales actuales (POS integrado, carrito compartido por mesa, autogestión, sin dependencias externas). Esta versión cubre: stepper de cantidad, carrito lateral, búsqueda, SEO, barra sticky con scroll-spy, extras de pedido y formato de precio español.

### Mapa de mejoras (referencia a la auditoría)

| # Auditoría | Mejora | Fase en este PRD |
|-------------|--------|------------------|
| 2 | Stepper −/cantidad/+ en cada tarjeta | Fase 10 |
| 3 | Carrito lateral deslizante (drawer) | Fase 10 |
| 4 | Búsqueda de productos | Fase 10 |
| 7 | Barra sticky de categorías con scroll-spy | Fase 10 |
| 8 | Extras del pedido (comentario, para llevar, alérgenos) | Fase 11 |
| 6 | SEO / metadatos (meta, OG, Schema.org) | Fase 12 |
| 9 | Formato de precio español (3,80 €) | Fase 12 |

> La mejora 1 (personalización/modifiers) y la 5 (imágenes) quedan fuera de esta versión: la 1 se trata en un PRD propio por su complejidad y la 5 ya está planificada en PRD_V2 (Fase 4).

---

## Fase 10 — Carta Digital UX (Prioridad Alta)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| 10.1 | **Stepper de cantidad en tarjetas** | Botón "Añadir" agrega 1 unidad; cambiar cantidad obliga a ir al carrito (`listar.php:74`, `.btn-add-cart`) | El botón se convierte en un contador `− [cantidad] +` (como Last.app). `+` usa la acción AJAX `add` existente; `−` usa una nueva acción `quitar` (o reduce). La tarjeta muestra la cantidad real de ese producto en el carrito de la mesa; se refresca con el evento `carrito-actualizado` | Medio |
| 10.2 | **Carrito lateral deslizante** | El carrito es una página aparte (`action=verCarrito`); el botón flotante "Ver mi Pedido" solo enlaza | Panel fijo a la derecha que se desliza (transform translateX, transición 0.3s) al pulsar el badge/flotante. Contenido cargado por AJAX con `obtener_carrito` (ya existe). Botón flotante inferior muestra además el **total acumulado**. Se mantiene `verCarrito` como vista completa de respaldo | Medio |
| 10.3 | **Búsqueda de productos** | No hay buscador; solo filtros por categoría (`filtrarCatalogo`) | Input de búsqueda en la barra sticky que filtra en tiempo real por nombre y descripción, sin recargar (reutiliza el mismo mecanismo que `filtrarCatalogo`). Visible en desktop y móvil (en móvil, botón lupa que expande el campo, como Last.app) | Medio |
| 10.4 | **Barra sticky con scroll-spy** | Barra de categorías estática en flujo normal del documento | Hacer la barra `position: sticky; top: 0` con `z-index` alto y fondo sólido. Navegación por secciones por categoría con scroll continuo; `IntersectionObserver` resalta la categoría visible (scroll-spy); clic desplaza suavemente (`scroll-behavior: smooth`). La búsqueda (10.3) vive en esta misma barra | Medio |

## Fase 11 — Extras del Pedido (Prioridad Media-Alta)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| 11.1 | **Comentario para el personal** | Sin campo de comentario | Campo opcional "Comentario para el personal" (máx. 255) en el checkout; se muestra en el ticket del modo caja | Bajo |
| 11.2 | **Pedido para llevar** | Sin opción | Toggle "Para llevar" (activado por defecto según configuración del local, `qrPickup`); se persiste con el pedido | Bajo |
| 11.3 | **Alérgenos** | Sin información de alérgenos en productos | Columna `alergenos` en `productos`; badges pequeños al pie de la tarjeta y en el detalle; en el checkout, campo opcional "declara tus alergias" que se incluye en el comentario al personal | Medio |

**Persistencia (11.1–11.2):** nuevas columnas en `pedidos_mesas`:

```sql
ALTER TABLE pedidos_mesas
    ADD COLUMN comentario VARCHAR(255) NULL,
    ADD COLUMN para_llevar TINYINT(1) NOT NULL DEFAULT 0;
```

## Fase 12 — SEO y Formato de Precio (Prioridad Media)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| 12.1 | **SEO / metadatos** | Solo `<title>` genérico y viewport (`layout_header.php:33`) | En `layout_header.php`: `meta description`, `robots`, `theme-color` (amarillo de marca), `canonical`, Open Graph y Twitter Cards con imagen (logo, 1200x630) y JSON-LD `Schema.org Restaurant` (nombre, dirección, teléfono, horarios, geo). Título dinámico según `action`. Datos del local centralizados en un array de configuración | Bajo |
| 12.2 | **Formato de precio español** | `number_format($precio, 2)` con prefijo `€` (formato US) en `listar.php` y vistas públicas | Helper `formatoPrecio($n)` en `config/helpers.php`: `number_format($n, 2, ',', '.')` + sufijo `" €"`. Aplicar en todas las vistas públicas (listar, ver, carrito, ticket). Coherente con PDF/ESC-POS que ya usan `€ X,XX` | Bajo |

---

## Plan de Fases

```
Fase 10 (Carta UX) → Fase 11 (Checkout extras) → Fase 12 (SEO + precio)
```

Cada fase es prerrequisito de la siguiente. La 10.2 (drawer) depende de la 10.1 (cantidad por producto). No se avanza hasta terminar la anterior.

---

## Criterios de Aceptación Generales

- El stepper muestra cantidades **reales** del carrito compartido de la mesa (no solo del `$_SESSION` local del cliente)
- El panel lateral del carrito abre/cierra con transición fluida en desktop y móvil, y se cierra con tecla Escape y backdrop
- La búsqueda filtra en tiempo real sin recargar la página
- La barra sticky resalta la categoría visible durante el scroll
- Comentario y para llevar se persisten en BD y aparecen en el ticket del modo caja y en el informe Fin de Día
- Los alérgenos son opcionales: productos sin valor siguen funcionando sin errores
- Todas las vistas públicas muestran el precio con formato español `X,XX €`
- Las páginas comparten correctamente en redes sociales (meta OG funcionales) y expone Schema.org válido
- No se introducen regresiones de seguridad (CSRF, XSS, prepared statements)
- No se introducen regresiones en funcionalidad existente (POS, modo caja, login 16 h, carrito, CRUD, Fin de Día)

---

## Notas Técnicas

- **Cantidad por producto (10.1):** extender la respuesta de `add`/`quitar` para incluir `productos` con sus cantidades de la mesa, o consultar `obtener_carrito` al montar la vista y en cada `carrito-actualizado`.
- **Acción `quitar` (10.1):** nueva ruta AJAX en `CarritoController` (decrementa o elimina si llega a 0), con el mismo patrón CSRF/prepared statements que `add`.
- **Drawer (10.2):** panel `position: fixed; right: 0; top: 0; height: 100%; width: min(92vw, 380px); transform: translateX(100%)` + clase `.abierto`; backdrop semi-transparente; contenido HTML servido por `obtener_carrito`.
- **Scroll-spy (10.4):** `IntersectionObserver` con `rootMargin` y `threshold` sobre los `section` de categoría; desactivar el scroll-spy si la búsqueda está activa (se vuelve a filtrado por grid).
- **Alérgenos (11.3):** `ALTER TABLE productos ADD COLUMN alergenos VARCHAR(200) NULL`; badges con icono tipo `@`/etiqueta corta (p. ej. "GL","LAC","FR") al pie de la tarjeta.
- **Configuración local (11.2, 12.1):** array `config/settings.php` con nombre, dirección, teléfono, horarios, geo, redes y `qrParaLlevar` (booleano) para alimentar footer, Schema.org y toggles sin duplicar datos.
- **Precio (12.2):** migrar todas las vistas a `formatoPrecio()`; verificar que el ticket del POS y el PDF/ESC-POS quedan coherentes.
- **Migraciones:** añadir los `ALTER TABLE` de las fases 10–11 al final de `migraciones.sql`.
