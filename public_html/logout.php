<?php
/** logout.php — Déconnexion (en POST avec jeton CSRF). */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();
$_SESSION = [];
session_regenerate_id(true);
flash('info', 'Vous êtes déconnecté. À bientôt !');
redirect('index.php');
