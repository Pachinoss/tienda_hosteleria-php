# IA — Estado Actual del Proyecto

> Documento para pasar contexto a otra IA. Última actualización: 2026-07-24.

---

## 1. Estructura del proyecto

```
/
├── .env                  # Credenciales (BD, admin, Web3Forms) — NO SUBIR AL REPO
├── .gitignore
├── .htaccess             # Protege .env, logs/, config/, controllers/, models/
├── index.php             # Router principal + login
├── PRD_REFACTOR.md       # Documento de planificación original
├── IA.md                 # ← Este archivo
│
├── config/
│   ├── database.php      # Conexión PDO a MySQL — lee credenciales de .env
│   ├── helpers.php       # generarTokenCsrf(), validarTokenCsrf(), logActividad(), redirigirConError(), obtenerError()
│   └── load_env.php      # Cargador de .env (putenv + $_ENV)
│
├── controllers/
│   ├── CarritoController.php   # Carrito de compras (sesión + cookie persistente 30d)
│   ├── PosController.php       # Lógica AJAX del Modo Caja (separado de la vista)
│   └── productoController.php  # CRUD productos + logging + CSRF
│
├── models/
│   ├── MesaModel.php     # CRUD mesas (estado, total)
│   └── producto.php      # CRUD productos (con htmlspecialchars + strip_tags)
│
├── views/
│   ├── inicio.php        # Landing page (hero, sobre nosotros, contacto con tel/mail links)
│   ├── listar.php        # Catálogo público + vista admin (con filtros por categoría)
│   ├── ver.php           # Detalle de producto
│   ├── nuevo.php         # Formulario crear producto (protegido: login + CSRF)
│   ├── editar.php        # Formulario editar producto (protegido: login + CSRF)
│   ├── borrar.php        # Confirmar borrado (protegido: login + CSRF)
│   ├── login.php         # Login de dueño (con CSRF)
│   ├── modo_caja.php     # Vista del POS (sin lógica PHP, toda en PosController)
│   │
│   ├── cliente/
│   │   └── carrito.php   # Vista del carrito de compras
│   │
│   └── layouts/
│       ├── layout_header.php  # Navbar + flash messages + badge carrito
│       └── layout_footer.php  # Footer + modales (soporte, notificación)
│
└── public/
    └── img/
        ├── logoenpng.png       # Logo del restaurante
        ├── logo.png            # Logo alternativo
        └── sin_imagen.svg      # Placeholder para productos sin foto
```

---

## 2. Variables de entorno (`.env`)

```
DB_HOST="fdb1027.runhosting.com"
DB_NAME="4776966_dbtienda"
DB_USER="4776966_dbtienda"
DB_PASS="231988aA"

ADMIN_USER="dueño"
ADMIN_PASS="1234"

WEB3FORMS_KEY="2f6e93df-c573-4764-9783-0d0e8e8baa0f"
```

> ⚠️ **Crítico**: Este archivo está en `.gitignore`. Nunca subirlo al repositorio.

---

## 3. Resumen de cambios implementados

### Fase 0 — Seguridad (completada)

| # | Cambio | Archivos afectados |
|---|--------|-------------------|
| 0.1 | Credenciales admin movidas a `.env`, login con `hash_equals()` | `index.php`, `.env`, `config/load_env.php` (nuevo) |
| 0.2 | Credenciales BD movidas a `.env`, Database lee con `getenv()` | `config/database.php`, `.env` |
| 0.3 | XSS corregido: todas las salidas HTML con `htmlspecialchars()` | `ver.php`, `borrar.php`, `detalle.php` (eliminado), `listar.php`, `menu.php` (eliminado), `modo_caja.php` |
| 0.4 | Web3Forms key movida a `.env`, proxy server-side en `index.php?action=soporte` | `index.php`, `main.js`, `.env` |
| 0.5 | `new Function()` reemplazado por `safeEvalMath()` (parser recursivo) | `main.js` |

### Fase 1 — Enlaces rotos (completada)

| # | Cambio | Archivos afectados |
|---|--------|-------------------|
| 1.1 | `via.placeholder.com` reemplazado por `sin_imagen.svg` local | `listar.php`, `modo_caja.php`, creado `sin_imagen.svg` |
| 1.2 | Archivos `menu.php` y `detalle.php` eliminados (rutas `role=cliente` nunca implementadas) | `views/cliente/menu.php`, `views/cliente/detalle.php` |
| 1.3 | Teléfono y email convertidos en `<a href="tel:...">` y `<a href="mailto:...">` | `inicio.php` |
| 1.4 | SVGs no referenciados eliminados | `tiktok-outline-svgrepo-com.svg`, `logoensvg.svg`, `instagram.svg` |

### Fase 2 — Bugs y deuda técnica (completada)

