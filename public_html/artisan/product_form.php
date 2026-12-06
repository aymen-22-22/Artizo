<?php
/**
 * artisan/product_form.php — Ajouter (sans ?id) ou modifier (avec ?id) un produit.
 * Sécurité : un artisan ne peut modifier QUE ses propres produits (vérifié en SQL).
 */
require __DIR__ . '/../db.php';
$me = require_role('artisan');

$id = (int) ($_GET['id'] ?? 0);
$product = ['title' => '', 'category' => '', 'description' => '', 'price_dzd' => '', 'weight_g' => '', 'stock' => 1, 'is_active' => 1];
$images = [];

if ($id) {
    // Contrôle de propriété : on filtre AUSSI par artisan_id
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ? AND artisan_id = ?');
    $st->execute([$id, $me['id']]);
    $product = $st->fetch();
    if (!$product) {
        http_response_code(404);
        flash('danger', 'Produit introuvable.');
        redirect('artisan/dashboard.php');
    }
    $st = $pdo->prepare('SELECT id, path FROM product_images WHERE product_id = ? ORDER BY sort_order, id');
    $st->execute([$id]);
    $images = $st->fetchAll();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $product['title']       = trim((string) ($_POST['title'] ?? ''));
    $product['category']    = (string) ($_POST['category'] ?? '');
    $product['description'] = trim((string) ($_POST['description'] ?? ''));
    $product['price_dzd']   = (string) ($_POST['price_dzd'] ?? '');
    $product['weight_g']    = (string) ($_POST['weight_g'] ?? '');
    $product['stock']       = (string) ($_POST['stock'] ?? '');
    $product['is_active']   = isset($_POST['is_active']) ? 1 : 0;

    // --- Validation ---
    if (mb_strlen($product['title']) < 3 || mb_strlen($product['title']) > 150) {
        $errors[] = 'Le titre doit contenir entre 3 et 150 caractères.';
    }
    if (!in_array($product['category'], categories(), true)) {
        $errors[] = 'Catégorie invalide.';
    }
    if (mb_strlen($product['description']) < 10) {
        $errors[] = 'La description doit contenir au moins 10 caractères.';
    }
    $price  = filter_var($product['price_dzd'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000000]]);
    $weight = filter_var($product['weight_g'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    $stock  = filter_var($product['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
    if ($price === false)  { $errors[] = 'Prix invalide (nombre entier de dinars, minimum 1).'; }
    if ($weight === false) { $errors[] = 'Poids invalide (nombre entier de grammes, minimum 1).'; }
    if ($stock === false)  { $errors[] = 'Stock invalide (nombre entier, 0 ou plus).'; }

    // Photos : celles à supprimer (cochées) + les nouvelles
    $deleteIds = array_map('intval', (array) ($_POST['delete_images'] ?? []));
    $keptCount = count(array_filter($images, fn($img) => !in_array((int) $img['id'], $deleteIds, true)));
    $newFiles  = normalize_files($_FILES['photos'] ?? []);
    if ($keptCount + count($newFiles) > $config['max_photos']) {
        $errors[] = 'Maximum ' . $config['max_photos'] . ' photos par produit.';
    }

    // Enregistrement des nouvelles photos (avant la BDD, pour pouvoir signaler les erreurs)
    $savedPaths = [];
    if (!$errors) {
        foreach ($newFiles as $file) {
            $res = save_uploaded_image($file);
            if ($res['ok']) {
                $savedPaths[] = $res['path'];
            } else {
                $errors[] = $res['error'];
            }
        }
        if ($errors) { // une photo refusée : on annule tout
            array_walk($savedPaths, fn($p) => delete_image_file($p));
            $savedPaths = [];
        }
    }

    if (!$errors) {
        $pdo->beginTransaction();
        if ($id) {
            $st = $pdo->prepare('UPDATE products SET title=?, category=?, description=?, price_dzd=?, weight_g=?, stock=?, is_active=?
                                 WHERE id=? AND artisan_id=?');
            $st->execute([$product['title'], $product['category'], $product['description'], $price, $weight, $stock,
                          $product['is_active'], $id, $me['id']]);
        } else {
            $st = $pdo->prepare('INSERT INTO products (artisan_id, title, category, description, price_dzd, weight_g, stock, is_active)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$me['id'], $product['title'], $product['category'], $product['description'], $price, $weight, $stock,
                          $product['is_active']]);
            $id = (int) $pdo->lastInsertId();
        }
        // Suppression des photos cochées (uniquement celles de CE produit)
        $removed = [];
        foreach ($images as $img) {
            if (in_array((int) $img['id'], $deleteIds, true)) {
                $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$img['id'], $id]);
                $removed[] = $img['path'];
            }
        }
        // Ajout des nouvelles photos, à la suite des existantes
        $order = $keptCount;
        $ins = $pdo->prepare('INSERT INTO product_images (product_id, path, sort_order) VALUES (?, ?, ?)');
        foreach ($savedPaths as $p) {
            $ins->execute([$id, $p, $order++]);
        }
        $pdo->commit();
        array_walk($removed, fn($p) => delete_image_file($p));

        flash('success', 'Produit enregistré.');
        redirect('artisan/dashboard.php');
    }
}

$pageTitle = $id ? 'Modifier un produit' : 'Ajouter un produit';
require __DIR__ . '/../inc/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-8">
    <h1 class="h3 mb-3"><?= e($pageTitle) ?></h1>
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="card shadow-sm card-body">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="title">Titre</label>
        <input class="form-control" id="title" name="title" value="<?= e($product['title']) ?>" required maxlength="150">
      </div>
      <div class="mb-3">
        <label class="form-label" for="category">Catégorie</label>
        <select class="form-select" id="category" name="category" required>
          <option value="">— Choisir —</option>
          <?php foreach (categories() as $c): ?>
            <option <?= $product['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control" id="description" name="description" rows="5" required><?= e($product['description']) ?></textarea>
      </div>
      <div class="row">
        <div class="col-sm-4 mb-3">
          <label class="form-label" for="price_dzd">Prix (DA)</label>
          <input class="form-control" type="number" min="1" step="1" id="price_dzd" name="price_dzd" value="<?= e($product['price_dzd']) ?>" required>
        </div>
        <div class="col-sm-4 mb-3">
          <label class="form-label" for="weight_g">Poids emballé (g)</label>
          <input class="form-control" type="number" min="1" step="1" id="weight_g" name="weight_g" value="<?= e($product['weight_g']) ?>" required>
        </div>
        <div class="col-sm-4 mb-3">
          <label class="form-label" for="stock">Stock</label>
          <input class="form-control" type="number" min="0" step="1" id="stock" name="stock" value="<?= e($product['stock']) ?>" required>
        </div>
      </div>

      <?php if ($images): ?>
        <div class="mb-3">
          <span class="form-label d-block">Photos actuelles (cocher pour supprimer)</span>
          <div class="d-flex flex-wrap gap-3">
            <?php foreach ($images as $img): ?>
              <label class="text-center small">
                <img src="<?= e(url($img['path'])) ?>" alt="" class="thumb-sm d-block mb-1">
                <input type="checkbox" name="delete_images[]" value="<?= (int) $img['id'] ?>"> Supprimer
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
      <div class="mb-3">
        <label class="form-label" for="photos">Ajouter des photos (<?= (int) $config['max_photos'] ?> max au total, JPEG/PNG/WebP, 2 Mo chacune)</label>
        <input class="form-control" type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= $product['is_active'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Visible dans le catalogue</label>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-brand" type="submit"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('artisan/dashboard.php')) ?>">Annuler</a>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
