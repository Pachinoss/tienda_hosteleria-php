/**
 * ============================================================================
 * MAIN.JS — JavaScript principal de la aplicacion
 * ============================================================================
 * Se ejecuta al terminar el DOM y organiza la UI en secciones:
 *
 *  1.  Carrito AJAX: sincroniza los badges (navbar, flotante, final).
 *  2.  Boton flotante "Ver mi Pedido": se muestra/oculta segun el scroll
 *      (se oculta cuando el boton final de la carta es visible).
 *  2.2 Drawer lateral "Mi Pedido": abre/cierra, render desde obtener_carrito,
 *      steppers de las tarjetas (- / cantidad / +), buscador de la carta,
 *      scroll-spy de categorias, persistencia de comentario y "para llevar"
 *      en sessionStorage.
 *  3.  Confirmacion del pedido desde el drawer (POST confirmar_pedido),
 *      modal de notificacion y redireccion a la carta.
 *  3.1 Sincronizacion en tiempo real del contador (polling 3 s).
 *  4.  Modo Caja (solo si existe .pos-container): reloj, seleccion de mesa,
 *      anadir/quitar productos, cobrar/liberar, fin de dia (PDF + ESC/POS),
 *      polling de estado de mesas y deteccion de comandas nuevas (audio).
 *  5.  Formulario de soporte (proxy Web3Forms).
 *
 *  Funciones globales (usadas con onclick desde las vistas):
 *  filtrar/filtrarCatalogo, añadir/limpiar/calcular (calculadora POS),
 *  safeEvalMath (evaluador seguro de operaciones aritmeticas).
 */
