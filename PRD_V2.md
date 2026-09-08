# PRD V2: Mejoras Competitivas — nombre de tu local vs Last.app

**Versión:** 2.0
**Fecha:** 2026-07-31
**Estado:** Borrador para análisis
**Basado en:** Comparativa con sobreelcielo.last.shop (plataforma Last.app)

---

## Objetivo

Evolucionar la aplicación para competir con soluciones SaaS como Last.app en experiencia de usuario, presentación visual y funcionalidades clave, manteniendo las ventajas diferenciales actuales (POS integrado, autogestión, carrito).

---

## Fase 4 — Imágenes y Presentación Visual (Prioridad Alta)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| 4.1 | **Subida de imágenes propia** | Solo URLs externas sin validación | Añadir `move_uploaded_file()` con validación de tipo/tamaño, almacenar en `views/public/img/productos/` | Medio |
| 4.2 | **Optimización automática de imágenes** | Las imágenes se sirven sin optimizar | Redimensionar a tamaño estándar (ej. 400x400) y convertir a webp con GD al subir | Medio |
| 4.3 | **Lazy loading + blur placeholder** | La página carga todas las imágenes al inicio | Usar `loading="lazy"` nativo + placeholder borroso inline (base64) o color sólido hasta que cargue | Bajo |
| 4.4 | **Rediseño del catálogo público** | Listado plano con Bootstrap genérico | Tarjetas con sombra suave, esquinas redondeadas, imagen destacada, badge de categoría con emoji, animación hover | Medio |
| 4.5 | **Imagen por defecto atractiva** | SVG genérico `sin_imagen.svg` | Diseñar placeholder visual más atractivo con icono de cámara y fondo agradable | Bajo |

## Fase 5 — UX de Carta Digital (Prioridad Alta)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| 5.1 | **QR dinámico por mesa** | No hay parámetro de mesa en URL pública | Añadir `?mesa=X` en la URL; generar códigos QR por mesa con `phpqrcode` o API externa | Medio |
| 5.2 | **Categorías con emojis** | Nombres de categoría sin iconos | Mapa categoría → emoji (ej. `desayunos` → ☕, `platos_principales` → 🍔, `postres` → 🍰) | Bajo |
| 5.3 | **Mostrar descripciones en tarjetas** | Solo se ven en vista detalle | Mostrar descripción truncada (2 líneas) en cada tarjeta del listado | Bajo |
| 5.4 | **Contador de cantidad en tarjetas** | Selector de cantidad solo en vista detalle | Añadir botón `+` / `-` inline en cada tarjeta del catálogo (como hace Last.app) | Medio |
| 5.5 | **Vista rápida de producto (modal)** | Redirección a `ver.php` para detalles | Modal con detalle del producto sin salir del listado | Medio |
| 5.6 | **Número de mesa visible en navbar** | No se muestra mesa activa | Si hay `?mesa=X`, mostrar "Mesa X" en la barra superior | Bajo |

## Fase 6 — Funcionalidades de Negocio (Prioridad Media-Alta)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| 6.1 | **Historial de pedidos** | Los pedidos se pierden al cobrar/liberar mesa | Nueva tabla `pedidos` y `pedido_detalles`; persistir al cobrar | Alto |
| 6.2 | **Pasarela de pago (Stripe)** | Botón "Confirmar Pedido" solo muestra mensaje | Integrar Stripe Checkout o Stripe Elements para cobro real | Alto |
| 6.3 | **Confirmación por WhatsApp** | Sin notificación al cliente | Botón "Enviar pedido por WhatsApp" que genera enlace `wa.me` con resumen del pedido | Bajo |
| 6.4 | **Control de stock/inventario** | Sin control de existencias | Añadir campo `stock` en `productos`; descontar al añadir al carrito; alertar si bajo stock | Medio |
| 6.5 | **Ticket resumen en PDF** | Sin generación de ticket | Generar PDF con resumen del pedido al cobrar (libro de facturación) | Medio |

## Fase 7 — Multilenguaje y Accesibilidad (Prioridad Media)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| 7.1 | **Sistema i18n básico** | Todo en español hardcoded | Array de traducciones en `config/lang/`; detectar `Accept-Language` o parámetro `?lang=en` | Medio |
| 7.2 | **Traducción al inglés** | No disponible | Traducir strings del menú público y del carrito | Bajo (una vez implementado i18n) |
| 7.3 | **Selector de idioma en navbar** | Sin selector | Dropdown con banderas para cambiar idioma | Bajo |
| 7.4 | **Meta tags OG y SEO** | Sin meta tags para redes sociales | Añadir Open Graph tags en header para compartir enlaces | Bajo |

