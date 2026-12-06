<?php
/**
 * helpers.php — Petites fonctions utilisées partout.
 */

/** Échappe une valeur pour l'afficher sans risque dans le HTML (anti-XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Construit une URL interne à partir de base_url. Ex. url('cart.php'). */
function url(string $path = ''): string
{
    global $config;
    return ($config['base_url'] ?? '') . '/' . ltrim($path, '/');
}

/** Redirige puis arrête le script. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Message « flash » : stocké en session, affiché une seule fois. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

/** Récupère et vide les messages flash. */
function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Formate un montant en dinars : 12 500 DA */
function format_dzd(int $amount): string
{
    return number_format($amount, 0, ',', ' ') . ' DA';
}

/** Formate un montant décimal : 83,33 € ou 90,10 $ */
function format_currency(float $amount, string $currency): string
{
    $symbol = $currency === 'EUR' ? '€' : '$';
    return number_format($amount, 2, ',', ' ') . ' ' . $symbol;
}

/**
 * Affiche un prix dans les 3 devises (DZD + EUR + USD), converti à l'affichage.
 * Renvoie du HTML déjà échappé.
 */
function price_html(int $dzd): string
{
    $r = get_rates();
    return '<span class="price-dzd">' . e(format_dzd($dzd)) . '</span>'
         . '<span class="price-fx">≈ ' . e(format_currency(dzd_to($dzd, $r['eur']), 'EUR'))
         . ' · ' . e(format_currency(dzd_to($dzd, $r['usd']), 'USD')) . '</span>';
}

/** Convertit des DZD vers une devise, selon un taux « DZD pour 1 unité ». */
function dzd_to(int $dzd, float $rate): float
{
    return $rate > 0 ? $dzd / $rate : 0.0;
}

/** Les 4 catégories officielles (identiques à l'ENUM SQL). */
function categories(): array
{
    return ['Tenues traditionnelles', 'Tapis', 'Cuivre', 'Produits du terroir'];
}

/** Poids lisible : 850 g ou 1,2 kg */
function format_weight(int $g): string
{
    return $g < 1000 ? $g . ' g' : number_format($g / 1000, 2, ',', ' ') . ' kg';
}

/** URL de la 1re photo d'un produit (ou image par défaut de la catégorie). */
function product_cover(?string $path, string $category): string
{
    if ($path) {
        return url($path);
    }
    $slugs = ['Tenues traditionnelles' => 'tenues', 'Tapis' => 'tapis',
              'Cuivre' => 'cuivre', 'Produits du terroir' => 'terroir'];
    return url('assets/img/' . ($slugs[$category] ?? 'tenues') . '.svg');
}

/** Libellé français d'un statut de commande. */
function status_label(string $status): string
{
    return $status === 'expediee' ? 'Expédiée' : 'Payée (simulation)';
}

/**
 * Enregistre une photo envoyée (un élément de $_FILES « normalisé »).
 * Contrôles : erreur d'upload, taille max, VRAI type MIME (finfo), nom aléatoire.
 * Renvoie ['ok'=>true,'path'=>'uploads/xxx.jpg'] ou ['ok'=>false,'error'=>'…'].
 */
function save_uploaded_image(array $file): array
{
    global $config;
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'Photo trop lourde (2 Mo maximum).' : 'Échec de l\'envoi de la photo.';
        return ['ok' => false, 'error' => $msg];
    }
    if ($file['size'] > $config['upload_max_bytes']) {
        return ['ok' => false, 'error' => 'Photo « ' . $file['name'] . ' » trop lourde (2 Mo maximum).'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Fichier invalide.'];
    }
    // On lit le contenu réel du fichier : l'extension envoyée par le navigateur n'est pas fiable.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Format refusé pour « ' . $file['name'] . ' » (JPEG, PNG ou WebP uniquement).'];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $dest = dirname(__DIR__) . '/uploads/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Impossible d\'enregistrer la photo (droits du dossier uploads ?).'];
    }
    @chmod($dest, 0644);
    return ['ok' => true, 'path' => 'uploads/' . $name];
}

/** Supprime physiquement un fichier image (uniquement dans uploads/). */
function delete_image_file(string $path): void
{
    if (preg_match('#^uploads/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)) {
        @unlink(dirname(__DIR__) . '/' . $path);
    }
}

/** Transforme $_FILES['photos'] (format multiple) en liste simple de fichiers. */
function normalize_files(array $f): array
{
    $out = [];
    if (!isset($f['name']) || !is_array($f['name'])) {
        return $out;
    }
    foreach ($f['name'] as $i => $name) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue; // champ laissé vide
        }
        $out[] = ['name' => $name, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

/**
 * Calcule le contenu du panier à partir de la BDD (jamais à partir du navigateur).
 * Panier en session : $_SESSION['cart'] = [product_id => quantité].
 * Renvoie lignes, sous-total, poids total, frais EMS et total.
 */
function cart_summary(?string $country): array
{
    global $pdo;
    $cart = $_SESSION['cart'] ?? [];
    $lines = [];
    $subtotal = 0;
    $weight = 0;
    $problems = [];

    if ($cart) {
        $ids = array_keys($cart);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT p.id, p.title, p.category, p.price_dzd, p.weight_g, p.stock, p.is_active,
                (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY sort_order, id LIMIT 1) AS cover
                FROM products p WHERE p.id IN ($placeholders)");
        $st->execute($ids);
        foreach ($st->fetchAll() as $p) {
            $qty = (int) $cart[$p['id']];
            if (!$p['is_active'] || $p['stock'] < 1) {
                $problems[] = '« ' . $p['title'] . ' » n\'est plus disponible.';
                continue;
            }
            if ($qty > $p['stock']) {
                $problems[] = 'Stock insuffisant pour « ' . $p['title'] . ' » (' . $p['stock'] . ' disponible(s)).';
            }
            $lineTotal = $qty * (int) $p['price_dzd'];
            $lines[] = $p + ['qty' => $qty, 'line_total' => $lineTotal];
            $subtotal += $lineTotal;
            $weight += $qty * (int) $p['weight_g'];
        }
    }

    $shipping = null;
    if ($country && $lines) {
        $shipping = ems_shipping($country, $weight);
    }
    $total = $subtotal + (($shipping['ok'] ?? false) ? $shipping['price'] : 0);

    return [
        'lines' => $lines, 'subtotal' => $subtotal, 'weight' => $weight,
        'shipping' => $shipping, 'total' => $total, 'problems' => $problems,
        // Le paiement n'est possible que si tout est valide
        'ready' => $lines && !$problems && ($shipping['ok'] ?? false),
    ];
}
