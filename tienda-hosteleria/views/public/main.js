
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
