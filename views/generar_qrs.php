<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: index.php");
    exit;
}
require_once 'views/layouts/layout_header.php';
?>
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
?>
<div class="row justify-content-center">
    <div class="col-md-10">
        <h2 class="mb-2 fw-bold"><i class="fas fa-qrcode text-warning me-2"></i> Códigos QR por Mesa</h2>
        <p class="text-muted mb-4">Escanea o imprime estos códigos QR para que los clientes accedan al menú digital.</p>

        <?php if ($error_db): ?>
            <div class="alert alert-danger">No se pudo conectar a la base de datos.</div>
        <?php elseif (empty($mesas)): ?>
            <div class="alert alert-info">No hay mesas registradas.</div>
        <?php else: ?>
            <?php
            $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']);
            $base_url = rtrim($base_url, '/') . '/';
            ?>
            <div class="row g-4">
                <?php foreach ($mesas as $mesa):
                    $mesa_url = $base_url . 'index.php?action=listar&mesa=' . $mesa['numero'];
                    $qr_src = 'https://chart.googleapis.com/chart?chs=250x250&cht=qr&chl=' . urlencode($mesa_url) . '&choe=UTF-8';
                ?>
                    <div class="col-6 col-md-4 col-lg-3" data-qr-card>
                        <div class="card border-0 shadow-sm text-center p-3 h-100">
                            <h5 class="fw-bold mb-2">Mesa <?php echo $mesa['numero']; ?></h5>
                            <div class="position-relative mx-auto" style="width: 180px; height: 180px;">
                                <canvas class="qr-canvas mx-auto" width="250" height="250" data-qr-text="<?php echo htmlspecialchars($mesa_url); ?>" style="max-width: 180px; max-height: 180px;"></canvas>
                            </div>
                            <div class="d-flex gap-2 justify-content-center">
                                <button type="button" class="btn btn-dark btn-sm fw-semibold" data-qr-print data-filename="qr_mesa_<?php echo $mesa['numero']; ?>.png">
                                    <i class="fas fa-print me-1"></i> Imprimir
                                </button>
                                <button type="button" class="btn btn-warning btn-sm fw-semibold ml-2" data-qr-add>
                                    <i class="fas fa-plus-circle me-1"></i> Añadir
                                </button>
                                <input type="file" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml" class="d-none" data-qr-file>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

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
    function deshabilitar(btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando...';
    }
    function habilitar(btn, icono, texto) {
        btn.disabled = false;
        btn.innerHTML = '<i class="' + icono + ' me-1"></i> ' + texto;
    }
    document.querySelectorAll('[data-qr-card]').forEach(function (card) {
        var canvas = card.querySelector('.qr-canvas');
        var btnAdd = card.querySelector('[data-qr-add]');
        var file = card.querySelector('[data-qr-file]');
        var btnPrint = card.querySelector('[data-qr-print]');
        var logoActual = null;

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
                'img{width:280px;height:280px;}' +
                '@media print{body{display:flex;flex-direction:column;justify-content:center;align-items:center;height:100vh;}' +
                'h3{font-size:18px;}}' +
                '</style></head><body>' +
                '<h3>' + titulo.replace(/\.png$/i, '') + '</h3>' +
                '<img src="' + src + '" alt="QR">' +
                '</body></html>'
            );
            ventana.document.close();
            ventana.focus();
            ventana.onload = function () {
                ventana.print();
            };
            setTimeout(function () { ventana.print(); }, 500);
        }

        function dibujarQR() {
            QRCode.toCanvas(canvas, canvas.dataset.qrText, { width: 250, margin: 2 }, function (err) {
                if (!err && logoActual) dibujarLogo(logoActual);
            });
        }

        function dibujarLogo(logo) {
            var ctx = canvas.getContext('2d');
            var size = 250;
            var logoSize = Math.round(size * 0.22);
            var x = Math.round((size - logoSize) / 2);
            var y = Math.round((size - logoSize) / 2);
            ctx.beginPath();
            ctx.arc(x + logoSize / 2, y + logoSize / 2, logoSize / 2 + 4, 0, Math.PI * 2);
            ctx.fillStyle = '#ffffff';
            ctx.fill();
            ctx.save();
            ctx.beginPath();
            ctx.arc(x + logoSize / 2, y + logoSize / 2, logoSize / 2, 0, Math.PI * 2);
            ctx.clip();
            ctx.drawImage(logo, x, y, logoSize, logoSize);
            ctx.restore();
        }

        dibujarQR();
        btnPrint.addEventListener('click', imprimir);
        btnAdd.addEventListener('click', function () { file.click(); });

        file.addEventListener('change', function () {
            var f = file.files[0];
            if (!f) return;
            if (!/image\/(png|jpe?g|gif|webp|svg\+xml)/i.test(f.type)) {
                alert('Por favor elige un archivo de imagen válido.');
                file.value = '';
                return;
            }
            deshabilitar(btnAdd);
            var reader = new FileReader();
            reader.onload = function (e) {
                var logosrc = e.target.result;
                var logo = new Image();
                logo.onload = function () {
                    logoActual = logo;
                    dibujarLogo(logo);
                    habilitar(btnAdd, 'fas fa-plus-circle', 'Añadir');
                };
                logo.onerror = function () {
                    habilitar(btnAdd, 'fas fa-plus-circle', 'Añadir');
                    alert('No se pudo cargar la imagen.');
                };
                logo.src = logosrc;
            };
            reader.onerror = function () {
                habilitar(btnAdd, 'fas fa-plus-circle', 'Añadir');
                alert('No se pudo leer el archivo.');
            };
            reader.readAsDataURL(f);
            file.value = '';
        });
    });
})();
</script>
<?php require_once 'views/layouts/layout_footer.php'; ?>