| # | Cambio | Archivos afectados |
|---|--------|-------------------|
| 2.1 | Rutas `role=cliente` eliminadas junto con archivos muertos | — |
| 2.2 | `modo_caja.php` refactorizado: lógica AJAX extraída a `controllers/PosController.php` | `PosController.php` (nuevo), `modo_caja.php`, `index.php` |
| 2.3 | `</div>` condicional corregido en footer; `</div>` huérfano eliminado de inicio | `inicio.php`, `layout_footer.php` |
| 2.4 | Polling de 300ms reemplazado por evento `carrito-actualizado` | `main.js`, `listar.php` |
| 2.5 | CSRF tokens en formularios (login, nuevo, editar, borrar) + validación | `config/helpers.php` (nuevo), `login.php`, `nuevo.php`, `editar.php`, `borrar.php` |

### Fase 3 — Mejoras (completada)

| # | Cambio | Archivos afectados |
|---|--------|-------------------|
| 3.1 | Logging de actividad en `logs/actividad.log` para crear/editar/borrar | `config/helpers.php`, `productoController.php` |
| 3.2 | Carrito persiste 30 días en cookie `carrito_backup`, se restaura automáticamente | `CarritoController.php` |
| 3.3 | Flash messages de error con `redirigirConError()` + `obtenerError()` | `config/helpers.php`, `layout_header.php` |
| 3.4 | Límite de 99 unidades por producto en carrito | `CarritoController.php` |
| 3.5 | Archivos huérfanos eliminados | `Estructura.md`, `todo.csv`, `productos BG.csv` |

### Producción (añadido)

| # | Cambio | Archivos afectados |
|---|--------|-------------------|
| P.1 | `.htaccess` bloquea `.env`, `config/`, `controllers/`, `models/`, `logs/`, `.git` | `.htaccess` (nuevo) |
| P.2 | Sesión segura: `cookie_httponly=1`, `use_only_cookies=1`, `display_errors=0` | `index.php` |

---

## 4. Convenciones de código

- **PHP puro** — sin framework, sin Composer, sin dependencias externas
- **PDO** para todas las consultas SQL (prepared statements)
- **`htmlspecialchars()`** en TODAS las salidas HTML — nunca omitirlo
- **`require_once`** para includes (evita duplicados)
- **Snake Case** para variables PHP (`$url_imagen`, `$mesa_activa_id`)
- **camelCase** para funciones JS (`filtrarCatalogo`, `safeEvalMath`)
- **CSS**: prefijo `cat-`, `mesa-`, `calc-`, `ticket-`, `pos-`
- **Rutas**: todo pasa por `index.php?action=...` (un solo punto de entrada)
- **No hay `eval()` ni `new Function()`** — usar `safeEvalMath()` para cálculos

---

## 5. Decisiones de arquitectura

| Decisión | Motivo |
|----------|--------|
| `.env` en vez de base de datos para credenciales | Sin tabla de usuarios; solo 1 admin |
| `config/load_env.php` casero (sin phpdotenv) | Evitar dependencia externa (sin Composer) |
| Web3Forms como proxy server-side | Proteger access_key; no exponerla al cliente |
| POS: AJAX separado en `PosController` | Evitar `ob_start()`/`ob_end_clean()` frágil; evitar "headers already sent" |
| Carrito en sesión + cookie backup | Persistencia simple sin base de datos |
| CSRF casero con `random_bytes(32)` | Sin framework; lo mínimo necesario |
| Logging a archivo plano | Simple, sin tabla extra en BD |

---

## 6. Pendiente / Próximos pasos (no implementado)

- [ ] **Stripe/pasarela de pago** — hay un comentario `// apartir de aqui el sistema stripe(Saas)` en `main.js` línea 102, pero no hay implementación
- [ ] **Tabla de usuarios real** — reemplazar el login hardcodeado por usuarios en BD con `password_hash()`
- [ ] **Panel de histórico de pedidos** — actualmente el POS solo libera la mesa, no guarda histórico
- [ ] **Subida de imágenes** — actualmente se ingresa una URL; no hay upload de archivos
- [ ] **Modo oscuro / tema** — los layouts son fijos, no hay cambio de tema
- [ ] **Paginación del catálogo** — si hay muchos productos, la página crece sin control
- [ ] **Tests automatizados** — no hay tests (PHPUnit ni similares)

---

## 7. Cómo ejecutar

```bash
# Requisitos:
# - PHP 7.4+ con extensiones: pdo_mysql, curl, json, session
# - Servidor Apache con mod_rewrite (o cualquier servidor web)

# 1. Clonar el repo
git clone <repo> demo_hosteleria

# 2. Copiar .env de ejemplo
# (no hay .env.example, crear desde IA.md sección 2)

# 3. Base de datos
# Importar buen_gusto.sql o BG.sql en MySQL

# 4. Servir
cd demo_hosteleria
php -S localhost:8000
# o usar Apache apuntando al directorio
```
