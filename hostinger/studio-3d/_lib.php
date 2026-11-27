<?php
// Fonctions communes : réglages, session, limites.
declare(strict_types=1);
date_default_timezone_set('America/Toronto');

function flowba_config(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    foreach ([dirname(__DIR__), dirname(__DIR__, 2), dirname(__DIR__, 3), __DIR__] as $dir) {
        $f = $dir . '/flowba-studio-config.php';
        if (is_file($f)) { $cfg = require $f; return $cfg; }
    }
    http_response_code(500);
    exit('Configuration introuvable : placez flowba-studio-config.php au-dessus du dossier public.');
}

function flowba_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('flowba3d');
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 30, 'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 30));
    session_start();
}

function flowba_norm(string $code): string { return strtoupper(trim($code)); }

/** Client connecté (et toujours actif), ou null. */
function flowba_client(): ?array {
    flowba_session();
    $code = $_SESSION['code'] ?? null;
    if (!$code) return null;
    foreach (flowba_config()['clients'] as $c => $info) {
        if (hash_equals(flowba_norm((string)$c), $code) && !empty($info['actif'])) {
            if (!flowba_device_known($code)) return null; // appareil retiré par l'administrateur
            return ['code' => $code] + $info;
        }
    }
    return null;
}

/** Infos d'un code (ou null si inconnu / inactif). */
function flowba_find(string $code): ?array {
    if ($code === '') return null;
    foreach (flowba_config()['clients'] as $c => $info) {
        if (hash_equals(flowba_norm((string)$c), $code) && !empty($info['actif'])) return $info;
    }
    return null;
}

// ---------- Limite d'appareils par code ----------
// Chaque navigateur reçoit un jeton secret (témoin de 2 ans). Le fichier data/appareils-CODE.json
// garde la liste des appareils permis. Supprimer ce fichier libère toutes les places du code.
function flowba_device_token(): string {
    $t = (string)($_COOKIE['flowba3d_app'] ?? '');
    if (!preg_match('/^[a-f0-9]{48}$/', $t)) {
        $t = bin2hex(random_bytes(24));
        setcookie('flowba3d_app', $t, [
            'expires' => time() + 60 * 60 * 24 * 730, 'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true, 'samesite' => 'Lax',
        ]);
        $_COOKIE['flowba3d_app'] = $t;
    }
    return hash('sha256', $t);
}
function flowba_devices_file(string $code): string { return flowba_data('appareils-' . $code . '.json'); }
function flowba_devices(string $code): array {
    $f = flowba_devices_file($code);
    $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    return is_array($j) ? $j : [];
}
function flowba_device_label(): string {
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $os = preg_match('/iPhone/', $ua) ? 'iPhone' : (preg_match('/iPad/', $ua) ? 'iPad' : (preg_match('/Android/', $ua) ? 'Android' : (preg_match('/Windows/', $ua) ? 'Windows' : (preg_match('/Mac OS/', $ua) ? 'Mac' : 'Autre'))));
    $br = preg_match('/Edg\//', $ua) ? 'Edge' : (preg_match('/Chrome\//', $ua) ? 'Chrome' : (preg_match('/Firefox\//', $ua) ? 'Firefox' : (preg_match('/Safari\//', $ua) ? 'Safari' : 'navigateur')));
    return "$os, $br";
}
function flowba_device_known(string $code): bool {
    $id = flowba_device_token();
    $list = flowba_devices($code);
    if (!isset($list[$id])) return false;
    if (time() - (int)($list[$id]['vu'] ?? 0) > 86400) { // date de dernière visite, une fois par jour
        $list[$id]['vu'] = time(); $list[$id]['vu_le'] = date('Y-m-d');
        file_put_contents(flowba_devices_file($code), json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
    return true;
}
/** Enregistre cet appareil pour le code. Renvoie false si la limite est atteinte. */
function flowba_device_register(string $code, array $info): bool {
    $id = flowba_device_token();
    $max = max(1, (int)($info['appareils'] ?? flowba_config()['appareils_par_defaut'] ?? 2));
    $f = flowba_devices_file($code);
    $h = fopen($f, 'c+'); if (!$h) return false;
    flock($h, LOCK_EX);
    $j = json_decode((string)stream_get_contents($h), true); $list = is_array($j) ? $j : [];
    $ok = isset($list[$id]) || count($list) < $max;
    if ($ok && !isset($list[$id])) {
        $list[$id] = ['appareil' => flowba_device_label(), 'ajoute_le' => date('Y-m-d H:i'), 'vu' => time(), 'vu_le' => date('Y-m-d')];
        ftruncate($h, 0); rewind($h); fwrite($h, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    flock($h, LOCK_UN); fclose($h);
    return $ok;
}

function flowba_data(string $name): string {
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    return $dir . '/' . preg_replace('/[^a-z0-9_.-]/i', '_', $name);
}

/** Compteur simple dans un fichier : renvoie la valeur après incrément. */
function flowba_count(string $name, int $ttl): int {
    $f = flowba_data($name . '.json');
    $now = time(); $d = ['t' => $now, 'n' => 0];
    if (is_file($f)) { $j = json_decode((string)file_get_contents($f), true); if (is_array($j) && $now - (int)$j['t'] < $ttl) $d = $j; }
    $d['n']++; file_put_contents($f, json_encode($d), LOCK_EX);
    return (int)$d['n'];
}
function flowba_peek(string $name, int $ttl): int {
    $f = flowba_data($name . '.json');
    if (!is_file($f)) return 0;
    $j = json_decode((string)file_get_contents($f), true);
    return (is_array($j) && time() - (int)$j['t'] < $ttl) ? (int)$j['n'] : 0;
}
