<?php
/**
 * orders.php — « Mes commandes » du client.
 * Avec ?id= : détail d'une commande (page de confirmation après paiement).
 * Les montants affichés viennent de la commande (figés), pas des prix actuels.
 */
require __DIR__ . '/db.php';
$me = require_role('client');

$id = (int) ($_GET['id'] ?? 0);
$pageTitle = 'Mes commandes';

if ($id) {
    // Le client ne voit QUE ses commandes
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND client_id = ?');
    $st->execute([$id, $me['id']]);
    $order = $st->fetch();
    if (!$order) {
        flash('danger', 'Commande introuvable.');
        redirect('orders.php');
    }
    $st = $pdo->prepare('SELECT oi.*, p.title, p.category FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?');
    $st->execute([$id]);
    $items = $st->fetchAll();
    $pageTitle = 'Commande #' . $id;
}

$st = $pdo->prepare('SELECT o.*, (SELECT SUM(qty) FROM order_items WHERE order_id = o.id) AS nb
                     FROM orders o WHERE o.client_id = ? ORDER BY o.created_at DESC');
$st->execute([$me['id']]);
$orders = $st->fetchAll();

require __DIR__ . '/inc/header.php';
?>
<?php if ($id): ?>
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between gap-2">
        <h1 class="h4 mb-0"><i class="bi bi-check-circle text-success"></i> Commande #<?= (int) $order['id'] ?></h1>
        <span class="badge align-self-start <?= $order['status'] === 'expediee' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= e(status_label($order['status'])) ?></span>
      </div>
      <p class="text-muted small">Passée le <?= e(date('d/m/Y à H:i', strtotime($order['created_at']))) ?> · Carte •••• <?= e($order['card_last4']) ?> · Livraison EMS vers <?= e(country_name($order['country'])) ?></p>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Produit</th><th>Qté</th><th class="text-end">Prix unitaire</th><th class="text-end">Total</th><th>Statut</th></tr></thead>
          <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?= e($it['title']) ?></td><td><?= (int) $it['qty'] ?></td>
              <td class="text-end"><?= e(format_dzd((int) $it['unit_price_dzd'])) ?></td>
              <td class="text-end"><?= e(format_dzd($it['qty'] * $it['unit_price_dzd'])) ?></td>
              <td><small><?= e(status_label($it['status'])) ?></small></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td colspan="3" class="text-end">Sous-total</td><td class="text-end"><?= e(format_dzd((int) $order['subtotal_dzd'])) ?></td><td></td></tr>
            <tr><td colspan="3" class="text-end">EMS (<?= e(format_weight((int) $order['total_weight_g'])) ?>)</td><td class="text-end"><?= e(format_dzd((int) $order['shipping_dzd'])) ?></td><td></td></tr>
            <tr class="fw-bold"><td colspan="3" class="text-end">Total payé</td>
              <td class="text-end"><?= e(format_dzd((int) $order['total_dzd'])) ?><br>
                <span class="text-brand"><?= e(format_currency(dzd_to((int) $order['total_dzd'], (float) $order['rate_used']), $order['currency'])) ?></span></td><td></td></tr>
          </tfoot>
        </table>
      </div>
      <p class="small text-muted mb-0">Taux figé à la commande : 1 <?= e($order['currency']) ?> = <?= e(number_format((float) $order['rate_used'], 2, ',', ' ')) ?> DA</p>
    </div>
  </div>
<?php endif; ?>

<h2 class="h4 mb-3">Mes commandes</h2>
<?php if (!$orders): ?>
  <div class="alert alert-light">Aucune commande pour le moment. <a href="<?= e(url('index.php')) ?>">Voir le catalogue</a></div>
<?php else: ?>
  <div class="list-group shadow-sm">
    <?php foreach ($orders as $o): ?>
      <a href="<?= e(url('orders.php?id=' . (int) $o['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $o['id'] == $id ? 'active' : '' ?>">
        <div>
          <strong>#<?= (int) $o['id'] ?></strong> · <?= e(date('d/m/Y', strtotime($o['created_at']))) ?>
          <div class="small"><?= (int) $o['nb'] ?> article(s) · <?= e(country_name($o['country'])) ?></div>
        </div>
        <div class="text-end">
          <div class="fw-semibold"><?= e(format_currency(dzd_to((int) $o['total_dzd'], (float) $o['rate_used']), $o['currency'])) ?></div>
          <span class="badge <?= $o['status'] === 'expediee' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= e(status_label($o['status'])) ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
