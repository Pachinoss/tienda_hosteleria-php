<?php
 $es_dueno = isset($_SESSION['logueado']) && $_SESSION['logueado'] == true;
require_once 'views/layouts/layout_header.php';

$cat_emojis = ['platos_principales' => '🍔', 'desayunos' => '☀️', 'refrescos' => '🥤', 'jugos' => '🍹', 'postres' => '🍰', 'panaderia' => '🥖', 'sopas' => '🍲', 'arroces' => '🍚'];
$cat_labels = ['platos_principales' => 'Platos', 'desayunos' => 'Desayunos', 'refrescos' => 'Refrescos', 'jugos' => 'Jugos', 'postres' => 'Postres', 'panaderia' => 'Panadería', 'sopas' => 'Sopas', 'arroces' => 'Arroces'];

$productos_por_cat = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $cat = isset($row['categoria']) && !empty($row['categoria']) ? strtolower($row['categoria']) : 'platos_principales';
    $productos_por_cat[$cat][] = $row;
}
$cats = [];
foreach ($productos_por_cat as $cat => $rows) {
    $cats[$cat] = [
        'slug' => $cat,
        'emoji' => $cat_emojis[$cat] ?? '🍽️',
        'label' => $cat_labels[$cat] ?? $cat,
    ];
}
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

    <div class="categorias-bar-cliente d-flex justify-content-center flex-wrap gap-2 mb-4 pb-3 border-bottom">
        <button class="btn btn-dark fw-semibold active btn-filtro-cat" onclick="filtrarCatalogo('todos', this)">🍽️ Todos</button>
        <?php foreach ($cats as $cat): ?>
            <button class="btn btn-outline-dark fw-semibold btn-filtro-cat" onclick="filtrarCatalogo('<?php echo htmlspecialchars($cat['slug']); ?>', this)"><?php echo $cat['emoji'] . ' ' . htmlspecialchars($cat['label']); ?></button>
        <?php endforeach; ?>
    </div>

    <div class="row g-4" id="contenedor-catalogo">
        <?php foreach ($productos_por_cat as $cat => $rows): foreach ($rows as $row): extract($row); ?>
            <div class="col-6 col-md-4 col-xl-3 item-catalogo" data-categoria="<?php echo htmlspecialchars($cat); ?>">
                <div class="card h-100 border-0 shadow-sm card-producto">
                    <div class="card-img-wrapper">
                        <span class="badge-categoria"><?php echo $cats[$cat]['emoji'] . ' ' . htmlspecialchars($cats[$cat]['label']); ?></span>
                        <img src="<?php echo htmlspecialchars(obtenerUrlImagen($imagen)); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($nombre); ?>" loading="lazy">
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title fw-bold text-dark text-uppercase small"><?php echo htmlspecialchars($nombre); ?></h6>
                        <p class="card-text text-muted flex-grow-1 small"><?php echo htmlspecialchars(substr($descripcion, 0, 70)) . "..."; ?></p>
                        <div class="mb-3 mt-auto border-top pt-2">
                            <span class="text-warning fw-bold fs-5"><?php echo formatoPrecio($precio); ?></span>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="index.php?action=ver&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-outline-dark btn-sm flex-grow-1 fw-semibold">Ver</a>
                            <a href="index.php?action=editar&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-dark btn-sm flex-grow-1 fw-semibold"><i class="fas fa-pen"></i></a>
                            <a href="index.php?action=borrar&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-danger btn-sm flex-grow-1 fw-semibold"><i class="fas fa-trash"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; endforeach; ?>
    </div>
