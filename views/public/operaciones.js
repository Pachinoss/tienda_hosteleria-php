/* Interfaz de operaciones: valores mediante nodos de texto, importes en céntimos. */
(() => {
    const root = document.getElementById('ops-content');
    if (!root) return;
    const admin = document.body.dataset.opsView === 'admin';
    const status = document.getElementById('ops-status');
    const result = document.getElementById('ops-result');
    const dialog = document.getElementById('ops-dialog');
    const dialogBody = document.getElementById('ops-dialog-body');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let state = null, loading = false, pickupItems = [], search = '', tag = '', maxPrice = '', lang = 'es', mineOnly = false;
    const retries = new Map();
    let mesaMenuVisible = new URL(location.href).searchParams.has('carta');
    window.mesaOpsAviso = type => command('notice.create', {type});
    const mesaMenu = document.getElementById('mesa-ver-menu');
    if (mesaMenu) mesaMenu.addEventListener('click', event => { event.preventDefault(); mesaMenuVisible = true; render(); });
    const euro = n => new Intl.NumberFormat('es-ES',{style:'currency',currency:'EUR'}).format(n/100);
    const number = value => { if (!/^\d+(?:[.,]\d{1,2})?$/.test(String(value))) throw new Error('Introduce un importe con hasta dos decimales.'); const [a,b=''] = String(value).replace(',','.').split('.'); return Number(a)*100+Number(b.padEnd(2,'0')); };
    const normalize = s => String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    const e = (tag,attrs={},...children) => {
        const node=document.createElement(tag);
        for (const [key,value] of Object.entries(attrs)) {
            if (key==='class') node.className=value;
            else if (key.startsWith('on')) node.addEventListener(key.slice(2),value);
            else if (key in node && !key.startsWith('aria')) node[key]=value;
            else node.setAttribute(key,value);
        }
        children.flat(Infinity).forEach(child=> { if (child!==null && child!==undefined && child!==false) node.append(child instanceof Node?child:document.createTextNode(String(child))); });
        return node;
    };
    const btn = (text,fn) => e('button',{type:'button',onclick:fn},text);
    const field = (label,type='text',value='',attrs={}) => {
        const input = type==='textarea' ? e('textarea',{value,...attrs}) : e('input',{type,value,...attrs});
        return {input,node:e('label',{},label,input)};
    };
    const select = (label,options,value='') => { const input=e('select',{},options.map(o=>e('option',{value:String(o[0]),selected:String(value)===String(o[0])},o[1]))); return {input,node:e('label',{},label,input)}; };
    const toggle = (label,value=false) => { const input=e('input',{type:'checkbox',checked:value}); return {input,node:e('label',{class:'ops-inline'},input,label)}; };
    const show = (...children) => { dialogBody.replaceChildren(...children.flat()); if (!dialog.open) dialog.showModal(); };
    const form = (title,fields,submit,onSave) => {
        const error=e('p',{role:'alert'});
        const button=e('button',{type:'submit'},submit);
        const node=e('form',{onsubmit:async event=>{
            event.preventDefault(); button.disabled=true; error.textContent='';
            try { await onSave(); } catch (err) { error.textContent=err.message; }
            finally { button.disabled=false; }
        }},e('h2',{},title),fields.map(f=>f.node||f),error,button);
        return node;
    };
    document.getElementById('ops-dialog-close').addEventListener('click',()=>dialog.close());
    async function command(command,data) {
        const signature=JSON.stringify([command,data]);
        const digest=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(signature));
        const storageKey='ops.retry.'+[...new Uint8Array(digest)].map(x=>x.toString(16).padStart(2,'0')).join('');
        let persisted=null;
        if(command!=='staff.save')try{persisted=sessionStorage.getItem(storageKey);}catch{ /* Memoria como alternativa. */ }
        const key=retries.get(signature)||persisted||crypto.randomUUID().replaceAll('-','');
        retries.set(signature,key);
        if(command!=='staff.save')try{sessionStorage.setItem(storageKey,key);}catch{ /* Memoria como alternativa. */ }
        const response=await fetch('index.php?action=ops_api',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify({command,data,key})});
        const payload=await response.json().catch(()=>null);
        if (!response.ok || !payload?.success) {
            if (response.status>=400 && response.status<500) {retries.delete(signature);try{sessionStorage.removeItem(storageKey);}catch{}}
            throw new Error(payload?.error || 'No se ha confirmado la operación. Conserva los datos y reintenta; el mismo intento no se duplica.');
        }
        retries.delete(signature);
        try{sessionStorage.removeItem(storageKey);}catch{}
        return payload.result;
    }
    async function save(commandName,data,message='Cambios guardados.') {
        const answer=await command(commandName,data); dialog.close(); result.textContent=answer.message||message; await load(); return answer;
    }
    async function load() {
        if (loading) return;
        loading=true;
        try {
            const response=await fetch('index.php?action=ops_api'+(admin?'&view=admin':''),{cache:'no-store',headers:{Accept:'application/json'}});
            const payload=await response.json().catch(()=>null);
            if (!response.ok || !payload?.success) throw new Error(payload?.error||'No se pudo actualizar.');
            state=payload.data; status.dataset.error='false'; status.textContent='Datos actualizados. '+(admin?'El registro de cobros no ejecuta cargos bancarios.':'');
            render();
        } catch(err) { status.dataset.error='true'; status.textContent=err.message+(state?' Se conserva la última vista; no está actualizada.':''); }
        finally { loading=false; }
    }
    function invite(answer) {
        if(!answer.invite){show(e('p',{},'El servicio está abierto. El enlace se muestra una sola vez: utiliza «Nuevo QR» para obtener otro.'));return;}
        const url=new URL('index.php',location.href); url.searchParams.set('action','operaciones'); url.searchParams.set('invite',answer.invite);
        const link=e('a',{href:url.href,target:'_blank',rel:'noopener noreferrer'},'Abrir carta de esta mesa');
        const canvas=e('canvas',{'aria-label':'QR temporal de acceso a esta mesa'});
        show(e('h2',{},'QR de acceso al servicio'),e('p',{},'Válido mientras este servicio permanezca abierto. Al cerrar la mesa caduca el acceso.'),canvas,link,btn('Copiar enlace',async()=>{try{await navigator.clipboard.writeText(url.href);result.textContent='Enlace copiado.';}catch{result.textContent='No se pudo copiar. Usa el enlace mostrado.';}}));
        if (window.QRCode?.toCanvas) window.QRCode.toCanvas(canvas,url.href,{width:224}).catch(()=>canvas.replaceWith(e('p',{},'El QR no se pudo dibujar; utiliza el enlace.')));
        else canvas.replaceWith(e('p',{},'Utiliza el enlace de acceso.'));
    }
    function render() { root.replaceChildren(); if (admin) renderAdmin(); else renderPublic(); }
    const moneyBalance = s => e('p',{},'Total ',euro(s.balance.total),' · Registrado ',euro(s.balance.paid),' · Saldo ',euro(s.balance.due));
    function renderAdmin() {
        const role=state.actor.role;
        root.append(e('p',{},state.actor.name+' · '+role));
        const actions=e('div',{class:'ops-actions'},btn('Actualizar',load));
        if (['gerente','sala','caja'].includes(role)) actions.append(btn('Abrir mesa',()=>{
            const table=select('Mesa',state.tables.map(t=>[t.id,'Mesa '+t.numero]));
            show(form('Abrir servicio de mesa',[table],'Abrir y generar QR',async()=>invite(await save('service.open',{table:Number(table.input.value)},'Servicio abierto.'))));
        }));
        if (['gerente','caja'].includes(role)) actions.append(btn('Alta voluntaria en fidelización',customerForm));
        root.append(actions);
        if (state.notices) {
            const notices=state.notices.filter(n=>!['resuelto','rechazado'].includes(n.state));
            const section=e('section',{class:'ops-card'},e('h2',{},'Atención y cuentas solicitadas'));
            notices.forEach(n=>section.append(e('div',{},e('p',{},n.label+' · '+n.type+' · '+n.state+' · '+new Date(n.created).toLocaleTimeString('es-ES')),
                e('div',{class:'ops-actions'},btn(n.state==='solicitado'?'Acusar recepción':'Marcar resuelto',()=>save('notice.state',{id:n.id,state:n.state==='solicitado'?'recibido':'resuelto'}).catch(err=>{result.textContent=err.message;})),btn('Rechazar con motivo',()=>reasonForm('Rechazar aviso',reason=>save('notice.state',{id:n.id,state:'rechazado',reason})))))));
            if (!notices.length) section.append(e('p',{},'Sin avisos pendientes.')); root.append(section);
        }
        const services=e('div',{class:'ops-grid'});
        state.services.filter(s=>!s.closed || (s.balance?.paid>0)).forEach(s=>{
            const card=e('section',{class:'ops-card'},e('h2',{},s.label),e('p',{class:'ops-muted'},s.closed?'Cuenta cerrada':'Servicio abierto'));
            if (s.balance) card.append(moneyBalance(s));
            if (s.type==='recogida') card.append(e('p',{},new Date(s.pickup_at*1000).toLocaleString('es-ES',{timeZone:'Europe/Madrid'})+' · '+s.pickup_state));
            s.lines.forEach(l=>{
                const row=e('div',{},e('p',{},l.quantity+' × '+l.name+' · '+l.state),e('p',{class:'ops-muted'},(l.option_labels||[]).map(o=>o.group+': '+o.name).join(' · '),l.note?' · '+l.note:''));
                const next={recibido:'preparando',preparando:'listo',listo:'servido'}[l.state];
                if (!s.closed && next && (role==='gerente' || (role==='sala'&&next==='servido') || (role===l.station&&next!=='servido'))) row.append(btn('Marcar '+next,()=>save('line.state',{service:s.id,version:s.version,line:l.id,state:next}).catch(err=>{result.textContent=err.message;})));
                if (!s.closed&&role==='gerente'&&l.state!=='cancelado') row.append(btn('Anular',()=>cancelForm(s,l)));
                card.append(row);
            });
            const buttons=e('div',{class:'ops-actions'});
            if (!s.closed&&s.type==='mesa'&&['gerente','sala'].includes(role)) buttons.append(btn('Nuevo QR',async()=>{try{invite(await save('service.rotate',{id:s.id}));}catch(err){result.textContent=err.message;}}));
            if (!s.closed&&s.balance&&['gerente','caja'].includes(role)) { buttons.append(btn('Registrar cobro',()=>payForm(s)),btn('Aplicar recompensa',()=>rewardForm(s))); }
            if (s.balance&&['gerente','caja'].includes(role)) buttons.append(btn('Ticket / reimprimir',()=>ticket(s)));
            if (s.balance?.paid>0&&role==='gerente') buttons.append(btn('Registrar devolución',()=>refundForm(s)));
            if (s.type==='recogida'&&!s.closed&&['gerente','sala','caja'].includes(role)) buttons.append(btn('Actualizar recogida',()=>pickupStateForm(s)));
            card.append(buttons); services.append(card);
        });
        root.append(services);
        if (role==='gerente') renderManagement();
    }
    function reasonForm(title,saveFn) { const reason=field('Motivo','textarea'); show(form(title,[reason],'Confirmar',()=>saveFn(reason.input.value))); }
    function cancelForm(s,l) {
        const reason=field('Motivo','textarea'); const disposition=select('Tratamiento de ingredientes',[['merma','Merma: no reponer'],['reponer','Apto para reponer']],l.state==='recibido'?'reponer':'merma');
        show(form('Anular '+l.name,[reason,disposition],'Confirmar anulación',()=>save('line.cancel',{service:s.id,version:s.version,line:l.id,reason:reason.input.value,disposition:disposition.input.value})));
    }
    function payForm(s) {
        const amount=field('Importe a registrar (€)','text',(s.balance.due/100).toFixed(2),{inputMode:'decimal'});
        const method=select('Medio de cobro',[['efectivo','Efectivo recibido'],['tarjeta','Tarjeta: pago comprobado en el terminal']]);
        const people=field('Personas que faltan por pagar (opcional)','number','',{min:1,max:50});
        const card=field('Tarjeta de fidelización (opcional)');
        const lines=e('fieldset',{},e('legend',{},'O asignar productos a este cobro'));
        const quantities=[];
        s.lines.filter(l=>l.state!=='cancelado').forEach(l=>{const f=field(l.name+' · '+euro(l.unit_price)+' / unidad','number',0,{min:0,max:l.quantity}); quantities.push([l,f]);lines.append(f.node);});
        const calculation=e('p',{class:'ops-muted'});
        const calculate=()=>{
            if (people.input.value) {const n=Number(people.input.value);const share=Math.floor(s.balance.due/n)+(s.balance.due%n?1:0);amount.input.value=(share/100).toFixed(2); calculation.textContent='Primera parte del saldo: '+euro(share)+'. Los céntimos extra se asignan a las primeras partes.';}
            else {let total=0;for(const[l,f]of quantities)total+=Number(f.input.value||0)*l.unit_price;if(total)amount.input.value=(total/100).toFixed(2);calculation.textContent='';}
        };
        people.input.addEventListener('input',calculate); quantities.forEach(([,f])=>f.input.addEventListener('input',calculate));
        show(form('Registrar cobro',[e('p',{class:'ops-alert'},'Comprueba que has recibido el pago. Esta acción registra el cobro; no hace un cargo bancario.'),amount,method,people,calculation,lines,card],'Registrar una vez',()=>{
            const data={service:s.id,version:s.version,order_version:s.order_version,amount:number(amount.input.value),method:method.input.value,card:card.input.value};
            const chosen=Object.fromEntries(quantities.filter(([,f])=>Number(f.input.value)>0).map(([l,f])=>[l.id,Number(f.input.value)]));
            if(Object.keys(chosen).length)data.lines=chosen;
            if(people.input.value){data.people=Number(people.input.value);data.part=1;}
            return save('pay',data,'Cobro registrado. Puedes reimprimir el ticket sin repetirlo.');
        }));
    }
    function refundForm(s) { const amount=field('Importe (€)','text',(s.balance.paid/100).toFixed(2));const method=select('Medio de devolución',[['efectivo','Efectivo'],['tarjeta','Tarjeta: devolución comprobada']]); const reason=field('Motivo','textarea');show(form('Registrar devolución',[amount,method,reason],'Registrar devolución realizada',()=>save('refund',{service:s.id,version:s.version,amount:number(amount.input.value),method:method.input.value,reason:reason.input.value}))); }
    function rewardForm(s) {const card=field('Tarjeta del cliente');show(form('Aplicar recompensa',[e('p',{},state.settings.reward_points+' puntos por '+euro(state.settings.reward_cents)),card],'Aplicar',()=>save('reward.redeem',{service:s.id,version:s.version,card:card.input.value})));}
    function customerForm(){const name=field('Nombre o alias (opcional)');const consent=toggle('El cliente desea participar voluntariamente. No se enviarán comunicaciones.');show(form('Fidelización',[name,consent],'Crear tarjeta',async()=>{const answer=await save('customer.create',{name:name.input.value,consent:consent.input.checked});show(e('h2',{},'Tarjeta del cliente'),e('p',{},'Entrega este código al cliente para sumar puntos o canjear recompensas.'),e('code',{},answer.card));}));}
    function pickupStateForm(s){const states={solicitado:['aceptado','cancelado'],aceptado:['listo','cancelado'],listo:['recogido','no_presentado']}[s.pickup_state]||[];const next=select('Nuevo estado',states.map(x=>[x,x]));const reason=field('Motivo si cancelas o no se presenta','textarea');show(form('Recogida',[next,reason],'Actualizar',()=>save('pickup.state',{id:s.id,version:s.version,state:next.input.value,reason:reason.input.value})));}
    function ticket(s){const body=e('article',{class:'ops-ticket'},e('h2',{},'Local QR · '+s.label),e('p',{},'Referencia '+s.id),s.lines.filter(l=>l.state!=='cancelado').map(l=>e('p',{},l.quantity+' × '+l.name+' · '+euro(l.quantity*l.unit_price),e('small',{},' '+l.option_labels.map(o=>o.name).join(', ')+' '+l.note))),moneyBalance(s),s.payments.map(p=>e('p',{},new Date(p.at).toLocaleString('es-ES')+' · '+p.method+' · '+euro(p.amount))),e('p',{},'Justificante de registro. El documento fiscal, cuando proceda, se emite por el sistema de facturación del local.'));show(body,btn('Imprimir',()=>{document.body.classList.add('ops-print');window.print();document.body.classList.remove('ops-print');}));}
    function renderManagement(){
        const settings=state.settings;const open=toggle('Aceptar nuevos pedidos',settings.open);const limit=field('Límite de unidades en preparación por estación','number',settings.station_limit,{min:1,max:500});const points=field('Puntos necesarios por recompensa','number',settings.reward_points,{min:1});const reward=field('Descuento de recompensa (€)','text',(settings.reward_cents/100).toFixed(2));
        const hours=repeatEditor('Horarios para admitir pedidos (Madrid)',settings.hours||[],h=>{const day=select('Día',[[1,'Lunes'],[2,'Martes'],[3,'Miércoles'],[4,'Jueves'],[5,'Viernes'],[6,'Sábado'],[7,'Domingo']],h.day||1);const start=field('Desde','time',h.start||'');const end=field('Hasta (puede terminar al día siguiente)','time',h.end||'');return {node:e('div',{},day.node,start.node,end.node),value:()=>({day:Number(day.input.value),start:start.input.value,end:end.input.value})};});
        const closedDates=field('Días de cierre: AAAA-MM-DD, separados por comas','text',(settings.closed_dates||[]).join(', '));
        root.append(section('Configuración',form('Pedidos y fidelización',[open,limit,points,reward,hours,closedDates,e('p',{class:'ops-muted'},'Sin intervalos configurados se utiliza solo el interruptor manual. Las fechas de cierre bloquean el día completo.')],'Guardar configuración',()=>save('settings.save',{open:open.input.checked,station_limit:Number(limit.input.value),reward_points:Number(points.input.value),reward_cents:number(reward.input.value),hours:hours.values(),closed_dates:closedDates.input.value.split(',').map(x=>x.trim()).filter(Boolean)}))));
        root.append(section('Roles del personal',e('p',{class:'ops-muted'},'Solo el administrador crea roles. Cada rol hereda uno de los perfiles operativos y puede desactivarse. Cambiarlo obliga a sus usuarios a volver a entrar.'),btn('Crear rol',()=>roleForm()),(state.roles||[]).map(r=>e('p',{},r.name+' · '+r.base+' · '+(r.active?'activo':'desactivado'),' ',btn('Editar rol',()=>roleForm(r))))));
        root.append(section('Usuarios y permisos',btn('Crear usuario',()=>staffForm()),state.staff.map(u=>e('p',{},u.name+' · '+u.role+' · '+(u.active?'activo':'desactivado'),' ',btn('Editar',()=>staffForm(u))))));
        root.append(section('Catálogo y recetas',e('p',{class:'ops-muted'},'Los datos de cocina requieren revisión explícita. Nombre, foto y precio base se mantienen en la gestión de carta existente.'),state.catalog.map(p=>e('p',{},p.name+' · '+euro(p.price)+' · '+(p.available?'disponible':'agotado'),' ',btn('Editar ficha',()=>productForm(p))))));
        root.append(section('Ingredientes y existencias',btn('Nuevo ingrediente',()=>stockForm()),state.stock.map(st=>e('p',{},st.name+': '+st.quantity+' '+st.unit+' · coste '+euro(st.pack_cost)+' / '+st.pack_units+' '+st.unit,' ',btn('Editar coste',()=>stockForm(st)),btn('Entrada / ajuste / merma',()=>adjustStock(st))))));
        root.append(section('Franjas de recogida',btn('Crear franja',()=>slotForm()),state.slots.map(s=>e('p',{},new Date(s.at*1000).toLocaleString('es-ES',{timeZone:'Europe/Madrid'})+' · cupo '+s.capacity+' · '+(s.enabled?'abierta':'cerrada'),' ',btn('Editar',()=>slotForm(s))))));
        const report=state.report;const reportBody=e('div',{},e('p',{class:'ops-muted'},report.note));
        const table=e('table',{},e('thead',{},e('tr',{},['Fecha Madrid','Efectivo neto','Tarjeta neta','Devoluciones incluidas'].map(x=>e('th',{},x)))),e('tbody',{},Object.entries(report.days).map(([day,v])=>e('tr',{},e('td',{},day),e('td',{},euro(v.efectivo)),e('td',{},euro(v.tarjeta)),e('td',{},euro(v.refunds))))));reportBody.append(e('div',{class:'ops-table'},table));
        Object.values(report.products).forEach(p=>reportBody.append(e('p',{},p.name+' · '+p.units+' uds · '+(p.complete?'Margen estimado de ingredientes: '+euro(p.gross-p.cost):'Costes incompletos: no se certifica margen'))));
        reportBody.append(btn('Exportar cierre CSV',()=>exportReport(report)));
        root.append(section('Cierre, cobros y márgenes',reportBody));
        root.append(section('Interés y conversión de carta',e('p',{class:'ops-muted'},'Consultas, añadidos, unidades enviadas y unidades liquidadas; no equivalen a visitantes únicos ni prueban efecto de las recomendaciones.'),state.metrics.map(m=>e('p',{},m.date+' · producto '+m.product+': '+m.views+' consultas, '+m.adds+' añadidos, '+m.ordered+' enviadas, '+m.paid+' liquidadas'))));
        root.append(section('Valoraciones',state.feedback.map(f=>e('p',{},new Date(f.created).toLocaleString('es-ES')+' · comida '+f.food+'/5 · atención '+f.attention+'/5 · '+f.comment))));
        root.append(section('Trazabilidad reciente',state.audit.map(a=>e('p',{},a.created_at+' · '+a.actor+' · '+a.command+' · '+a.entity))));
    }
    function section(title,...content){return e('details',{class:'ops-section'},e('summary',{},title),content.flat());}
    function roleForm(r={}){const name=field('Nombre del rol','text',r.name||'');const base=select('Perfil de permisos heredado',[['sala','Sala: servicio y avisos'],['cocina','Cocina: solo su estación'],['barra','Barra: solo su estación'],['caja','Caja: cobros y avisos'],['gerente','Administrador: control completo']],r.base||'sala');const active=toggle('Rol activo',r.active??true);show(form('Rol de personal',[name,base,active],'Guardar rol',()=>save('role.save',{id:r.id||'',version:r.version||0,name:name.input.value,base:base.input.value,active:active.input.checked})));}
    function staffForm(u={}){const name=field('Nombre','text',u.name||'');const username=field('Usuario','text',u.username||'');const password=field(u.id?'Nueva contraseña (vacía para conservarla)':'Contraseña inicial (mínimo 12 caracteres)','password','',{autoComplete:'new-password'});const role=select('Rol',[...['gerente','sala','cocina','barra','caja'].map(x=>[x,x]),...(state.roles||[]).map(r=>[r.id,r.name+' · '+r.base+(r.active?'':' (desactivado)')])],u.role||'sala');const active=toggle('Usuario activo',u.active??true);show(form('Usuario y permisos',[name,username,password,role,active],'Guardar usuario',()=>save('staff.save',{id:u.id||'',name:name.input.value,username:username.input.value,password:password.input.value,role:role.input.value,active:active.input.checked})));}
    function stockForm(s={}){const name=field('Ingrediente','text',s.name||'');const unit=field('Unidad base (g, ml, unidad…)','text',s.unit||'');const units=field('Unidades base por envase','number',s.pack_units||1,{min:1});const cost=field('Coste del envase (€)','text',((s.pack_cost||0)/100).toFixed(2));show(form('Ingrediente y coste',[name,unit,units,cost],'Guardar',()=>save('stock.save',{id:s.id||'',version:s.version||0,name:name.input.value,unit:unit.input.value,pack_units:Number(units.input.value),pack_cost:number(cost.input.value)})));}
    function adjustStock(s){const quantity=field('Variación en '+s.unit+' (negativa para merma)','number',0);const reason=field('Motivo','textarea');show(form('Ajustar '+s.name,[quantity,reason],'Registrar movimiento',()=>save('stock.adjust',{id:s.id,delta:Number(quantity.input.value),reason:reason.input.value})));}
    function slotForm(s={}){const at=field('Fecha y hora de Madrid','datetime-local',s.at?new Date((s.at*1000)+((new Date(s.at*1000)).getTimezoneOffset()*-60000)).toISOString().slice(0,16):'');const capacity=field('Capacidad de pedidos','number',s.capacity||5,{min:1,max:100});const enabled=toggle('Admitir solicitudes',s.enabled??true);show(form('Franja de recogida',[at,capacity,enabled],'Guardar franja',()=>save('slot.save',{id:s.id||'',at:at.input.value,capacity:Number(capacity.input.value),enabled:enabled.input.checked})));}
    function repeatEditor(title,values,create){const box=e('fieldset',{},e('legend',{},title));const rows=[];const add=value=>{const row=create(value);const shell=e('div',{class:'ops-card'},row.node,btn('Quitar',()=>{shell.remove();rows.splice(rows.indexOf(row),1);}));rows.push(row);box.insertBefore(shell,button);};const button=btn('Añadir',()=>add({}));box.append(button);values.forEach(add);return {node:box,values:()=>rows.map(r=>r.value())};}
    function productForm(p){
        const proposal=!p.version?p.draft:null;
        const description=field('Explicación del plato para la carta','textarea',p.editorial_description||proposal?.explanation||p.description);
        const referenceBox=e('div',{class:'ops-alert'},proposal?.note||'Revisa la receta y las etiquetas de los ingredientes antes de publicar.',(p.references||proposal?.references||[]).map(url=>e('p',{},e('a',{href:url,target:'_blank',rel:'noopener noreferrer'},'Consultar referencia'))));
        const available=toggle('Disponible para nuevos pedidos',p.available);const station=select('Preparar en',[['cocina','Cocina'],['barra','Barra']],p.station);const ingredients=field('Ingredientes de esta receta','textarea',p.ingredients||proposal?.ingredients||'');const allergens=field('Alérgenos (separados por comas)','text',(proposal?.allergens||p.allergens).join(', '));const portion=field('Ración y acompañamientos','text',p.portion);const tags=field('Etiquetas: vegetariano, picante, compartir, recogida','text',p.tags.join(', '));const reviewed=toggle('Cocina ha revisado esta información y las explicaciones',p.reviewed);const minutes=field('Preparación orientativa (minutos)','number',p.prep_minutes,{min:1,max:240});const recommend=select('Sugerencia complementaria (opcional)',[['','Ninguna'],...state.catalog.filter(c=>c.id!==p.id).map(c=>[c.id,c.name])],p.recommend[0]||'');
        const recipe=repeatEditor('Receta y consumo al aceptar el pedido',p.recipe,r=>{const st=select('Ingrediente',state.stock.map(x=>[x.id,x.name+' ('+x.unit+')']),r.stock||'');const units=field('Unidades base por ración','number',r.units||1,{min:1});return {node:e('div',{},st.node,units.node),value:()=>({stock:st.input.value,units:Number(units.input.value)})};});
        const glossary=repeatEditor('Explicaciones de términos',p.glossary,g=>{const term=field('Término','text',g.term||'');const text=field('Explicación de la receta real','textarea',g.text||'');return {node:e('div',{},term.node,text.node),value:()=>({term:term.input.value,text:text.input.value})};});
        const groups=repeatEditor('Grupos de opciones y extras',p.groups,g=>{const id=field('Identificador único del grupo','text',g.id||crypto.randomUUID().slice(0,8));const name=field('Nombre del grupo','text',g.name||'');const min=field('Selecciones mínimas','number',g.min||0,{min:0});const max=field('Selecciones máximas','number',g.max||1,{min:1});const options=repeatEditor('Opciones',g.values||[],o=>{const oid=field('Identificador de opción','text',o.id||crypto.randomUUID().slice(0,8));const oname=field('Nombre','text',o.name||'');const price=field('Suplemento (€)','text',((o.cents||0)/100).toFixed(2));const active=toggle('Opción disponible',o.available??true);return {node:e('div',{},oid.node,oname.node,price.node,active.node),value:()=>({id:oid.input.value,name:oname.input.value,cents:number(price.input.value),available:active.input.checked})};});return {node:e('div',{},id.node,name.node,min.node,max.node,options.node),value:()=>({id:id.input.value,name:name.input.value,min:Number(min.input.value),max:Number(max.input.value),values:options.values()})};});
        const enName=field('Nombre en inglés revisado','text',p.translations.en?.name||'');const enDescription=field('Descripción en inglés revisada','textarea',p.translations.en?.description||'');
        show(form('Ficha de '+p.name,[referenceBox,available,station,description,ingredients,allergens,portion,tags,minutes,recommend,recipe,groups,glossary,enName,enDescription,reviewed],'Guardar ficha revisada',()=>save('product.save',{id:Number(p.id),version:p.version||0,available:available.input.checked,station:station.input.value,ingredients:ingredients.input.value,editorial_description:description.input.value,references:p.references||proposal?.references||[],allergens:allergens.input.value.split(',').map(x=>x.trim()).filter(Boolean),portion:portion.input.value,tags:tags.input.value.split(',').map(x=>x.trim()).filter(Boolean),reviewed:reviewed.input.checked,prep_minutes:Number(minutes.input.value),recipe:recipe.values(),groups:groups.values(),glossary:glossary.values(),recommend:recommend.input.value?[recommend.input.value]:[],translations:enName.input.value||enDescription.input.value?{en:{name:enName.input.value,description:enDescription.input.value}}:{}})));
    }
    function exportReport(report){const rows=[['Fecha Madrid','Efectivo neto (centimos)','Tarjeta neta (centimos)','Devoluciones (centimos)'],...Object.entries(report.days).map(([day,v])=>[day,v.efectivo,v.tarjeta,v.refunds])];const csv='\uFEFF'+rows.map(row=>row.map(x=>'"'+String(x).replaceAll('"','""')+'"').join(';')).join('\r\n');const url=URL.createObjectURL(new Blob([csv],{type:'text/csv;charset=utf-8'}));const link=e('a',{href:url,download:'cierre-operaciones.csv'});link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
    function renderPublic(){
        const service=state.service;
        const panel = document.getElementById('mesa-panel');
        const activeMesa = service && !service.closed && service.type === 'mesa';
        if (panel) {
            panel.hidden = !activeMesa || mesaMenuVisible;
            document.getElementById('mesa-numero').textContent = service?.label || 'Tu mesa';
            document.getElementById('ops-page-title').hidden = activeMesa && !mesaMenuVisible;
        }
        if (activeMesa && !mesaMenuVisible) return;
        if (activeMesa) root.append(btn('Volver al panel de mi mesa', () => { mesaMenuVisible = false; render(); }));
        if(state.session_message)root.append(e('p',{class:'ops-alert'},state.session_message));
        if (!service || (service.closed && new URL(location.href).searchParams.has('invite'))) {
            root.append(e('p',{class:'ops-alert'},'Estás consultando la carta. Para pedir en mesa necesitas el QR temporal del servicio.'));
            const invitation=new URL(location.href).searchParams.get('invite');
            if(invitation){const alias=field('Tu nombre o alias (opcional)');root.append(form('Entrar en la mesa',[alias],'Unirme a la mesa',()=>save('join',{invite:invitation,alias:alias.input.value||'Comensal'})));}
        } else root.append(e('p',{class:'ops-alert'},service.label+' · '+(service.closed?'Servicio cerrado':state.member.alias+' · selección compartida')),btn('Actualizar pedido',load));
        if(!state.open)root.append(e('p',{class:'ops-alert'},'Los pedidos están pausados. Puedes consultar la carta.'));
        const tools=e('div',{class:'ops-tools'});const query=field('Buscar platos','search',search);const filter=select('Filtrar',[['','Todos'],['vegetariano','Vegetarianos'],['picante','Picantes'],['compartir','Para compartir'],['recogida','Para recoger']],tag);const price=field('Precio máximo (€)','text',maxPrice,{inputMode:'decimal'});const language=select('Idioma / Language',[['es','Español'],['en','English']],lang);
        tools.append(query.node,filter.node,price.node,language.node);root.append(tools);const cards=e('div',{class:'ops-grid'});root.append(cards);
        const update=()=>{search=query.input.value;tag=filter.input.value;maxPrice=price.input.value;lang=language.input.value;cards.replaceChildren();let count=0;state.catalog.forEach(p=>{let max=Infinity;try{if(maxPrice)max=number(maxPrice);}catch{return;}if(tag&&!p.tags.includes(tag)||p.price>max||!normalize(p.name+' '+p.description+' '+p.ingredients).includes(normalize(search)))return;count++;const translated=lang==='en'?p.translations.en:null;const card=e('article',{class:'ops-card'},e('img',{src:p.image||'views/public/img/sin_imagen.svg',alt:p.name,loading:'lazy'}),e('h2',{},translated?.name||p.name),e('p',{},translated?.description||p.description),e('strong',{},euro(p.price)),e('p',{class:'ops-muted'},p.available?'':'Agotado'),btn(lang==='en'?'View and choose':'Ver y elegir',()=>productDialog(p)));cards.append(card);});if(!count)cards.append(e('p',{},'No hay coincidencias. Prueba otro filtro o nombre.'));};
        [query.input,price.input].forEach(x=>x.addEventListener('input',update));[filter.input,language.input].forEach(x=>x.addEventListener('change',update));update();
        if(service){renderCart(service);root.append(btn('Valorar comida y atención',()=>feedbackForm(service)));}
        if(!service||service.closed)renderPickup();
    }
    function productDialog(p){
        const quantity=field('Cantidad','number',1,{min:1,max:99});const note=field('Nota para este plato','textarea','',{maxLength:255});const shared=toggle('Para compartir en la mesa');const controls=[];
        const body=e('div',{},e('h2',{},p.name),e('p',{},p.description),e('p',{},'Precio base: '+euro(p.price)),e('p',{},p.reviewed?p.ingredients:'Ingredientes y alérgenos pendientes de revisión: consulta al personal.'),e('p',{},p.reviewed?'Alérgenos: '+((proposal?.allergens||p.allergens).join(', ')||'Consulta al personal sobre trazas y adaptaciones.') : ''),e('p',{},p.portion));
        if(p.reviewed)p.glossary.forEach(g=>body.append(e('details',{},e('summary',{},'¿Qué es '+g.term+'?'),e('p',{},g.text))));
        const error=e('p',{role:'alert'});
        p.groups.forEach(g=>{const checks=g.values.filter(o=>o.available??true).map(o=>{const t=toggle(o.name+' +'+euro(o.cents));return {o,input:t.input,node:t.node};});controls.push({g,checks});body.append(e('fieldset',{},e('legend',{},g.name+' · elige de '+g.min+' a '+g.max),checks.map(x=>x.node)));});
        const active=state.service&&!state.service.closed&&!state.service.expired&&state.service.type==='mesa';const canPickup=p.tags.includes('recogida')&&!active;
        body.append(quantity.node,note.node,active?shared.node:null,error,btn(active?'Añadir a mi selección':canPickup?'Añadir a recogida':'Escanea el QR de tu mesa',async()=>{
            try{if(!active&&!canPickup)throw new Error('Pide al personal el QR de tu mesa.');const options={};controls.forEach(({g,checks})=>{options[g.id]=checks.filter(x=>x.input.checked).map(x=>x.o.id);if(options[g.id].length<g.min||options[g.id].length>g.max)throw new Error('Revisa '+g.name);});const item={product:p.id,quantity:Number(quantity.input.value),options,note:note.input.value,shared:shared.input.checked};if(active)await save('cart.set',{...item,version:state.service.version});else{pickupItems.push(item);dialog.close();render();}}catch(err){error.textContent=err.message;}
        }));
        const rec=state.recommendations[p.id]?.[0];const suggested=state.catalog.find(x=>x.id===rec&&(!tag||x.tags.includes(tag)));if(suggested)body.append(e('p',{},'Puedes acompañarlo con '+suggested.name+' ('+euro(suggested.price)+')'),btn('Ver acompañamiento',()=>productDialog(suggested)));
        show(body);
        const signature='view:'+p.id;let key;try{key=sessionStorage.getItem(signature);if(!key){key=crypto.randomUUID().replaceAll('-','');sessionStorage.setItem(signature,key);}}catch{key=crypto.randomUUID().replaceAll('-','');}
        fetch('index.php?action=ops_api',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({command:'event',data:{product:p.id},key})}).catch(()=>{});
    }
    function renderCart(s){
        const box=e('section',{class:'ops-card'},e('h2',{},'Selección de la mesa'));let total=0;
        box.append(btn(mineOnly?'Ver toda la mesa':'Ver solo lo mío',()=>{mineOnly=!mineOnly;render();}));
        Object.entries(s.cart).forEach(([id,l])=>{total+=l.quantity*l.unit_price;const own=l.owner===state.member.id;if(mineOnly&&!own&&!l.shared)return;const row=e('div',{},e('p',{},l.quantity+' × '+l.name+' · '+l.alias+(l.shared?' · para compartir':'')+' · '+euro(l.quantity*l.unit_price)));if(own){const qty=field('Cantidad de '+l.name,'number',l.quantity,{min:0,max:99});row.append(qty.node,btn('Actualizar mi cantidad',()=>save('cart.set',{line:id,version:s.version,product:l.product,quantity:Number(qty.input.value),options:l.options,note:l.note,shared:l.shared}).catch(err=>{result.textContent=err.message;})));}box.append(row);});
        box.append(e('strong',{},'Total de esta selección: '+euro(total)));
        if(!s.closed&&!s.expired&&s.type==='mesa')box.append(e('p',{},'Enviar no realiza un cobro. El pago se gestiona con el personal.'),btn('Enviar selección a cocina',()=>save('order.send',{version:s.version}).catch(err=>{result.textContent=err.message;})),e('div',{class:'ops-actions'},btn('Solicitar atención',()=>save('notice.create',{type:'atencion'}).catch(err=>{result.textContent=err.message;})),btn('Solicitar cuenta',()=>save('notice.create',{type:'cuenta'}).catch(err=>{result.textContent=err.message;}))));
        if(s.expired&&!s.closed)box.append(e('p',{class:'ops-alert'},'El acceso para nuevos pedidos ha caducado. Solicita ayuda al personal; la selección anterior se conserva en este servicio.'));
        box.append(e('h3',{},'Pedidos enviados'),s.lines.map(l=>e('p',{},l.quantity+' × '+l.name+' · '+l.state+' · '+l.note)));
        if(s.pickup_state)box.append(e('p',{},'Recogida: '+s.pickup_state+' · pago al recoger.'));
        (state.notices||[]).forEach(n=>box.append(e('p',{},n.type+': '+n.state)));root.append(box);
    }
    function feedbackForm(s){const food=select('Comida',[1,2,3,4,5].map(x=>[x,x+'/5']),5);const attention=select('Atención',[1,2,3,4,5].map(x=>[x,x+'/5']),5);const comment=field('Comentario opcional','textarea','',{maxLength:500});const help=toggle('Quiero que el personal me atienda durante este servicio');help.input.disabled=s.closed;show(form('Valoración voluntaria',[food,attention,comment,help,e('p',{class:'ops-muted'},'La valoración se usa internamente para mejorar el servicio. No se publica ni genera mensajes externos.')],'Enviar valoración',()=>save('feedback',{food:Number(food.input.value),attention:Number(attention.input.value),comment:comment.input.value,help:help.input.checked&&!s.closed})));}
    function renderPickup(){const box=e('section',{class:'ops-card'},e('h2',{},'Recogida programada'));pickupItems.forEach((l,i)=>{const p=state.catalog.find(p=>p.id===l.product);box.append(e('p',{},l.quantity+' × '+p.name,' ',btn('Quitar',()=>{pickupItems.splice(i,1);render();})));});if(!pickupItems.length)box.append(e('p',{},'Filtra «Para recoger» y añade productos.'));else{const name=field('Nombre o alias para recoger');const slot=select('Franja de recogida',state.slots.map(s=>[s.id,new Date(s.at*1000).toLocaleString('es-ES',{timeZone:'Europe/Madrid'})]));box.append(form('Solicitar recogida',[name,slot,e('p',{},'Solicitud sujeta a aceptación. Pago al recoger. Consulta al local para cambios o cancelaciones; no ofrecemos reparto.')],'Solicitar',async()=>{await save('pickup.create',{name:name.input.value,slot:slot.input.value,items:pickupItems});pickupItems=[];}));}root.append(box);}
    load();
    setInterval(()=>{if(!document.hidden&&!dialog.open&&!root.contains(document.activeElement?.closest('input,select,textarea')))load();},10000);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden&&!dialog.open)load();});
})();
