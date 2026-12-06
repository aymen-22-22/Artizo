<?php
/**
 * auth.php — Gestion de la connexion et des rôles.
 * L'utilisateur connecté est stocké dans $_SESSION['user'] (id, role, name).
 */

/** Utilisateur connecté ou null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Ouvre la session après un login réussi. */
function login_user(array $user): void
{
    session_regenerate_id(true); // nouvel identifiant : empêche la fixation de session
    $_SESSION['user'] = [
        'id'   => (int) $user['id'],
        'role' => $user['role'],
        'name' => $user['name'],
    ];
}

/** Oblige l'utilisateur à être connecté, sinon redirection vers login. */
function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'Veuillez vous connecter pour continuer.');
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
    return $u;
}

/** Oblige un rôle précis ('artisan' ou 'client'). */
function require_role(string $role): array
{
    $u = require_login();
    if ($u['role'] !== $role) {
        http_response_code(403);
        flash('danger', 'Accès réservé à l\'espace ' . ($role === 'artisan' ? 'artisan' : 'client') . '.');
        redirect('index.php');
    }
    return $u;
}
