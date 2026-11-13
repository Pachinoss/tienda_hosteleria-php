(() => {
    const grid = document.getElementById('pos-paneles');
    if (!grid) return;

    const body = document.body;
    const storageKey = 'localqr.ajustes-caja.v1';
    const theme = document.getElementById('pos-theme');
    const color = document.getElementById('pos-theme-color');
    const colorField = document.getElementById('pos-custom-color');
    const switches = [...document.querySelectorAll('[data-pos-habilitar]')];
    const panels = new Map([...grid.querySelectorAll('[data-pos-panel]')].map(panel => [panel.dataset.posPanel, panel]));
    const editorBar = document.getElementById('pos-editor-bar');
    const modal = document.getElementById('modalAjustes');
    const settingsButton = document.querySelector('[data-bs-target="#modalAjustes"]');
    const geometry = window.LocalQRLayout;
    const keys = [...panels.keys()];
    const defaultLayout = () => geometry.defaults(grid.clientWidth < 700);
    const validLayout = value => geometry.migrate(value, keys);
    const colors = { verde: '#183c32', azul: '#143c62', negro: '#17191c', amarillo: '#725012' };
    const lightening = [0, .28, .55, .82];
    function readSettings() {
        let saved;
        try { saved = JSON.parse(localStorage.getItem(storageKey)); } catch { saved = null; }
        return {
            theme: [...theme.options].some(option => option.value === saved?.theme) ? saved.theme : 'predeterminado',
            color: /^#[\da-f]{6}$/i.test(saved?.color || '') ? saved.color : colors.verde,
            disabled: Array.isArray(saved?.disabled) ? switches.map(input => input.dataset.posHabilitar).filter(key => saved.disabled.includes(key)) : [],
            layout: validLayout(saved?.layout)
        };
    }

    const settings = readSettings();
    let draft = null;
    let gesture = null;
    let selected = null;
    const frames = new Map();

    function saveSettings() {
        try { localStorage.setItem(storageKey, JSON.stringify(settings)); return true; }
        catch { return false; }
    }

    function rgb(hex) {
        return [1, 3, 5].map(offset => Number.parseInt(hex.slice(offset, offset + 2), 16));
    }

    function mix(start, end, ratio) {
        const endChannels = rgb(end);
        return '#' + rgb(start).map((channel, i) => Math.round(channel + (endChannels[i] - channel) * ratio).toString(16).padStart(2, '0')).join('');
    }

    function luminance(hex) {
        const [r, g, b] = rgb(hex).map(channel => {
            const s = channel / 255;
            return s <= .04045 ? s / 12.92 : ((s + .055) / 1.055) ** 2.4;
        });
        return .2126 * r + .7152 * g + .0722 * b;
    }

    function contrast(a, b) {
        const la = luminance(a), lb = luminance(b);
        return (Math.max(la, lb) + .05) / (Math.min(la, lb) + .05);
    }

    function readable(background, preferred) {
        if (preferred && contrast(background, preferred) >= 4.5) return preferred;
        if (contrast(background, '#161616') >= 4.5) return '#161616';
        return contrast(background, '#ffffff') >= contrast(background, '#000000') ? '#ffffff' : '#000000';
    }

    function applyTheme() {
        colorField.hidden = settings.theme !== 'personalizado';
        if (settings.theme === 'predeterminado') {
            delete body.dataset.posTheme;
            for (const property of Array.from(body.style)) {
                if (property.startsWith('--pos-')) body.style.removeProperty(property);
            }
            return;
        }
        const [family, shade] = settings.theme.split('-');
        const base = family === 'personalizado' ? settings.color : colors[family];
        const background = mix(base, '#ffffff', lightening[Number(shade) || 0]);
        const dark = luminance(background) < .23;
        const surface = mix(background, '#ffffff', dark ? .07 : .38);
        const raised = mix(background, '#ffffff', dark ? .13 : .62);
        const accent = mix(base, dark ? '#ffffff' : '#000000', dark ? .58 : .16);
        const preferred = family === 'verde' ? '#e6e6e6' : '#ffffff';
        const text = readable(surface, preferred);
        const accentHover = mix(accent, readable(accent), .12);
        const vars = {
            bg: background, surface, raised, accent, text,
            'bg-text': readable(background, preferred), 'raised-text': readable(raised, preferred),
            'on-accent': readable(accent), 'accent-hover': accentHover, 'on-hover': readable(accentHover),
            line: mix(surface, text, .30), focus: readable(surface),
            success: readable(raised, dark ? '#acf2b8' : '#146332'),
            danger: readable(raised, dark ? '#ffd0ca' : '#8a1e15')
        };
        for (const [name, value] of Object.entries(vars)) body.style.setProperty(`--pos-${name}`, value);
        body.dataset.posTheme = settings.theme;
    }

    function applyButtons() {
        body.dataset.posOff = settings.disabled.join(' ');
        const addOff = settings.disabled.includes('agregar');
        grid.querySelectorAll('.btn-add-caja').forEach(card => {
            if (addOff) {
                card.setAttribute('aria-disabled', 'true');
                card.tabIndex = -1;
            } else {
                card.removeAttribute('aria-disabled');
                card.removeAttribute('tabindex');
            }
        });
    }

    function limits() {
        return [Math.min(140, grid.clientWidth / 3) / Math.max(1, grid.clientWidth), Math.min(120, grid.clientHeight / 3) / Math.max(1, grid.clientHeight)];
    }

    function select(key) {
        selected = key;
        panels.forEach((panel, id) => panel.style.zIndex = id === key ? '2' : '1');
        frames.forEach((frame, id) => { frame.style.zIndex = id === key ? '22' : '20'; frame.classList.toggle('pos-frame-selected', id === key); });
    }

    function applyLayout() {
        const layout = draft || settings.layout || defaultLayout();
        const [minW, minH] = limits();
        for (const key of keys) {
            const r = geometry.fit(layout.rects[key], minW, minH);
            for (const target of [panels.get(key), frames.get(key)].filter(Boolean)) {
                target.style.left = (r.x * grid.clientWidth + 4) + 'px';
                target.style.top = (r.y * grid.clientHeight + 4) + 'px';
                target.style.width = Math.max(1, r.w * grid.clientWidth - 8) + 'px';
                target.style.height = Math.max(1, r.h * grid.clientHeight - 8) + 'px';
            }
        }
    }

    function announce(key) {
        const r = draft.rects[key];
        document.getElementById('pos-layout-status').textContent = panels.get(key).dataset.panelLabel + ': ancho ' + Math.round(r.w * 100) + ' %, alto ' + Math.round(r.h * 100) + ' %.';
    }

    function endGesture(restore = false) {
        if (!gesture) return;
        if (restore && draft) draft.rects[gesture.key] = gesture.before;
        const { target, pointerId } = gesture;
        gesture = null;
        if (target.hasPointerCapture(pointerId)) target.releasePointerCapture(pointerId);
        body.classList.remove('pos-arrastrando');
        applyLayout();
    }

    function startGesture(event, key, edge) {
        if (!draft || (event.pointerType === 'mouse' && event.button !== 0)) return;
        event.preventDefault();
        select(key);
        event.currentTarget.focus({ preventScroll: true });
        gesture = { key, edge, x: event.clientX, y: event.clientY, before: { ...draft.rects[key] }, target: event.currentTarget, pointerId: event.pointerId };
        event.currentTarget.setPointerCapture(event.pointerId);
        body.classList.add('pos-arrastrando');
    }

    function keyboard(event, key, edge) {
        if (!draft || !['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key)) return;
        event.preventDefault(); select(key);
        const pixels = event.altKey ? 1 : 10;
        const dx = (event.key === 'ArrowRight' ? pixels : event.key === 'ArrowLeft' ? -pixels : 0) / Math.max(1, grid.clientWidth);
        const dy = (event.key === 'ArrowDown' ? pixels : event.key === 'ArrowUp' ? -pixels : 0) / Math.max(1, grid.clientHeight);
        const [minW, minH] = limits();
        const action = edge === 'move' && event.shiftKey ? 'se' : edge;
        draft.rects[key] = geometry.change(draft.rects[key], action, dx, dy, minW, minH);
        applyLayout(); announce(key);
    }

    for (const [key, panel] of panels) {
        const frame = document.createElement('div');
        frame.className = 'pos-edit-frame'; frame.hidden = true;
        frame.dataset.posFrame = key;
        const handle = document.createElement('div');
        handle.className = 'pos-panel-handle'; handle.tabIndex = 0;
        handle.setAttribute('role', 'button');
        handle.setAttribute('aria-label', 'Mover ' + panel.dataset.panelLabel);
        handle.setAttribute('aria-describedby', 'pos-edit-help');
        handle.textContent = panel.dataset.panelLabel;
        handle.addEventListener('pointerdown', e => startGesture(e, key, 'move'));
        handle.addEventListener('keydown', e => keyboard(e, key, 'move'));
        frame.append(handle);
        const names = { n:'arriba', s:'abajo', e:'derecha', w:'izquierda', ne:'esquina superior derecha', nw:'esquina superior izquierda', se:'esquina inferior derecha', sw:'esquina inferior izquierda' };
        for (const [edge, name] of Object.entries(names)) {
            const grip = document.createElement('div');
            grip.className = 'pos-resize-grip pos-resize-' + edge;
            grip.tabIndex = 0; grip.dataset.resize = edge;
            grip.setAttribute('role', 'button');
            grip.setAttribute('aria-label', 'Ajustar ' + panel.dataset.panelLabel + ' desde ' + name);
            grip.setAttribute('aria-describedby', 'pos-edit-help');
            grip.addEventListener('pointerdown', e => startGesture(e, key, edge));
            grip.addEventListener('keydown', e => keyboard(e, key, edge));
            frame.append(grip);
        }
        frame.addEventListener('pointermove', event => {
            if (!gesture || event.pointerId !== gesture.pointerId) return;
            const [minW, minH] = limits();
            draft.rects[key] = geometry.change(gesture.before, gesture.edge,
                (event.clientX - gesture.x) / Math.max(1, grid.clientWidth), (event.clientY - gesture.y) / Math.max(1, grid.clientHeight), minW, minH);
            applyLayout();
        });
        frame.addEventListener('pointerup', () => { if (gesture) { announce(key); endGesture(); } });
        frame.addEventListener('pointercancel', () => endGesture(true));
        frame.addEventListener('lostpointercapture', () => endGesture());
        frames.set(key, frame); grid.append(frame);
        panel.addEventListener('pointerdown', () => { if (!draft) select(key); });
        panel.addEventListener('focusin', () => { if (!draft) select(key); });
    }

    function setEditing(editing) {
        endGesture();
        body.classList.toggle('pos-edicion', editing);
        editorBar.hidden = !editing;
        settingsButton.disabled = editing;
        panels.forEach((panel, key) => { panel.inert = editing; frames.get(key).hidden = !editing; });
        requestAnimationFrame(applyLayout);
        if (!editing) settingsButton.focus();
    }

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && gesture) { event.preventDefault(); endGesture(true); }
    });
    document.getElementById('pos-layout-edit').addEventListener('click', () => {
        draft = validLayout(settings.layout) || defaultLayout();
        const dialog = bootstrap.Modal.getInstance(modal);
        modal.addEventListener('hidden.bs.modal', () => {
            setEditing(true);
            frames.get(selected || keys[0]).querySelector('.pos-panel-handle').focus();
        }, { once: true });
        dialog.hide();
    });
    document.getElementById('pos-layout-reset').addEventListener('click', () => { if (draft) { endGesture(); draft = defaultLayout(); applyLayout(); } });
    document.getElementById('pos-layout-cancel').addEventListener('click', () => { endGesture(); draft = null; setEditing(false); });
    document.getElementById('pos-layout-save').addEventListener('click', () => {
        if (!draft) return;
        endGesture();
        const anterior = settings.layout;
        settings.layout = structuredClone(draft);
        if (!saveSettings()) {
            settings.layout = anterior;
            document.getElementById('pos-layout-status').textContent = 'No se pudo guardar. Permite el almacenamiento local del navegador o cancela para conservar la distribución anterior.';
            return;
        }
        draft = null; setEditing(false);
        document.getElementById('pos-layout-status').textContent = 'Distribución guardada en este navegador.';
    });
    if (typeof ResizeObserver !== 'undefined') new ResizeObserver(() => { endGesture(); applyLayout(); }).observe(grid);
    else window.addEventListener('resize', () => { endGesture(); applyLayout(); });
    theme.value = settings.theme;
    color.value = settings.color;
    theme.addEventListener('change', () => { settings.theme = theme.value; applyTheme(); saveSettings(); });
    color.addEventListener('input', () => { settings.color = color.value; applyTheme(); saveSettings(); });
    switches.forEach(input => {
        input.checked = !settings.disabled.includes(input.dataset.posHabilitar);
        input.addEventListener('change', () => {
            settings.disabled = switches.filter(option => !option.checked).map(option => option.dataset.posHabilitar);
            applyButtons();
            saveSettings();
        });
    });

    applyTheme();
    applyButtons();
    applyLayout();
})();
