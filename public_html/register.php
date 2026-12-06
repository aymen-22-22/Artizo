<?php
/** register.php — Création de compte artisan (Algérie) ou client (étranger). */
require __DIR__ . '/db.php';

if (current_user()) {
    redirect('index.php');
}

// Les 58 wilayas d'Algérie (pour les artisans)
$wilayas = ['Adrar','Chlef','Laghouat','Oum El Bouaghi','Batna','Béjaïa','Biskra','Béchar','Blida','Bouira',
    'Tamanrasset','Tébessa','Tlemcen','Tiaret','Tizi Ouzou','Alger','Djelfa','Jijel','Sétif','Saïda','Skikda',
    'Sidi Bel Abbès','Annaba','Guelma','Constantine','Médéa','Mostaganem',"M'Sila",'Mascara','Ouargla','Oran',
    'El Bayadh','Illizi','Bordj Bou Arréridj','Boumerdès','El Tarf','Tindouf','Tissemsilt','El Oued','Khenchela',
    'Souk Ahras','Tipaza','Mila','Aïn Defla','Naâma','Aïn Témouchent','Ghardaïa','Relizane','Timimoun',
    'Bordj Badji Mokhtar','Ouled Djellal','Béni Abbès','In Salah','In Guezzam','Touggourt','Djanet',
    "El M'Ghair",'El Meniaa'];
$countries = ems_country_list();

$data = ['role' => 'client', 'name' => '', 'email' => '', 'country' => 'FR', 'wilaya' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($data as $k => $v) {
        $data[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $password = (string) ($_POST['password'] ?? '');
    $password2 = (string) ($_POST['password2'] ?? '');

    // --- Validation côté serveur ---
    if (!in_array($data['role'], ['artisan', 'client'], true)) {
        $errors[] = 'Type de compte invalide.';
    }
    if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 120) {
        $errors[] = 'Le nom doit contenir entre 2 et 120 caractères.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse email invalide.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $password2) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }
    if ($data['role'] === 'artisan') {
        // Un artisan est en Algérie : on demande sa wilaya
        $data['country'] = 'DZ';
        if (!in_array($data['wilaya'], $wilayas, true)) {
            $errors[] = 'Veuillez choisir votre wilaya.';
        }
    } else {
        $data['wilaya'] = '';
        if (!isset($countries[$data['country']])) {
            $errors[] = 'Veuillez choisir votre pays.';
        }
    }
    if (!$errors) {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$data['email']]);
        if ($st->fetchColumn()) {
            $errors[] = 'Un compte existe déjà avec cet email.';
        }
    }

    if (!$errors) {
        $st = $pdo->prepare('INSERT INTO users (role, name, email, password_hash, country, wilaya)
                             VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([
            $data['role'], $data['name'], $data['email'],
            password_hash($password, PASSWORD_DEFAULT),
            $data['country'], $data['wilaya'] ?: null,
        ]);
        login_user(['id' => $pdo->lastInsertId(), 'role' => $data['role'], 'name' => $data['name']]);
        flash('success', 'Compte créé avec succès. Bienvenue !');
        redirect($data['role'] === 'artisan' ? 'artisan/dashboard.php' : 'index.php');
    }
}

$pageTitle = 'Créer un compte';
require __DIR__ . '/inc/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 mb-3">Créer un compte</h1>
        <?php if ($errors): ?>
          <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <span class="form-label d-block">Je suis…</span>
            <div class="btn-group w-100" role="group">
              <input type="radio" class="btn-check" name="role" id="role-client" value="client" <?= $data['role'] === 'client' ? 'checked' : '' ?>>
              <label class="btn btn-outline-brand" for="role-client"><i class="bi bi-globe2"></i> Client à l'étranger</label>
              <input type="radio" class="btn-check" name="role" id="role-artisan" value="artisan" <?= $data['role'] === 'artisan' ? 'checked' : '' ?>>
              <label class="btn btn-outline-brand" for="role-artisan"><i class="bi bi-hammer"></i> Artisan en Algérie</label>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="name">Nom complet</label>
            <input class="form-control" id="name" name="name" value="<?= e($data['name']) ?>" required maxlength="120">
          </div>
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" value="<?= e($data['email']) ?>" required>
          </div>
          <div class="mb-3" id="field-country">
            <label class="form-label" for="country">Pays de résidence</label>
            <select class="form-select" id="country" name="country">
              <?php foreach ($countries as $code => $name): ?>
                <option value="<?= e($code) ?>" <?= $data['country'] === $code ? 'selected' : '' ?>><?= e($name) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3" id="field-wilaya">
            <label class="form-label" for="wilaya">Wilaya</label>
            <select class="form-select" id="wilaya" name="wilaya">
              <option value="">— Choisir —</option>
              <?php foreach ($wilayas as $i => $w): ?>
                <option value="<?= e($w) ?>" <?= $data['wilaya'] === $w ? 'selected' : '' ?>><?= sprintf('%02d', $i + 1) ?> - <?= e($w) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row">
            <div class="col-sm-6 mb-3">
              <label class="form-label" for="password">Mot de passe (8 caractères min.)</label>
              <input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="col-sm-6 mb-3">
              <label class="form-label" for="password2">Confirmation</label>
              <input class="form-control" type="password" id="password2" name="password2" required autocomplete="new-password">
            </div>
          </div>
          <button class="btn btn-brand w-100" type="submit">Créer mon compte</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
