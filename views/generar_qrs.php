<?php
/**
 * ============================================================================
 * VISTA GENERAR QRS — codigos QR por mesa (solo propietario)
 * ============================================================================
 * Lista todas las mesas con su panel de bienvenida (?action=mesa&mesa=N) y dibuja
 * el QR de cada una en un canvas con la libreria qrcode.js (CDN). Permite:
 *  - Imprimir el QR (abre una ventana con la imagen y la imprime).
 *  - Eliminar una mesa (AJAX -> action=eliminar_mesa, solo si esta libre).
 *  - "Añadir Mesa": crea una mesa nueva en la BD (numero siguiente libre)
 *    y anade al momento la tarjeta con su QR (AJAX -> action=anadir_mesa).
 * Responsive: las tarjetas pasan a una columna en pantallas < 360 px.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: index.php");
    exit;
}
require_once 'views/layouts/layout_header.php';
?>
<style>
    /* QR responsive: en pantallas < 360px, una sola columna para evitar desbordes */
    @media (max-width: 359.98px) {
        [data-qr-card] {
            flex: 0 0 100%;
            max-width: 100%;
        }
        [data-qr-card] .btn {
            flex: 1 1 auto;
            min-width: 0;
            white-space: normal;
            font-size: 0.78rem;
        }
    }
</style>
<?php
require_once 'config/database.php';
$db = (new Database())->getConnection();
$mesas = [];

if (!$db) {
    $error_db = true;
} else {
    $error_db = false;
    $stmt = $db->prepare("SELECT * FROM mesas ORDER BY numero ASC");
    $stmt->execute();
    $mesas = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$qr_base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']);
$qr_base_url = rtrim($qr_base_url, '/') . '/';
?>
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="mb-0 fw-bold"><i class="fas fa-qrcode text-warning me-2"></i> Códigos QR por Mesa</h2>
            <button type="button" id="btn-anadir-mesa" class="btn btn-success fw-semibold shadow-sm">
                <i class="fas fa-chair me-1"></i> Añadir Mesa
            </button>
        </div>
        <p class="text-muted mb-4">Escanea o imprime estos códigos QR para abrir el panel de mesa: carta, camarero, cuenta y redes sociales.</p>

        <?php if ($error_db): ?>
            <div class="alert alert-danger">No se pudo conectar a la base de datos.</div>
        <?php elseif (empty($mesas)): ?>
            <div class="alert alert-info">No hay mesas registradas. Usa "Añadir Mesa".</div>
        <?php endif; ?>

        <div class="row g-4" id="grid-qr-mesas">
            <?php foreach ($mesas as $mesa):
                $mesa_url = $qr_base_url . 'index.php?action=mesa&mesa=' . $mesa['numero'];
            ?>
                <div class="col-6 col-md-4 col-lg-3" data-qr-card data-mesa-id="<?php echo (int)$mesa['id']; ?>">
                    <div class="card border-0 shadow-sm text-center p-3 h-100">
                        <h5 class="fw-bold mb-2">Mesa <?php echo $mesa['numero']; ?></h5>
                        <div class="position-relative mx-auto w-100" style="max-width: 180px; aspect-ratio: 1 / 1;">
                            <canvas class="qr-canvas mx-auto" width="250" height="250" data-qr-text="<?php echo htmlspecialchars($mesa_url); ?>" style="width: 100%; height: 100%; max-width: 180px; max-height: 180px;"></canvas>
                        </div>
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            <button type="button" class="btn btn-dark btn-sm fw-semibold" data-qr-print data-filename="qr_mesa_<?php echo $mesa['numero']; ?>.png">
                                <i class="fas fa-print me-1"></i> Imprimir
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm fw-semibold" data-qr-delete>
                                <i class="fas fa-trash-alt me-1"></i> Eliminar
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($mesas)): ?>
            <div class="alert alert-info mt-4">
                <i class="fas fa-info-circle me-2"></i> Los clientes que accedan con <code>"?mesa=N"</code> verán su número de mesa en la barra superior y los enlaces mantendrán la mesa seleccionada.
            </div>
        <?php endif; ?>

        <a href="index.php?action=listar" class="btn btn-outline-dark mt-3"><i class="fas fa-arrow-left me-1"></i> Volver</a>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
