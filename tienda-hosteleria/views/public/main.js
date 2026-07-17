//===================================================//
//        Actualiza la hora siempre y fecha          //
//===================================================//

    document.addEventListener("DOMContentLoaded", () => {
        const timeElement = document.getElementById("current-date");
        const hoy = new Date();

        // 1. Formato para el atributo datetime (YYYY-MM-DD)
        const anio = hoy.getFullYear();
        const mes = String(hoy.getMonth() + 1).padStart(2, '0');
        const dia = String(hoy.getDate()).padStart(2, '0');
        timeElement.setAttribute("datetime", `${anio}-${mes}-${dia}`);

        // 2. Formato legible para tus usuarios (ej: "19 de mayo de 2026")
        const opciones = { day: '2-digit', month: 'long', year: 'numeric' };
        const fechaFormateada = hoy.toLocaleDateString('es-ES', opciones);

        // 3. Insertar el texto en el HTML (Capitalizando la primera letra opcionalmente)
        timeElement.textContent = fechaFormateada;
    });

//===================================================//
//    SCRIPT PARA AÑADIR AL CARRITO SIN RECARGAR     //
//===================================================//
document.addEventListener('DOMContentLoaded', function() {
    const cartBadge = document.getElementById('cart-count-badge');

    // Buscamos todos los botones que tengan la clase 'btn-add-cart'
    document.querySelectorAll('.btn-add-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault(); // 1. Evita que el enlace recargue la página

            const url = this.href + '&ajax=true'; // 2. Le añadimos a la URL el parámetro ajax
            const originalHtml = this.innerHTML; // Guardamos el texto original del botón

            // 3. Efecto visual de "cargando" mientras trabaja
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Añadiendo...';
            this.classList.add('disabled');

            // 4. Llamada al servidor en segundo plano
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    // 5. Actualizamos el numerito del carrito del header
                    if (data.count > 0) {
                        cartBadge.style.display = 'inline';
                        cartBadge.innerText = data.count;
                    } else {
                        cartBadge.style.display = 'none';
                    }

                    // 6. Efecto visual de éxito en el botón
                    this.innerHTML = '<i class="fas fa-check"></i> ¡Añadido!';
                    this.classList.remove('btn-success', 'disabled');
                    this.classList.add('btn-outline-success');

                    // 7. Pasados 1.5 segundos, volvemos el botón a la normalidad
                    setTimeout(() => {
                        this.innerHTML = originalHtml;
                        this.classList.remove('btn-outline-success');
                        this.classList.add('btn-success');
                    }, 1500);

                })
                .catch(error => {
                    console.error('Error:', error);
                    this.innerHTML = originalHtml; // Si falla, devolvemos el botón a la normalidad
                    this.classList.remove('disabled');
                });
        });
    });
});

//=========================================================//
//                        carrito AJAX                     //
//=========================================================//
document.addEventListener('DOMContentLoaded', function() {
    const cartBadge = document.getElementById('cart-count-badge');
    
    // Busca cualquier elemento que tenga la clase btn-add-cart
    document.querySelectorAll('.btn-add-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Obtenemos el ID del producto desde el atributo "data-id"
            const id = this.getAttribute('data-id');
            if(!id) return;

            // Construimos la URL dinámicamente
            const url = `index.php?action=add&id=${id}&ajax=true`;
            const originalHtml = this.innerHTML;
            
            // Animación de carga
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            this.classList.add('disabled');
            
            // Petición al servidor
            fetch(url).then(response => response.json()).then(data => {
                // Actualizamos el numerito del carrito
                if (data.count > 0) { 
                    cartBadge.style.display = 'inline'; 
                    cartBadge.innerText = data.count; 
                } else { 
                    cartBadge.style.display = 'none'; 
                }
                
                // Animación de éxito
                this.innerHTML = '<i class="fas fa-check"></i>';
                this.classList.remove('disabled', 'btn-warning'); 
                this.classList.add('btn-outline-warning');
                
                // Volvemos el botón a la normalidad pasados 1.5 segundos
                setTimeout(() => { 
                    this.innerHTML = originalHtml; 
                    this.classList.remove('btn-outline-warning'); 
                    this.classList.add('btn-warning'); 
                }, 1500);
            }).catch(error => { 
                // Si falla, dejamos el botón como estaba
                this.innerHTML = originalHtml; 
                this.classList.remove('disabled'); 
            });
        });
    });
});

