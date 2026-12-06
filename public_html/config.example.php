<?php
/**
 * Fichier de configuration — MODÈLE.
 * Copier ce fichier en "config.php" puis remplir les vraies valeurs.
 * config.php est ignoré par Git : aucun mot de passe dans le dépôt.
 */
return [
    // Connexion MySQL (créée dans cPanel > Bases de données MySQL)
    'db_host' => 'localhost',
    'db_name' => 'cpaneluser_artisanat',
    'db_user' => 'cpaneluser_artisan',
    'db_pass' => 'CHANGER_MOI',

    // Nom de l'application (modifiable librement) et marque du développeur
    'app_name' => 'Artisanat DZ',
    'brand'    => 'ETDLedger',

    // URL de base SANS slash final. Vide = racine du domaine.
    // Exemple si installé dans un sous-dossier : '/boutique'
    'base_url' => '',

    // Uploads : taille max par photo (octets) et nombre max de photos
    'upload_max_bytes' => 2 * 1024 * 1024,
    'max_photos'       => 4,

    // Taux de change : durée de validité (secondes) avant nouvel appel API
    'rates_ttl'        => 24 * 3600,
    'rates_retry'      => 3600,   // délai avant nouvel essai après un échec
    'rates_timeout'    => 5,      // délai max d'un appel API (secondes)
];
