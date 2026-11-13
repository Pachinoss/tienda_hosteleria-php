/* Geometría independiente del DOM para el escritorio de caja. */
((root) => {
    const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
    function fit(rect, minWidth = .05, minHeight = .05) {
        const w = clamp(rect.w, minWidth, 1), h = clamp(rect.h, minHeight, 1);
        return { x: clamp(rect.x, 0, 1 - w), y: clamp(rect.y, 0, 1 - h), w, h };
    }
    function change(rect, edge, dx, dy, minWidth, minHeight) {
        if (edge === 'move') return fit({ ...rect, x: rect.x + dx, y: rect.y + dy }, minWidth, minHeight);
        let left = rect.x, right = rect.x + rect.w, top = rect.y, bottom = rect.y + rect.h;
        if (edge.includes('w')) left = clamp(left + dx, 0, right - minWidth);
        if (edge.includes('e')) right = clamp(right + dx, left + minWidth, 1);
        if (edge.includes('n')) top = clamp(top + dy, 0, bottom - minHeight);
        if (edge.includes('s')) bottom = clamp(bottom + dy, top + minHeight, 1);
        return { x: left, y: top, w: right - left, h: bottom - top };
    }
    function defaults(narrow = false) {
        return { version: 2, rects: narrow ? {
            productos: { x: 0, y: 0, w: .64, h: .55 },
            mesas: { x: .64, y: 0, w: .36, h: .55 },
            pedido: { x: 0, y: .55, w: 1, h: .45 }
        } : {
            productos: { x: 0, y: 0, w: .5, h: 1 },
            pedido: { x: .5, y: 0, w: .33, h: 1 },
            mesas: { x: .83, y: 0, w: .17, h: 1 }
        } };
    }
    function valid(value, keys) {
        if (value?.version !== 2 || !value.rects) return null;
        const rects = {};
        for (const key of keys) {
            const r = value.rects[key];
            if (!r || !['x','y','w','h'].every(k => typeof r[k] === 'number' && Number.isFinite(r[k]))
                || r.x < 0 || r.y < 0 || r.w <= 0 || r.h <= 0 || r.x + r.w > 1.000001 || r.y + r.h > 1.000001) return null;
            rects[key] = fit(r);
        }
        return { version: 2, rects };
    }
    function migrate(value, keys) {
        const current = valid(value, keys);
        if (current) return current;
        if (!value || !Array.isArray(value.order) || value.order.length !== keys.length
            || new Set(value.order).size !== keys.length || !value.order.every(k => keys.includes(k))) return null;
        const total = value.order.reduce((sum, k) => sum + (Number(value.widths?.[k]) || 0), 0);
        if (total <= 0) return null;
        let x = 0;
        const rects = {};
        for (const key of value.order) {
            const w = Number(value.widths?.[key]) / total;
            if (!Number.isFinite(w) || w <= 0) return null;
            rects[key] = { x, y: 0, w, h: 1 }; x += w;
        }
        return valid({ version: 2, rects }, keys);
    }
    const api = { fit, change, defaults, valid, migrate };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    else root.LocalQRLayout = api;
})(typeof window === 'undefined' ? globalThis : window);