<?php else: ?>
    <div class="text-center mb-4 mt-3">
        <span class="text-warning text-uppercase fw-bold small" style="letter-spacing: 3px;">Descubre nuestros platos</span>
        <h2 class="fw-bold display-5 text-dark mt-2">Nuestra Carta</h2>
        <hr class="mx-auto w-25 text-warning border-3 opacity-100">
        
        <div class="d-flex justify-content-center mt-4">
            <a href="<?php echo $url_base_mesa; ?>verCarrito" class="btn btn-warning btn-lg shadow fw-semibold px-5 py-3" id="btn-ver-pedido">
                <i class="fas fa-shopping-bag me-2"></i> Ver mi Pedido 
                <span class="badge bg-dark ms-2" id="cart-count-badge-listado" style="display: none;">0</span>
            </a>
        </div>

        <button type="button" id="btn-ver-pedido-flotante" class="btn btn-warning shadow fw-semibold btn-flotante-pedido oculto">
            <i class="fas fa-shopping-bag me-2"></i> <span class="btn-flotante-texto">Ver mi Pedido</span>
            <span class="badge bg-dark ms-2" id="cart-count-badge-flotante" style="display: none;">0</span>
            <strong class="btn-flotante-total" id="btn-flotante-total" style="display: none;"></strong>
        </button>
    </div>

    <div class="barra-categorias-sticky" id="barra-categorias">
        <div class="mb-2">
            <input type="search" id="buscador-carta" class="form-control" placeholder="🔍 Buscar platos..." aria-label="Buscar platos">
        </div>
        <div class="d-flex gap-2 overflow-auto pb-1 categorias-scroll">
            <button type="button" class="btn btn-dark fw-semibold cat-scroll active" data-target="inicio-catalogo">🍽️ Todos</button>
            <?php foreach ($cats as $cat): ?>
                <button type="button" class="btn btn-outline-dark fw-semibold cat-scroll" data-target="seccion-<?php echo htmlspecialchars($cat['slug']); ?>"><?php echo $cat['emoji'] . ' ' . htmlspecialchars($cat['label']); ?></button>
            <?php endforeach; ?>
        </div>
    </div>

    <div id="contenedor-catalogo">
        <?php foreach ($productos_por_cat as $cat => $rows): ?>
            <section class="seccion-categoria mb-4" id="seccion-<?php echo htmlspecialchars($cat); ?>" data-categoria="<?php echo htmlspecialchars($cat); ?>">
                <h2 class="h4 fw-bold text-dark mb-3 border-start border-warning border-4 ps-2"><?php echo $cats[$cat]['emoji'] . ' ' . htmlspecialchars($cats[$cat]['label']); ?></h2>
                <div class="row g-4">
                    <?php foreach ($rows as $row): extract($row); ?>
                        <div class="col-6 col-md-4 col-xl-3 item-catalogo" data-categoria="<?php echo htmlspecialchars($cat); ?>" data-buscar="<?php echo htmlspecialchars(mb_strtolower($nombre . ' ' . ($descripcion ?? ''), 'UTF-8')); ?>">
                            <div class="card h-100 border-0 shadow-sm card-producto">
                                <div class="card-img-wrapper">
                                    <span class="badge-categoria"><?php echo $cats[$cat]['emoji'] . ' ' . htmlspecialchars($cats[$cat]['label']); ?></span>
                                    <img src="<?php echo htmlspecialchars(obtenerUrlImagen($imagen)); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($nombre); ?>" loading="lazy">
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <h6 class="card-title fw-bold text-dark text-uppercase small"><?php echo htmlspecialchars($nombre); ?></h6>
                                    <p class="card-text text-muted flex-grow-1 small"><?php echo htmlspecialchars(substr($descripcion, 0, 70)) . "..."; ?></p>
                                    <div class="mb-3 mt-auto border-top pt-2">
                                        <span class="text-warning fw-bold fs-5"><?php echo formatoPrecio($precio); ?></span>
                                    </div>
                                    <div class="d-flex gap-2 acciones-card">
                                        <a href="<?php echo $url_base_mesa; ?>ver&id=<?php echo htmlspecialchars($id); ?>" class="btn btn-outline-dark btn-sm fw-semibold btn-ver-producto">Ver</a>
                                        <div class="stepper-catalogo d-flex align-items-center gap-1" data-id="<?php echo htmlspecialchars($id); ?>">
                                            <button type="button" class="btn btn-sm btn-outline-dark step-menos" data-id="<?php echo htmlspecialchars($id); ?>" aria-label="Quitar uno" style="display: none;"><i class="fas fa-minus"></i></button>
                                            <span class="step-cantidad fw-bold text-dark"></span>
                                            <button type="button" class="btn btn-sm btn-warning fw-semibold step-mas" data-id="<?php echo htmlspecialchars($id); ?>"><i class="fas fa-plus me-1"></i> <span class="step-mas-texto">Añadir</span></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <div id="final-carta" aria-hidden="true"></div>
    <div class="text-center my-4 btn-ver-pedido-final oculto" id="btn-ver-pedido-final">
        <a href="<?php echo $url_base_mesa; ?>verCarrito" class="btn btn-warning btn-lg shadow fw-semibold px-5 py-3">
            <i class="fas fa-shopping-bag me-2"></i> Ver mi Pedido
            <span class="badge bg-dark ms-2" id="cart-count-badge-final" style="display: none;">0</span>
        </a>
    </div>
<?php endif; ?>


<?php require_once 'views/layouts/layout_footer.php'; ?>
