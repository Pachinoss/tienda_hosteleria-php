document.addEventListener("DOMContentLoaded", () => {
    // 1. Reloj / Fecha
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

    // 2. Carrito AJAX (Unificado)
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
            if(!id) return;

            const url = `index.php?action=add&id=${id}&ajax=true`;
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

    // 3. Confirmar Pedido (Procedente de carrito.php)
    const btnConfirmar = document.getElementById('btn-confirmar-pedido');
    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', () => {
            alert('¡Pedido procesado con éxito!');
        });
    }

    // 4. SISTEMA POS (MODO CAJA)
    if (document.querySelector('.pos-container')) {
        
        setInterval(() => {
            const reloj = document.getElementById('reloj');
            if(reloj) reloj.innerText = new Date().toLocaleTimeString('es-ES');
        }, 1000);

        // SELECCIONAR MESA
        document.querySelectorAll('.mesa-card').forEach(card => {
            card.addEventListener('click', function() {
                const mesaId = this.getAttribute('data-id');
                fetch(`index.php?action=modo_caja&pos_action=seleccionar_mesa&id=${mesaId}`)
                    .then(r => r.json())
                    .then(data => {
                        if(data.success) {
                            location.reload(); 
                        }
                    });
            });
        });

        // BOTÓN COBRAR (Cobra el pedido y libera la mesa automáticamente)
        const btnCobrar = document.getElementById('btn-cobrar');
        if (btnCobrar) {
            btnCobrar.addEventListener('click', function() {
                if (!confirm('¿Confirmar cobro de la mesa? Esto registrará el pago y dejará la mesa libre.')) return;

                fetch('index.php?action=modo_caja&pos_action=cobrar_mesa')
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            alert('¡Pago cobrado con éxito!');
                            location.reload(); 
                        } else {
                            alert(data.error || 'Selecciona una mesa activa primero.');
                        }
                    })
                    .catch(err => console.error('Error al cobrar:', err));
            });
        }

        // BOTÓN LIBERAR MESA (Solo libera la mesa sin cobrar)
        const btnLiberar = document.getElementById('btn-liberar');
        if (btnLiberar) {
            btnLiberar.addEventListener('click', function() {
                if (!confirm('¿Deseas liberar esta mesa sin cobrar? Se borrará el pedido actual.')) return;

                fetch('index.php?action=modo_caja&pos_action=liberar_mesa')
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            location.reload(); 
                        } else {
                            alert(data.error || 'Selecciona una mesa activa primero.');
                        }
                    })
                    .catch(err => console.error('Error al liberar mesa:', err));
            });
        }

        // AÑADIR PRODUCTO A MESA
        document.querySelectorAll('.btn-add-caja').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopImmediatePropagation();
                if (this.disabled) return; 

                const productoId = this.getAttribute('data-id');
                const original = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check text-success"></i>';
                this.disabled = true;
                
                fetch(`index.php?action=modo_caja&pos_action=add_a_mesa&id=${productoId}`)
                    .then(r => r.json())
                    .then(data => {
                        this.disabled = false;
                        if (data.error) {
                            alert(data.error);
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
                    })
                    .catch(() => { 
                        this.disabled = false;
                        this.innerHTML = original; 
                    });
            }, true);
        });

        // QUITAR PRODUCTO DEL TICKET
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
                        });
                }
            });
        }
    }
});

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

function limpiar() { document.getElementById('calc-display').value = '0'; }

function calcular() {
    const display = document.getElementById('calc-display');
    try { display.value = new Function('return ' + display.value)(); } 
    catch(e) { display.value = 'Error'; setTimeout(limpiar, 1000); }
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