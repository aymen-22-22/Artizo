<?php
/** footer.php — Pied de page commun + bouton panier flottant sur mobile. */
$r = get_rates();
$u = current_user();
$cartCount = array_sum($_SESSION['cart'] ?? []);
?>
</main>
<?php if ($cartCount && (!$u || $u['role'] === 'client')): ?>
  <!-- Bouton panier collant, visible uniquement sur mobile -->
  <a href="<?= e(url('cart.php')) ?>" class="btn btn-brand btn-lg sticky-cart d-lg-none shadow">
    <i class="bi bi-bag-fill"></i> Panier (<?= (int) $cartCount ?>)
  </a>
<?php endif; ?>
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
