<?php
/**
 * header.php — En-tête HTML commun.
 * Variable optionnelle avant l'inclusion : $pageTitle (titre de l'onglet).
 */
$u = current_user();
$cartCount = array_sum($_SESSION['cart'] ?? []);
$appName = $config['app_name'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(isset($pageTitle) ? $pageTitle . ' — ' . $appName : $appName) ?></title>
  <meta name="description" content="Artisanat algérien authentique livré dans le monde entier.">
  <meta name="theme-color" content="#1F4E79">
  <link rel="manifest" href="<?= e(url('manifest.json')) ?>">
  <link rel="icon" href="<?= e(url('assets/icons/icon-192.png')) ?>">
  <link rel="apple-touch-icon" href="<?= e(url('assets/icons/icon-192.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body class="has-tabbar" data-base="<?= e(url('')) ?>">
<nav class="navbar navbar-expand-lg navbar-dark bg-brand sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= e(url('index.php')) ?>">
      <i class="bi bi-flower3"></i> <?= e($appName) ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>">Catalogue</a></li>
        <?php if ($u && $u['role'] === 'client'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('orders.php')) ?>">Mes commandes</a></li>
        <?php elseif ($u && $u['role'] === 'artisan'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('artisan/dashboard.php')) ?>">Mon atelier</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('artisan/product_form.php')) ?>">Ajouter un produit</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav align-items-lg-center">
        <?php if (!$u || $u['role'] === 'client'): ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= e(url('cart.php')) ?>">
              <i class="bi bi-bag"></i> Panier
              <?php if ($cartCount): ?><span class="badge bg-warning text-dark"><?= (int) $cartCount ?></span><?php endif; ?>
            </a>
          </li>
        <?php endif; ?>
        <?php if ($u): ?>
          <li class="nav-item"><span class="nav-link disabled text-white-50"><i class="bi bi-person-circle"></i> <?= e($u['name']) ?></span></li>
          <li class="nav-item">
            <form method="post" action="<?= e(url('logout.php')) ?>" class="d-inline">
              <?= csrf_field() ?>
              <button class="btn btn-link nav-link" type="submit">Déconnexion</button>
            </form>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('login.php')) ?>">Connexion</a></li>
          <li class="nav-item"><a class="btn btn-sm btn-light ms-lg-2" href="<?= e(url('register.php')) ?>">Créer un compte</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php foreach (take_flashes() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
    <?= e($f['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
  </div>
<?php endforeach; ?>
