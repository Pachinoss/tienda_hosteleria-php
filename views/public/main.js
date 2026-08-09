/**
 * Archivo principal de JavaScript para la gestión de la interfaz de usuario,
 * carrito de compras y sistema POS (Modo Caja).
 */
document.addEventListener("DOMContentLoaded", () => {
    
    // ========================================================
    // 1. RELOJ Y FECHA PRINCIPAL
    // ========================================================
    const timeElement = document.getElementById("current-date");
    if (timeElement) {
        const hoy = new Date();
        const anio = hoy.getFullYear();
        const mes = String(hoy.getMonth() + 1).padStart(2, '0');
        const dia = String(hoy.getDate()).padStart(2, '0');
        
        timeElement.setAttribute("datetime", `${anio}-${mes}-${dia}`);
        
        const opciones = { day: '2-digit', month: 'long', year: 'numeric' };
        timeElement.textContent = hoy.toLocaleDateString('es-ES', opciones);
    }

    // ========================================================
    // 2. CARRITO DE COMPRAS AJAX (UNIFICADO)
    // ========================================================
    const cartBadge = document.getElementById('cart-count-badge');
    const listBadge = document.getElementById('cart-count-badge-listado');
    const floatBadge = document.getElementById('cart-count-badge-flotante');
    const finalBadge = document.getElementById('cart-count-badge-final');

    const fmtPrecio = (n) => Number(n).toFixed(2).replace('.', ',') + ' €';

    const syncBadges = (count) => {
        if (count > 0) {
            if (cartBadge) { cartBadge.style.display = 'inline'; cartBadge.innerText = count; }
            if (listBadge) { listBadge.style.display = 'inline'; listBadge.innerText = count; }
            if (floatBadge) { floatBadge.style.display = 'inline'; floatBadge.innerText = count; }
            if (finalBadge) { finalBadge.style.display = 'inline'; finalBadge.innerText = count; }
        } else {
            if (cartBadge) cartBadge.style.display = 'none';
            if (listBadge) listBadge.style.display = 'none';
            if (floatBadge) floatBadge.style.display = 'none';
            if (finalBadge) finalBadge.style.display = 'none';
        }
    };

    document.querySelectorAll('.btn-add-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            
            const id = this.getAttribute('data-id') || (new URL(this.href)).searchParams.get('id');
            const mesa = this.getAttribute('data-mesa') || '';
            if(!id) return;

            const url = `index.php?action=add&id=${id}&ajax=true${mesa ? '&mesa=' + mesa : ''}`;
            const originalHtml = this.innerHTML;
            const originalClass = this.className;
            
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            this.classList.add('disabled');
            
            fetch(url)
                .then(response => {
                    if (!response.ok) throw new Error("Error en red");
                    return response.json();
                })
                .then(data => {
                    syncBadges(data.count);
                    document.dispatchEvent(new CustomEvent('carrito-actualizado', { detail: { count: data.count } }));
                    
                    this.innerHTML = '<i class="fas fa-check"></i>';
                    this.classList.remove('disabled', 'btn-warning');
                    this.classList.add('btn-outline-success');
                    
                    setTimeout(() => {
                        this.innerHTML = originalHtml;
                        this.className = originalClass;
                        this.classList.remove('disabled');
                    }, 1500);
                })
                .catch(error => {
                    console.error("Error al añadir al carrito:", error);
                    this.innerHTML = originalHtml;
                    this.className = originalClass;
                    this.classList.remove('disabled');
                });
        });
    });

    // ========================================================
    // 2.1 BOTÓN FLOTANTE "VER MI PEDIDO" (listar.php)
    // ========================================================
    const btnVerPedido = document.getElementById('btn-ver-pedido');
    const btnFlotante = document.getElementById('btn-ver-pedido-flotante');
    const btnVerPedidoFinal = document.getElementById('btn-ver-pedido-final');
    const finalCarta = document.getElementById('final-carta');
    if (btnVerPedido && btnFlotante) {
        const actualizarBotonFlotante = () => {
            const alturaVista = window.innerHeight || document.documentElement.clientHeight;
            const r = btnVerPedido.getBoundingClientRect();
            const topVisible = r.bottom > 0 && r.top < alturaVista;
            let finalVisible = false;
            if (finalCarta) {
                const fr = finalCarta.getBoundingClientRect();
                finalVisible = fr.top < alturaVista;
            }
            btnFlotante.classList.toggle('oculto', topVisible || finalVisible);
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
    const enlaceCarritoNavbar = document.querySelector('.navbar .nav-link[href*="verCarrito"]');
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
            if (btnMas) {
                btnMas.classList.toggle('btn-warning', qty === 0);
                btnMas.classList.toggle('btn-outline-dark', qty > 0);
            }
            if (textoMas) textoMas.textContent = '';
            //if (textoMas) textoMas.textContent = qty > 0 ? '' : 'Añadir';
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

    [btnVerPedido, btnFlotante, enlaceCarritoNavbar].forEach(el => {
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
    // 3. CONFIRMAR PEDIDO (CARRITO) - CON MODAL PERSONALIZADO
    // ========================================================
    const btnConfirmar = document.getElementById('btn-confirmar-pedido');
    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', () => {
            const modalNotifElement = document.getElementById('modalNotificacion');
            if (!modalNotifElement) return;

            const modalContent = modalNotifElement.querySelector('.modal-content');
            if (modalContent) {
                modalContent.style.backgroundColor = '#2c3e50';
                modalContent.style.color = 'white';
            }

            const notifIcono = document.getElementById('notificacion-icono');
            const notifMensaje = document.getElementById('notificacion-mensaje');

            btnConfirmar.disabled = true;
            btnConfirmar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Procesando...';

            const pedidoComentario = document.getElementById('pedido-comentario');
            const pedidoParaLlevar = document.getElementById('pedido-para-llevar');
            const params = new URLSearchParams();
            if (pedidoComentario && pedidoComentario.value) params.set('comentario', pedidoComentario.value);
            if (pedidoParaLlevar && pedidoParaLlevar.checked) params.set('para_llevar', '1');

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
                        fetch('index.php?action=vaciarCarrito');
                    } else {
                        if (notifIcono) notifIcono.innerHTML = '<i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>';
                        if (notifMensaje) notifMensaje.innerHTML = '<p class="text-white mb-0">' + (data.error || 'No se pudo confirmar el pedido.') + '</p>';
                    }

                    const success = !!(data && data.success);
                    const modalNotifInstance = bootstrap.Modal.getOrCreateInstance(modalNotifElement);
                    modalNotifInstance.show();

                    let timerRedireccion = setTimeout(() => {
                        modalNotifInstance.hide();
                        window.location.href = 'index.php?action=' + (success ? 'listar' : 'verCarrito');
                    }, 3000);

                    const btnAceptarModal = modalNotifElement.querySelector('[data-bs-dismiss="modal"]');
                    if (btnAceptarModal) {
                        btnAceptarModal.onclick = () => {
                            clearTimeout(timerRedireccion);
                            window.location.href = 'index.php?action=' + (success ? 'listar' : 'verCarrito');
                        };
                    }
                })
                .catch(() => {
                    btnConfirmar.disabled = false;
                    btnConfirmar.innerHTML = '<i class="fas fa-credit-card me-2"></i> Confirmar Pedido';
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
                abrirConfirmacionCaja('cobrar', '¿Confirmar cobro de la mesa? Esto registrará el pago y dejará la mesa libre.');
            });
        }

        const btnLiberar = document.getElementById('btn-liberar');
        if (btnLiberar) {
            btnLiberar.addEventListener('click', function() {
                abrirConfirmacionCaja('liberar', '¿Deseas liberar esta mesa sin cobrar? Se borrará el pedido actual.');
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
                    fetch(urlAccion)
                        .then(r => r.json())
                        .then(data => {
                            if (data && data.success) {
                                const msjExito = accionPendientePos === 'cobrar' ? '¡Pago cobrado con éxito!' : 'Mesa liberada correctamente.';
                                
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
                
                this.innerHTML = '<i class="fas fa-check text-success" style="font-size: 64px;"></i>';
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

        function reproducirComanda() {
            if (!audioComanda) return;
            try {
                audioComanda.currentTime = 0;
                audioComanda.play();
            } catch (e) {}
        }

        if (audioComanda) {
            const desbloquearAudio = () => {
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

        function detectarComandaNueva(ultimoPedidoCliente) {
            if (!ultimoPedidoCliente) return;
            if (ultimoPedidoClienteVisto === 0) {
                ultimoPedidoClienteVisto = ultimoPedidoCliente;
                return;
            }
            if (ultimoPedidoCliente > ultimoPedidoClienteVisto) {
                ultimoPedidoClienteVisto = ultimoPedidoCliente;
                reproducirComanda();
            }
        }

        setInterval(() => {
            fetch('index.php?action=modo_caja&pos_action=estado_pos')
                .then(r => r.json())
                .then(data => {
                    aplicarEstadoMesas(data.mesas);
                    detectarComandaNueva(data.ultimo_pedido_cliente);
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