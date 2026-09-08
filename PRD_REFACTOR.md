# PRD: Refactorización y Corrección de Seguridad - nombre de tu local

**Versión:** 1.0  
**Fecha:** 2026-07-24  
**Estado:** Borrador para análisis

---

## Objetivo

Corregir vulnerabilidades de seguridad, enlaces rotos, y mejorar la mantenibilidad de la aplicación en fases progresivas, priorizando impacto vs. esfuerzo.

---

## Fase 0 — Crítico / Seguridad (Prioridad Máxima)

| # | Problema | Archivo | Impacto | Solución propuesta |
|---|----------|---------|---------|--------------------|
| 0.1 | Contraseña hardcodeada `1234` en texto plano | `index.php:5-6` | Alto - acceso no autorizado al panel admin | Mover a variable de entorno o archivo `.env` fuera del repo; usar `password_hash()`/`password_verify()` |
| 0.2 | Credenciales de BD en texto plano en el repo | `config/database.php` | Alto - exposición completa de la BD | Mover a `.env`; añadir `config.php` que cargue variables de entorno |
| 0.3 | XSS en vistas (imagen, nombre, descripción sin escapar) | `ver.php:5-8`, `borrar.php:5-6`, `detalle.php:5-9`, `modo_caja.php:227` | Medio - ejecución de scripts arbitrarios | Envolver todas las salidas con `htmlspecialchars()` |
| 0.4 | Access key de Web3Forms expuesta en cliente | `main.js:375` | Medio - terceros pueden usar la API key | Mover la lógica a un proxy server-side que reciba el formulario y reenvíe |
| 0.5 | `new Function()` en calculadora POS | `main.js:458` | Medio - ejecución remota de código | Reemplazar con parser matemático seguro o `eval` restringido |

## Fase 1 — Enlaces Rotos y Funcionalidad Muerta

| # | Problema | Archivo | Impacto | Solución propuesta |
|---|----------|---------|---------|--------------------|
| 1.1 | `via.placeholder.com` descontinuado | `listar.php:48`, `modo_caja.php:224`, `menu.php:7` | Bajo - imágenes placeholder no se ven | Usar placeholder local (base64 o imagen estática en `/public/img/`) |
| 1.2 | Rutas `role=cliente` no existen en el router | `views/cliente/menu.php`, `detalle.php` | Medio - vistas inaccesibles | Eliminar archivos huérfanos o implementar las rutas en `index.php` |
| 1.3 | Falta enlace `tel:` y `mailto:` | `inicio.php:49,53` | Bajo - el usuario no puede hacer clic | Envolver con `<a href="tel:...">` y `<a href="mailto:...">` |
| 1.4 | Assets SVG no referenciados | `views/public/img/*.svg` | Bajo - archivos huérfanos | Limpiar archivos no utilizados |

## Fase 2 — Bugs y Deuda Técnica

| # | Problema | Archivo | Impacto | Solución propuesta |
|---|----------|---------|---------|--------------------|
| 2.1 | Router incompleto (faltan acciones) | `index.php` (switch) | Medio - funcionalidad inaccesible | Mapear acciones faltantes o eliminar código muerto |
| 2.2 | Lógica frágil de `ob_start()`/`ob_end_clean()` | `modo_caja.php:7,174` | Medio - posibles "headers already sent" | Refactorizar separando lógica AJAX de la vista |
| 2.3 | `</div>` huérfano en `inicio.php:2` | `inicio.php:2` | Bajo - HTML inválido si `$mostrar_carrito=false` | Revisar condición de apertura/cierre del container |
| 2.4 | Polling de 300ms para badges del carrito | `listar.php:82-93` | Bajo - rendimiento subóptimo | Disparar evento personalizado después del fetch AJAX |
| 2.5 | Sin CSRF tokens en formularios | Todos los formularios | Bajo - vulnerabilidad a ataques CSRF | Añadir token CSRF generado por sesión |

## Fase 3 — Mejoras de UX y Mantenibilidad

| # | Problema | Archivo | Impacto | Solución propuesta |
|---|----------|---------|---------|--------------------|
| 3.1 | Sin logging de actividad del dueño | — | Medio - sin trazabilidad | Añadir tabla `log_actividad` y registrar CREATE/UPDATE/DELETE |
| 3.2 | Sin persistencia del carrito | Sesión PHP | Bajo - carrito volátil | Persistir en BD o localStorage |
| 3.3 | Sin manejo de errores amigable | Varios | Bajo - pantallas en blanco si falla BD | Añadir try-catch con mensajes user-friendly |
| 3.4 | Sin límite de cantidad/stock en carrito | `CarritoController.php` | Bajo | Añadir validación de cantidad máxima |
| 3.5 | Archivos huérfanos en el repo | `Estructura.md`, `todo.csv`, `productos BG.csv` | Muy bajo - ruido en el proyecto | Limpiar archivos innecesarios |

---

## Plan de fases

```
Fase 0 → Fase 1 → Fase 2 → Fase 3
(Crítico) (Rotas)  (Bugs)   (Mejoras)
```

Cada fase es prerrequisito de la siguiente. No se avanza a la siguiente hasta terminar la anterior.

---

## Criterios de aceptación generales

- No hay contraseñas ni claves en texto plano en el código fuente
- Todas las salidas HTML están escapadas con `htmlspecialchars()`
- No hay funciones `eval()` ni `new Function()` en producción
- Todos los enlaces internos funcionan (sin rutas rotas)
- Las imágenes placeholder se renderizan correctamente
- El HTML generado es semánticamente válido
- El carrito responde sin polling
- Las acciones del dueño quedan registradas
