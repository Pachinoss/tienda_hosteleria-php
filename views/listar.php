<?php
 $es_dueno = isset($_SESSION['logueado']) && $_SESSION['logueado'] == true;
require_once 'views/layouts/layout_header.php'; 
?>

<?php if ($es_dueno): ?>
    <div class="alert alert-dark border border-warning py-2 small">
        <i class="fas fa-user-shield text-warning me-2"></i> Modo Administración activado.
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span class="text-warning text-uppercase fw-bold small" style="letter-spacing: 3px;">Gestión</span>
            <h2 class="fw-bold display-6 text-dark mt-1">Carta del Restaurante</h2>
        </div>
        <a href="index.php?action=modo_caja" class="btn btn-dark btn-lg fw-semibold shadow">
            <i class="fas fa-cash-register me-2"></i> Modo Caja
        </a>
    </div>
<?php else: ?>
    <div class="text-center mb-4 mt-3">
        <span class="text-warning text-uppercase fw-bold small" style="letter-spacing: 3px;">Descubre nuestros platos</span>
        <h2 class="fw-bold display-5 text-dark mt-2">Nuestra Carta</h2>
        <hr class="mx-auto w-25 text-warning border-3 opacity-100">
        
        <div class="d-flex justify-content-center mt-4">
            <a href="<?php echo $url_base_mesa; ?>verCarrito" class="btn btn-warning btn-lg shadow fw-semibold px-5 py-3">
                <i class="fas fa-shopping-bag me-2"></i> Ver mi Pedido 
                <span class="badge bg-dark ms-2" id="cart-count-badge-listado" style="display: none;">0</span>
            </a>
        </div>
    </div>
<?php endif; ?>

<div class="categorias-bar-cliente d-flex justify-content-center flex-wrap gap-2 mb-4 pb-3 border-bottom">
    <button class="btn btn-dark fw-semibold active btn-filtro-cat" onclick="filtrarCatalogo('todos', this)">🍽️ Todos</button>
    <button class="btn btn-outline-dark fw-semibold btn-filtro-cat" onclick="filtrarCatalogo('platos_principales', this)">🍔 Platos</button>
    <button class="btn btn-outline-dark fw-semibold btn-filtro-cat" onclick="filtrarCatalogo('desayunos', this)">☀️ Desayunos</button>
    <button class="btn btn-outline-dark fw-semibold btn-filtro-cat" onclick="filtrarCatalogo('refrescos', this)">🥤 Refrescos</button>
    <button class="btn btn-outline-dark fw-semibold btn-filtro-cat" onclick="filtrarCatalogo('jugos', this)">🍹 Jugos</button>
    <button class="btn btn-outline-dark fw-semibold btn-filtro-cat" onclick="filtrarCatalogo('postres', this)">🍰 Postres</button>
    <button class="btn btn-outline-dark fw-semibold btn-filtro-cat" onclick="filtrarCatalogo('panaderia', this)">🥖 Panadería</button>
</div>

<div class="row g-4" id="contenedor-catalogo">
    <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
        <?php 
            extract($row); 
            $url_imagen = obtenerUrlImagen($imagen);
            $cat = isset($categoria) && !empty($categoria) ? strtolower($categoria) : 'platos_principales';
            $cat_emojis = ['platos_principales' => '🍔', 'desayunos' => '☀️', 'refrescos' => '🥤', 'jugos' => '🍹', 'postres' => '🍰', 'panaderia' => '🥖', 'sopas' => '🍲', 'arroces' => '🍚'];
            $cat_labels = ['platos_principales' => 'Platos', 'desayunos' => 'Desayunos', 'refrescos' => 'Refrescos', 'jugos' => 'Jugos', 'postres' => 'Postres', 'panaderia' => 'Panadería', 'sopas' => 'Sopas', 'arroces' => 'Arroces'];
            $emoji = $cat_emojis[$cat] ?? '🍽️';
            $cat_label = $cat_labels[$cat] ?? $cat;
        ?>
        <div class="col-6 col-md-4 col-xl-3 item-catalogo" data-categoria="<?php echo htmlspecialchars($cat); ?>">
            <div class="card h-100 border-0 shadow-sm card-producto">
                <div class="card-img-wrapper">
                    <span class="badge-categoria"><?php echo $emoji . ' ' . htmlspecialchars($cat_label); ?></span>
                    <img src="<?php echo htmlspecialchars($url_imagen); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($nombre); ?>" loading="lazy">
                </div>
                <div class="card-body d-flex flex-column">
                    <h6 class="card-title fw-bold text-dark text-uppercase small"><?php echo htmlspecialchars($nombre); ?></h6>
                    <p class="card-text text-muted flex-grow-1 small"><?php echo htmlspecialchars(substr($descripcion, 0, 70)) . "..."; ?></p>
                    <div class="mb-3 mt-auto border-top pt-2">
                        <span class="text-warning fw-bold fs-5">€<?php echo number_format($precio, 2); ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <?php if($es_dueno): ?>
                            <a href="index.php?action=ver&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-outline-dark btn-sm flex-grow-1 fw-semibold">Ver</a>
                            <a href="index.php?action=editar&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-dark btn-sm flex-grow-1 fw-semibold"><i class="fas fa-pen"></i></a>
                            <a href="index.php?action=borrar&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-danger btn-sm flex-grow-1 fw-semibold"><i class="fas fa-trash"></i></a>
                        <?php else: ?>
                            <a href="<?php echo $url_base_mesa; ?>ver&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-outline-dark btn-sm flex-grow-1 fw-semibold">Ver</a>
                            <button type="button" data-id="<?php echo htmlspecialchars($id); ?>" data-mesa="<?php echo $mesa_cliente ?: ''; ?>" class="btn btn-warning btn-sm flex-grow-1 fw-semibold btn-add-cart">
                                <i class="fas fa-cart-plus me-1"></i> Añadir
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<script>
const listBadge = document.getElementById('cart-count-badge-listado');
const mainBadge = document.getElementById('cart-count-badge');
document.addEventListener('carrito-actualizado', () => {
    if(mainBadge && listBadge) {
        if(mainBadge.style.display !== 'none') {
            listBadge.innerText = mainBadge.innerText;
            listBadge.style.display = 'inline';
        } else {
            listBadge.style.display = 'none';
        }
    }
});
</script>

<?php require_once 'views/layouts/layout_footer.php'; ?>