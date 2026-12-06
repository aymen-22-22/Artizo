<?php
/**
 * artisan/dashboard.php — Tableau de bord de l'artisan :
 *   1. ses produits (modifier / supprimer)
 *   2. les lignes de commande contenant SES produits uniquement, avec bouton « Marquer expédiée ».
 */
require __DIR__ . '/../db.php';
$me = require_role('artisan');

// --- Action : marquer une ligne comme expédiée -------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ship') {
    csrf_check();
    $itemId = (int) ($_POST['item_id'] ?? 0);

    // On ne met à jour que si la ligne concerne un produit de CET artisan (jointure de contrôle)
    $st = $pdo->prepare("UPDATE order_items oi
                         JOIN products p ON p.id = oi.product_id
                         SET oi.status = 'expediee'
                         WHERE oi.id = ? AND p.artisan_id = ? AND oi.status = 'payee_simulation'");
    $st->execute([$itemId, $me['id']]);

    if ($st->rowCount() === 1) {
        // Si toutes les lignes de la commande sont expédiées → la commande passe en « expediee »
        $pdo->prepare("UPDATE orders o
                       JOIN order_items oi ON oi.order_id = o.id AND oi.id = ?
                       SET o.status = 'expediee'
                       WHERE NOT EXISTS (SELECT 1 FROM order_items x
                                         WHERE x.order_id = o.id AND x.status <> 'expediee')")
            ->execute([$itemId]);
        flash('success', 'Ligne marquée comme expédiée.');
    } else {
        flash('danger', 'Action impossible sur cette ligne.');
    }
    redirect('artisan/dashboard.php#commandes');
}

// --- Mes produits (avec la 1re photo) -----------------------------------------
$st = $pdo->prepare('SELECT p.*,
        (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY sort_order, id LIMIT 1) AS cover
        FROM products p WHERE p.artisan_id = ? ORDER BY p.created_at DESC, p.id DESC');
$st->execute([$me['id']]);
$products = $st->fetchAll();

// --- Mes lignes de commande ------------------------------------------------------
$st = $pdo->prepare('SELECT oi.id, oi.qty, oi.unit_price_dzd, oi.status, o.id AS order_id, o.created_at,
                            o.country, p.title, u.name AS client_name
                     FROM order_items oi
                     JOIN products p ON p.id = oi.product_id
                     JOIN orders o   ON o.id = oi.order_id
                     JOIN users u    ON u.id = o.client_id
                     WHERE p.artisan_id = ?
                     ORDER BY (oi.status = \'expediee\'), o.created_at DESC');
$st->execute([$me['id']]);
$lines = $st->fetchAll();

$toShip = count(array_filter($lines, fn($l) => $l['status'] === 'payee_simulation'));
$revenue = array_sum(array_map(fn($l) => $l['qty'] * $l['unit_price_dzd'], $lines));

$pageTitle = 'Mon atelier';
require __DIR__ . '/../inc/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h1 class="h3 mb-0">Mon atelier</h1>
  <a href="<?= e(url('artisan/product_form.php')) ?>" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Ajouter un produit</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-4"><div class="card card-body text-center shadow-sm"><div class="h4 mb-0"><?= count($products) ?></div><small>Produits</small></div></div>
  <div class="col-4"><div class="card card-body text-center shadow-sm"><div class="h4 mb-0 text-brand"><?= $toShip ?></div><small>À expédier</small></div></div>
  <div class="col-4"><div class="card card-body text-center shadow-sm"><div class="h5 mb-0"><?= e(format_dzd($revenue)) ?></div><small>Ventes</small></div></div>
</div>

<h2 class="h5" id="commandes">Commandes à traiter</h2>
<?php if (!$lines): ?>
  <p class="text-muted">Aucune commande pour le moment.</p>
<?php else: ?>
  <div class="table-responsive mb-4">
    <table class="table table-sm align-middle bg-white shadow-sm">
      <thead class="table-light"><tr><th>Cmd</th><th>Date</th><th>Produit</th><th>Qté</th><th>Montant</th><th>Client / pays</th><th>Statut</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lines as $l): ?>
        <tr>
          <td>#<?= (int) $l['order_id'] ?></td>
          <td><?= e(date('d/m/Y H:i', strtotime($l['created_at']))) ?></td>
          <td><?= e($l['title']) ?></td>
          <td><?= (int) $l['qty'] ?></td>
          <td><?= e(format_dzd($l['qty'] * $l['unit_price_dzd'])) ?></td>
          <td><?= e($l['client_name']) ?><br><small class="text-muted"><?= e(country_name($l['country'])) ?></small></td>
          <td><span class="badge <?= $l['status'] === 'expediee' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= e(status_label($l['status'])) ?></span></td>
          <td>
            <?php if ($l['status'] === 'payee_simulation'): ?>
              <form method="post" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="ship">
                <input type="hidden" name="item_id" value="<?= (int) $l['id'] ?>">
                <button class="btn btn-sm btn-outline-success" type="submit"><i class="bi bi-truck"></i> Marquer expédiée</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<h2 class="h5">Mes produits</h2>
<?php if (!$products): ?>
  <p class="text-muted">Vous n'avez encore aucun produit. <a href="<?= e(url('artisan/product_form.php')) ?>">Ajoutez le premier !</a></p>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-sm align-middle bg-white shadow-sm">
      <thead class="table-light"><tr><th></th><th>Titre</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Visible</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><img src="<?= e(product_cover($p['cover'], $p['category'])) ?>" alt="" class="thumb-sm"></td>
          <td><a href="<?= e(url('product.php?id=' . (int) $p['id'])) ?>"><?= e($p['title']) ?></a></td>
          <td><?= e($p['category']) ?></td>
          <td><?= e(format_dzd((int) $p['price_dzd'])) ?></td>
          <td><?= (int) $p['stock'] ?></td>
          <td><?= $p['is_active'] ? '<i class="bi bi-eye text-success"></i>' : '<i class="bi bi-eye-slash text-muted"></i>' ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('artisan/product_form.php?id=' . (int) $p['id'])) ?>"><i class="bi bi-pencil"></i></a>
            <form method="post" action="<?= e(url('artisan/product_delete.php')) ?>" class="d-inline" data-confirm="Supprimer ce produit ?">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Supprimer"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../inc/footer.php'; ?>
