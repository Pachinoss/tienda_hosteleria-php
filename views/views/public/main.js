/**
 * Archivo principal de JavaScript para la gestión de la interfaz de usuario,
 * carrito de compras y sistema POS (Modo Caja).
 */
document.addEventListener("DOMContentLoaded", () => {
    
    // ========================================================
    // 1. RELOJ Y FECHA PRINCIPAL
    // ========================================================
    /**
     * Configura y formatea la fecha actual en el elemento designado.
     */
    const timeElement = document.getElementById("current-date");
    if (timeElement) {
        const hoy = new Date();
        const anio = hoy.getFullYear();
        const mes = String(hoy.getMonth() + 1).padStart(2, '0');
        const dia = String(hoy.getDate()).padStart(2, '0');
        
        // Asignar atributo datetime para accesibilidad y SEO
        timeElement.setAttribute("datetime", `${anio}-${mes}-${dia}`);
        
        // Formatear la fecha en español
        const opciones = { day: '2-digit', month: 'long', year: 'numeric' };
        timeElement.textContent = hoy.toLocaleDateString('es-ES', opciones);
    }

    // ========================================================
    // 2. CARRITO DE COMPRAS AJAX (UNIFICADO)
    // ========================================================
    const cartBadge = document.getElementById('cart-count-badge');
    const listBadge = document.getElementById('cart-count-badge-listado');

    /**
     * Sincroniza los contadores visuales del carrito en la interfaz.
     * @param {number} count - Cantidad actual de artículos en el carrito.
     */
    const syncBadges = (count) => {
        if (count > 0) {
            if (cartBadge) { cartBadge.style.display = 'inline'; cartBadge.innerText = count; }
            if (listBadge) { listBadge.style.display = 'inline'; listBadge.innerText = count; }
        } else {
            if (cartBadge) cartBadge.style.display = 'none';
            if (listBadge) listBadge.style.display = 'none';
        }
    };

    /**
     * Manejador de eventos para los botones de añadir al carrito.
     * Envía petición AJAX para agregar el producto sin recargar la página.
     */
    document.querySelectorAll('.btn-add-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            
            // Obtener ID del producto desde el atributo data o la URL
            const id = this.getAttribute('data-id') || (new URL(this.href)).searchParams.get('id');
            if(!id) return;

            const url = `index.php?action=add&id=${id}&ajax=true`;
            const originalHtml = this.innerHTML;
            const originalClass = this.className;
            
            // Estado visual de carga
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            this.classList.add('disabled');
            
            fetch(url)
                .then(response => {
                    if (!response.ok) throw new Error("Error en red");
                    return response.json();
                })
                .then(data => {
                    syncBadges(data.count);
                    
                    // Estado visual de éxito
                    this.innerHTML = '<i class="fas fa-check"></i>';
                    this.classList.remove('disabled', 'btn-warning');
                    this.classList.add('btn-outline-success');
                    
                    // Restaurar botón después de 1.5 segundos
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
    // 3. CONFIRMAR PEDIDO
    // ========================================================
    /**
     * Evento para la confirmación de la orden en la vista de carrito.
     */
    const btnConfirmar = document.getElementById('btn-confirmar-pedido');
    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', () => {
            alert('¡Pedido procesado con éxito!');
        });
    }

    // ========================================================
    // 4. SISTEMA POS (MODO CAJA)
    // ========================================================
    if (document.querySelector('.pos-container')) {
        
        /**
         * Reloj en tiempo real para el entorno de caja.
         */
        setInterval(() => {
            const reloj = document.getElementById('reloj');
            if(reloj) reloj.innerText = new Date().toLocaleTimeString('es-ES');
        }, 1000);

        /**
         * SELECCIONAR MESA
         * Permite al usuario activar una mesa para tomar su pedido.
         */
        document.querySelectorAll('.mesa-card').forEach(card => {
            card.addEventListener('click', function() {
                const mesaId = this.getAttribute('data-id');
                
                fetch(`index.php?action=modo_caja&pos_action=seleccionar_mesa&id=${mesaId}`)
                    .then(r => r.text())
                    .then(text => {
                        try {
                            const data = JSON.parse(text);
                            if(data.success) {
                                location.reload(); 
                            } else {
                                alert("Error: " + (data.error || "Desconocido"));
                            }
                        } catch(e) {
                            alert("Error crítico del servidor al seleccionar mesa:\n\n" + text);
                            console.error("Respuesta del servidor:", text);
                        }
                    })
                    .catch(err => alert("Error de conexión: " + err));
            });
        });

        /**
         * BOTÓN COBRAR
         * Registra el pago y libera la mesa actual.
         */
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

        /**
         * BOTÓN LIBERAR MESA
         * Elimina el pedido actual y libera la mesa sin registrar cobro.
         */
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

        /**
         * AÑADIR PRODUCTO A MESA
         * Agrega un artículo específico al ticket de la mesa seleccionada.
         */
        document.querySelectorAll('.btn-add-caja').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopImmediatePropagation();
                if (this.disabled) return; 

                const productoId = this.getAttribute('data-id');
                const original = this.innerHTML;
                
                // Efecto visual de adición temporal
                this.innerHTML = '<i class="fas fa-check text-success"></i>';
                this.disabled = true;
                
                fetch(`index.php?action=modo_caja&pos_action=add_a_mesa&id=${productoId}`)
                    .then(r => r.text())
                    .then(text => {
                        try {
                            const data = JSON.parse(text);
                            this.disabled = false;
                            
                            // Manejo de errores controlados desde el backend
                            if (data.error) {
                                alert(data.error);
                                this.innerHTML = original;
                                return;
                            }
                            
                            // Actualizar la interfaz del ticket y el total general
                            document.getElementById('ticket-items').innerHTML = data.ticket_html;
                            document.getElementById('ticket-total-amount').innerText = `€${data.total_mesa}`;
                            
                            // Actualizar el monto mostrado en la tarjeta de la mesa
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
                            alert("Error crítico del servidor al añadir producto:\n\n" + text);
                        }
                    })
                    .catch(() => { 
                        this.disabled = false;
                        this.innerHTML = original; 
                        alert("Fallo de conexión con el servidor.");
                    });
            }, true);
        });

        /**
         * QUITAR PRODUCTO DEL TICKET
         * Elimina un artículo específico del ticket mediante delegación de eventos.
         */
        const ticketItems = document.getElementById('ticket-items');
        if (ticketItems) {
            ticketItems.addEventListener('click', function(e) {
                const btnQuitar = e.target.closest('.quitar-item');
                if (btnQuitar) {
                    const productoId = btnQuitar.getAttribute('data-id');
                    
                    fetch(`index.php?action=modo_caja&pos_action=quitar_de_mesa&id=${productoId}`)
                        .then(r => r.json())
                        .then(data => {
                            // Renderizar el nuevo listado y total
                            document.getElementById('ticket-items').innerHTML = data.ticket_html;
                            document.getElementById('ticket-total-amount').innerText = `€${data.total_mesa}`;
                            
                            // Actualizar la visualización de la tarjeta de mesa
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

// ========================================================
// FUNCIONES AUXILIARES Y DE CALCULADORA
// ========================================================

/**
 * Filtra las tarjetas en el entorno POS según la categoría seleccionada.
 * @param {string} categoria - Identificador de la categoría a mostrar.
 * @param {HTMLElement} btn - Botón que desencadena el filtro para aplicar estilos de estado activo.
 */
function filtrar(categoria, btn) {
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    document.querySelectorAll('.card-caja').forEach(card => {
        const catCard = card.getAttribute('data-categoria');
        card.style.display = (catCard === categoria || categoria === 'todos') ? 'block' : 'none';
    });
}

/**
 * Añade valores a la pantalla de la calculadora POS.
 * @param {string|number} v - Valor numérico o decimal ingresado.
 */
function añadir(v) {
    const display = document.getElementById('calc-display');
    if(display.value === '0' && v !== '.') display.value = '';
    display.value += v;
}

/**
 * Limpia la pantalla de la calculadora POS dejándola en 0.
 */
function limpiar() { 
    document.getElementById('calc-display').value = '0'; 
}

/**
 * Evalúa la expresión matemática ingresada en la pantalla de la calculadora POS.
 */
function calcular() {
    const display = document.getElementById('calc-display');
    try { 
        // Se utiliza Function para evaluar de forma segura en lugar de eval
        display.value = new Function('return ' + display.value)(); 
    } 
    catch(e) { 
        display.value = 'Error'; 
        setTimeout(limpiar, 1000); 
    }
}

/**
 * Filtra las tarjetas de productos en el catálogo general.
 * @param {string} categoria - Categoría del producto.
 * @param {HTMLElement} btn - Elemento DOM del botón para alternar estilos visuales.
 */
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