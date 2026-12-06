<?php
/** product.php — Fiche produit avec galerie photos et ajout au panier. */
require __DIR__ . '/db.php';

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT p.*, u.name AS artisan_name, u.wilaya
                     FROM products p JOIN users u ON u.id = p.artisan_id
                     WHERE p.id = ?');
$st->execute([$id]);
$p = $st->fetch();

// Un produit masqué reste visible seulement par son propre artisan
$me = current_user();
if (!$p || (!$p['is_active'] && (!$me || $me['id'] !== (int) $p['artisan_id']))) {
    http_response_code(404);
    $pageTitle = 'Produit introuvable';
    require __DIR__ . '/inc/header.php';
    echo '<div class="alert alert-warning">Ce produit n\'existe pas ou n\'est plus disponible.</div>';
    require __DIR__ . '/inc/footer.php';
    exit;
}

$st = $pdo->prepare('SELECT path FROM product_images WHERE product_id = ? ORDER BY sort_order, id');
$st->execute([$id]);
$images = $st->fetchAll(PDO::FETCH_COLUMN);
$photos = $images ? array_map('url', $images) : [product_cover(null, $p['category'])];
$canBuy = (!$me || $me['role'] === 'client') && $p['is_active'] && $p['stock'] > 0;

$pageTitle = $p['title'];
require __DIR__ . '/inc/header.php';
?>
<nav aria-label="breadcrumb">
  <ol class="breadcrumb small">
    <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Catalogue</a></li>
    <li class="breadcrumb-item"><a href="<?= e(url('index.php?cat=' . urlencode($p['category']))) ?>"><?= e($p['category']) ?></a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= e($p['title']) ?></li>
  </ol>
</nav>
<div class="row g-4">
  <div class="col-md-6">
    <div class="ratio ratio-1x1 mb-2">
      <img id="gallery-main" src="<?= e($photos[0]) ?>" alt="<?= e($p['title']) ?>" class="gallery-main w-100">
    </div>
    <?php if (count($photos) > 1): ?>
      <div class="d-flex gap-2">
        <?php foreach ($photos as $i => $src): ?>
          <img src="<?= e($src) ?>" data-full="<?= e($src) ?>" alt="Photo <?= $i + 1 ?>" class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>">
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="col-md-6">
    <span class="badge badge-cat mb-2"><?= e($p['category']) ?></span>
    <h1 class="h3"><?= e($p['title']) ?></h1>
    <p class="text-muted small mb-3"><i class="bi bi-person"></i> <?= e($p['artisan_name']) ?>
      <?php if ($p['wilaya']): ?> · <i class="bi bi-geo-alt"></i> <?= e($p['wilaya']) ?><?php endif; ?></p>
    <div class="fs-5 mb-3"><?= price_html((int) $p['price_dzd']) ?></div>
    <ul class="list-unstyled small mb-3">
      <li><i class="bi bi-box-seam"></i> Poids emballé : <?= e(format_weight((int) $p['weight_g'])) ?></li>
      <li><i class="bi bi-stack"></i> Stock : <?= (int) $p['stock'] > 0 ? (int) $p['stock'] . ' disponible(s)' : '<span class="text-danger">épuisé</span>' ?></li>
      <li><i class="bi bi-airplane"></i> Expédition EMS internationale (frais calculés au panier)</li>
    </ul>
    <?php if ($canBuy): ?>
      <form method="post" action="<?= e(url('cart.php')) ?>" class="d-flex gap-2 mb-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
        <input class="form-control" style="max-width:6rem" type="number" name="qty" value="1" min="1" max="<?= (int) $p['stock'] ?>" aria-label="Quantité">
        <button class="btn btn-brand flex-grow-1" type="submit"><i class="bi bi-bag-plus"></i> Ajouter au panier</button>
      </form>
    <?php endif; ?>
    <h2 class="h6">Description</h2>
    <p style="white-space: pre-line"><?= e($p['description']) ?></p>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
