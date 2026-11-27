# Panel QR de mesa

Los QR nuevos abren `index.php?action=mesa&mesa=N`. Los QR antiguos con
`action=listar&mesa=N` también abren el panel; el botón «Ver el menú» usa
`action=listar&carta=1&mesa=N`. El número de mesa en la navegación permite volver.

Instalar los avisos en la base configurada antes de desplegar:

```powershell
C:\xampp\php\php.exe database/migrate_avisos.php
```

La instalación añade `avisos_mesa` sin modificar pedidos ni ventas. No hay DDL
desde las peticiones web. La caja consulta avisos cada cinco segundos y permite
marcarlos como atendidos. Solicitudes pendientes del mismo tipo y mesa se agrupan,
incluso si llegan desde móviles diferentes. Pedir la cuenta no registra un cobro.

Con Operaciones activo, después de unirse al QR temporal se muestra el mismo
panel. Sus avisos usan el circuito de Operaciones y también aparecen en caja.

El botón de Google está habilitado y muestra «próximamente», sin enlace externo.
Configurar `redes.instagram` en `config/settings.php` con la URL confirmada del
restaurante. Si está vacío, se abre Instagram y se informa de que la cuenta del
local estará disponible próximamente. El cliente crea su historia en Instagram;
la web ofrece un texto para copiar y no publica en su nombre.

Pruebas: `php tests/mesa_cliente.php`. Para la integración HTTP en XAMPP local,
usar `MESA_TEST_MYSQL=1`: crea y elimina una base temporal con un nombre aleatorio,
usando el MySQL local de pruebas (`root` sin contraseña), sin cargar `.env`.