// ======================================================================
// SISTEMA POS (MODO CAJA)
// ======================================================================
if (document.querySelector('.pos-container')) {
    
    // Reloj
    setInterval(() => { 
        const reloj = document.getElementById('reloj');
        if(reloj) reloj.innerText = new Date().toLocaleTimeString('es-ES'); 
    }, 1000);

    // FILTRAR POR CATEGORÍA (Ahora busca el atributo data-categoria real de la BD)
    function filtrar(categoria, btn) {
        document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.card-caja').forEach(card => {
            // Si es 'todos' o si coincide con la categoría de la tarjeta, la muestra
            const catCard = card.getAttribute('data-categoria');
            card.style.display = (catCard === categoria || categoria === 'todos') ? 'block' : 'none';
        });
    }

    // Calculadora
    const display = document.getElementById('calc-display');
    function añadir(v) { if(display.value === '0' && v !== '.') display.value = ''; display.value += v; }
    function limpiar() { display.value = '0'; }
    function calcular() {
        try { display.value = new Function('return ' + display.value)(); } 
        catch(e) { display.value = 'Error'; setTimeout(limpiar, 1000); }
    }

    // SELECCIONAR MESA
    document.querySelectorAll('.mesa-card').forEach(card => {
        card.addEventListener('click', function() {
            const mesaId = this.getAttribute('data-id');
            
            fetch(`modo_caja.php?pos_action=seleccionar_mesa&id=${mesaId}`)
                .then(r => r.json())
                .then(data => {
                    if(data.success) {
                        document.querySelectorAll('.mesa-card').forEach(c => c.classList.remove('seleccionada'));
                        this.classList.add('seleccionada');
                        this.classList.remove('libre');
                        this.classList.add('ocupada');
                        this.querySelector('.mesa-estado').innerText = 'Ocupada';
                        this.querySelector('.mesa-estado').className = 'mesa-estado text-danger';
                        
                        document.querySelector('.ticket-header').innerHTML = `<i class="fas fa-receipt me-1"></i> MESA Nº ${mesaId}`;
                        document.getElementById('ticket-items').innerHTML = '<tr><td colspan="4" class="text-center text-secondary small py-3">Mesa abierta. Añade productos.</td></tr>';
                        document.getElementById('ticket-total-amount').innerText = '€0.00';
                    }
                });
        });
    });

    // AÑADIR PRODUCTO A LA MESA SELECCIONADA
    document.querySelectorAll('.btn-add-caja').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopImmediatePropagation();
            const productoId = this.getAttribute('data-id');
            const original = this.innerHTML;
            this.innerHTML = '<i class="fas fa-check text-success"></i>';
            
            fetch(`modo_caja.php?pos_action=add_a_mesa&id=${productoId}`)
                .then(r => r.json())
                .then(data => {
                    document.getElementById('ticket-items').innerHTML = data.ticket_html;
                    document.getElementById('ticket-total-amount').innerText = `€${data.total_mesa}`;
                    
                    // Actualizar precio en la mesa de la derecha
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
                    setTimeout(() => { this.innerHTML = original; }, 200);
                })
                .catch(() => { this.innerHTML = original; });
        }, true);
    });

    // QUITAR PRODUCTO DEL TICKET
    document.getElementById('ticket-items').addEventListener('click', function(e) {
        if (e.target.closest('.quitar-item')) {
            const btnQuitar = e.target.closest('.quitar-item');
            const productoId = btnQuitar.getAttribute('data-id');
            
            fetch(`modo_caja.php?pos_action=quitar_de_mesa&id=${productoId}`)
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

//===================================================================//
//                         script de carrito                         //
//===================================================================//

    document.addEventListener('DOMContentLoaded', function() {
        const cartBadge = document.getElementById('cart-count-badge-kiosko');
        
        document.querySelectorAll('.btn-add-cart').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopImmediatePropagation(); 
                
                const id = this.getAttribute('data-id');
                if(!id) return;

                const url = `index.php?action=add&id=${id}&ajax=true`;
                const originalHtml = this.innerHTML;
                const originalClass = this.className;
                
                this.innerHTML = '<i class="fas fa-check"></i> Añadido';
                this.disabled = true;
                this.classList.remove('btn-warning'); 
                this.classList.add('btn-success');
                
                fetch(url)
                    .then(response => {
                        if (!response.ok) return response.text().then(text => { throw new Error(text); });
                        return response.json();
                    })
                    .then(data => {
                        if (data.count > 0) { 
                            cartBadge.style.display = 'inline'; 
                            cartBadge.innerText = data.count; 
                        } else { 
                            cartBadge.style.display = 'none'; 
                        }
                        
                        setTimeout(() => { 
                            this.innerHTML = originalHtml; 
                            this.disabled = false;
                            this.className = originalClass;
                        }, 1000); // Volvió un poco más rápido para agilizar al cliente
                    })
                    .catch(error => {
                        console.error("Error:", error);
                        this.innerHTML = originalHtml; 
                        this.disabled = false;
                        this.className = originalClass;
                    });
            }, true);
        });
    });