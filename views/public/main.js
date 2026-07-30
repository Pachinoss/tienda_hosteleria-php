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

    const syncBadges = (count) => {
        if (count > 0) {
            if (cartBadge) { cartBadge.style.display = 'inline'; cartBadge.innerText = count; }
            if (listBadge) { listBadge.style.display = 'inline'; listBadge.innerText = count; }
        } else {
            if (cartBadge) cartBadge.style.display = 'none';
            if (listBadge) listBadge.style.display = 'none';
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
    // 3. CONFIRMAR PEDIDO (CARRITO) - CON MODAL PERSONALIZADO
    // ========================================================
    const btnConfirmar = document.getElementById('btn-confirmar-pedido');
    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', () => {
            const modalNotifElement = document.getElementById('modalNotificacion');
            if (!modalNotifElement) return;

            // Ajustar el modal al estilo oscuro de la página
            const modalContent = modalNotifElement.querySelector('.modal-content');
            if (modalContent) {
                modalContent.style.backgroundColor = '#2c3e50';
                modalContent.style.color = 'white';
            }

            const notifIcono = document.getElementById('notificacion-icono');
            const notifMensaje = document.getElementById('notificacion-mensaje');

            if (notifIcono) notifIcono.innerHTML = '<i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>';
            if (notifMensaje) notifMensaje.innerHTML = '<p class="text-white">¡Pedido procesado con éxito!</p>';
			// apartir de aqui el sistema stripe(Saas)

            const modalNotifInstance = bootstrap.Modal.getOrCreateInstance(modalNotifElement);
            modalNotifInstance.show();

            // Vaciar el carrito mediante petición silenciosa y redirigir al cabo de 3 segundos o al cerrar
            fetch('index.php?action=vaciarCarrito');

            let timerRedireccion = setTimeout(() => {
                modalNotifInstance.hide();
                window.location.href = 'index.php?action=listar';
            }, 3000);

            // Si el usuario pulsa aceptar antes, redirige inmediatamente
            const btnAceptarModal = modalNotifElement.querySelector('[data-bs-dismiss="modal"]');
            if (btnAceptarModal) {
                btnAceptarModal.onclick = () => {
                    clearTimeout(timerRedireccion);
                    window.location.href = 'index.php?action=listar';
                };
            }
        });
    }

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

                                document.getElementById('ticket-items').innerHTML = '<tr><td colspan="4" class="text-center text-secondary small py-5">Mesa seleccionada. Añade platos.</td></tr>';
                                document.getElementById('ticket-total-amount').innerText = '€0.00';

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

        const btnConfirmarAccionPos = document.getElementById('btn-confirmar-accion-pos');
        if (btnConfirmarAccionPos) {
            btnConfirmarAccionPos.addEventListener('click', function() {
                
                const modalConf = bootstrap.Modal.getInstance(document.getElementById('modalConfirmacionPos'));
                if (modalConf) modalConf.hide();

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
                            if (data.success) {
                                const msjExito = accionPendientePos === 'cobrar' ? '¡Pago cobrado con éxito!' : 'Mesa liberada correctamente.';
                                
                                const ticketItems = document.getElementById('ticket-items');
                                if(ticketItems) ticketItems.innerHTML = '<tr><td colspan="4" class="text-center text-secondary small py-5">Pulsa una mesa para comenzar</td></tr>';
                                
                                const ticketTotal = document.getElementById('ticket-total-amount');
                                if(ticketTotal) ticketTotal.innerText = '€0.00';
                                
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

        document.querySelectorAll('.btn-add-caja').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopImmediatePropagation();
                if (this.disabled) return; 

                const productoId = this.getAttribute('data-id');
                const original = this.innerHTML;
                
                this.innerHTML = '<i class="fas fa-check text-success"></i>';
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
                            document.getElementById('ticket-total-amount').innerText = `€${data.total_mesa}`;
                            
                            const mesaSeleccionada = document.querySelector('.mesa-card.seleccionada');
                            if(mesaSeleccionada) {
                                let totalDiv = mesaSeleccionada.querySelector('.mesa-total');
                                if(!totalDiv) {
                                    totalDiv = document.createElement('p');
                                    totalDiv.className = 'mesa-total';
                                    mesaSeleccionada.appendChild(totalDiv);
                                }
                                totalDiv.innerText = `€${data.total_mesa}`;
                            }
                            
                            setTimeout(() => { this.innerHTML = original; }, 300);
                            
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
                            document.getElementById('ticket-total-amount').innerText = `€${data.total_mesa}`;
                            
                            const mesaSeleccionada = document.querySelector('.mesa-card.seleccionada');
                            if(mesaSeleccionada) {
                                let totalDiv = mesaSeleccionada.querySelector('.mesa-total');
                                if(data.total_mesa == '0.00' && totalDiv) {
                                    totalDiv.remove();
                                } else if(totalDiv) {
                                    totalDiv.innerText = `€${data.total_mesa}`;
                                }
                            }
                        })
                        .catch(err => mostrarNotificacionCaja('error', 'No se pudo retirar el producto.', false));
                }
            });
        }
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