<?php
declare(strict_types=1);
require __DIR__ . '/_lib.php';
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    flowba_session();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'x';
    if (flowba_peek('login-' . md5($ip), 900) >= 10) {
        $err = 'Trop d\'essais. Réessayez dans 15 minutes.';
    } else {
        $code = flowba_norm((string)($_POST['code'] ?? ''));
        $info = flowba_find($code);
        if ($info !== null) {
            if (flowba_device_register($code, $info)) {
                session_regenerate_id(true);
                $_SESSION['code'] = $code;
                header('Location: ./', true, 303);
                exit;
            }
            $n = max(1, (int)($info['appareils'] ?? flowba_config()['appareils_par_defaut'] ?? 2));
            $err = "Ce code est déjà utilisé sur $n appareil" . ($n > 1 ? 's' : '') . ". Pour changer d'appareil, contactez Flowba.";
        }
        if ($err === '') {
            flowba_count('login-' . md5($ip), 900);
            sleep(1);
            $err = 'Code d\'accès invalide. Vérifiez le code reçu de Flowba.';
        }
    }
}

$client = flowba_client();
if ($client) {
    $html = (string)file_get_contents(__DIR__ . '/app.html');
    $data = json_encode(['company' => (string)($client['entreprise'] ?? '')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    $html = preg_replace('/<body>/', "<body>\n<script>window.FLOWBA_CLIENT = $data;</script>", $html, 1);
    header('Cache-Control: no-store');
    echo $html;
    exit;
}
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Studio 3D Flowba</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Inter:wght@400;600;700&display=swap">
<style>
:root { --bg: #0B1220; --panel: #111A2C; --line: #24314A; --fg: #E8EEF7; --muted: #93A1B8; --cyan: #22D3EE; --yellow: #FFD400; color-scheme: dark; }
* { box-sizing: border-box; }
body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: var(--bg); color: var(--fg); font: 16px "Inter", system-ui, sans-serif; padding: 24px 16px; }
.card { width: 100%; max-width: 420px; background: var(--panel); border: 1px solid var(--line); border-radius: 16px; padding: 28px; display: grid; gap: 18px; }
h1 { font: 400 30px "Archivo Black", "Arial Black", sans-serif; margin: 0; }
h1 span { color: var(--cyan); }
p { margin: 0; color: var(--muted); line-height: 1.5; }
label { display: grid; gap: 8px; font-weight: 600; }
input { width: 100%; padding: 14px; font: 700 20px "Inter", sans-serif; letter-spacing: .08em; text-transform: uppercase; background: var(--bg); color: var(--fg); border: 1px solid var(--line); border-radius: 10px; }
input:focus-visible, button:focus-visible { outline: 2px solid var(--cyan); outline-offset: 2px; }
button { padding: 15px; border: 0; border-radius: 10px; background: var(--yellow); color: var(--bg); font: 800 17px "Inter", sans-serif; cursor: pointer; }
.err { color: #FF8A8F; font-weight: 600; }
.foot { font-size: 13px; }
.foot a { color: var(--cyan); }
</style>
</head>
<body>
<form class="card" method="post" autocomplete="off">
  <h1>Studio 3D <span>Flowba</span></h1>
  <p>Votre projet en 3D en 5 étapes simples. Entrez le code d'accès reçu de Flowba.</p>
  <label for="code">Code d'accès
    <input id="code" name="code" type="text" required autofocus autocapitalize="characters" spellcheck="false">
  </label>
  <?php if ($err): ?><p class="err" role="alert"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <button type="submit">Entrer</button>
  <p class="foot">Pas de code ? Écrivez-nous sur <a href="https://flowba.io" rel="noopener">flowba.io</a>.</p>
</form>
</body>
</html>
