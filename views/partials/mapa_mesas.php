<div class="modal fade" id="modalMapaMesas" tabindex="-1" aria-labelledby="mapa-titulo" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="mapa-titulo">Mapa de mesas</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar mapa"></button></div>
        <div class="modal-body">
            <div class="mapa-toolbar">
                <p id="mapa-estado" role="status" aria-live="polite">Cargando el mapa…</p>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" id="mapa-actualizar" class="btn btn-outline-secondary">Actualizar</button>
                    <button type="button" id="mapa-editar" class="btn btn-dark">Editar mapa</button>
                    <button type="button" id="mapa-cancelar" class="btn btn-outline-secondary" hidden>Cancelar cambios</button>
                    <button type="button" id="mapa-guardar" class="btn btn-success" hidden>Guardar mapa</button>
                </div>
            </div>
            <div class="mapa-workspace">
                <div id="mapa-lienzo" class="mapa-lienzo" role="region" aria-label="Distribución del local" aria-describedby="mapa-instrucciones"></div>
                <aside class="mapa-inspector" aria-label="Configuración de la mesa seleccionada">
                    <h3 id="mapa-seleccion" class="h5">Selecciona una mesa</h3>
                    <p id="mapa-ocupacion"></p>
                    <label class="form-label" for="mapa-sillas">Sillas por mesa</label>
                    <select id="mapa-sillas" class="form-select mb-3" disabled><option value="2">2 sillas</option><option value="4">4 sillas</option><option value="6">6 sillas</option></select>
                    <label class="form-label" for="mapa-giro">Orientación</label>
                    <select id="mapa-giro" class="form-select mb-3" disabled><option value="0">0°</option><option value="90">90°</option><option value="180">180°</option><option value="270">270°</option></select>
                    <button type="button" id="mapa-abrir-caja" class="btn btn-dark w-100" disabled>Seleccionar en caja</button>
                    <a href="index.php?action=generar_qrs" class="d-block mt-3">Gestionar mesas y QR</a>
                    <p id="mapa-instrucciones" class="small mt-3">En modo edición, arrastra cada mesa a su posición. También puedes usar las flechas del teclado; Alt permite ajustar con precisión. Elige 2, 4 o 6 sillas y guarda. Cerrar o cancelar descarta los cambios sin guardar.</p>
                </aside>
            </div>
            <p class="mapa-leyenda mb-0"><span class="mapa-libre">● Libre</span><span class="mapa-ocupada">● Ocupada</span><span>La posición y las sillas no cambian los pedidos ni la ocupación.</span></p>
        </div>
    </div></div>
</div>
