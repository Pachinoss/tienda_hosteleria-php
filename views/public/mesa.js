(() => {
    const panel = document.getElementById('mesa-panel');
    if (!panel) return;
    const mensaje = document.getElementById('mesa-mensaje');
    panel.querySelectorAll('[data-mesa-aviso]').forEach(button => button.addEventListener('click', async () => {
        button.disabled = true;
        mensaje.textContent = 'Enviando tu solicitud…';
        try {
            if (panel.dataset.ops === '1') {
                if (!window.mesaOpsAviso) throw new Error('Espera a que se cargue la mesa.');
                await window.mesaOpsAviso(button.dataset.mesaAviso);
                mensaje.textContent = button.dataset.mesaAviso === 'cuenta' ? 'Hemos enviado tu solicitud de cuenta a caja.' : 'Hemos avisado al camarero. Enseguida te atenderemos.';
            } else {
                const response = await fetch('index.php?action=mesa_api&op=solicitar', {
                    method:'POST', headers:{'Content-Type':'application/json','X-CSRF-Token':panel.dataset.token},
                    body:JSON.stringify({mesa:Number(panel.dataset.mesa), tipo:button.dataset.mesaAviso}), signal:AbortSignal.timeout(10000)
                });
                const data = await response.json();
                if (!response.ok || !data.success) throw new Error(data.error || 'No se pudo confirmar el aviso.');
                mensaje.textContent = data.message;
            }
        } catch (error) { mensaje.textContent = error.message || 'No se pudo confirmar el aviso. Inténtalo de nuevo.'; }
        finally { button.disabled = false; }
    }));
    document.getElementById('mesa-google').addEventListener('click', () => {
        mensaje.textContent = 'Próximamente podrás dejarnos tu reseña en Google. Gracias por tu visita.';
    });
    const social = document.getElementById('mesa-social');
    document.getElementById('mesa-redes').addEventListener('click', () => social.showModal());
    document.getElementById('mesa-social-cerrar').addEventListener('click', () => social.close());
    document.getElementById('mesa-copiar').addEventListener('click', async () => {
        const text = document.getElementById('mesa-social-texto');
        const status = document.getElementById('mesa-social-estado');
        try { await navigator.clipboard.writeText(text.value); status.textContent = 'Texto copiado. Pégalo en tu historia de Instagram.'; }
        catch { text.focus(); text.select(); status.textContent = 'Mantén pulsado el texto o usa Ctrl+C para copiarlo.'; }
    });
})();
