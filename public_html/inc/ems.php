<?php
/**
 * ems.php — Calcul des frais d'expédition EMS (Algérie Poste).
 *
 * 1. Le pays de destination donne une ZONE EMS (tableau ci-dessous).
 * 2. La table ems_rates donne le prix selon la zone et le poids :
 *    on prend la 1re tranche dont max_weight_g >= poids total du panier.
 *
 * ⚠ Les zones et tarifs fournis sont des EXEMPLES (PLACEHOLDER).
 *   La vraie grille Algérie Poste sera saisie plus tard dans phpMyAdmin.
 */

/** Pays proposés : code ISO => [nom français, zone EMS] */
const EMS_COUNTRIES = [
    // Zone 1 : Maghreb
    'MA' => ['Maroc', 1], 'TN' => ['Tunisie', 1], 'LY' => ['Libye', 1], 'MR' => ['Mauritanie', 1],
    // Zone 2 : Europe
    'FR' => ['France', 2], 'BE' => ['Belgique', 2], 'ES' => ['Espagne', 2], 'IT' => ['Italie', 2],
    'DE' => ['Allemagne', 2], 'CH' => ['Suisse', 2], 'NL' => ['Pays-Bas', 2], 'GB' => ['Royaume-Uni', 2],
    'PT' => ['Portugal', 2], 'LU' => ['Luxembourg', 2], 'AT' => ['Autriche', 2], 'SE' => ['Suède', 2],
    'IE' => ['Irlande', 2], 'DK' => ['Danemark', 2], 'NO' => ['Norvège', 2], 'PL' => ['Pologne', 2],
    // Zone 3 : Moyen-Orient et Afrique
    'TR' => ['Turquie', 3], 'SA' => ['Arabie saoudite', 3], 'AE' => ['Émirats arabes unis', 3],
    'QA' => ['Qatar', 3], 'EG' => ['Égypte', 3], 'JO' => ['Jordanie', 3], 'LB' => ['Liban', 3],
    'SN' => ['Sénégal', 3], 'CI' => ["Côte d'Ivoire", 3], 'ML' => ['Mali', 3], 'NE' => ['Niger', 3],
    // Zone 4 : Amériques, Asie, Océanie
    'US' => ['États-Unis', 4], 'CA' => ['Canada', 4], 'BR' => ['Brésil', 4], 'MX' => ['Mexique', 4],
    'CN' => ['Chine', 4], 'JP' => ['Japon', 4], 'KR' => ['Corée du Sud', 4], 'MY' => ['Malaisie', 4],
    'ID' => ['Indonésie', 4], 'AU' => ['Australie', 4],
];

/** Liste triée par nom pour les menus déroulants : code => nom */
function ems_country_list(): array
{
    $list = array_map(fn($c) => $c[0], EMS_COUNTRIES);
    asort($list, SORT_LOCALE_STRING);
    return $list;
}

/** Nom français d'un pays (ou le code s'il est inconnu). */
function country_name(string $code): string
{
    return EMS_COUNTRIES[$code][0] ?? ($code === 'DZ' ? 'Algérie' : $code);
}

/** Zone EMS d'un pays, ou null si le pays n'est pas desservi. */
function ems_zone(string $code): ?int
{
    return EMS_COUNTRIES[$code][1] ?? null;
}

/**
 * Calcule les frais EMS.
 * Renvoie ['ok' => true, 'price' => int, 'zone' => int]
 *      ou ['ok' => false, 'error' => 'message en français'].
 */
function ems_shipping(string $countryCode, int $weightG): array
{
    global $pdo;
    $zone = ems_zone($countryCode);
    if ($zone === null) {
        return ['ok' => false, 'error' => 'Ce pays n\'est pas desservi par l\'EMS.'];
    }
    if ($weightG <= 0) {
        return ['ok' => false, 'error' => 'Panier vide.'];
    }
    $st = $pdo->prepare('SELECT price_dzd FROM ems_rates
                         WHERE zone = ? AND max_weight_g >= ?
                         ORDER BY max_weight_g ASC LIMIT 1');
    $st->execute([$zone, $weightG]);
    $price = $st->fetchColumn();
    if ($price === false) {
        return ['ok' => false, 'error' => 'Poids trop élevé pour un envoi EMS (' . format_weight($weightG)
            . '). Retirez des articles ou divisez votre commande.'];
    }
    return ['ok' => true, 'price' => (int) $price, 'zone' => $zone];
}
