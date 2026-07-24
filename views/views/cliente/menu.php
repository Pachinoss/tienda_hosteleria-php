<?php require_once 'views/layouts/layout_header.php'; ?>
<h2 class="mb-4">Nuestro Menú</h2>
<div class="row">
    <?php
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        extract($row);
        $url_imagen = empty($imagen) ? "https://via.placeholder.com/400x300?text=Sin+Imagen" : $imagen;
        echo "
        <div class='col-md-4 mb-4'>
            <div class='card h-100 shadow-sm'>
                <img src='{$url_imagen}' class='card-img-top' alt='{$nombre}' style='height: 250px; object-fit: cover;'>
                <div class='card-body d-flex flex-column'>
                    <h5 class='card-title'>{$nombre}</h5>
                    <p class='card-text text-muted small' style='overflow: hidden; height: 60px;'>" . substr($descripcion, 0, 100) . "...</p>
                    <h4 class='text-danger mt-auto'>€{$precio}</h4>
                    <div class='d-flex gap-2 mt-2'>
                        <a href='index.php?role=cliente&action=detalle&id={$id}' class='btn btn-outline-primary btn-sm flex-grow-1'>Ver Detalle</a>
                        <a href='index.php?role=cliente&action=add&id={$id}' class='btn btn-success btn-sm flex-grow-1'><i class='fas fa-cart-plus'></i> Añadir</a>
                    </div>
                </div>
            </div>
        </div>";
    }
    ?>
</div>
<?php require_once 'views/layouts/layout_footer.php'; ?>