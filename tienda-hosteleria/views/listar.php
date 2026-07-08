
<?php require_once 'layouts/layout_header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Nuestros Platos</h2>
    <a href="index.php?action=nuevo" class="btn btn-success">+ Nuevo Plato</a>
</div>
<div class="row">
    <?php
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        extract($row);
        $url_imagen = empty($imagen) ? "https://via.placeholder.com/400x300?text=Sin+Imagen" : $imagen;
        echo "
        <div class='col-md-4 mb-4'>
            <div class='card h-100 shadow-sm'>
                <img src='{$url_imagen}' class='card-img-top' alt='{$nombre}'>
                <div class='card-body'>
                    <h5 class='card-title'>{$nombre}</h5>
                    <p class='card-text text-muted'>{$descripcion}</p>
                    <h4 class='text-danger'>€{$precio}</h4>
                    <a href='index.php?action=editar&id={$id}' class='btn btn-warning btn-sm mt-2'>Editar</a>
                    <a href='index.php?action=ver&id={$id}' class='btn btn-primary btn-sm mt-2'>Ver Detalle</a>
                    <a href='index.php?action=borrar&id={$id}' class='btn btn-danger btn-sm mt-2'>Borrar</a>
                </div>
            </div>
        </div>";
    }
    ?>
</div>
<?php require_once 'layouts/layout_footer.php'; ?>