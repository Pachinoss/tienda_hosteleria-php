<section class="servicio-panel" id="panel-servicio" aria-labelledby="servicio-titulo">
    <div class="servicio-cabecera">
        <div><h2 id="servicio-titulo">Servicio en sala</h2><p id="servicio-conexion" role="status" aria-live="polite">Cargando el resumen…</p></div>
        <button type="button" class="btn btn-outline-dark btn-sm" id="servicio-actualizar">Actualizar</button>
    </div>
    <dl class="servicio-resumen">
        <div><dt>Mesas ocupadas</dt><dd id="servicio-ocupadas">—</dd></div>
        <div><dt>Cuentas con líneas pendientes</dt><dd id="servicio-cuentas">—</dd></div>
        <div><dt>Unidades pendientes de cierre</dt><dd id="servicio-unidades">—</dd></div>
    </dl>
    <details>
        <summary>Ver cuentas abiertas y registros antiguos</summary>
        <p id="servicio-ayuda">La antigüedad se mide desde el registro pendiente más antiguo. No indica tiempo de preparación ni si los platos se han servido.</p>
        <label class="servicio-umbral" for="servicio-umbral">Resaltar a partir de
            <select id="servicio-umbral" class="form-select form-select-sm"><option value="15">15 minutos</option><option value="30" selected>30 minutos</option><option value="60">60 minutos</option></select>
        </label>
        <small>Preferencia de este navegador; no cambia estados ni envía avisos.</small>
        <div class="servicio-tabla" tabindex="0" role="region" aria-label="Cuentas del servicio" aria-describedby="servicio-ayuda">
            <table class="table table-sm"><caption class="visually-hidden">Cuentas ordenadas por incidencias de estado y antigüedad</caption><thead><tr><th scope="col">Mesa</th><th scope="col">Situación</th><th scope="col">Unidades</th><th scope="col">Antigüedad</th></tr></thead><tbody id="servicio-filas"><tr><td colspan="4">Esperando datos del servicio.</td></tr></tbody></table>
        </div>
    </details>
</section>
