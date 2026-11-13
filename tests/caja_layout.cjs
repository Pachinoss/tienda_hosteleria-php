const assert = require('node:assert/strict');
const layout = require('../views/public/caja-layout.js');
const keys = ['productos', 'pedido', 'mesas'];
const rect = { x: .2, y: .2, w: .4, h: .4 };
for (const edge of ['move', 'n', 's', 'e', 'w', 'ne', 'nw', 'se', 'sw']) {
    for (const dx of [-5, -.1, 0, .1, 5]) for (const dy of [-5, -.1, 0, .1, 5]) {
        const r = layout.change(rect, edge, dx, dy, .1, .1);
        assert(r.x >= 0 && r.y >= 0 && r.w >= .099999 && r.h >= .099999);
        assert(r.x + r.w <= 1.000001 && r.y + r.h <= 1.000001);
    }
}
assert.deepEqual(layout.change(rect, 'n', 0, -.1, .1, .1), { x: .2, y: .1, w: .4000000000000001, h: .5000000000000001 });
assert(layout.valid(layout.defaults(), keys));
assert(layout.valid(layout.defaults(true), keys));
assert.equal(layout.valid({ version: 2, rects: { productos: { x: 0, y: 0, w: NaN, h: 1 } } }, keys), null);
const legacy = { order: ['mesas', 'productos', 'pedido'], widths: { mesas: 2, productos: 6, pedido: 4 } };
const converted = layout.migrate(legacy, keys);
assert(converted && converted.rects.mesas.x === 0 && converted.rects.pedido.x > converted.rects.productos.x);
assert.equal(layout.migrate({ order: ['mesas','mesas','pedido'], widths: legacy.widths }, keys), null);
const saved = JSON.parse(JSON.stringify(converted));
assert.deepEqual(layout.valid(saved, keys), converted);
console.log('OK: movimiento y ocho bordes limitados al escritorio, tamaños mínimos, migración y persistencia.');
