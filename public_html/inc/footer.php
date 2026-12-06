<?php
/** footer.php — Pied de page commun + bouton panier flottant sur mobile. */
$r = get_rates();
$u = current_user();
$cartCount = array_sum($_SESSION['cart'] ?? []);
?>
</main>
<?php
  // Barre d'onglets en bas d'écran (mobile uniquement)
  $script = $_SERVER['SCRIPT_NAME'] ?? '';
  $is = fn(string ...$names) => in_array(basename($script), $names, true);
  $inArtisan = str_contains($script, '/artisan/');
  if ($u && $u['role'] === 'artisan') {
      $tabs = [
          ['index.php',                'bi-house',          'bi-house-fill',          'Accueil',  !$inArtisan && $is('index.php', 'product.php')],
          ['artisan/dashboard.php',    'bi-shop',           'bi-shop',                'Atelier',  $inArtisan && $is('dashboard.php')],
          ['artisan/product_form.php', 'bi-plus-circle',    'bi-plus-circle-fill',    'Ajouter',  $inArtisan && $is('product_form.php')],
          ['login.php',                'bi-person',         'bi-person-fill',         'Compte',   false, true],
      ];
  } else {
      $tabs = [
          ['index.php',                'bi-house',          'bi-house-fill',          'Accueil',    $is('index.php', 'product.php') && !isset($_GET['cat'])],
          ['index.php#filtres',        'bi-grid',           'bi-grid-fill',           'Catégories', $is('index.php') && isset($_GET['cat'])],
          ['cart.php',                 'bi-bag',            'bi-bag-fill',            'Panier',     $is('cart.php', 'checkout.php'), false, true],
          [$u ? 'orders.php' : 'login.php', 'bi-person',    'bi-person-fill',         $u ? 'Commandes' : 'Compte', $is('orders.php', 'login.php', 'register.php')],
      ];
  }
?>
<nav class="tabbar d-lg-none" aria-label="Navigation principale">
  <?php foreach ($tabs as $t): [$href, $icon, $iconOn, $label, $active] = $t; $isAccount = $t[5] ?? false; $isCart = $t[6] ?? false; ?>
    <?php if ($isAccount && $u): ?>
      <form method="post" action="<?= e(url('logout.php')) ?>" class="tabbar-item">
        <?= csrf_field() ?>
        <button type="submit"><i class="bi bi-box-arrow-right"></i><span>Déconnexion</span></button>
      </form>
    <?php else: ?>
      <a href="<?= e(url($href)) ?>" class="tabbar-item<?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
        <i class="bi <?= $active ? $iconOn : $icon ?>"></i>
        <?php if ($isCart && $cartCount): ?><b class="tabbar-badge"><?= (int) $cartCount ?></b><?php endif; ?>
        <span><?= e($label) ?></span>
      </a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>
<footer class="footer mt-5 py-4">
  <div class="container small">
    <div class="row g-3">
      <div class="col-md-6">
        <strong><?= e($config['app_name']) ?></strong> — l'artisanat algérien livré dans le monde par EMS.<br>
        <span class="text-muted">Paiement 100 % simulé : projet de démonstration (soutenance).</span>
      </div>
      <div class="col-md-6 text-md-end text-muted">
        Taux : 1 € = <?= e(number_format($r['eur'], 2, ',', ' ')) ?> DA ·
        1 $ = <?= e(number_format($r['usd'], 2, ',', ' ')) ?> DA<br>
        <?php if ($r['updated_at'] && $r['updated_at'] > '2001'): ?>
          Taux du <?= e(date('d/m/Y', strtotime($r['updated_at']))) ?> (<?= e($r['source']) ?>)<br>
        <?php endif; ?>
        Développé par <strong><?= e($config['brand']) ?></strong> © <?= date('Y') ?>
      </div>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
