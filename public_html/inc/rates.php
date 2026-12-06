<?php
/**
 * rates.php — Taux de change DZD → EUR / USD.
 *
 * CONVENTION : settings.rate_eur et settings.rate_usd = nombre de DZD pour 1 EUR / 1 USD.
 *   Exemple : rate_eur = 150  →  1 500 DA = 10 €.
 *
 * Mise à jour automatique (sans tâche cron) :
 *   - au chargement d'une page, si les taux ont plus de 24 h ;
 *   - source 1 : Frankfurter avec base DZD ;
 *   - source 2 (secours) : si DZD n'est pas supporté, Frankfurter base EUR pour obtenir
 *     USD/EUR ; on garde rate_eur (modifiable dans phpMyAdmin) et on recalcule rate_usd ;
 *   - en cas d'échec : on garde les derniers taux et on ne réessaie qu'après 1 h.
 *   Chaque appel est limité à 5 s : la page n'est jamais bloquée longtemps.
 */

const FRANKFURTER_URL = 'https://api.frankfurter.dev/v1/latest';

/** Lit une valeur de la table settings. */
function setting_get(string $name, ?string $default = null): ?string
{
    global $pdo;
    $st = $pdo->prepare('SELECT value FROM settings WHERE name = ?');
    $st->execute([$name]);
    $v = $st->fetchColumn();
    return $v === false ? $default : $v;
}

/** Écrit (ou crée) une valeur dans la table settings. */
function setting_set(string $name, string $value): void
{
    global $pdo;
    $st = $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?)
                         ON DUPLICATE KEY UPDATE value = VALUES(value)');
    $st->execute([$name, $value]);
}

/** Appel HTTP GET avec délai maximal ; renvoie le JSON décodé ou null. */
function http_get_json(string $url, int $timeout): ?array
{
    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_USERAGENT      => 'ArtisanatDZ/1.0',
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200) {
            $body = false;
        }
    } elseif (ini_get('allow_url_fopen')) {
        $ctx  = stream_context_create(['http' => ['timeout' => $timeout, 'ignore_errors' => false]]);
        $body = @file_get_contents($url, false, $ctx);
    }
    if ($body === false || $body === '') {
        return null;
    }
    $json = json_decode($body, true);
    return is_array($json) ? $json : null;
}

/** Tente de rafraîchir les taux depuis l'API. Ne lève jamais d'exception. */
function refresh_rates(): void
{
    global $config;
    $timeout = (int) ($config['rates_timeout'] ?? 5);
    $now = date('Y-m-d H:i:s');
    // On note la tentative AVANT l'appel : évite que plusieurs visiteurs appellent en même temps.
    setting_set('rates_checked_at', $now);

    try {
        // Source 1 : base DZD → la réponse donne « EUR pour 1 DZD », on inverse.
        $data = http_get_json(FRANKFURTER_URL . '?base=DZD&symbols=EUR,USD', $timeout);
        $eur = (float) ($data['rates']['EUR'] ?? 0);
        $usd = (float) ($data['rates']['USD'] ?? 0);
        if ($eur > 0 && $usd > 0) {
            setting_set('rate_eur', number_format(1 / $eur, 6, '.', ''));
            setting_set('rate_usd', number_format(1 / $usd, 6, '.', ''));
            setting_set('rates_updated_at', $now);
            setting_set('rates_source', 'Frankfurter (DZD)');
            return;
        }

        // Source 2 (secours) : USD pour 1 EUR, puis rate_usd = rate_eur / (USD pour 1 EUR).
        $data = http_get_json(FRANKFURTER_URL . '?base=EUR&symbols=USD', $timeout);
        $usdPerEur = (float) ($data['rates']['USD'] ?? 0);
        $rateEur   = (float) setting_get('rate_eur', '0');
        if ($usdPerEur > 0 && $rateEur > 0) {
            setting_set('rate_usd', number_format($rateEur / $usdPerEur, 6, '.', ''));
            setting_set('rates_updated_at', $now);
            setting_set('rates_source', 'Frankfurter (EUR/USD) + taux DZD manuel');
        }
        // Sinon : échec silencieux, on garde les derniers taux.
    } catch (Throwable $ex) {
        error_log('Mise à jour des taux impossible : ' . $ex->getMessage());
    }
}

/**
 * Renvoie les taux actuels : ['eur' => float, 'usd' => float, 'updated_at' => string, 'source' => string]
 * Rafraîchit au besoin (une seule fois par requête grâce à la variable statique).
 */
function get_rates(): array
{
    static $rates = null;
    if ($rates !== null) {
        return $rates;
    }
    global $config;
    $updated = strtotime((string) setting_get('rates_updated_at', '2000-01-01')) ?: 0;
    $checked = strtotime((string) setting_get('rates_checked_at', '2000-01-01')) ?: 0;
    $ttl   = (int) ($config['rates_ttl'] ?? 86400);
    $retry = (int) ($config['rates_retry'] ?? 3600);

    if (time() - $updated > $ttl && time() - $checked > $retry) {
        refresh_rates();
    }
    $rates = [
        'eur'        => (float) setting_get('rate_eur', '150'),
        'usd'        => (float) setting_get('rate_usd', '135'),
        'updated_at' => (string) setting_get('rates_updated_at', ''),
        'source'     => (string) setting_get('rates_source', 'manuel'),
    ];
    return $rates;
}
