document.addEventListener('DOMContentLoaded', () => {
    const panel = document.getElementById('panel-servicio');
    if (!panel) return;
    const estado = document.getElementById('servicio-conexion');
    const filas = document.getElementById('servicio-filas');
    const boton = document.getElementById('servicio-actualizar');
    const umbral = document.getElementById('servicio-umbral');
    let snapshot = null;
    let pendiente = false;
    let desactualizado = false;
    let ultimaActualizacion = 0;
    try {
        const guardado = localStorage.getItem('localqr.servicio.umbral');
        if (['15', '30', '60'].includes(guardado)) umbral.value = guardado;
    } catch { /* La vista funciona sin almacenamiento local. */ }

    function render() {
        if (!snapshot) return;
        document.getElementById('servicio-ocupadas').textContent = snapshot.resumen.mesas_ocupadas;
        document.getElementById('servicio-cuentas').textContent = snapshot.resumen.cuentas_con_lineas;
        document.getElementById('servicio-unidades').textContent = snapshot.resumen.unidades;
        filas.replaceChildren();
        if (!snapshot.mesas.length) {
            const td = document.createElement('td');
            td.colSpan = 4;
            td.textContent = 'No hay mesas ocupadas ni líneas pendientes de cierre.';
            const tr = document.createElement('tr'); tr.append(td); filas.append(tr);
        }
        for (const mesa of snapshot.mesas) {
            const tr = document.createElement('tr');
            const minutos = mesa.antiguedad_segundos === null ? null : Math.floor(mesa.antiguedad_segundos / 60);
            const antigua = minutos !== null && minutos >= Number(umbral.value);
            if (!desactualizado && (mesa.revisar || antigua)) tr.classList.add('servicio-revisar');
            const situacion = mesa.revisar ? 'Revisar: figura libre con líneas pendientes'
                : mesa.lineas === 0 ? 'Ocupada · sin líneas pendientes' : 'Cuenta abierta';
            const antiguedad = minutos === null ? 'Sin registro pendiente' : minutos < 1 ? 'Menos de 1 min' : minutos + ' min';
            for (const texto of ['Mesa ' + mesa.numero, situacion, mesa.unidades, antiguedad + (antigua ? ' · revisar antigüedad' : '')]) {
                const td = document.createElement('td'); td.textContent = texto; tr.append(td);
            }
            filas.append(tr);
        }
    }

    function marcarError(mensaje) {
        desactualizado = true;
        estado.setAttribute('aria-live', 'polite');
        estado.dataset.conectado = 'false';
        panel.dataset.desactualizado = 'true';
        estado.textContent = mensaje + (snapshot ? ' Se conservan los últimos datos; no están actualizados.' : ' No hay datos disponibles.');
        render();
    }

    async function actualizar() {
        if (pendiente) return;
        pendiente = true;
        boton.disabled = true;
        const abortar = new AbortController();
        const temporizador = setTimeout(() => abortar.abort(), 8000);
        try {
            const response = await fetch('index.php?action=modo_caja&pos_action=panel_servicio', {cache: 'no-store', signal: abortar.signal, headers: {Accept: 'application/json'}});
            if (response.status === 401) { marcarError('La sesión de gestión ha caducado. Vuelve a acceder.'); return; }
            if (!response.ok) throw new Error('servicio_no_disponible');
            const data = await response.json();
            if (data.success !== true || !Array.isArray(data.mesas) || !data.resumen || !Number.isFinite(Date.parse(data.actualizado_en))) throw new Error('respuesta_invalida');
            snapshot = data;
            desactualizado = false;
            ultimaActualizacion = Date.now();
            panel.dataset.desactualizado = 'false';
            const hora = new Date(data.actualizado_en).toLocaleTimeString('es-ES', {timeZone: 'Europe/Madrid', hour: '2-digit', minute: '2-digit', second: '2-digit'});
            // El reloj visible cambia sin anunciar cada sondeo al lector de pantalla.
            const avisoAnterior = estado.dataset.conectado === 'true';
            estado.setAttribute('aria-live', avisoAnterior ? 'off' : 'polite');
            estado.textContent = 'Actualizado a las ' + hora + ' · actualización cada 10 s';
            estado.dataset.conectado = 'true';
            render();
        } catch {
            marcarError('No se pudo conectar con el servicio.');
        } finally {
            clearTimeout(temporizador);
            pendiente = false;
            boton.disabled = false;
        }
    }
    umbral.addEventListener('change', () => {
        try { localStorage.setItem('localqr.servicio.umbral', umbral.value); } catch { /* Opcional. */ }
        render();
    });
    boton.addEventListener('click', actualizar);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) actualizar(); });
    window.addEventListener('online', actualizar);
    window.addEventListener('offline', () => marcarError('Sin conexión.'));
    setInterval(() => {
        if (!document.hidden) actualizar();
        if (snapshot && Date.now() - ultimaActualizacion > 30000 && !desactualizado) marcarError('La actualización lleva más de 30 segundos sin confirmarse.');
    }, 10000);
    actualizar();
});
