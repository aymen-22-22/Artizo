<?php
/**
 * checkout.php — Paiement SIMULÉ par carte.
 * Carte de test acceptée : 4242 4242 4242 4242 (contrôle de Luhn), date future, CVC à 3 chiffres.
 * Aucune donnée bancaire n'est conservée, sauf les 4 derniers chiffres.
 *
 * En cas de succès, dans UNE transaction SQL :
 *   - verrouillage des produits (FOR UPDATE) et contrôle du stock,
 *   - création de la commande (montants + taux figés) et de ses lignes,
 *   - décrémentation du stock.
 */
require __DIR__ . '/db.php';
$me = require_role('client');

/** Algorithme de Luhn : vérifie la cohérence d'un numéro de carte. */
function luhn_valid(string $digits): bool
{
    $sum = 0;
    $double = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $d = (int) $digits[$i];
        if ($double) {
            $d *= 2;
            if ($d > 9) {
                $d -= 9;
            }
        }
        $sum += $d;
        $double = !$double;
    }
    return $sum % 10 === 0;
}

$country  = $_SESSION['ship_country'] ?? '';
$currency = $_SESSION['currency'] ?? 'EUR';
$sum = cart_summary($country ?: null);
if (!$sum['ready']) {
    flash('warning', 'Votre panier doit être complet (pays de livraison choisi, stock disponible) avant le paiement.');
    redirect('cart.php');
}
$rates = get_rates();
$rate = $currency === 'EUR' ? $rates['eur'] : $rates['usd'];

$errors = [];
$holder = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $holder = trim((string) ($_POST['card_holder'] ?? ''));
    $number = preg_replace('/\D/', '', (string) ($_POST['card_number'] ?? ''));
    $exp    = trim((string) ($_POST['card_exp'] ?? ''));
    $cvc    = trim((string) ($_POST['card_cvc'] ?? ''));

    // --- Contrôles de la carte (tous côté serveur) ---
    if (mb_strlen($holder) < 2) {
        $errors[] = 'Nom du titulaire requis.';
    }
    if (strlen($number) < 13 || strlen($number) > 19 || !luhn_valid($number)) {
        $errors[] = 'Numéro de carte invalide. Utilisez la carte de test 4242 4242 4242 4242.';
    }
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $exp, $m)) {
        $errors[] = 'Date d\'expiration invalide (format MM/AA).';
    } else {
        // Une carte est valable jusqu'au dernier jour du mois indiqué
        $expEnd = mktime(23, 59, 59, (int) $m[1] + 1, 0, 2000 + (int) $m[2]);
        if ($expEnd < time()) {
            $errors[] = 'Carte expirée : indiquez une date future.';
        }
    }
    if (!preg_match('/^\d{3}$/', $cvc)) {
        $errors[] = 'Le CVC doit contenir 3 chiffres.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // 1. Verrouiller les produits et revérifier le stock (évite de vendre 2 fois le dernier article)
            $lock = $pdo->prepare('SELECT id, title, price_dzd, weight_g, stock, is_active FROM products WHERE id = ? FOR UPDATE');
            $subtotal = 0;
            $weight = 0;
            $items = [];
            foreach ($sum['lines'] as $l) {
                $lock->execute([$l['id']]);
                $p = $lock->fetch();
                if (!$p || !$p['is_active'] || $p['stock'] < $l['qty']) {
                    throw new RuntimeException('Stock insuffisant pour « ' . $l['title'] . ' ».');
                }
                $items[] = ['id' => (int) $p['id'], 'qty' => $l['qty'], 'price' => (int) $p['price_dzd']];
                $subtotal += $l['qty'] * (int) $p['price_dzd'];
                $weight += $l['qty'] * (int) $p['weight_g'];
            }

            // 2. Frais EMS recalculés avec les valeurs verrouillées
            $ship = ems_shipping($country, $weight);
            if (!$ship['ok']) {
                throw new RuntimeException($ship['error']);
            }
            $total = $subtotal + $ship['price'];

            // 3. Commande : montants et taux FIGÉS (les anciennes commandes ne changent jamais)
            $pdo->prepare('INSERT INTO orders (client_id, country, total_weight_g, subtotal_dzd, shipping_dzd, total_dzd,
                                               currency, rate_used, status, card_last4)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'payee_simulation\', ?)')
                ->execute([$me['id'], $country, $weight, $subtotal, $ship['price'], $total,
                           $currency, number_format($rate, 6, '.', ''), substr($number, -4)]);
            $orderId = (int) $pdo->lastInsertId();

            // 4. Lignes de commande + décrémentation du stock
            $insItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, qty, unit_price_dzd) VALUES (?, ?, ?, ?)');
            $decStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($items as $it) {
                $insItem->execute([$orderId, $it['id'], $it['qty'], $it['price']]);
                $decStock->execute([$it['qty'], $it['id']]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            flash('success', 'Paiement accepté (simulation). Merci pour votre commande !');
            redirect('orders.php?id=' . $orderId);
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (PDOException $ex) {
            $pdo->rollBack();
            error_log('Erreur commande : ' . $ex->getMessage());
            $errors[] = 'Erreur technique, la commande n\'a pas été enregistrée. Réessayez.';
        }
    }
}

