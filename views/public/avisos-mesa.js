(() => {
    const list = document.getElementById('caja-avisos-lista');
    if (!list) return;
    const status = document.getElementById('caja-avisos-estado');
    const refresh = document.getElementById('caja-avisos-actualizar');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let loading = false, signature = '';
    async function load() {
        if (loading) return;
        loading = true;
        refresh.disabled = true;
        try {
            const response = await fetch('index.php?action=mesa_api&op=pendientes', {cache:'no-store',signal:AbortSignal.timeout(8000)});
            const data = await response.json();
            if (!response.ok || !data.success || !Array.isArray(data.avisos)) throw new Error(data.error || 'No se pudieron consultar los avisos.');
            const next = JSON.stringify(data.avisos);
            if (next !== signature) {
                signature = next;
                list.replaceChildren();
                for (const aviso of data.avisos) {
                    const card = document.createElement('article'); card.className = 'caja-aviso';
                    const text = document.createElement('p');
                    text.textContent = aviso.label + ' · ' + (aviso.type === 'cuenta' ? 'Solicita la cuenta' : 'Está llamando al camarero');
                    const time = document.createElement('time'); time.dateTime = aviso.created;
                    time.textContent = new Date(aviso.created).toLocaleTimeString('es-ES', {timeZone:'Europe/Madrid',hour:'2-digit',minute:'2-digit'});
                    text.append(time);
                    const done = document.createElement('button'); done.type = 'button'; done.className = 'btn btn-dark btn-sm'; done.textContent = 'Marcar atendido';
                    done.addEventListener('click', async () => {
                        done.disabled = true;
                        try {
                            const r = await fetch('index.php?action=mesa_api&op=atender', {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({id:aviso.id,source:aviso.source}),signal:AbortSignal.timeout(10000)});
                            const d = await r.json();
                            if (!r.ok || !d.success) throw new Error(d.error || 'No se pudo atender el aviso.');
                            await load();
                        } catch (err) { status.textContent = err.message; }
                        finally { done.disabled = false; }
                    });
                    card.append(text, done); list.append(card);
                }
            }
            document.getElementById('caja-avisos-total').textContent = data.avisos.length;
            status.textContent = data.avisos.length ? 'Solicitudes pendientes · actualización cada 5 s' : 'No hay avisos pendientes · actualización cada 5 s';
        } catch (err) { status.textContent = 'Avisos sin actualizar. ' + err.message; }
        finally { loading = false; refresh.disabled = false; }
    }
    refresh.addEventListener('click', load);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) load(); });
    window.addEventListener('online', load);
    setInterval(() => { if (!document.hidden) load(); }, 5000);
    load();
})();
