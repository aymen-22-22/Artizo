<?php
/**
 * db.php — Point d'entrée commun, inclus en haut de CHAQUE page.
 * 1. charge la configuration
 * 2. démarre la session avec des cookies sécurisés
 * 3. ouvre la connexion PDO (requêtes préparées uniquement)
 * 4. charge les fonctions utilitaires (échappement, CSRF, authentification, taux)
 */
declare(strict_types=1);

if (!is_file(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('Fichier config.php manquant : copiez config.example.php en config.php.');
}
$config = require __DIR__ . '/config.php';

// --- Session sécurisée ---------------------------------------------------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params([
    'lifetime' => 0,          // cookie supprimé à la fermeture du navigateur
    'path'     => ($config['base_url'] ?: '') . '/',
    'secure'   => $https,     // envoyé seulement en HTTPS quand le site est en HTTPS
    'httponly' => true,       // inaccessible au JavaScript (protection XSS)
    'samesite' => 'Lax',      // limite l'envoi depuis d'autres sites (protection CSRF)
]);
session_name('ADZSESSID');
session_start();

// --- Connexion PDO ---------------------------------------------------------
try {
    $pdo = new PDO(
        'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4',
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreurs = exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    error_log('Connexion BDD impossible : ' . $ex->getMessage());
    exit('Erreur de connexion à la base de données. Vérifiez config.php.');
}

require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/csrf.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/rates.php';
require __DIR__ . '/inc/ems.php';