$pageTitle = 'Paiement';
require __DIR__ . '/inc/header.php';
?>
<h1 class="h3 mb-3">Paiement sécurisé <small class="text-muted fs-6">(simulation)</small></h1>
<?php if ($errors): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<div class="row g-4">
  <div class="col-lg-7">
    <form method="post" class="card shadow-sm card-body" data-once autocomplete="off" novalidate>
      <?= csrf_field() ?>
      <div class="test-card p-2 small mb-3">
        <i class="bi bi-info-circle"></i> <strong>Mode démonstration</strong> — aucun débit réel.<br>
        Carte de test : <code>4242 4242 4242 4242</code>, date future (ex. 12/<?= date('y') + 2 ?>), CVC : <code>123</code>.
      </div>
      <div class="mb-3">
        <label class="form-label" for="card_holder">Titulaire de la carte</label>
        <input class="form-control" id="card_holder" name="card_holder" value="<?= e($holder) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label" for="card_number">Numéro de carte</label>
        <input class="form-control" id="card_number" name="card_number" inputmode="numeric" placeholder="4242 4242 4242 4242" required>
      </div>
      <div class="row">
        <div class="col-6 mb-3">
          <label class="form-label" for="card_exp">Expiration (MM/AA)</label>
          <input class="form-control" id="card_exp" name="card_exp" inputmode="numeric" placeholder="MM/AA" maxlength="5" required>
        </div>
        <div class="col-6 mb-3">
          <label class="form-label" for="card_cvc">CVC</label>
          <input class="form-control" id="card_cvc" name="card_cvc" inputmode="numeric" maxlength="3" placeholder="123" required>
        </div>
      </div>
      <button class="btn btn-brand btn-lg w-100" type="submit">
        <i class="bi bi-lock-fill"></i> Payer <?= e(format_currency(dzd_to($sum['total'], $rate), $currency)) ?>
      </button>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="card shadow-sm card-body">
      <h2 class="h6">Récapitulatif</h2>
      <ul class="list-unstyled small">
        <?php foreach ($sum['lines'] as $l): ?>
          <li class="d-flex justify-content-between"><span><?= (int) $l['qty'] ?> × <?= e($l['title']) ?></span><span><?= e(format_dzd($l['line_total'])) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <hr>
      <div class="d-flex justify-content-between small"><span>Sous-total</span><span><?= e(format_dzd($sum['subtotal'])) ?></span></div>
      <div class="d-flex justify-content-between small"><span>EMS vers <?= e(country_name($country)) ?> (<?= e(format_weight($sum['weight'])) ?>)</span><span><?= e(format_dzd($sum['shipping']['price'])) ?></span></div>
      <div class="d-flex justify-content-between fw-bold mt-2"><span>Total</span><span><?= e(format_dzd($sum['total'])) ?></span></div>
      <div class="text-end text-brand fw-semibold"><?= e(format_currency(dzd_to($sum['total'], $rate), $currency)) ?></div>
      <div class="text-end small text-muted">Taux appliqué : 1 <?= e($currency) ?> = <?= e(number_format($rate, 2, ',', ' ')) ?> DA</div>
      <a href="<?= e(url('cart.php')) ?>" class="small mt-2">← Modifier le panier</a>
    </div>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
