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
    const template = document.getElementById('pos-panel-editor');

    const colors = { verde: '#183c32', azul: '#143c62', negro: '#17191c', amarillo: '#725012' };
    const lightening = [0, .28, .55, .82];
    const minWidth = { productos: 4, pedido: 4, mesas: 2 };
    const heights = { auto: '', baja: '24rem', media: '34rem', alta: '44rem' };
    const defaultLayout = () => ({
        order: ['productos', 'pedido', 'mesas'],
        widths: { productos: 6, pedido: 4, mesas: 2 },
        heights: { productos: 'auto', pedido: 'auto', mesas: 'auto' }
    });

    function validLayout(value) {
        if (!value || !Array.isArray(value.order) || value.order.length !== panels.size ||
            new Set(value.order).size !== panels.size || !value.order.every(key => panels.has(key))) return null;
        const layout = defaultLayout();
        layout.order = value.order.slice();
        for (const key of panels.keys()) {
            const width = value.widths?.[key];
            const height = value.heights?.[key];
            if (Number.isInteger(width) && width >= minWidth[key] && width <= 12) layout.widths[key] = width;
            if (Object.hasOwn(heights, height)) layout.heights[key] = height;
        }
        return layout;
    }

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
    let dragged = null;

    function saveSettings() {
        try { localStorage.setItem(storageKey, JSON.stringify(settings)); } catch { /* La caja sigue disponible si el navegador bloquea el almacenamiento. */ }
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

    function applyLayout() {
        const layout = draft || settings.layout || defaultLayout();
        grid.toggleAttribute('data-pos-custom-layout', !!(draft || settings.layout));
        for (const [index, key] of layout.order.entries()) {
            const panel = panels.get(key);
            if (grid.children[index] !== panel) grid.insertBefore(panel, grid.children[index] || null);
            panel.style.setProperty('--pos-span', layout.widths[key]);
            panel.style.setProperty('--pos-height', heights[layout.heights[key]]);
            const controls = panel.querySelector('.pos-panel-editor');
            controls.querySelector('[data-panel-width]').value = layout.widths[key];
            controls.querySelector('[data-panel-height]').value = layout.heights[key];
            controls.querySelector('[data-panel-move="-1"]').disabled = index === 0;
            controls.querySelector('[data-panel-move="1"]').disabled = index === layout.order.length - 1;
        }
    }

    function movePanel(key, nextIndex) {
        if (!draft || nextIndex < 0 || nextIndex >= draft.order.length) return;
        const index = draft.order.indexOf(key);
        if (index === nextIndex) return;
        draft.order.splice(index, 1);
        draft.order.splice(nextIndex, 0, key);
        applyLayout();
        panels.get(key).querySelector('[data-panel-handle]').focus({ preventScroll: true });
    }

    function clearDrag() {
        dragged = null;
        panels.forEach(panel => panel.classList.remove('pos-drop-target'));
    }

    for (const [key, panel] of panels) {
        const controls = template.content.firstElementChild.cloneNode(true);
        const handle = controls.querySelector('[data-panel-handle]');
        const width = controls.querySelector('[data-panel-width]');
        const height = controls.querySelector('[data-panel-height]');
        controls.querySelector('[data-panel-title]').textContent = panel.dataset.panelLabel;
        handle.tabIndex = -1;
        for (let columns = minWidth[key]; columns <= 12; columns++) {
            width.add(new Option(`${columns} / 12`, columns));
        }
        panel.prepend(controls);
        controls.addEventListener('click', event => {
            const button = event.target.closest('[data-panel-move]');
            if (draft && button) movePanel(key, draft.order.indexOf(key) + Number(button.dataset.panelMove));
        });
        width.addEventListener('change', () => { if (draft) { draft.widths[key] = Number(width.value); applyLayout(); } });
        height.addEventListener('change', () => { if (draft) { draft.heights[key] = height.value; applyLayout(); } });
        handle.addEventListener('dragstart', event => {
            if (!draft) { event.preventDefault(); return; }
            dragged = key;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', key);
        });
        handle.addEventListener('dragend', clearDrag);
        panel.addEventListener('dragover', event => {
            if (!draft || !dragged || dragged === key) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            panels.forEach(target => target.classList.toggle('pos-drop-target', target === panel));
        });
        panel.addEventListener('drop', event => {
            if (!draft || !dragged) return;
            event.preventDefault();
            movePanel(dragged, draft.order.indexOf(key));
            clearDrag();
        });
    }

    function setEditing(editing) {
        body.classList.toggle('pos-edicion', editing);
        editorBar.hidden = !editing;
        settingsButton.disabled = editing;
        panels.forEach(panel => {
            const controls = panel.querySelector('.pos-panel-editor');
            controls.hidden = !editing;
            controls.querySelector('[data-panel-handle]').draggable = editing;
            [...panel.children].filter(child => child !== controls).forEach(child => { child.inert = editing; });
        });
        applyLayout();
        if (!editing) settingsButton.focus();
    }

    document.getElementById('pos-layout-edit').addEventListener('click', () => {
        draft = validLayout(settings.layout) || defaultLayout();
        const dialog = bootstrap.Modal.getInstance(modal);
        modal.addEventListener('hidden.bs.modal', () => {
            setEditing(true);
            document.getElementById('pos-layout-save').focus();
        }, { once: true });
        dialog.hide();
    });
    document.getElementById('pos-layout-reset').addEventListener('click', () => { if (draft) { draft = defaultLayout(); applyLayout(); } });
    document.getElementById('pos-layout-cancel').addEventListener('click', () => { draft = null; clearDrag(); setEditing(false); });
    document.getElementById('pos-layout-save').addEventListener('click', () => {
        if (!draft) return;
        settings.layout = JSON.stringify(draft) === JSON.stringify(defaultLayout()) ? null : draft;
        saveSettings();
        draft = null;
        clearDrag();
        setEditing(false);
    });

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
