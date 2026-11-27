// Ejecutado opcionalmente por mesa_cliente.php contra su servidor/base efímeros.
const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
const { chromium } = require(process.env.MESA_PLAYWRIGHT_PATH || 'playwright');
(async () => {
    const base = process.env.MESA_TEST_URL;
    assert(base?.startsWith('http://127.0.0.1:'), 'Requiere servidor efímero de pruebas');
    const browser = await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
    try {
        const client = await browser.newPage({viewport:{width:390,height:844}});
        const errors = [];
        client.on('pageerror', err => errors.push(err.message));
        if (process.env.MESA_OPS_INVITE) {
            await client.goto(base+'action=operaciones&invite='+process.env.MESA_OPS_INVITE);
            await client.getByRole('button',{name:'Unirme a la mesa',exact:true}).click();
            await client.locator('#mesa-panel:not([hidden])').waitFor();
            await client.getByRole('button',{name:'Llamar al camarero'}).click();
            await client.getByText('Hemos avisado al camarero.',{exact:false}).waitFor();
            await client.locator('#mesa-ver-menu').click();
            await client.getByRole('button',{name:'Volver al panel de mi mesa'}).click();
            await client.locator('#mesa-panel:not([hidden])').waitFor();
            assert.equal(await client.locator('#mesa-numero').textContent(),'Mesa 7');
            assert.deepEqual(errors,[]);
            console.log('OK: QR temporal, bienvenida de Operaciones, aviso y navegación de carta en móvil.');
            return;
        }
        await client.goto(base+'action=mesa&mesa=7', {waitUntil:'networkidle'});
        await client.locator('#mesa-google').click();
        assert.match(await client.locator('#mesa-mensaje').innerText(), /Próximamente/);
        assert.equal(await client.locator('#mesa-google').isEnabled(), true);
        await client.locator('#mesa-redes').click();
        assert.equal(await client.locator('#mesa-social').evaluate(n=>n.open), true);
        assert.equal(await client.getByRole('link',{name:'Abrir Instagram'}).getAttribute('href'), 'https://www.instagram.com/');
        await client.getByRole('button',{name:'Cerrar',exact:true}).click();
        await client.getByRole('button',{name:'Llamar al camarero'}).click();
        await client.getByText('Hemos avisado al camarero.',{exact:false}).waitFor();
        await client.getByRole('button',{name:'Pedir la cuenta'}).click();
        await client.getByText('Hemos enviado tu solicitud de cuenta a caja.',{exact:true}).waitFor();
        for (const width of [320,390,768]) {
            await client.setViewportSize({width,height:900});
            assert(await client.evaluate(()=>document.documentElement.scrollWidth<=innerWidth), 'Desborde horizontal a '+width);
        }
        await client.setViewportSize({width:390,height:844});
        if (process.env.MESA_QA_DIR) {
            fs.mkdirSync(process.env.MESA_QA_DIR,{recursive:true});
            await client.evaluate(()=>{document.activeElement?.blur();scrollTo(0,0);});
            await client.screenshot({path:path.join(process.env.MESA_QA_DIR,'panel-mesa-movil.png'),fullPage:true});
        }
        await client.locator('#mesa-ver-menu').click();
        assert.match(client.url(), /carta=1/);
        await client.getByRole('button',{name:'Abrir navegación'}).click();
        await client.getByRole('link',{name:'Abrir panel de mi mesa'}).click();
        await client.locator('#mesa-panel').waitFor();
        const cashier = await browser.newPage({viewport:{width:1440,height:1000}});
        await cashier.goto(base+'action=login');
        await cashier.locator('[name="usuario"]').fill(process.env.ADMIN_USER);
        await cashier.locator('[name="password"]').fill(process.env.ADMIN_PASS);
        await cashier.locator('[name="btn_login"]').click();
        await cashier.goto(base+'action=modo_caja');
        await cashier.getByText('Mesa 7 · Está llamando al camarero',{exact:false}).waitFor();
        await cashier.getByText('Mesa 7 · Solicita la cuenta',{exact:false}).waitFor();
        if (process.env.MESA_QA_DIR) await cashier.screenshot({path:path.join(process.env.MESA_QA_DIR,'avisos-caja.png')});
        const cards = cashier.locator('.caja-aviso');
        const before = await cards.count();
        await cards.first().getByRole('button',{name:'Marcar atendido'}).click();
        await cashier.waitForFunction(count=>document.querySelectorAll('.caja-aviso').length===count-1,before);
        assert.deepEqual(errors, [], 'Errores JS del cliente');
        console.log('OK: navegador móvil 320/390/768px, Google, Instagram, carta, avisos y atención desde caja.');
    } finally { await browser.close(); }
})().catch(err => {console.error(err); process.exitCode=1;});
