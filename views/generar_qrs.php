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
                    $mesa_url = $base_url . 'index.php?mesa=' . $mesa['numero'];
                    $qr_src = 'https://chart.googleapis.com/chart?chs=250x250&cht=qr&chl=' . urlencode($mesa_url) . '&choe=UTF-8';
                ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card border-0 shadow-sm text-center p-3 h-100">
                            <h5 class="fw-bold mb-2">Mesa <?php echo $mesa['numero']; ?></h5>
                            <img src="<?php echo $qr_src; ?>" alt="QR Mesa <?php echo $mesa['numero']; ?>" class="img-fluid mx-auto d-block" style="max-width: 180px;" loading="lazy">
                            <p class="small text-muted mt-2 mb-2 text-break"><?php echo htmlspecialchars($mesa_url); ?></p>
                            <a href="<?php echo $qr_src; ?>" download="qr_mesa_<?php echo $mesa['numero']; ?>.png" class="btn btn-dark btn-sm fw-semibold">
                                <i class="fas fa-download me-1"></i> Descargar
                            </a>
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
<?php require_once 'views/layouts/layout_footer.php'; ?>
