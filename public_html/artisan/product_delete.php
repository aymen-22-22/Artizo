<?php
/**
 * artisan/product_delete.php — Suppression d'un produit (POST + CSRF).
 * - Jamais vendu : suppression réelle (photos comprises).
 * - Déjà vendu : simplement masqué (is_active = 0) pour garder l'historique des commandes.
 */
require __DIR__ . '/../db.php';
$me = require_role('artisan');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('artisan/dashboard.php');
}
csrf_check();
$id = (int) ($_POST['id'] ?? 0);

// Contrôle de propriété
$st = $pdo->prepare('SELECT id FROM products WHERE id = ? AND artisan_id = ?');
$st->execute([$id, $me['id']]);
if (!$st->fetchColumn()) {
    flash('danger', 'Produit introuvable.');
    redirect('artisan/dashboard.php');
}

$st = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
$st->execute([$id]);
if ((int) $st->fetchColumn() > 0) {
    $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ? AND artisan_id = ?')->execute([$id, $me['id']]);
    flash('info', 'Ce produit a déjà été vendu : il a été masqué du catalogue au lieu d\'être supprimé.');
} else {
    $st = $pdo->prepare('SELECT path FROM product_images WHERE product_id = ?');
    $st->execute([$id]);
    $paths = $st->fetchAll(PDO::FETCH_COLUMN);
    $pdo->prepare('DELETE FROM products WHERE id = ? AND artisan_id = ?')->execute([$id, $me['id']]); // images supprimées en cascade
    array_walk($paths, fn($p) => delete_image_file($p));
    flash('success', 'Produit supprimé.');
}
redirect('artisan/dashboard.php');
