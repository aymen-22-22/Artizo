<?php
/** index.php — Catalogue : filtre par catégorie, recherche, pagination simple. */
require __DIR__ . '/db.php';

$cat = (string) ($_GET['cat'] ?? '');
$q   = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;

// Construction de la requête : uniquement des paramètres liés (jamais de concaténation de saisie)
$where = ['p.is_active = 1'];
$params = [];
if (in_array($cat, categories(), true)) {
    $where[] = 'p.category = ?';
    $params[] = $cat;
} else {
    $cat = '';
}
if ($q !== '') {
    $where[] = '(p.title LIKE ? OR p.description LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params[] = $like;
    $params[] = $like;
}
$whereSql = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$st->execute($params);
$total = (int) $st->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$st = $pdo->prepare("SELECT p.id, p.title, p.category, p.price_dzd, p.stock, u.wilaya,
        (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY sort_order, id LIMIT 1) AS cover
        FROM products p JOIN users u ON u.id = p.artisan_id
        WHERE $whereSql ORDER BY p.created_at DESC, p.id DESC LIMIT $perPage OFFSET $offset");
$st->execute($params);
$products = $st->fetchAll();

/** Lien de pagination qui conserve les filtres. */
function page_link(int $n, string $cat, string $q): string
{
    return url('index.php?' . http_build_query(array_filter(['cat' => $cat, 'q' => $q, 'page' => $n > 1 ? $n : null])));
}

$pageTitle = 'Catalogue';
require __DIR__ . '/inc/header.php';
?>
<section class="hero mb-4">
  <h1 class="h2">L'artisanat algérien, livré chez vous</h1>
  <p class="mb-0">Tenues traditionnelles, tapis, cuivre ciselé et saveurs du terroir — directement des artisans, expédiés par EMS dans le monde entier.</p>
</section>

<form id="filtres" class="row g-2 mb-3" method="get" role="search">
  <div class="col-12 col-md-6">
    <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un produit…" aria-label="Rechercher">
  </div>
  <div class="col-8 col-md-4">
    <select class="form-select" name="cat" aria-label="Catégorie">
      <option value="">Toutes les catégories</option>
      <?php foreach (categories() as $c): ?>
        <option <?= $cat === $c ? 'selected' : '' ?>><?= e($c) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-4 col-md-2 d-grid"><button class="btn btn-brand" type="submit"><i class="bi bi-search"></i> Filtrer</button></div>
</form>

<div class="d-flex flex-wrap gap-2 mb-4">
  <a class="btn btn-sm <?= $cat === '' ? 'btn-brand' : 'btn-outline-brand' ?>" href="<?= e(url('index.php')) ?>">Tout</a>
  <?php foreach (categories() as $c): ?>
    <a class="btn btn-sm <?= $cat === $c ? 'btn-brand' : 'btn-outline-brand' ?>" href="<?= e(url('index.php?cat=' . urlencode($c))) ?>"><?= e($c) ?></a>
  <?php endforeach; ?>
</div>

<p class="text-muted small"><?= $total ?> produit(s)</p>
<?php if (!$products): ?>
  <div class="alert alert-light">Aucun produit ne correspond à votre recherche.</div>
<?php endif; ?>
<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
  <?php foreach ($products as $p): ?>
    <div class="col">
      <a href="<?= e(url('product.php?id=' . (int) $p['id'])) ?>" class="card product-card h-100 text-decoration-none text-reset shadow-sm">
        <div class="ratio ratio-1x1">
          <img src="<?= e(product_cover($p['cover'], $p['category'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy" class="card-img-top">
        </div>
        <div class="card-body p-2 p-md-3 d-flex flex-column">
          <span class="badge badge-cat align-self-start mb-1"><?= e($p['category']) ?></span>
          <h2 class="card-title"><?= e($p['title']) ?></h2>
          <div class="mt-auto">
            <?= price_html((int) $p['price_dzd']) ?>
            <?php if ((int) $p['stock'] === 0): ?><span class="badge bg-secondary mt-1">Épuisé</span><?php endif; ?>
          </div>
        </div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
  <nav class="mt-4" aria-label="Pagination">
    <ul class="pagination justify-content-center">
      <?php for ($n = 1; $n <= $pages; $n++): ?>
        <li class="page-item <?= $n === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(page_link($n, $cat, $q)) ?>"><?= $n ?></a></li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
