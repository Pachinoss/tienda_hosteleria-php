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