document.addEventListener("DOMContentLoaded", () => {
    
    // ========================================================
    // 1. CARRITO DE COMPRAS AJAX (UNIFICADO)
    // ========================================================
    const cartBadge = document.getElementById('cart-count-badge');
    const floatBadge = document.getElementById('cart-count-badge-flotante');
    const finalBadge = document.getElementById('cart-count-badge-final');

    const fmtPrecio = (n) => Number(n).toFixed(2).replace('.', ',') + ' €';

    const syncBadges = (count) => {
        if (count > 0) {
            if (cartBadge) { cartBadge.style.display = 'inline'; cartBadge.innerText = count; }
            if (floatBadge) { floatBadge.style.display = 'inline'; floatBadge.innerText = count; }
            if (finalBadge) { finalBadge.style.display = 'inline'; finalBadge.innerText = count; }
        } else {
            if (cartBadge) cartBadge.style.display = 'none';
            if (floatBadge) floatBadge.style.display = 'none';
            if (finalBadge) finalBadge.style.display = 'none';
        }
    };

    // ========================================================
    // 2. BOTÓN FLOTANTE "VER MI PEDIDO" (listar.php)
    // ========================================================
    const btnFlotante = document.getElementById('btn-ver-pedido-flotante');
    const btnVerPedidoFinal = document.getElementById('btn-ver-pedido-final');
    const finalCarta = document.getElementById('final-carta');
    if (btnFlotante) {
        const actualizarBotonFlotante = () => {
            const alturaVista = window.innerHeight || document.documentElement.clientHeight;
            let finalVisible = false;
            if (finalCarta) {
                const fr = finalCarta.getBoundingClientRect();
                finalVisible = fr.top < alturaVista;
            }
            btnFlotante.classList.toggle('oculto', finalVisible);
            if (btnVerPedidoFinal) {
                btnVerPedidoFinal.classList.toggle('oculto', !finalVisible);
            }
        };
        window.addEventListener('scroll', actualizarBotonFlotante, { passive: true });
        window.addEventListener('resize', actualizarBotonFlotante);
        window.addEventListener('load', actualizarBotonFlotante);
        actualizarBotonFlotante();
    }

    // ========================================================
    // 2.2 CARRITO LATERAL + STEPPER + BÚSQUEDA (PRD V3 F10)
    // ========================================================
    const enlaceCarritoNavbar = document.getElementById('enlace-carrito-navbar');
    const btnFlotanteTotal = document.getElementById('btn-flotante-total');
    const drawer = document.getElementById('carrito-drawer');
    const drawerBackdrop = document.getElementById('carrito-drawer-backdrop');
    const drawerBody = document.getElementById('carrito-drawer-body');
    const drawerTotal = document.getElementById('carrito-drawer-total');
    let drawerAbierto = false;

    function escaparHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[c]);
    }

    function actualizarSteppers(cantidades) {
        cantidades = cantidades || {};
        document.querySelectorAll('.stepper-catalogo').forEach(stepper => {
            const id = String(stepper.getAttribute('data-id'));
            const qty = parseInt(cantidades[id] || 0, 10) || 0;
            const span = stepper.querySelector('.step-cantidad');
            const btnMenos = stepper.querySelector('.step-menos');
            const btnMas = stepper.querySelector('.step-mas');
            const textoMas = stepper.querySelector('.step-mas-texto');
            if (span) span.textContent = qty > 0 ? qty : '';
            if (btnMenos) btnMenos.style.display = qty > 0 ? 'inline-block' : 'none';
            stepper.classList.toggle('con-cantidad', qty > 0);
            const acciones = stepper.closest('.acciones-card');
            if (acciones) acciones.classList.toggle('con-cantidad', qty > 0);
            if (btnMas) {
                btnMas.classList.toggle('btn-warning', qty === 0);
                btnMas.classList.toggle('btn-outline-dark', qty > 0);
            }
            if (textoMas) textoMas.textContent = '';
        });
    }

    function actualizarBotonFlotanteTotal(total) {
        if (!btnFlotanteTotal) return;
        const t = parseFloat(total || 0);
        if (t > 0) {
            btnFlotanteTotal.style.display = 'inline';
            btnFlotanteTotal.textContent = ' · ' + fmtPrecio(t);
        } else {
            btnFlotanteTotal.style.display = 'none';
            btnFlotanteTotal.textContent = '';
        }
    }

    function renderDrawer() {
        if (!drawerBody) return;
        fetch('index.php?action=obtener_carrito')
            .then(r => r.json().catch(() => null))
            .then(data => {
                if (!data) return;
                const items = data.items || [];
                if (!items.length) {
                    drawerBody.innerHTML = '<div class="text-center text-muted py-5"><i class="fas fa-shopping-cart fs-2 d-block mb-2"></i>Tu carrito está vacío</div>';
                } else {
                    drawerBody.innerHTML = items.map(item => {
                        const sub = (item.precio * item.cantidad).toFixed(2);
                        return '<div class="drawer-item">' +
                            (item.imagen_url ? '<img src="' + escaparHtml(item.imagen_url) + '" alt="' + escaparHtml(item.nombre) + '" loading="lazy">' : '') +
                            '<div class="drawer-item-info">' +
                                '<div class="drawer-item-nombre">' + escaparHtml(item.nombre) + '</div>' +
                                '<div class="drawer-item-precio">' + fmtPrecio(item.precio) + '</div>' +
                            '</div>' +
                            '<div class="drawer-item-btns">' +
                                '<button type="button" class="btn btn-sm btn-outline-dark drawer-menos" data-id="' + item.producto_id + '" aria-label="Quitar uno"><i class="fas fa-minus"></i></button>' +
                                '<span class="fw-bold">' + item.cantidad + '</span>' +
                                '<button type="button" class="btn btn-sm btn-warning drawer-mas" data-id="' + item.producto_id + '" aria-label="Añadir uno"><i class="fas fa-plus"></i></button>' +
                                '<span class="text-warning fw-bold" style="min-width:52px;text-align:right;">' + fmtPrecio(sub) + '</span>' +
                            '</div>' +
                        '</div>';
                    }).join('');
                }
                if (drawerTotal) drawerTotal.textContent = fmtPrecio(data.total);
            })
            .catch(() => {});
    }

    function abrirCarritoDrawer() {
        if (!drawer) return;
        drawerAbierto = true;
        drawer.classList.add('abierto');
        drawer.setAttribute('aria-hidden', 'false');
        if (drawerBackdrop) drawerBackdrop.classList.add('abierto');
        document.body.style.overflow = 'hidden';
        renderDrawer();
    }

    function cerrarCarritoDrawer() {
        if (!drawer) return;
        drawerAbierto = false;
        drawer.classList.remove('abierto');
        drawer.setAttribute('aria-hidden', 'true');
        if (drawerBackdrop) drawerBackdrop.classList.remove('abierto');
        document.body.style.overflow = '';
    }

    function procesarEstadoCarrito(data) {
        if (!data) return;
        syncBadges(data.count || 0);
        actualizarSteppers(data.cantidades || {});
        actualizarBotonFlotanteTotal(data.total);
        if (drawerAbierto) renderDrawer();
    }

    if (drawer && drawerBackdrop) {
        drawerBackdrop.addEventListener('click', cerrarCarritoDrawer);
        const btnCerrarDrawer = document.getElementById('carrito-drawer-cerrar');
        if (btnCerrarDrawer) btnCerrarDrawer.addEventListener('click', cerrarCarritoDrawer);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawerAbierto) cerrarCarritoDrawer();
        });
    }

    // Comentario para el personal: se escribe en el drawer "Ver mi Pedido" y se guarda
    const comentarioDrawer = document.getElementById('pedido-comentario-drawer');
    if (comentarioDrawer) {
        const guardado = sessionStorage.getItem('comentario_pedido') || '';
        if (guardado) comentarioDrawer.value = guardado;
        comentarioDrawer.addEventListener('input', () => {
            sessionStorage.setItem('comentario_pedido', comentarioDrawer.value);
        });
    }

    // "Para llevar": switch en el drawer "Ver mi Pedido", también se guarda
    const paraLlevarDrawer = document.getElementById('pedido-para-llevar-drawer');
    if (paraLlevarDrawer) {
        paraLlevarDrawer.checked = sessionStorage.getItem('para_llevar_pedido') === '1';
        paraLlevarDrawer.addEventListener('change', () => {
            sessionStorage.setItem('para_llevar_pedido', paraLlevarDrawer.checked ? '1' : '');
        });
    }

    const btnVerPedidoFinalBtn = document.getElementById('btn-ver-pedido-final-btn');
    [btnFlotante, enlaceCarritoNavbar, btnVerPedidoFinalBtn].forEach(el => {
        if (el) el.addEventListener('click', (e) => {
            e.preventDefault();
            abrirCarritoDrawer();
        });
    });

    const contenedorCatalogo = document.getElementById('contenedor-catalogo');
    if (contenedorCatalogo) {
        contenedorCatalogo.addEventListener('click', (e) => {
            const btnMas = e.target.closest('.step-mas');
            const btnMenos = e.target.closest('.step-menos');
            if (!btnMas && !btnMenos) return;
            const id = (btnMas || btnMenos).getAttribute('data-id');
            const accion = btnMas ? 'add' : 'quitar';
            fetch('index.php?action=' + accion + '&id=' + id + '&ajax=true')
                .then(r => r.json().catch(() => null))
                .then(data => { if (data) procesarEstadoCarrito(data); })
                .catch(() => {});
        });
    }

    if (drawerBody) {
        drawerBody.addEventListener('click', (e) => {
            const btnMas = e.target.closest('.drawer-mas');
            const btnMenos = e.target.closest('.drawer-menos');
            if (!btnMas && !btnMenos) return;
            const id = (btnMas || btnMenos).getAttribute('data-id');
            const accion = btnMas ? 'add' : 'quitar';
            fetch('index.php?action=' + accion + '&id=' + id + '&ajax=true')
                .then(r => r.json().catch(() => null))
                .then(data => { if (data) procesarEstadoCarrito(data); })
                .catch(() => {});
        });
    }

    const buscadorCarta = document.getElementById('buscador-carta');
    if (buscadorCarta) {
        buscadorCarta.addEventListener('input', () => {
            const q = buscadorCarta.value.trim().toLowerCase();
            const enBusqueda = q.length > 0;
            document.body.classList.toggle('modo-busqueda', enBusqueda);
            document.querySelectorAll('.item-catalogo').forEach(item => {
                const texto = (item.getAttribute('data-buscar') || '').toLowerCase();
                item.style.display = (!enBusqueda || texto.includes(q)) ? '' : 'none';
            });
            document.querySelectorAll('.seccion-categoria').forEach(sec => {
                if (!enBusqueda) { sec.style.display = ''; return; }
                const visibles = Array.from(sec.querySelectorAll('.item-catalogo')).some(i => i.style.display !== 'none');
                sec.style.display = visibles ? '' : 'none';
            });
        });
    }

    const seccionesCarta = document.querySelectorAll('.seccion-categoria');
    const botonesCategoria = document.querySelectorAll('.cat-scroll');
    if (seccionesCarta.length && botonesCategoria.length) {
        const observerCategorias = new IntersectionObserver((entries) => {
            if (document.body.classList.contains('modo-busqueda')) return;
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    botonesCategoria.forEach(b => {
                        const activo = b.getAttribute('data-target') === entry.target.id;
                        b.classList.toggle('active', activo);
                        b.classList.toggle('btn-dark', activo);
                        b.classList.toggle('btn-outline-dark', !activo);
                    });
                }
            });
        }, { rootMargin: '-25% 0px -70% 0px', threshold: 0 });
        seccionesCarta.forEach(s => observerCategorias.observe(s));

        botonesCategoria.forEach(b => {
            b.addEventListener('click', () => {
                const targetId = b.getAttribute('data-target');
                if (targetId === 'inicio-catalogo') {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    const sec = document.getElementById(targetId);
                    if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    }

    fetch('index.php?action=obtener_carrito')
        .then(r => r.json().catch(() => null))
        .then(data => { if (data) procesarEstadoCarrito(data); })
        .catch(() => {});

    // ========================================================
    // 3. CONFIRMAR PEDIDO DESDE EL DRAWER "VER MI PEDIDO"
    // ========================================================
    const btnConfirmarDrawer = document.getElementById('carrito-drawer-ver');
    if (btnConfirmarDrawer) {
        btnConfirmarDrawer.addEventListener('click', () => {
            const modalNotifElement = document.getElementById('modalNotificacion');
            if (!modalNotifElement) return;

            const modalContent = modalNotifElement.querySelector('.modal-content');
            if (modalContent) {
                modalContent.style.backgroundColor = '#2c3e50';
                modalContent.style.color = 'white';
            }

            const notifIcono = document.getElementById('notificacion-icono');
            const notifMensaje = document.getElementById('notificacion-mensaje');

            btnConfirmarDrawer.disabled = true;
            btnConfirmarDrawer.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Procesando...';

            const comentario = sessionStorage.getItem('comentario_pedido') || '';
            const paraLlevar = sessionStorage.getItem('para_llevar_pedido') === '1';
            const params = new URLSearchParams();
            if (comentario) params.set('comentario', comentario);
            if (paraLlevar) params.set('para_llevar', '1');

            fetch('index.php?action=confirmar_pedido', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params.toString()
            })
                .then(response => response.json().catch(() => null))
                .then(data => {
                    if (data && data.success) {
                        if (notifIcono) notifIcono.innerHTML = '<i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>';
                        if (notifMensaje) notifMensaje.innerHTML = '<p class="text-white mb-0">¡Pedido confirmado para la <b>Mesa ' + data.mesa + '</b>!</p><p class="text-white-50 small mb-0">Total: ' + fmtPrecio(data.total) + '</p>';
                        sessionStorage.removeItem('comentario_pedido');
                        sessionStorage.removeItem('para_llevar_pedido');
                        cerrarCarritoDrawer();
                    } else {
                        if (notifIcono) notifIcono.innerHTML = '<i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>';
                        if (notifMensaje) notifMensaje.innerHTML = '<p class="text-white mb-0">' + escaparHtml(data.error || 'No se pudo confirmar el pedido.') + '</p>';
                    }

                    const success = !!(data && data.success);
                    btnConfirmarDrawer.disabled = false;
                    btnConfirmarDrawer.innerHTML = '<i class="fas fa-credit-card me-1"></i> Ver y Confirmar Pedido';
                    const modalNotifInstance = bootstrap.Modal.getOrCreateInstance(modalNotifElement);
                    modalNotifInstance.show();

                    let timerRedireccion = setTimeout(() => {
                        modalNotifInstance.hide();
                        window.location.href = 'index.php?action=listar';
                    }, 3000);

                    const btnAceptarModal = modalNotifElement.querySelector('[data-bs-dismiss="modal"]');
                    if (btnAceptarModal) {
                        btnAceptarModal.onclick = () => {
                            clearTimeout(timerRedireccion);
                            window.location.href = 'index.php?action=listar';
                        };
                    }
                })
                .catch(() => {
                    btnConfirmarDrawer.disabled = false;
                    btnConfirmarDrawer.innerHTML = '<i class="fas fa-credit-card me-1"></i> Ver y Confirmar Pedido';
                    alert('Error de conexión al confirmar el pedido.');
                });
        });
    }

    // ========================================================
    // 3.1 SINC. EN TIEMPO REAL DEL BADGE (CARRITO COMPARTIDO)
    // ========================================================
    setInterval(() => {
        const badge = document.getElementById('cart-count-badge');
        if (!badge && !btnFlotanteTotal) return;
        fetch('index.php?action=obtener_carrito')
            .then(r => r.json())
            .then(data => procesarEstadoCarrito(data))
            .catch(() => {});
    }, 3000);

    // ========================================================
    // 4. SISTEMA POS (MODO CAJA)
    // ========================================================
    if (document.querySelector('.pos-container')) {
        
        setInterval(() => {
            const reloj = document.getElementById('reloj');
            if(reloj) reloj.innerText = new Date().toLocaleTimeString('es-ES');
        }, 1000);

        let accionPendientePos = null;
        let temporizadorNotifPos = null;

        function mostrarNotificacionCaja(tipo, mensaje, recargar) {
            const modalEl = document.getElementById('modalNotificacionPos');
            if (!modalEl) return;
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            
            const icono = document.getElementById('notif-pos-icono');
            const texto = document.getElementById('notif-pos-mensaje');

            if (tipo === 'success') {
                icono.innerHTML = '<i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>';
            } else {
                icono.innerHTML = '<i class="fas fa-times-circle text-danger" style="font-size: 4rem;"></i>';
            }
            texto.innerText = mensaje;
            
            modal.show();

            clearTimeout(temporizadorNotifPos);
            if (recargar) {
                temporizadorNotifPos = setTimeout(() => { location.reload(); }, 2000);
            } else {
                temporizadorNotifPos = setTimeout(() => { modal.hide(); }, 3500);
            }
        }

        function abrirConfirmacionCaja(accion, mensaje) {
            accionPendientePos = accion;
            document.getElementById('texto-confirmacion-pos').innerText = mensaje;
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmacionPos'));
            modal.show();
        }

        document.querySelectorAll('.mesa-card').forEach(card => {
            card.addEventListener('click', function() {
                const mesaId = this.getAttribute('data-id');
                
                fetch(`index.php?action=modo_caja&pos_action=seleccionar_mesa&id=${mesaId}`)
                    .then(r => r.text())
                    .then(text => {
                        try {
                            const data = JSON.parse(text);
                            if(data.success) {
                                document.querySelectorAll('.mesa-card').forEach(m => m.classList.remove('seleccionada'));
                                this.classList.add('seleccionada');
                                this.classList.remove('libre');
                                this.classList.add('ocupada');

                                const estadoSpan = this.querySelector('.mesa-estado');
                                if (estadoSpan) {
                                    estadoSpan.className = 'mesa-estado text-danger';
                                    estadoSpan.innerText = 'Ocupada';
                                }

                                const ticketHeader = document.querySelector('.ticket-header');
                                if (ticketHeader) {
                                    ticketHeader.innerHTML = `<i class="fas fa-receipt me-1"></i> MESA Nº ${mesaId}`;
                                }

                                const ticketItems = document.getElementById('ticket-items');
                                if (ticketItems && data.ticket_html) {
                                    ticketItems.innerHTML = data.ticket_html;
                                }
                                const ticketTotal = document.getElementById('ticket-total-amount');
                                if (ticketTotal && data.total_mesa) {
                                    ticketTotal.innerText = fmtPrecio(data.total_mesa);
                                }

                            } else {
                                mostrarNotificacionCaja('error', data.error || 'Error desconocido', false);
                            }
                        } catch(e) {
                            mostrarNotificacionCaja('error', 'Error crítico al seleccionar la mesa.', false);
                        }
                    })
                    .catch(err => mostrarNotificacionCaja('error', 'Error de conexión', false));
            });
        });

        const btnCobrar = document.getElementById('btn-cobrar');
        if (btnCobrar) {
            btnCobrar.addEventListener('click', function() {
                abrirConfirmacionCaja('cobrar', '¿Confirmar cobro de la mesa? Esto registrará el pago, imprimirá el ticket y dejará la mesa libre.');
            });
        }

        const btnLiberar = document.getElementById('btn-liberar');
        if (btnLiberar) {
            btnLiberar.addEventListener('click', function() {
                abrirConfirmacionCaja('liberar', '¿Deseas liberar esta mesa sin cobrar? Se borrará el pedido actual.');
            });
        }

        // ====================================================
        // 4.2.1 IMPRESIÓN DE COMANDA / TICKET
        // ====================================================
        function escaparImpresion(s) {
            return String(s).replace(/[&<>"']/g, c => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            })[c]);
        }

        function capturarTicketActual() {
            const ticket = document.getElementById('ticket-items');
            if (!ticket) return null;
            const filas = ticket.querySelectorAll('tr');
            let contenido = '';
            let hayFilas = false;
            filas.forEach(tr => {
                const tds = tr.querySelectorAll('td');
                if (tds.length >= 3) {
                    hayFilas = true;
                    const nombre = tds[0].textContent.replace(/\s+/g, ' ').trim();
                    const cant = tds[1].textContent.replace(/\s+/g, ' ').trim();
                    const precio = tds[2].textContent.replace(/\s+/g, ' ').trim();
                    contenido += '<tr><td>' + escaparImpresion(nombre) + '</td>' +
                        '<td style="text-align:center;white-space:nowrap;">' + escaparImpresion(cant) + '</td>' +
                        '<td style="text-align:right;white-space:nowrap;">' + escaparImpresion(precio) + '</td></tr>';
                } else if (tds.length === 1) {
                    contenido += '<tr><td colspan="3" style="font-size:9px;color:#555;padding-top:4px;">' +
                        escaparImpresion(tds[0].textContent.replace(/\s+/g, ' ').trim()) + '</td></tr>';
                }
            });
            if (!hayFilas) return null;

            const header = document.querySelector('.ticket-header');
            const titulo = header ? header.textContent.replace(/\s+/g, ' ').trim() : 'MESA';
            const totalEl = document.getElementById('ticket-total-amount');
            return { titulo: titulo, contenido: contenido, total: totalEl ? totalEl.textContent.trim() : '' };
        }

        function descargarBin(b64, nombre) {
            try {
                const bin = atob(b64);
                const bytes = new Uint8Array(bin.length);
                for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
                const blob = new Blob([bytes], { type: 'application/octet-stream' });
                const url = URL.createObjectURL(blob);
                const enlace = document.createElement('a');
                enlace.href = url;
                enlace.download = nombre;
                document.body.appendChild(enlace);
                enlace.click();
                document.body.removeChild(enlace);
                URL.revokeObjectURL(url);
            } catch (e) {
                console.error('Error al descargar ' + nombre, e);
            }
        }

        function imprimirTicketEnVentana(ticket, tipo, silencioso) {
            const fecha = new Date().toLocaleString('es-ES', {
                day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'
            });
            const html =
                '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">' +
                '<title>' + escaparImpresion(tipo) + '</title>' +
                '<style>' +
                'body{font-family:monospace;font-size:11px;width:80mm;margin:0 auto;color:#000;}' +
                'h3{text-align:center;margin:0 0 2px;font-size:14px;}' +
                '.sub{text-align:center;margin-bottom:4px;}' +
                'table{width:100%;border-collapse:collapse;}' +
                'td{padding:2px 0;vertical-align:top;}' +
                '.linea{border-top:1px dashed #999;margin:6px 0;}' +
                '.total{display:flex;justify-content:space-between;font-weight:bold;font-size:13px;padding-top:4px;}' +
                '@page{size:80mm auto;margin:5mm;}' +
                '@media print{body{width:70mm;margin:0 auto;}}' +
                '</style></head><body>' +
                '<h3>' + escaparImpresion(tipo) + '</h3>' +
                '<div class="sub">' + escaparImpresion(ticket.titulo) + '</div>' +
                '<div class="sub">' + escaparImpresion(fecha) + '</div>' +
                '<div class="linea"></div>' +
                '<table>' + ticket.contenido + '</table>' +
                '<div class="linea"></div>' +
                '<div class="total"><span>TOTAL</span><span>' + escaparImpresion(ticket.total) + '</span></div>' +
                '</body></html>';

            if (silencioso) {
                let iframe = document.getElementById('iframe-impresion-comanda');
                if (!iframe) {
                    iframe = document.createElement('iframe');
                    iframe.id = 'iframe-impresion-comanda';
                    iframe.setAttribute('aria-hidden', 'true');
                    iframe.style.position = 'fixed';
                    iframe.style.left = '-10000px';
                    iframe.style.top = '0';
                    iframe.style.width = '80mm';
                    iframe.style.height = '100mm';
                    iframe.style.border = '0';
                    iframe.style.opacity = '0';
                    iframe.style.pointerEvents = 'none';
                    document.body.appendChild(iframe);
                }
                const docImpresa = iframe.contentWindow.document;
                docImpresa.open();
                docImpresa.write(html);
                docImpresa.close();
                const dispararImpresion = () => {
                    try {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    } catch (e) {}
                };
                if (docImpresa.readyState === 'complete') dispararImpresion();
                else setTimeout(dispararImpresion, 300);
                return;
            }

            const ventana = window.open('', '_blank', 'width=400,height=600');
            if (!ventana) {
                mostrarNotificacionCaja('error', 'Permite las ventanas emergentes para imprimir.', false);
                return;
            }
            ventana.document.write(html);
            ventana.document.close();
            ventana.focus();
            ventana.onload = function () { ventana.print(); };
            setTimeout(function () { ventana.print(); }, 500);
        }

        const btnImprimirComanda = document.getElementById('btn-imprimir-comanda');
        if (btnImprimirComanda) {
            btnImprimirComanda.addEventListener('click', function() {
                const ticket = capturarTicketActual();
                if (!ticket) {
                    mostrarNotificacionCaja('error', 'Selecciona una mesa con pedido para imprimir su comanda.', false);
                    return;
                }
                imprimirTicketEnVentana(ticket, 'COMANDA', false);
                const mesaSel = document.querySelector('.mesa-card.seleccionada');
                if (mesaSel) {
                    fetch('index.php?action=modo_caja&pos_action=comanda_escpos&id=' + encodeURIComponent(mesaSel.getAttribute('data-id')))
                        .then(r => r.json())
                        .then(data => {
                            if (data && data.success) {
                                descargarBin(data.escpos_base64, 'comanda_mesa_' + data.mesa_numero + '_' + Date.now() + '.bin');
                            }
                        })
                        .catch(() => {});
                }
            });
        }

        const btnFinDia = document.getElementById('btn-fin-dia');
        if (btnFinDia) {
            btnFinDia.addEventListener('click', function() {
                abrirConfirmacionCaja('fin_dia', '¿Generar el informe Fin de Día? Se abrirá el PDF en tamaño ticket y se descargará el archivo ESC/POS con las ventas de hoy.');
            });
        }

        const btnConfirmarAccionPos = document.getElementById('btn-confirmar-accion-pos');
        if (btnConfirmarAccionPos) {
            btnConfirmarAccionPos.addEventListener('click', function() {
                
                const modalConf = bootstrap.Modal.getInstance(document.getElementById('modalConfirmacionPos'));
                if (modalConf) modalConf.hide();

                if (accionPendientePos === 'fin_dia') {
                    ejecutarFinDeDia();
                    return;
                }

                let urlAccion = '';
                if (accionPendientePos === 'cobrar') {
                    urlAccion = 'index.php?action=modo_caja&pos_action=cobrar_mesa';
                } else if (accionPendientePos === 'liberar') {
                    urlAccion = 'index.php?action=modo_caja&pos_action=liberar_mesa';
                }

                if (urlAccion) {
                    let ticketCobrar = null;
                    let escposCobrar = null;
                    if (accionPendientePos === 'cobrar') {
                        ticketCobrar = capturarTicketActual();
                        const mesaSel = document.querySelector('.mesa-card.seleccionada');
                        if (mesaSel) {
                            fetch('index.php?action=modo_caja&pos_action=comanda_escpos&id=' + encodeURIComponent(mesaSel.getAttribute('data-id')))
                                .then(r => r.json())
                                .then(d => { if (d && d.success) escposCobrar = d.escpos_base64; })
                                .catch(() => {});
                        }
                    }

                    fetch(urlAccion)
                        .then(r => r.json())
                        .then(data => {
                            if (data && data.success) {
                                const msjExito = accionPendientePos === 'cobrar' ? '¡Pago cobrado con éxito!' : 'Mesa liberada correctamente.';

                                if (accionPendientePos === 'cobrar') {
                                    if (ticketCobrar) setTimeout(() => imprimirTicketEnVentana(ticketCobrar, 'TICKET', false), 200);
                                    if (escposCobrar) descargarBin(escposCobrar, 'ticket_mesa_' + Date.now() + '.bin');
                                }
                                
                                const ticketItems = document.getElementById('ticket-items');
                                if(ticketItems) ticketItems.innerHTML = '<tr><td colspan="4" class="text-center text-secondary small py-5">Pulsa una mesa para comenzar</td></tr>';
                                
                                const ticketTotal = document.getElementById('ticket-total-amount');
                                if(ticketTotal) ticketTotal.innerText = fmtPrecio(0);
                                
                                const ticketHeader = document.querySelector('.ticket-header');
                                if(ticketHeader) ticketHeader.innerHTML = '<i class="fas fa-receipt me-1"></i> MESA (Selecciona una)';
                                
                                const mesaSeleccionada = document.querySelector('.mesa-card.seleccionada');
                                if (mesaSeleccionada) {
                                    mesaSeleccionada.classList.remove('seleccionada', 'ocupada');
                                    mesaSeleccionada.classList.add('libre');
                                    
                                    const estadoSpan = mesaSeleccionada.querySelector('.mesa-estado');
                                    if (estadoSpan) {
                                        estadoSpan.className = 'mesa-estado text-success';
                                        estadoSpan.innerText = 'Libre';
                                    }
                                    
                                    const totalP = mesaSeleccionada.querySelector('.mesa-total');
                                    if (totalP) totalP.remove();
                                }

                                mostrarNotificacionCaja('success', msjExito, false);

                            } else {
                                mostrarNotificacionCaja('error', data.error || 'Selecciona una mesa activa primero.', false);
                            }
                        })
                        .catch(err => mostrarNotificacionCaja('error', 'Fallo de conexión al procesar.', false));
                }
            });
        }
//btomn del check success
        document.querySelectorAll('.btn-add-caja').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopImmediatePropagation();
                if (this.disabled) return; 

                const productoId = this.getAttribute('data-id');
                const original = this.innerHTML;
                
                this.innerHTML = '<i class="fas fa-check text-success" style="font-size: 54px;"></i>';
                this.disabled = true;
                
                fetch(`index.php?action=modo_caja&pos_action=add_a_mesa&id=${productoId}`)
                    .then(r => r.text())
                    .then(text => {
                        try {
                            const data = JSON.parse(text);
                            this.disabled = false;
                            
                            if (data.error) {
                                mostrarNotificacionCaja('error', data.error, false);
                                this.innerHTML = original;
                                return;
                            }
                            
                            document.getElementById('ticket-items').innerHTML = data.ticket_html;
                            document.getElementById('ticket-total-amount').innerText = fmtPrecio(data.total_mesa);
                            
                            reproducirComanda();

                            const mesaSeleccionada = document.querySelector('.mesa-card.seleccionada');
                            if(mesaSeleccionada) {
                                let totalDiv = mesaSeleccionada.querySelector('.mesa-total');
                                if(!totalDiv) {
                                    totalDiv = document.createElement('p');
                                    totalDiv.className = 'mesa-total';
                                    mesaSeleccionada.appendChild(totalDiv);
                                }
                                totalDiv.innerText = fmtPrecio(data.total_mesa);
                            }
                            
                            setTimeout(() => { this.innerHTML = original; }, 500);
                            
                        } catch(e) {
                            this.disabled = false;
                            this.innerHTML = original;
                            mostrarNotificacionCaja('error', 'Error crítico al añadir producto.', false);
                        }
                    })
                    .catch(() => { 
                        this.disabled = false;
                        this.innerHTML = original; 
                        mostrarNotificacionCaja('error', 'Fallo de conexión con el servidor.', false);
                    });
            }, true);
        });

        // ====================================================
        // 4.1.2 DESPLIEGUE/PLIEGUE DE LA CALCULADORA
        // ====================================================
        const btnToggleCalc = document.getElementById('btn-toggle-calc');
        const calcArea = document.querySelector('.calc-area');
        if (btnToggleCalc && calcArea) {
            btnToggleCalc.addEventListener('click', () => {
                const abierta = calcArea.classList.toggle('abierta');
                btnToggleCalc.innerHTML = abierta
                    ? '<i class="fas fa-calculator me-1"></i> Ocultar Calculadora'
                    : '<i class="fas fa-calculator me-1"></i> Calculadora';
            });
        }

        const ticketItems = document.getElementById('ticket-items');
        if (ticketItems) {
            ticketItems.addEventListener('click', function(e) {
                const btnQuitar = e.target.closest('.quitar-item');
                if (btnQuitar) {
                    const productoId = btnQuitar.getAttribute('data-id');
                    
                    fetch(`index.php?action=modo_caja&pos_action=quitar_de_mesa&id=${productoId}`)
                        .then(r => r.json())
                        .then(data => {
                            document.getElementById('ticket-items').innerHTML = data.ticket_html;
                            document.getElementById('ticket-total-amount').innerText = fmtPrecio(data.total_mesa);
                            
                            const mesaSeleccionada = document.querySelector('.mesa-card.seleccionada');
                            if(mesaSeleccionada) {
                                let totalDiv = mesaSeleccionada.querySelector('.mesa-total');
                                if(data.total_mesa == '0.00' && totalDiv) {
                                    totalDiv.remove();
                                } else if(totalDiv) {
                                    totalDiv.innerText = fmtPrecio(data.total_mesa);
                                }
                            }
                        })
                        .catch(err => mostrarNotificacionCaja('error', 'No se pudo retirar el producto.', false));
                }
            });
        }

        // ====================================================
        // 4.2 FIN DE DÍA (PDF TICKET + ESC/POS)
        // ====================================================
        function ejecutarFinDeDia() {
            fetch('index.php?action=modo_caja&pos_action=fin_de_dia')
                .then(r => r.text())
                .then(text => {
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch (e) {
                        console.error('Respuesta no JSON del servidor:', text.slice(0, 500));
                        mostrarNotificacionCaja('error', 'El servidor devolvió un error: ' + text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 120), false);
                        return;
                    }

                    if (!data.success) {
                        mostrarNotificacionCaja('error', data.error || 'No se pudo generar el informe.', false);
                        return;
                    }

                    function descargarBase64(b64, nombre, mime) {
                        try {
                            const bin = atob(b64);
                            const bytes = new Uint8Array(bin.length);
                            for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
                            const blob = new Blob([bytes], { type: mime });
                            const url = URL.createObjectURL(blob);
                            const enlace = document.createElement('a');
                            enlace.href = url;
                            enlace.download = nombre;
                            document.body.appendChild(enlace);
                            enlace.click();
                            document.body.removeChild(enlace);
                            URL.revokeObjectURL(url);
                        } catch (e) {
                            console.error('Error al descargar ' + nombre, e);
                        }
                    }

                    if (data.pdf_base64) {
                        descargarBase64(data.pdf_base64, 'fin_de_dia_' + data.fecha + '.pdf', 'application/pdf');

                        const ventana = window.open('', '_blank', 'width=400,height=600');
                        if (ventana) {
                            ventana.document.write(
                                '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">' +
                                '<title>Fin de Día - El Buen Gusto</title>' +
                                '<style>body{margin:0;}object{width:100%;height:100vh;border:none;}</style>' +
                                '</head><body>' +
                                '<object data="data:application/pdf;base64,' + data.pdf_base64 + '" type="application/pdf" width="100%" height="100%"></object>' +
                                '<script>window.onload=function(){setTimeout(function(){window.print();},600);};</' + 'script>' +
                                '</body></html>'
                            );
                            ventana.document.close();
                            ventana.focus();
                        }
                    }

                    if (data.escpos_base64) {
                        descargarBase64(data.escpos_base64, 'fin_de_dia_' + data.fecha + '.bin', 'application/octet-stream');
                    }

                    mostrarNotificacionCaja('success', 'Informe Fin de Día generado. Total: ' + fmtPrecio(data.total) + (data.pdf_error ? ' (PDF no disponible: ' + data.pdf_error.slice(0, 60) + ')' : ''), false);
                })
                .catch(() => mostrarNotificacionCaja('error', 'No se pudo conectar con el servidor (¿vendrá bien subido vendor/?).', false));
        }

        // ====================================================
        // 4.1 ACTUALIZACIÓN AUTOMÁTICA (POLLING) SIN RECARGAR
        // ====================================================
        function aplicarEstadoMesas(mesas) {
            if (!mesas) return;
            document.querySelectorAll('.mesa-card').forEach(card => {
                const mesaId = card.getAttribute('data-id');
                const mesa = mesas.find(m => String(m.id) === String(mesaId));
                if (!mesa) return;

                const esSeleccionada = card.classList.contains('seleccionada');

                card.classList.remove('libre', 'ocupada');
                card.classList.add(mesa.estado);

                const estadoSpan = card.querySelector('.mesa-estado');
                if (estadoSpan) {
                    estadoSpan.className = 'mesa-estado text-' + (mesa.estado === 'libre' ? 'success' : 'danger');
                    estadoSpan.innerText = mesa.estado.charAt(0).toUpperCase() + mesa.estado.slice(1);
                }

                let totalP = card.querySelector('.mesa-total');
                if (mesa.estado === 'ocupada') {
                    if (!totalP) {
                        totalP = document.createElement('p');
                        totalP.className = 'mesa-total';
                        card.appendChild(totalP);
                    }
                    totalP.innerText = fmtPrecio(mesa.pedido_total);
                } else if (totalP) {
                    totalP.remove();
                }

                if (esSeleccionada) card.classList.add('seleccionada');
            });
        }

        function aplicarTicket(ticketHtml, totalMesa, mesaActiva) {
            if (mesaActiva) {
                const ticketHeader = document.querySelector('.ticket-header');
                if (ticketHeader && !ticketHeader.textContent.includes(mesaActiva)) {
                    ticketHeader.innerHTML = `<i class="fas fa-receipt me-1"></i> MESA Nº ${mesaActiva}`;
                }
            }
            if (ticketHtml !== null && ticketHtml !== undefined) {
                const ticketItemsEl = document.getElementById('ticket-items');
                if (ticketItemsEl) ticketItemsEl.innerHTML = ticketHtml;
                const ticketTotal = document.getElementById('ticket-total-amount');
                if (ticketTotal && totalMesa !== null && totalMesa !== undefined) {
                    ticketTotal.innerText = fmtPrecio(totalMesa);
                }
            }
        }

        let ultimoPedidoClienteVisto = 0;
        const audioComanda = document.getElementById('audio-comanda');
        let audioCtx = null;

        function obtenerAudioContext() {
            if (!audioCtx) {
                const Ctor = window.AudioContext || window.webkitAudioContext;
                if (Ctor) audioCtx = new Ctor();
            }
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume().catch(() => {});
            }
            return audioCtx;
        }

        // Sonido de reserva generado con Web Audio (dos tonos), garantizado
        // aunque el navegador bloquee el autoplay o el mp3 no cargue.
        function sonarDispositivo() {
            const ac = obtenerAudioContext();
            if (!ac) return;
            const ahora = ac.currentTime;
            [0, 0.17].forEach((retraso, i) => {
                const osc = ac.createOscillator();
                const gain = ac.createGain();
                osc.type = 'sine';
                osc.frequency.value = [880, 1174.66][i];
                const t0 = ahora + retraso;
                gain.gain.setValueAtTime(0.0001, t0);
                gain.gain.exponentialRampToValueAtTime(0.28, t0 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.18);
                osc.connect(gain);
                gain.connect(ac.destination);
                osc.start(t0);
                osc.stop(t0 + 0.22);
            });
        }

        function reproducirComanda() {
            obtenerAudioContext();
            if (audioComanda && audioComanda.readyState >= 2) {
                try {
                    audioComanda.currentTime = 0;
                    const promesa = audioComanda.play();
                    if (promesa && promesa.catch) {
                        promesa.catch(() => sonarDispositivo());
                    }
                    return;
                } catch (e) {
                    sonarDispositivo();
                    return;
                }
            }
            sonarDispositivo();
        }

        if (audioComanda) {
            const desbloquearAudio = () => {
                obtenerAudioContext();
                try {
                    audioComanda.play().then(() => {
                        audioComanda.pause();
                        audioComanda.currentTime = 0;
                    }).catch(() => {});
                } catch (e) {}
                document.removeEventListener('pointerdown', desbloquearAudio);
                document.removeEventListener('keydown', desbloquearAudio);
            };
            document.addEventListener('pointerdown', desbloquearAudio);
            document.addEventListener('keydown', desbloquearAudio);
        }

        function detectarComandaNueva(ultimoPedidoCliente, comandaNueva) {
            if (!ultimoPedidoCliente) return;
            if (ultimoPedidoClienteVisto === 0) {
                ultimoPedidoClienteVisto = ultimoPedidoCliente;
                return;
            }
            if (ultimoPedidoCliente > ultimoPedidoClienteVisto) {
                ultimoPedidoClienteVisto = ultimoPedidoCliente;
                reproducirComanda();
                if (comandaNueva && comandaNueva.escpos_base64) {
                    descargarBin(comandaNueva.escpos_base64, 'comanda_mesa_' + comandaNueva.mesa_numero + '_' + Date.now() + '.bin');
                }
            }
        }

        setInterval(() => {
            fetch('index.php?action=modo_caja&pos_action=estado_pos')
                .then(r => r.json())
                .then(data => {
                    aplicarEstadoMesas(data.mesas);
                    detectarComandaNueva(data.ultimo_pedido_cliente, data.comanda_nueva);
                    if (data.mesa_activa) {
                        aplicarTicket(data.ticket_html, data.total_mesa, data.mesa_activa);
                    }
                })
                .catch(() => {});
        }, 3000);
    }

    // ========================================================
    // 5. FORMULARIO DE SOPORTE (PROXY LOCAL)
    // ========================================================
    const formSoporte = document.getElementById('form-soporte');
    if (formSoporte) {
        const submitBtn = formSoporte.querySelector('button[type="submit"]');

        formSoporte.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(formSoporte);

            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
            submitBtn.disabled = true;

            const modalSoporteElement = document.getElementById('modalSoporte');
            const modalSoporteInstance = bootstrap.Modal.getInstance(modalSoporteElement);
            
            const modalNotifElement = document.getElementById('modalNotificacion');
            const modalNotifInstance = bootstrap.Modal.getOrCreateInstance(modalNotifElement);
            
            const notifIcono = document.getElementById('notificacion-icono');
            const notifMensaje = document.getElementById('notificacion-mensaje');

            let autoCloseTimer;

            try {
                const response = await fetch("index.php?action=soporte", {
                    method: "POST",
                    body: formData
                });

                const data = await response.json();

                if (modalSoporteInstance) modalSoporteInstance.hide();

                if (data.success) {
                    formSoporte.reset();
                    notifIcono.innerHTML = '<i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>';
                    notifMensaje.innerText = "¡Éxito! Tu mensaje ha sido enviado.";
                } else {
                    notifIcono.innerHTML = '<i class="fas fa-times-circle text-danger" style="font-size: 4rem;"></i>';
                    notifMensaje.innerText = data.message || "Error al enviar el mensaje.";
                }

            } catch (error) {
                if (modalSoporteInstance) modalSoporteInstance.hide();
                notifIcono.innerHTML = '<i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>';
                notifMensaje.innerText = "Algo salió mal. Por favor, revisa tu conexión e inténtalo de nuevo.";
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                
                modalNotifInstance.show();

                clearTimeout(autoCloseTimer);
                autoCloseTimer = setTimeout(() => {
                    modalNotifInstance.hide();
                }, 5000);
            }
        });
    }

});