## Fase 8 — Rendimiento y Escalabilidad (Prioridad Media)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| 8.1 | **Paginación en catálogo** | Carga todos los productos sin límite | Paginación con LIMIT/OFFSET o carga infinita con AJAX + Intersection Observer | Medio |
| 8.2 | **Caché de consultas** | Consulta BD en cada request | Cachear resultados de categorías y productos con `$_SESSION` o archivo temporal | Bajo |
| 8.3 | **Minificación de assets** | CSS y JS sin minificar | Minificar `style.css` y `main.js` (o integrar build step con esbuild/terser) | Bajo |
| 8.4 | **Compresión de imágenes existentes** | Sin optimización retroactiva | Script que redimensione y convierta a webp las imágenes ya subidas | Medio |

## Fase 9 — Administración y Mantenibilidad (Prioridad Baja)

| # | Mejora | Estado Actual | Solución Propuesta | Esfuerzo |
|---|--------|---------------|--------------------|----------|
| 9.1 | **Dashboard admin con estadísticas** | Sin panel resumen | Página de inicio admin con: total productos, pedidos hoy, ingresos del día, mesas ocupadas | Alto |
| 9.2 | **Reordenar productos por drag & drop** | Sin orden personalizado | Añadir campo `orden INT` en productos y UI de reordenación | Medio |
| 9.3 | **Categorías dinámicas (CRUD)** | Categorías hardcoded en array en `listar.php` | Tabla `categorias` con CRUD desde admin | Medio |
| 9.4 | **Exportar pedidos a CSV** | Sin exportación de datos | Botón "Exportar" que genera CSV de pedidos por rango de fechas | Bajo |
| 9.5 | **.env.example** | No existe | Crear `.env.example` con valores dummy para facilitar onboarding | Bajo |
| 9.6 | **Modo oscuro** | Sin soporte | CSS variables + `prefers-color-scheme` + toggle manual | Bajo |

---

## Plan de Fases

```
Fase 4 → Fase 5 → Fase 6 → Fase 7 → Fase 8 → Fase 9
(Visual)  (Carta)  (Negocio) (i18n)   (Rendim.) (Admin)
```

Cada fase es prerrequisito de la siguiente. No se avanza hasta terminar la anterior.

---

## Criterios de Aceptación Generales

- Las imágenes se suben, optimizan y sirven correctamente sin depender de servicios externos
- El catálogo público es visualmente equiparable o superior a una carta de Last.app
- Los códigos QR funcionales redirigen al menú con mesa pre-seleccionada
- Los pedidos se persisten en BD con todo su detalle
- Stripe (o WhatsApp) permite cobrar o confirmar pedidos reales
- El sistema funciona en español e inglés conmutable
- La carga de productos es paginada y no degrada el rendimiento
- El admin tiene visibilidad de datos clave (pedidos, ingresos, mesas)
- No se introducen regresiones en seguridad (CSRF, XSS, prepared statements)
- No se introducen regresiones en funcionalidad existente (POS, carrito, CRUD)

---

## Notas Técnicas

- **Subida de imágenes (4.1-4.2):** Usar `GD` (incluido en PHP) para redimensionar y convertir a webp. Almacenar ruta relativa en BD, no URL completa.
- **QR (5.1):** Usar `endroid/qr-code` (Composer) o generar con API de Google Charts (sin dependencias). Almacenar QR generado como PNG en `public/img/qr/`.
- **Pedidos (6.1):** Tabla `pedidos (id, mesa_id, total, estado, creado_en)` y `pedido_detalles (id, pedido_id, producto_id, nombre, precio_unitario, cantidad)`.
- **Stripe (6.2):** Stripe Checkout con `\Stripe\Checkout\Session`. Requiere Composer y cuenta Stripe. Usar webhooks para confirmar pago.
- **i18n (7.1):** Array plano en PHP: `$lang['es']['add_to_cart'] = 'Añadir al carrito'`. Selección por cookie/parámetro.
- **Paginación (8.1):** Parámetro `?pagina=N` con LIMIT 20 por página.
