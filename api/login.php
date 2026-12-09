<?php
require __DIR__ . '/../config/koneksi.php';
metode('POST');
$b = body();
$id = trim((string)($b['identitas'] ?? ''));
$pw = (string)($b['password'] ?? '');
if ($id === '' || $pw === '') respon(['error' => 'Isi email dan password.'], 422);

$st = db()->prepare('SELECT id_pengguna, nama, email, kata_sandi, peran FROM pengguna WHERE email = ?');
$st->execute([$id]);
$u = $st->fetch();

$ok = false;
if ($u) {
    $h = (string)$u['kata_sandi'];
    if (!empty(password_get_info($h)['algo'])) {
        $ok = password_verify($pw, $h);                         // password_hash() / bcrypt
    } elseif (preg_match('/^[a-f0-9]{64}$/i', $h)) {
        $ok = hash_equals(strtolower($h), hash('sha256', $pw)); // SHA-256
    } elseif (preg_match('/^[a-f0-9]{32}$/i', $h)) {
        $ok = hash_equals(strtolower($h), md5($pw));            // MD5
    } else {
        $ok = hash_equals($h, $pw);                             // teks biasa
    }
}
if (!$ok) respon(['error' => 'Email atau password salah.'], 401);

session_regenerate_id(true);
$_SESSION['uid'] = (int)$u['id_pengguna'];
respon([
    'ok' => true,
    'user' => ['nama' => $u['nama'], 'peran' => $u['peran']],
    'redirect' => ['siswa' => 'dashboard-siswa.html', 'guru_admin' => 'dashboard-guru.html', 'alumni' => 'dashboard-alumni.html'][$u['peran']] ?? null,
]);
