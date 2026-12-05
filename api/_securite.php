<?php
// Sécurité du panneau : double authentification par application d'authentification (TOTP, RFC 6238) et journal des actions.
declare(strict_types=1);

// ---------- journal (jamais de mot de passe, de code ni de clé ; l'adresse IP reste dans _data, fermé au public) ----------
function jr_log(string $act, string $det = ''): void {
  store_update('journal_admin', function ($l) use ($act, $det) {
    $l = is_array($l) ? $l : [];
    $l[] = ['d' => date('c'), 'act' => mb_substr($act, 0, 40), 'det' => mb_substr(preg_replace('/[^\p{L}\p{N} _.:\/-]/u', '', $det), 0, 80), 'ip' => client_ip()];
    return array_slice($l, -1000);
  }, []);
}
function jr_liste(int $n = 300): array { $l = store_read('journal_admin', []); return array_reverse(array_slice(is_array($l) ? $l : [], -$n)); }

// ---------- TOTP ----------
function tp_cle(): string { $k = cle_liens(); if ($k === '') throw new RuntimeException('Panneau non configuré (secret manquant).'); return hash('sha256', 'tp|' . $k, true); }
function tp_chiffre(string $p): string { $iv = random_bytes(12); $tag = ''; $c = openssl_encrypt($p, 'aes-256-gcm', tp_cle(), OPENSSL_RAW_DATA, $iv, $tag); return base64_encode($iv . $tag . $c); }
function tp_dechiffre(string $s): string {
  $b = base64_decode($s, true); if ($b === false || strlen($b) < 29) return '';
  $r = openssl_decrypt(substr($b, 28), 'aes-256-gcm', tp_cle(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
  return $r === false ? '' : $r;
}
const TP_B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
function tp_b32(string $bin): string { $o = ''; $bits = ''; foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT); foreach (str_split($bits, 5) as $g) $o .= TP_B32[bindec(str_pad($g, 5, '0'))]; return $o; }
function tp_debin(string $b32): string { $bits = ''; foreach (str_split(strtoupper($b32)) as $c) { $i = strpos(TP_B32, $c); if ($i === false) continue; $bits .= str_pad(decbin($i), 5, '0', STR_PAD_LEFT); } $o = ''; foreach (str_split($bits, 8) as $g) if (strlen($g) === 8) $o .= chr(bindec($g)); return $o; }
function tp_code(string $b32, int $compteur): string {
  $h = hash_hmac('sha1', pack('J', $compteur), tp_debin($b32), true); $o = ord($h[19]) & 15;
  $n = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
  return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
}
// Renvoie le compteur accepté (fenêtre de ±1 pas de 30 s) ou -1 ; un compteur déjà utilisé est refusé (pas de rejeu).
function tp_verifie(string $b32, string $code, int $derniere = 0): int {
  $code = preg_replace('/\D/', '', $code); if (strlen($code) !== 6) return -1;
  $c = intdiv(time(), 30);
  foreach ([0, -1, 1] as $d) { $k = $c + $d; if ($k > $derniere && hash_equals(tp_code($b32, $k), $code)) return $k; }
  return -1;
}
function tp_conf(): array { $c = store_read('totp', []); return is_array($c) ? $c : []; }
function tp_actif(): bool { $c = tp_conf(); return !empty($c['actif']) && !empty($c['secret']); }
function tp_etat(): array { $c = tp_conf(); return ['actif' => tp_actif(), 'recup' => count($c['recup'] ?? []), 'cree' => (string)($c['cree'] ?? '')]; }
function tp_init(): array {
  $s = tp_b32(random_bytes(20));
  store_update('totp', function ($c) use ($s) { $c = is_array($c) ? $c : []; $c['attente'] = tp_chiffre($s); $c['attente_t'] = time(); return $c; }, []);
  return ['secret' => $s, 'uri' => 'otpauth://totp/JawlaDev%20admin?secret=' . $s . '&issuer=JawlaDev&algorithm=SHA1&digits=6&period=30'];
}
function tp_codes_recup(): array { $o = []; for ($i = 0; $i < 8; $i++) $o[] = strtolower(bin2hex(random_bytes(2))) . '-' . strtolower(bin2hex(random_bytes(2))); return $o; }
// Confirme l'activation : le premier code valide prouve que l'application est bien configurée (jamais d'activation à l'aveugle).
function tp_active(string $code): ?array {
  $c = tp_conf(); if (empty($c['attente']) || time() - (int)($c['attente_t'] ?? 0) > 900) return null;
  $s = tp_dechiffre((string)$c['attente']); $k = tp_verifie($s, $code); if ($s === '' || $k < 0) return null;
  $codes = tp_codes_recup();
  store_update('totp', function ($x) use ($s, $k, $codes) { return ['actif' => true, 'secret' => tp_chiffre($s), 'derniere' => $k, 'recup' => array_map(fn($r) => password_hash($r, PASSWORD_BCRYPT), $codes), 'cree' => date('c')]; }, []);
  return $codes;
}
// Vérifie un code de connexion : code de l'application ou code de secours (à usage unique).
function tp_connexion(string $code): bool {
  $c = tp_conf(); if (!tp_actif()) return false; $code = trim($code);
  $k = tp_verifie(tp_dechiffre((string)$c['secret']), $code, (int)($c['derniere'] ?? 0));
  if ($k >= 0) { store_update('totp', function ($x) use ($k) { $x['derniere'] = max($k, (int)($x['derniere'] ?? 0)); return $x; }, []); return true; }
  if (preg_match('/^[a-f0-9]{4}-[a-f0-9]{4}$/i', $code)) {
    $ok = false;
    store_update('totp', function ($x) use ($code, &$ok) { $r = []; foreach (($x['recup'] ?? []) as $h) { if (!$ok && password_verify(strtolower($code), $h)) { $ok = true; continue; } $r[] = $h; } $x['recup'] = $r; return $x; }, []);
    return $ok;
  }
  return false;
}
function tp_off(): void { store_update('totp', fn() => [], []); }
function tp_nouveaux_codes(): array { $codes = tp_codes_recup(); store_update('totp', function ($x) use ($codes) { $x['recup'] = array_map(fn($r) => password_hash($r, PASSWORD_BCRYPT), $codes); return $x; }, []); return $codes; }
