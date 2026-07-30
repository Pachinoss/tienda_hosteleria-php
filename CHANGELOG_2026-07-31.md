# Changelog — 31 Julio 2026

## PRD V2: Implementación Fase 4 y Fase 5 (parcial)

---

## F4 — Imágenes y Presentación Visual

### F4.1 — Subida de imágenes propia
- Creado directorio `views/public/img/productos/`
- Modificado `views/nuevo.php`: formulario cambió de `method="POST"` a `enctype="multipart/form-data"`, input de URL reemplazado por `input type="file"` + campo opcional de URL externa
- Modificado `views/editar.php`: mismo cambio de formulario + previsualización de imagen actual + campo oculto `imagen_actual`
- Modificado `controllers/productoController.php`:
  - `nuevo()`: procesa `$_FILES['imagen']` si se sube archivo, sino usa `$_POST['imagen_url']`
  - `editar()`: misma lógica + elimina imagen anterior del disco si se reemplaza
  - `borrar()`: elimina archivo de imagen del disco al borrar producto

### F4.2 — Optimización automática con GD
- Añadida función `procesarImagenSubida()` en `config/helpers.php`:
  - Valida tipo (JPG, PNG, WEBP, GIF, AVIF) y tamaño (máx 5MB)
  - Redimensiona a 400px de ancho manteniendo proporción
  - Convierte a WebP con calidad 80
  - Nombre único con timestamp + random

### F4.3 — Lazy loading
- Añadido `loading="lazy"` en todas las etiquetas `<img>` de:
  - `views/listar.php`
  - `views/ver.php`
  - `views/borrar.php`
  - `views/modo_caja.php`
  - `views/cliente/carrito.php`
  - `views/generar_qrs.php`

### F4.4 — Rediseño del catálogo público
- `views/listar.php`:
  - Nuevas tarjetas con clase `card-producto`
  - Efecto hover: elevación (translateY -4px) + sombra
  - Imagen con zoom suave (scale 1.05) al hover
  - Badge de categoría con emoji en esquina superior izquierda
- `views/public/style.css`:
  - Nuevas clases: `.card-producto`, `.card-img-wrapper`, `.badge-categoria`
  - Transiciones CSS para hover effects

### F4.5 — Imagen por defecto atractiva
- Rediseñado `views/public/img/sin_imagen.svg`: fondo con gradiente, icono de plato más elaborado, texto "Sin Imagen" + "Sube una foto del plato"

### F4 General
- Añadida función `obtenerUrlImagen()` en `config/helpers.php`: resuelve rutas locales vs URL externas vs placeholder
- Reemplazada lógica manual de URL de imagen en todas las vistas por `obtenerUrlImagen()`

---

## F5 — UX de Carta Digital

### F5.1 — QR dinámico por mesa
- `index.php`: detecta `$_GET['mesa']` y almacena en `$_SESSION['mesa_cliente']`
- `views/layouts/layout_header.php`:
  - Muestra "Mesa X" en navbar si hay mesa activa
  - Todos los enlaces (Inicio, Menú, Nosotros, Contacto, Carrito) preservan el parámetro mesa
- `views/layouts/layout_footer.php`: enlaces del footer preservan mesa
- `views/inicio.php`: botón "Ver Nuestra Carta" preserva mesa
- `views/listar.php`: botones "Ver" y "Ver mi Pedido" preservan mesa; botones "Añadir" incluyen `data-mesa`
- `views/cliente/carrito.php`: enlaces "Seguir Comprando", "Ver Menú", eliminar, vaciar preservan mesa
- `views/public/main.js`: AJAX add-to-cart incluye `mesa` en URL si está presente
- `controllers/CarritoController.php`: todas las redirecciones preservan `mesa`; método `add()` captura `$_GET['mesa']`
- `views/generar_qrs.php` — **nuevo**: genera códigos QR con Google Charts API para cada mesa, con enlace de descarga
- `index.php`: nueva ruta `?action=generar_qrs` (protegida, solo admin)

### F5.2 — Categorías con emojis
- `views/listar.php`: botones de filtro y badges de categoría con emojis (🍔☀️🥤🍹🍰🥖)

### F5.3 — Descripciones truncadas
- `views/listar.php`: truncado aumentado de 60 a 70 caracteres

### F5.6 — Número de mesa en navbar
- Implementado en `views/layouts/layout_header.php`: badge "Mesa X" en color warning antes de los links de navegación

---

## Entorno de Desarrollo Local

### Configuración
- Creado `.env` con credenciales locales (root, sin pass, puerto 3307)
- Creado `.env.example` como plantilla
- `config/database.php`: añadido soporte para `DB_PORT`, fallbacks apuntan a localhost
- `index.php`: `display_errors` activado solo para IPs locales (127.0.0.1, ::1)

### Scripts
- `setup.php` — **nuevo**: asistente de instalación vía web. Crea BD, tablas, datos semilla y directorio de uploads
- `start_db.sh` — **nuevo**: script bash para iniciar MariaDB de XAMPP en puerto 3307 con datadir temporal

### Base de datos local
- MariaDB 10.4 (XAMPP) corriendo en puerto 3307
- BD: `db_tienda`
- 10 productos de ejemplo + 8 mesas
- Login admin: `dueño` / `1234`

---

## Archivos modificados hoy

```
controllers/CarritoController.php
controllers/productoController.php
config/database.php
config/helpers.php
index.php
views/borrar.php
views/cliente/carrito.php
views/editar.php
views/generar_qrs.php          (NUEVO)
views/inicio.php
views/layouts/layout_footer.php
views/layouts/layout_header.php
views/listar.php
views/modo_caja.php
views/nuevo.php
views/public/img/sin_imagen.svg
views/public/main.js
views/public/style.css
views/ver.php
.env                            (NUEVO)
.env.example                    (NUEVO)
setup.php                       (NUEVO)
start_db.sh                     (NUEVO)
CHANGELOG_2026-07-31.md         (NUEVO - este archivo)
```
