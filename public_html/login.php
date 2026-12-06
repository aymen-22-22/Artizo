<?php
/** login.php — Connexion (artisan ou client). */
require __DIR__ . '/db.php';

if (current_user()) {
    redirect(current_user()['role'] === 'artisan' ? 'artisan/dashboard.php' : 'index.php');
}

$email = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $st = $pdo->prepare('SELECT id, role, name, password_hash FROM users WHERE email = ?');
    $st->execute([$email]);
    $user = $st->fetch();

    // Même message que l'email existe ou non : on ne révèle pas les comptes existants.
    if ($user && password_verify($password, $user['password_hash'])) {
        login_user($user);
        flash('success', 'Bienvenue, ' . $user['name'] . ' !');
        // Retour à la page demandée avant la connexion (chemin interne uniquement)
        $back = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        if (is_string($back) && str_starts_with($back, '/') && !str_starts_with($back, '//')) {
            header('Location: ' . $back);
            exit;
        }
        redirect($user['role'] === 'artisan' ? 'artisan/dashboard.php' : 'index.php');
    }
    $error = 'Email ou mot de passe incorrect.';
}

$pageTitle = 'Connexion';
require __DIR__ . '/inc/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 mb-3">Connexion</h1>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
          </div>
          <div class="mb-3">
            <label class="form-label" for="password">Mot de passe</label>
            <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
          </div>
          <button class="btn btn-brand w-100" type="submit">Se connecter</button>
        </form>
        <p class="mt-3 mb-0 small text-center">Pas encore de compte ? <a href="<?= e(url('register.php')) ?>">Inscrivez-vous</a></p>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
