<?php
// Analyse d'une photo d'inspiration : renvoie le style (couleurs, matériaux, luminaires) en JSON.
declare(strict_types=1);
require dirname(__DIR__) . '/_lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(int $code, array $data): void { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

$client = flowba_client();
if (!$client) out(401, ['error' => 'connexion requise']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['error' => 'méthode']);
$cfg = flowba_config();
$key = trim((string)($cfg['anthropic_api_key'] ?? ''));
if ($key === '') out(503, ['error' => 'analyse non configurée']);

$max = (int)($cfg['analyses_par_jour'] ?? 30);
if (flowba_peek('ai-' . md5($client['code']) . '-' . date('Ymd'), 86400) >= $max) out(429, ['error' => 'limite du jour atteinte']);

$f = $_FILES['image'] ?? null;
if (!$f || $f['error'] !== UPLOAD_ERR_OK) out(400, ['error' => 'image manquante']);
if ($f['size'] > 4 * 1024 * 1024) out(413, ['error' => 'image trop lourde']);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) out(415, ['error' => 'format non accepté']);
$room = mb_substr(preg_replace('/[^\p{L} -]/u', '', (string)($_POST['room'] ?? 'pièce')), 0, 30);

$prompt = "Tu es designer d'intérieur au Québec. La photo jointe montre une pièce que le client aime. Il veut reproduire ce style dans sa propre pièce ($room).\n"
 . "Réponds UNIQUEMENT avec un objet JSON, sans texte autour, de cette forme :\n"
 . '{"wall":"#RRGGBB","main":"#RRGGBB","acc":"#RRGGBB","tile":"#RRGGBB","floor":"oak|walnut|concrete|tile","fixture":"cone|globe|laiton|aucun","mood":"jour|chaleureuse|soiree","style":"une phrase en français qui résume le style","products":[{"article":"nom court en français","description":"ce qu\'on voit : matière, couleur, forme"}]}' . "\n"
 . "Règles : wall = couleur des murs ; main = armoires ou meuble principal (vanité, canapé, lit) ; acc = comptoir, dessus ou accents textiles ; tile = céramique murale ou dosseret ; floor = le type le plus proche ; fixture = le luminaire le plus proche (cone = suspension conique foncée, globe = boule claire, laiton = cylindre doré) ; mood = ambiance lumineuse. products : 3 à 8 produits visibles et utiles pour la soumission (luminaires, robinetterie, poignées, comptoir, céramique, miroir, douche, toilette, électroménagers, meubles).";

$body = [
    'model' => (string)($cfg['model'] ?? 'claude-sonnet-5-5'),
    'max_tokens' => 1200,
    'messages' => [[
        'role' => 'user',
        'content' => [
            ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => base64_encode((string)file_get_contents($f['tmp_name']))]],
            ['type' => 'text', 'text' => $prompt],
        ],
    ]],
];
$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90,
    CURLOPT_HTTPHEADER => ['content-type: application/json', 'x-api-key: ' . $key, 'anthropic-version: 2023-06-01'],
    CURLOPT_POSTFIELDS => json_encode($body),
]);
$res = curl_exec($ch);
$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($res === false || $status !== 200) out(502, ['error' => 'analyse indisponible']);

flowba_count('ai-' . md5($client['code']) . '-' . date('Ymd'), 86400);
$j = json_decode((string)$res, true);
$text = '';
foreach (($j['content'] ?? []) as $part) if (($part['type'] ?? '') === 'text') $text .= $part['text'];
if (!preg_match('/\{.*\}/s', $text, $m)) out(502, ['error' => 'réponse illisible']);
$style = json_decode($m[0], true);
if (!is_array($style)) out(502, ['error' => 'réponse illisible']);

// on ne renvoie que des valeurs attendues
$hex = fn($v) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : null;
$pick = fn($v, $ok) => in_array($v, $ok, true) ? $v : null;
$products = [];
foreach (array_slice(is_array($style['products'] ?? null) ? $style['products'] : [], 0, 8) as $p) {
    if (is_array($p) && is_string($p['article'] ?? null)) $products[] = ['article' => mb_substr($p['article'], 0, 60), 'description' => mb_substr((string)($p['description'] ?? ''), 0, 160)];
}
out(200, [
    'wall' => $hex($style['wall'] ?? null), 'main' => $hex($style['main'] ?? null), 'acc' => $hex($style['acc'] ?? null), 'tile' => $hex($style['tile'] ?? null),
    'floor' => $pick($style['floor'] ?? null, ['oak', 'walnut', 'concrete', 'tile']),
    'fixture' => $pick($style['fixture'] ?? null, ['cone', 'globe', 'laiton', 'aucun']),
    'mood' => $pick($style['mood'] ?? null, ['jour', 'chaleureuse', 'soiree']),
    'style' => mb_substr((string)($style['style'] ?? ''), 0, 200),
    'products' => $products,
]);