// ========================================================
// FUNCIONES AUXILIARES Y DE CALCULADORA
// ========================================================

function filtrar(categoria, btn) {
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    document.querySelectorAll('.card-caja').forEach(card => {
        const catCard = card.getAttribute('data-categoria');
        card.style.display = (catCard === categoria || categoria === 'todos') ? 'block' : 'none';
    });
}

function añadir(v) {
    const display = document.getElementById('calc-display');
    if(display.value === '0' && v !== '.') display.value = '';
    display.value += v;
}

function limpiar() { 
    document.getElementById('calc-display').value = '0'; 
}

function safeEvalMath(expr) {
    expr = expr.replace(/\s/g, '');
    if (!/^[\d+\-*/().]+$/.test(expr)) return NaN;

    const tokens = [];
    let i = 0;
    while (i < expr.length) {
        if ('+-*/()'.includes(expr[i])) {
            tokens.push(expr[i]);
            i++;
        } else if (/\d/.test(expr[i]) || expr[i] === '.') {
            let num = '';
            while (i < expr.length && (/\d/.test(expr[i]) || expr[i] === '.')) { num += expr[i]; i++; }
            tokens.push(parseFloat(num));
        } else {
            return NaN;
        }
    }

    let pos = 0;
    function peek() { return tokens[pos]; }
    function consume() { return tokens[pos++]; }

    function parseFactor() {
        let t = peek();
        if (typeof t === 'number') { consume(); return t; }
        if (t === '(') {
            consume();
            let val = parseExpr();
            if (peek() === ')') consume();
            return val;
        }
        if (t === '-') { consume(); return -parseFactor(); }
        return NaN;
    }

    function parseTerm() {
        let val = parseFactor();
        while (peek() === '*' || peek() === '/') {
            let op = consume();
            let right = parseFactor();
            val = op === '*' ? val * right : val / right;
        }
        return val;
    }

    function parseExpr() {
        let val = parseTerm();
        while (peek() === '+' || peek() === '-') {
            let op = consume();
            let right = parseTerm();
            val = op === '+' ? val + right : val - right;
        }
        return val;
    }

    let result = parseExpr();
    return isFinite(result) ? result : NaN;
}

