<?php
// Exemple de référence ET serveur d'essai : l'API d'administration que chaque application doit exposer (docs/API-ADMIN-APPS.md).
// Essai local : JD_SECRET=<clé de 32 caractères ou plus> php -S 127.0.0.1:8125 docs/exemples/app-admin-mock.php
// Dans une vraie application : même vérification, données lues dans SA base (jamais de ce fichier d'exemple).
declare(strict_types=1);
$secret = getenv('JD_SECRET') ?: '';
$uri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH); $chemin = $uri;   // $chemin = chemin reçu, tel que signé
$APP = 'sijil'; if (preg_match('#^/([a-z0-9]+)/jawla-admin#', $uri, $m)) { $APP = $m[1]; $uri = substr($uri, strlen($m[1]) + 1); }   // préfixe /<app> : essai local seulement
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
function refuse(int $c, string $e): never { http_response_code($c); echo json_encode(['ok' => false, 'err' => $e]); exit; }
if (strpos($uri, '/jawla-admin/v1/') !== 0) refuse(404, 'absent');
if ($secret === '' || strlen($secret) < 32) refuse(503, 'non_configure');
$t = (int)($_SERVER['HTTP_X_JD_TIME'] ?? 0); $nonce = (string)($_SERVER['HTTP_X_JD_NONCE'] ?? ''); $sig = (string)($_SERVER['HTTP_X_JD_SIG'] ?? '');
if (abs(time() - $t) > 120 || !preg_match('/^[a-f0-9]{16,64}$/', $nonce)) refuse(401, 'horloge_ou_nonce');
$corps = (string)file_get_contents('php://input');
$attendu = hash_hmac('sha256', ($_SERVER['REQUEST_METHOD'] ?? 'GET') . "\n" . $chemin . "\n" . $t . "\n" . $nonce . "\n" . hash('sha256', $corps), $secret);
if (!hash_equals($attendu, $sig)) refuse(401, 'signature');
// Anti-rejeu : un nonce ne sert qu'une fois (5 minutes).
$f = sys_get_temp_dir() . '/jd-nonces-' . md5($secret) . '.json'; $n = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
$n = array_filter($n, fn($x) => $x > time() - 300); if (isset($n[$nonce])) refuse(401, 'rejeu'); $n[$nonce] = time(); file_put_contents($f, json_encode($n));
if ($uri === '/jawla-admin/v1/ping') { echo json_encode(['api' => 1, 'app' => $APP, 'version' => '0.0.0']); exit; }
if ($uri === '/jawla-admin/v1/clients') {
  $j = fn($d) => date('Y-m-d', strtotime($d . ' days'));
  echo json_encode(['api' => 1, 'app' => $APP, 'version' => '3.54.0', 'generated' => date('c'), 'clients' => [
    ['id' => 'c1', 'nom' => 'Société Démo', 'licence' => ['type' => 'annuel', 'debut' => $j(-200), 'fin' => $j(165), 'statut' => 'actif'], 'utilisateurs' => 12, 'limite_utilisateurs' => 50, 'modules' => ['facturation'], 'cree' => $j(-200), 'derniere_connexion' => date('c')],
    ['id' => 'c2', 'nom' => 'Entreprise Essai SARL', 'licence' => ['type' => 'essai', 'debut' => $j(-10), 'fin' => $j(4), 'statut' => 'essai'], 'utilisateurs' => 3, 'limite_utilisateurs' => 5, 'modules' => [], 'cree' => $j(-10), 'derniere_connexion' => date('c')],
    ['id' => 'c3', 'nom' => 'Ancien Client', 'licence' => ['type' => 'mensuel', 'debut' => $j(-90), 'fin' => $j(-12), 'statut' => 'expire'], 'utilisateurs' => 7, 'limite_utilisateurs' => 10, 'modules' => ['facturation'], 'cree' => $j(-90), 'derniere_connexion' => $j(-13)],
  ]]);
  exit;
}
refuse(404, 'absent');
