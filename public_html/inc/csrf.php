<?php
/**
 * csrf.php — Protection contre les requêtes intersites (CSRF).
 * Un jeton aléatoire est stocké en session et doit être renvoyé
 * dans chaque formulaire POST.
 */

/** Renvoie le jeton de la session (le crée si besoin). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Champ caché à placer dans chaque <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** À appeler au début du traitement de tout POST : bloque si jeton invalide. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Rechargez la page et réessayez.');
    }
}
