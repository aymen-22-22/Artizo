<?php
/**
 * cart.php — Panier (stocké en session).
 * Actions POST : add (ajout), update (quantités), remove (retrait), country (pays de livraison).
 * Les frais EMS sont recalculés à chaque affichage selon le poids et le pays.
 */
require __DIR__ . '/db.php';

$me = current_user();
if ($me && $me['role'] === 'artisan') {
    flash('info', 'Le panier est réservé aux clients.');
    redirect('artisan/dashboard.php');
}
$_SESSION['cart'] ??= [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        $st = $pdo->prepare('SELECT stock FROM products WHERE id = ? AND is_active = 1');
        $st->execute([$pid]);
        $stock = $st->fetchColumn();
        if ($stock === false || (int) $stock < 1) {
            flash('danger', 'Produit indisponible.');
        } else {
            // On ne dépasse jamais le stock
            $_SESSION['cart'][$pid] = min((int) $stock, ($_SESSION['cart'][$pid] ?? 0) + $qty);
            flash('success', 'Produit ajouté au panier.');
        }
    } elseif ($action === 'update') {
        foreach ((array) ($_POST['qty'] ?? []) as $pid => $qty) {
            $pid = (int) $pid;
            $qty = (int) $qty;
            if (!isset($_SESSION['cart'][$pid])) {
                continue;
            }
            if ($qty <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $_SESSION['cart'][$pid] = min($qty, 999);
            }
        }
        flash('success', 'Panier mis à jour.');
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][(int) ($_POST['product_id'] ?? 0)]);
    } elseif ($action === 'country') {
        $code = (string) ($_POST['country'] ?? '');
        if (ems_zone($code) !== null) {
            $_SESSION['ship_country'] = $code;
        }
        $cur = (string) ($_POST['currency'] ?? 'EUR');
        $_SESSION['currency'] = in_array($cur, ['EUR', 'USD'], true) ? $cur : 'EUR';
    }
    redirect('cart.php'); // modèle POST → redirection → GET (pas de renvoi au rafraîchissement)
}

// Pays par défaut : celui du compte client
if (empty($_SESSION['ship_country']) && $me) {
    $st = $pdo->prepare('SELECT country FROM users WHERE id = ?');
    $st->execute([$me['id']]);
    $c = (string) $st->fetchColumn();
    if (ems_zone($c) !== null) {
        $_SESSION['ship_country'] = $c;
    }
}
$country  = $_SESSION['ship_country'] ?? '';
$currency = $_SESSION['currency'] ?? 'EUR';
$sum = cart_summary($country ?: null);
$rates = get_rates();
$rate = $currency === 'EUR' ? $rates['eur'] : $rates['usd'];

$pageTitle = 'Panier';
require __DIR__ . '/inc/header.php';
?>
<h1 class="h3 mb-3">Mon panier</h1>
<?php if (!$sum['lines']): ?>
  <div class="alert alert-light">Votre panier est vide. <a href="<?= e(url('index.php')) ?>">Découvrir le catalogue</a></div>
<?php else: ?>
  <?php foreach ($sum['problems'] as $pb): ?><div class="alert alert-warning"><?= e($pb) ?></div><?php endforeach; ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <form method="post" class="card shadow-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <ul class="list-group list-group-flush">
          <?php foreach ($sum['lines'] as $l): ?>
            <li class="list-group-item d-flex gap-3 align-items-center">
              <img src="<?= e(product_cover($l['cover'], $l['category'])) ?>" alt="" class="thumb-sm">
              <div class="flex-grow-1">
                <a href="<?= e(url('product.php?id=' . (int) $l['id'])) ?>" class="fw-semibold text-reset"><?= e($l['title']) ?></a>
                <div class="small text-muted"><?= e(format_dzd((int) $l['price_dzd'])) ?> · <?= e(format_weight((int) $l['weight_g'])) ?> / unité</div>
              </div>
              <input type="number" name="qty[<?= (int) $l['id'] ?>]" value="<?= (int) $l['qty'] ?>" min="0" max="<?= (int) $l['stock'] ?>"
                     class="form-control form-control-sm" style="width:4.5rem" aria-label="Quantité">
              <div class="text-end" style="min-width:7rem"><strong><?= e(format_dzd($l['line_total'])) ?></strong></div>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="card-body d-flex justify-content-between">
          <small class="text-muted align-self-center">Mettre 0 pour retirer un article.</small>
          <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-arrow-repeat"></i> Mettre à jour</button>
        </div>
      </form>
    </div>

    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h5">Livraison EMS</h2>
          <form method="post" class="mb-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="country">
            <label class="form-label small" for="country">Pays de destination</label>
            <select class="form-select mb-2" id="country" name="country" onchange="this.form.submit()">
              <option value="">— Choisir —</option>
              <?php foreach (ems_country_list() as $code => $name): ?>
                <option value="<?= e($code) ?>" <?= $country === $code ? 'selected' : '' ?>><?= e($name) ?></option>
              <?php endforeach; ?>
            </select>
            <label class="form-label small" for="currency">Devise de paiement</label>
            <select class="form-select mb-2" id="currency" name="currency" onchange="this.form.submit()">
              <option value="EUR" <?= $currency === 'EUR' ? 'selected' : '' ?>>Euro (€)</option>
              <option value="USD" <?= $currency === 'USD' ? 'selected' : '' ?>>Dollar US ($)</option>
            </select>
            <noscript><button class="btn btn-sm btn-outline-secondary" type="submit">Calculer</button></noscript>
          </form>

          <dl class="row small mb-0">
            <dt class="col-7 fw-normal">Poids total</dt><dd class="col-5 text-end"><?= e(format_weight($sum['weight'])) ?></dd>
            <dt class="col-7 fw-normal">Sous-total</dt><dd class="col-5 text-end"><?= e(format_dzd($sum['subtotal'])) ?></dd>
            <dt class="col-7 fw-normal">Frais EMS<?= ($sum['shipping']['ok'] ?? false) ? ' (zone ' . (int) $sum['shipping']['zone'] . ')' : '' ?></dt>
            <dd class="col-5 text-end">
              <?php if (!$country): ?>—
              <?php elseif ($sum['shipping']['ok']): ?><?= e(format_dzd($sum['shipping']['price'])) ?>
              <?php else: ?><span class="text-danger">—</span><?php endif; ?>
            </dd>
          </dl>
          <?php if ($country && !$sum['shipping']['ok']): ?>
            <div class="alert alert-danger small py-2"><?= e($sum['shipping']['error']) ?></div>
          <?php endif; ?>
          <hr>
          <div class="d-flex justify-content-between align-items-start">
            <strong>Total</strong>
            <div class="text-end">
              <div class="price-dzd"><?= e(format_dzd($sum['total'])) ?></div>
              <div class="fw-semibold"><?= e(format_currency(dzd_to($sum['total'], $rate), $currency)) ?></div>
              <small class="text-muted">1 <?= e($currency) ?> = <?= e(number_format($rate, 2, ',', ' ')) ?> DA</small>
            </div>
          </div>
          <?php if ($sum['ready']): ?>
            <a href="<?= e(url('checkout.php')) ?>" class="btn btn-brand w-100 mt-3"><i class="bi bi-credit-card"></i> Passer au paiement</a>
          <?php else: ?>
            <button class="btn btn-brand w-100 mt-3" disabled><?= $country ? "Corrigez le panier pour continuer" : "Choisissez un pays de destination" ?></button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
