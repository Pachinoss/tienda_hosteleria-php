(() => {
    const modal=document.getElementById('modalMapaMesas');if(!modal)return;
    const canvas=document.getElementById('mapa-lienzo'),status=document.getElementById('mapa-estado');
    const seats=document.getElementById('mapa-sillas'),rotation=document.getElementById('mapa-giro');
    const edit=document.getElementById('mapa-editar'),save=document.getElementById('mapa-guardar'),cancel=document.getElementById('mapa-cancelar'),refresh=document.getElementById('mapa-actualizar'),open=document.getElementById('mapa-abrir-caja');
    let snapshot=null,draft=null,selected=null,busy=false,gesture=null;
    const nodes=new Map();
    const tables=()=>draft||snapshot?.mesas||[];
    const current=()=>tables().find(t=>t.id===selected);
    const svg=(name,attrs={})=>{const n=document.createElementNS('http://www.w3.org/2000/svg',name);for(const[k,v]of Object.entries(attrs))n.setAttribute(k,String(v));return n;};
    const chairs={2:[[5,55,20,30],[115,55,20,30]],4:[[55,5,30,20],[55,115,30,20],[5,55,20,30],[115,55,20,30]],6:[[38,5,25,20],[77,5,25,20],[38,115,25,20],[77,115,25,20],[5,55,20,30],[115,55,20,30]]};
    function icon(table){
        const drawing=svg('svg',{viewBox:'0 0 140 140','aria-hidden':'true'});
        const furniture=svg('g',{transform:'rotate('+table.giro+' 70 70)'});
        for(const[x,y,w,h]of chairs[table.sillas])furniture.append(svg('rect',{x,y,width:w,height:h,rx:5,class:'mesa-silla','data-silla':'true'}));
        furniture.append(svg('rect',{x:30,y:30,width:80,height:80,rx:12,class:'mesa-superficie'}));drawing.append(furniture);
        const number=svg('text',{x:70,y:72});number.textContent=table.numero;drawing.append(number);return drawing;
    }
    function position(table,node){
        const halfW=node.offsetWidth/2,halfH=node.offsetHeight/2;
        const x=Math.max(halfW,Math.min(canvas.clientWidth-halfW,table.x*canvas.clientWidth));
        const y=Math.max(halfH,Math.min(canvas.clientHeight-halfH,table.y*canvas.clientHeight));
        node.style.left=x+'px';node.style.top=y+'px';
    }
    function inspector(){
        const t=current();document.getElementById('mapa-seleccion').textContent=t?'Mesa '+t.numero:'Selecciona una mesa';
        document.getElementById('mapa-ocupacion').textContent=t?(t.estado==='libre'?'Libre':t.estado==='ocupada'?'Ocupada':t.estado):'';
        seats.disabled=busy||!draft||!t;rotation.disabled=busy||!draft||!t;open.disabled=busy||!!draft||!t;
        if(t){seats.value=t.sillas;rotation.value=t.giro;}
        nodes.forEach((node,id)=>node.classList.toggle('seleccionada',id===selected));
    }
    function scale(){
        const columns=Math.max(1,Math.ceil(Math.sqrt(Math.max(1,tables().length)*1.5))),rows=Math.max(1,Math.ceil(tables().length/columns));
        canvas.style.setProperty('--mapa-tamano',Math.max(44,Math.min(100,canvas.clientWidth/(columns+.5),canvas.clientHeight/((rows+.5)*1.18)))+'px');
    }
    function render(){
        canvas.replaceChildren();nodes.clear();scale();
        for(const table of tables()){
            const node=document.createElement('button');node.type='button';node.className='mapa-mesa '+(table.estado==='ocupada'?'ocupada':'libre');node.dataset.mesaId=table.id;
            node.setAttribute('aria-label','Mesa '+table.numero+', '+table.sillas+' sillas, '+table.estado+(draft?'. Arrastra o usa las flechas para mover.':''));
            node.append(icon(table));const label=document.createElement('span');label.className='mapa-mesa-label';label.textContent=table.sillas+' sillas';node.append(label);
            node.addEventListener('click',()=>{selected=table.id;inspector();});
            node.addEventListener('pointerdown',event=>{
                selected=table.id;inspector();if(!draft||(event.pointerType==='mouse'&&event.button!==0))return;
                event.preventDefault();node.focus({preventScroll:true});
                const rect=node.getBoundingClientRect(),room=canvas.getBoundingClientRect();
                gesture={node,id:table.id,pointer:event.pointerId,startX:event.clientX,startY:event.clientY,x:(rect.left+rect.width/2-room.left)/canvas.clientWidth,y:(rect.top+rect.height/2-room.top)/canvas.clientHeight,before:{x:table.x,y:table.y}};
                node.setPointerCapture(event.pointerId);
            });
            node.addEventListener('pointermove',event=>{
                if(!gesture||event.pointerId!==gesture.pointer||!draft)return;
                move(table,gesture.x+(event.clientX-gesture.startX)/canvas.clientWidth,gesture.y+(event.clientY-gesture.startY)/canvas.clientHeight,node);
            });
            node.addEventListener('pointerup',()=>finish());
            node.addEventListener('pointercancel',()=>finish(true));
            node.addEventListener('lostpointercapture',()=>finish());
            node.addEventListener('keydown',event=>{
                if(!draft)return;if(event.key==='Escape'&&gesture){event.preventDefault();finish(true);return;}
                if(!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key))return;
                event.preventDefault();selected=table.id;const step=event.altKey?1:10;
                move(table,table.x+(event.key==='ArrowRight'?step:event.key==='ArrowLeft'?-step:0)/canvas.clientWidth,table.y+(event.key==='ArrowDown'?step:event.key==='ArrowUp'?-step:0)/canvas.clientHeight,node);inspector();
            });
            canvas.append(node);nodes.set(table.id,node);position(table,node);
        }
        if(!tables().length){const empty=document.createElement('p');empty.className='p-3';empty.textContent='No hay mesas. Añádelas desde Gestionar mesas y QR.';canvas.append(empty);}
        canvas.classList.toggle('mapa-editando',!!draft);edit.hidden=!!draft;save.hidden=!draft;cancel.hidden=!draft;refresh.disabled=!!draft||busy;
        edit.disabled=!snapshot?.instalado||busy;save.disabled=busy;canvas.inert=busy;inspector();
    }
    function move(table,x,y,node){
        const marginX=Math.min(.49,node.offsetWidth/(2*Math.max(1,canvas.clientWidth))),marginY=Math.min(.49,node.offsetHeight/(2*Math.max(1,canvas.clientHeight)));
        table.x=Math.max(marginX,Math.min(1-marginX,x));table.y=Math.max(marginY,Math.min(1-marginY,y));position(table,node);
    }
    function finish(restore=false){
        if(!gesture)return;const last=gesture;gesture=null;
        const table=tables().find(t=>t.id===last.id);if(restore&&table)Object.assign(table,last.before);
        if(last.node.hasPointerCapture(last.pointer))last.node.releasePointerCapture(last.pointer);
        if(table)position(table,last.node);
    }
    async function load(){
        if(busy||draft)return;busy=true;refresh.disabled=true;edit.disabled=true;
        try{
            const r=await fetch('index.php?action=modo_caja&pos_action=obtener_mapa',{cache:'no-store',headers:{Accept:'application/json'}});const data=await r.json();
            if(!r.ok||!data.success)throw new Error(data.error||'No se pudo cargar el mapa.');
            snapshot=data;if(!current())selected=data.mesas[0]?.id||null;
            status.textContent=data.instalado?'Selecciona una mesa para ver su estado o pulsa Editar mapa.':'Puedes ver el plano. Para guardar su distribución falta instalar el SQL de mapa de mesas.';
        }catch(error){status.textContent=error.message+(snapshot?' Se conserva la última vista.':'');}
        finally{busy=false;render();}
    }
    edit.addEventListener('click',()=>{if(!snapshot?.instalado)return;draft=structuredClone(snapshot.mesas);status.textContent='Editando: arrastra las mesas y elige sus sillas. Guarda para compartir los cambios entre equipos.';render();});
    cancel.addEventListener('click',()=>{finish();draft=null;status.textContent='Cambios descartados. Se conserva el mapa guardado.';render();});
    for(const control of [seats,rotation])control.addEventListener('change',()=>{const t=current();if(!draft||!t||busy)return;t.sillas=Number(seats.value);t.giro=Number(rotation.value);render();});
    save.addEventListener('click',async()=>{
        if(!draft||busy)return;finish();busy=true;save.disabled=true;cancel.disabled=true;canvas.inert=true;inspector();
        try{
            const r=await fetch('index.php?action=modo_caja&pos_action=guardar_mapa',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="csrf-token"]')?.content||'',Accept:'application/json'},body:JSON.stringify({version:snapshot.version,mesas:draft.map(({id,x,y,sillas,giro})=>({id,x,y,sillas,giro}))})});
            const data=await r.json();if(!r.ok||!data.success)throw new Error(data.error||'No se pudo guardar el mapa.');
            snapshot=data;draft=null;status.textContent='Mapa guardado para todos los equipos.';
        }catch(error){status.textContent=error.message+' Tus cambios siguen aquí. Puedes cancelar y actualizar para recuperar la distribución guardada.';}
        finally{busy=false;cancel.disabled=false;render();}
    });
    refresh.addEventListener('click',load);
    modal.addEventListener('shown.bs.modal',()=>{if(!draft)load();});
    modal.addEventListener('hidden.bs.modal',()=>{finish();draft=null;});
    open.addEventListener('click',()=>{
        const t=current();if(!t||draft)return;
        const card=Array.from(document.querySelectorAll('.mesa-card')).find(card=>Number(card.dataset.id)===t.id);
        if(card){bootstrap.Modal.getInstance(modal)?.hide();card.click();}else status.textContent='Actualiza la caja para seleccionar esta mesa.';
    });
    document.addEventListener('pos:mesas',event=>{
        if(!snapshot)return;
        for(const t of snapshot.mesas){const fresh=event.detail.find(m=>Number(m.id)===t.id);if(fresh){t.estado=fresh.estado;const d=draft?.find(m=>m.id===t.id);if(d)d.estado=fresh.estado;const visible=d||t;const node=nodes.get(t.id);if(node){node.classList.toggle('ocupada',t.estado==='ocupada');node.classList.toggle('libre',t.estado==='libre');node.setAttribute('aria-label','Mesa '+t.numero+', '+visible.sillas+' sillas, '+t.estado+(draft?'. Arrastra o usa las flechas para mover.':''));}}}
        inspector();
    });
    if(typeof ResizeObserver!=='undefined')new ResizeObserver(()=>{finish();scale();for(const t of tables()){const n=nodes.get(t.id);if(n)position(t,n);}}).observe(canvas);
})();
