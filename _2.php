<?php 
// Incluir header
require_once 'layout_header.php'; 
?>

<!-- Sección Hero -->
<section class="hero">
    <div class="container">
        <h1>Bienvenidos a Nuestra Tienda</h1>
        <p class="lead">Productos caseros y artesanales hechos con cariño, directo del campo a tu mesa.</p>
    </div>
</section>

<!-- Listado de Productos -->
<div class="container">
    <h2 class="text-center mb-5">Nuestros Productos Frescos</h2>
    <div class="row">
        <?php
        if ($num > 0) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                // extract($row) convierte las columnas de la BD en variables directamente
                // Es decir, ya tenemos disponibles: $id, $nombre, $descripcion, $precio, $imagen
                extract($row);
                
                // Comprobamos si la URL de la imagen está vacía en la BD
                if(empty($imagen)) {
                    $url_imagen = "https://via.placeholder.com/400x300?text=Sin+Imagen";
                } else {
                    $url_imagen = $imagen; // Usamos la URL de la base de datos
                }

                echo "
                <div class='col-md-4 mb-4'>
                    <div class='card h-100'>
                        <img src='{$url_imagen}' class='card-img-top' alt='{$nombre}'>
                        <div class='card-body text-center'>
                            <h5 class='card-title'>{$nombre}</h5>
                            <p class='card-text text-muted'>{$descripcion}</p>
                            <h4 class='text-success'>\${$precio}</h4>
                            <a href='index.php?action=add_carrito&id={$id}' class='btn btn-warning mt-3 w-100'>Añadir al Carrito</a>
                        </div>
                    </div>
                </div>";
            }
        } else {
            echo "<p class='text-center'>No hay productos disponibles en este momento.</p>";
        }
        ?>
    </div>
</div>

<?php require_once 'layout_footer.php'; ?>