<script>
(function () {
    var QR_BASE = <?php echo json_encode($qr_base_url); ?>;
    var logoCompacto = <?php echo json_encode($settings['logo_compacto'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var grid = document.getElementById('grid-qr-mesas');

    function deshabilitar(btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando...';
    }
    function habilitar(btn, icono, texto) {
        btn.disabled = false;
        btn.innerHTML = '<i class="' + icono + ' me-1"></i> ' + texto;
    }

    function inicializarTarjeta(card) {
        var canvas = card.querySelector('.qr-canvas');
        var btnPrint = card.querySelector('[data-qr-print]');
        var btnDelete = card.querySelector('[data-qr-delete]');

        function eliminarMesa() {
            var id = card.dataset.mesaId;
            confirmarModal({
                titulo: '¿Eliminar esta Mesa?',
                mensaje: 'Se quitará de la lista y no se podrá escanear su QR. Las mesas con un pedido en curso no se pueden eliminar.',
                textoAceptar: '<i class="fas fa-trash-alt me-1"></i> Sí, eliminar'
            }, function () {
                deshabilitar(btnDelete);
                fetch('index.php?action=eliminar_mesa&id=' + encodeURIComponent(id))
                    .then(function (r) { return r.json().catch(function () { return null; }); })
                    .then(function (data) {
                        habilitar(btnDelete, 'fas fa-trash-alt', 'Eliminar');
                        if (!data || !data.success) {
                            notificarModal('<i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>', (data && data.error) || 'No se pudo eliminar la mesa.');
                            return;
                        }
                        card.remove();
                    })
                    .catch(function () {
                        habilitar(btnDelete, 'fas fa-trash-alt', 'Eliminar');
                        notificarModal('<i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>', 'Error de conexión al eliminar la mesa.');
                    });
            });
        }

        function imprimir() {
            var src;
            try {
                src = canvas.toDataURL('image/png');
            } catch (e) {
                alert('No se pudo generar la imagen para imprimir.');
                return;
            }
            var titulo = btnPrint.dataset.filename || 'qr';
            var ventana = window.open('', '_blank', 'width=400,height=500');
            if (!ventana) {
                alert('Permite las ventanas emergentes para imprimir el QR.');
                return;
            }
            ventana.document.write(
                '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">' +
                '<title>' + titulo + '</title>' +
                '<style>' +
                'body{margin:0;padding:20px;text-align:center;font-family:Arial,sans-serif;}' +
                'h3{margin:0 0 15px;font-size:16px;}' +
                '.logo{width:56px;height:56px;margin-bottom:12px;}.qr{width:280px;height:280px;max-width:100%;object-fit:contain;}' +
                '@media print{body{display:flex;flex-direction:column;align-items:center;}' +
                'h3{font-size:18px;}}' +
                '</style></head><body>' +
                '<img class="logo" alt="Local QR">' +
                '<h3>' + titulo.replace(/\.png$/i, '') + '</h3>' +
                '<img class="qr" src="' + src + '" alt="QR">' +
                '</body></html>'
            );
            ventana.onload = function () {
                ventana.focus();
                ventana.print();
            };
            ventana.document.querySelector('.logo').src = new URL(logoCompacto, document.baseURI).href;
            ventana.document.close();
        }

        function dibujarQR() {
            QRCode.toCanvas(canvas, canvas.dataset.qrText, { width: 250, margin: 2 }, function () {});
        }

        dibujarQR();
        btnPrint.addEventListener('click', imprimir);
        if (btnDelete) btnDelete.addEventListener('click', eliminarMesa);
    }

    function anadirMesaTarjeta(mesa) {
        var url = QR_BASE + 'index.php?action=mesa&mesa=' + mesa.numero;
        var div = document.createElement('div');
        div.className = 'col-6 col-md-4 col-lg-3';
        div.setAttribute('data-qr-card', '');
        div.setAttribute('data-mesa-id', mesa.id);
        div.innerHTML =
            '<div class="card border-0 shadow-sm text-center p-3 h-100">' +
                '<h5 class="fw-bold mb-2">Mesa ' + mesa.numero + '</h5>' +
                '<div class="position-relative mx-auto w-100" style="max-width: 180px; aspect-ratio: 1 / 1;">' +
                    '<canvas class="qr-canvas mx-auto" width="250" height="250" data-qr-text="' + url.replace(/&/g, '&amp;').replace(/"/g, '&quot;') + '" style="width: 100%; height: 100%; max-width: 180px; max-height: 180px;"></canvas>' +
                '</div>' +
                '<div class="d-flex flex-wrap gap-2 justify-content-center">' +
                    '<button type="button" class="btn btn-dark btn-sm fw-semibold" data-qr-print data-filename="qr_mesa_' + mesa.numero + '.png"><i class="fas fa-print me-1"></i> Imprimir</button>' +
                    '<button type="button" class="btn btn-outline-danger btn-sm fw-semibold" data-qr-delete><i class="fas fa-trash-alt me-1"></i> Eliminar</button>' +
                '</div>' +
            '</div>';
        grid.appendChild(div);
        inicializarTarjeta(div);
    }

    var btnAnadirMesa = document.getElementById('btn-anadir-mesa');
    if (btnAnadirMesa) {
        btnAnadirMesa.addEventListener('click', function () {
            deshabilitar(btnAnadirMesa);
            fetch('index.php?action=anadir_mesa')
                .then(function (r) { return r.json().catch(function () { return null; }); })
                .then(function (data) {
                    habilitar(btnAnadirMesa, 'fas fa-chair', 'Añadir Mesa');
                    if (!data || !data.success) {
                        alert((data && data.error) || 'No se pudo añadir la mesa.');
                        return;
                    }
                    anadirMesaTarjeta(data.mesa);
                    var avisoVacio = document.querySelector('.alert-info');
                    if (avisoVacio) avisoVacio.style.display = 'none';
                })
                .catch(function () {
                    habilitar(btnAnadirMesa, 'fas fa-chair', 'Añadir Mesa');
                    alert('Error de conexión al añadir la mesa.');
                });
        });
    }

    document.querySelectorAll('[data-qr-card]').forEach(inicializarTarjeta);
})();
</script>
<?php require_once 'views/layouts/layout_footer.php'; ?>