function calcular() {
    const display = document.getElementById('calc-display');
    const result = safeEvalMath(display.value);
    if (isFinite(result)) {
        display.value = result;
    } else {
        display.value = 'Error';
        setTimeout(limpiar, 1000);
    }
}

function filtrarCatalogo(categoria, btn) {
    const botones = document.querySelectorAll('.btn-filtro-cat');
    botones.forEach(b => {
        b.classList.remove('active', 'btn-dark');
        b.classList.add('btn-outline-dark');
    });

    btn.classList.remove('btn-outline-dark');
    btn.classList.add('active', 'btn-dark');

    const tarjetas = document.querySelectorAll('.item-catalogo');
    tarjetas.forEach(tarjeta => {
        const catItem = tarjeta.getAttribute('data-categoria');
        if (categoria === 'todos' || catItem === categoria) {
            tarjeta.style.display = 'block';
        } else {
            tarjeta.style.display = 'none';
        }
    });
}

// ========================================================
// MODAL DE CONFIRMACIÓN GENÉRICO (sustituye a confirm())
// Uso: confirmarModal({titulo, mensaje, textoAceptar}, callback)
//      El callback se ejecuta una sola vez al pulsar "Confirmar".
// ========================================================
function confirmarModal(opciones, alConfirmar) {
    const modalEl = document.getElementById('modalConfirmacion');
    const tituloEl = document.getElementById('confirmacion-titulo');
    const mensajeEl = document.getElementById('confirmacion-mensaje');
    const btnConfirmar = document.getElementById('btn-confirmar-accion');
    if (!modalEl || !tituloEl || !mensajeEl || !btnConfirmar) return false;

    tituloEl.textContent = (opciones && opciones.titulo) || '¿Estás seguro?';
    mensajeEl.textContent = (opciones && opciones.mensaje) || '';
    btnConfirmar.innerHTML = (opciones && opciones.textoAceptar) || '<i class="fas fa-check me-1"></i> Confirmar';
    modalEl._onConfirm = (typeof alConfirmar === 'function') ? alConfirmar : null;

    if (!modalEl.dataset.registrado) {
        modalEl.dataset.registrado = '1';
        btnConfirmar.addEventListener('click', () => {
            const cb = modalEl._onConfirm;
            modalEl._onConfirm = null;
            modalEl.querySelectorAll('[data-bs-dismiss="modal"]').forEach(b => b.click());
            if (typeof cb === 'function') cb();
        });
    }

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
    return true;
}

// ========================================================
// MODAL DE NOTIFICACIÓN GENÉRICO (sustituye a alert())
// Uso: notificarModal(iconoHtml, mensajeHtml)
// ========================================================
function notificarModal(iconoHtml, mensaje) {
    const modalEl = document.getElementById('modalNotificacion');
    const modalContent = modalEl && modalEl.querySelector('.modal-content');
    const notifIcono = document.getElementById('notificacion-icono');
    const notifMensaje = document.getElementById('notificacion-mensaje');
    if (!modalEl || !notifIcono || !notifMensaje) return false;

    if (modalContent) {
        modalContent.style.backgroundColor = '#2c3e50';
        modalContent.style.color = 'white';
    }
    notifIcono.innerHTML = iconoHtml || '<i class="fas fa-info-circle text-info" style="font-size: 4rem;"></i>';
    notifMensaje.innerHTML = '<p class="text-white mb-0">' + String(mensaje).replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[c]) + '</p>';

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
    return true;
}