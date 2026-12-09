<?php
require __DIR__ . '/../../config/koneksi.php';
$u = wajib_guru();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = $pdo->query("SELECT id_pengguna, nama, email, peran FROM pengguna
        ORDER BY FIELD(peran, 'guru_admin', 'siswa', 'alumni'), nama")->fetchAll();
    respon(['akun' => $rows, 'saya' => (int)$u['id_pengguna']]);
}

metode('POST');
$b = body();

if (($b['aksi'] ?? '') === 'hapus') {
    $id = (int)($b['id'] ?? 0);
    if ($id === (int)$u['id_pengguna']) respon(['error' => 'Akun yang sedang dipakai tidak bisa dihapus.'], 409);
    $ada = $pdo->prepare('SELECT
        (SELECT COUNT(*) FROM pengajuan WHERE id_pengguna = :a) + (SELECT COUNT(*) FROM tempat_pkl WHERE id_pengguna = :b)
        + (SELECT COUNT(*) FROM penilaian WHERE id_pengguna = :c) + (SELECT COUNT(*) FROM pengalaman_ulasan WHERE id_pengguna = :d)');
    $ada->execute([':a' => $id, ':b' => $id, ':c' => $id, ':d' => $id]);
    if ((int)$ada->fetchColumn() > 0) respon(['error' => 'Akun ini masih punya data terkait (pengajuan, tempat PKL, nilai, atau ulasan), jadi tidak bisa dihapus.'], 409);
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM notifikasi WHERE id_pengguna = ?')->execute([$id]);
    $st = $pdo->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
    $st->execute([$id]);
    $pdo->commit();
    if ($st->rowCount() === 0) respon(['error' => 'Akun tidak ditemukan.'], 404);
    respon(['ok' => true]);
}

$nama = trim((string)($b['nama'] ?? ''));
$email = trim((string)($b['email'] ?? ''));
$pw = (string)($b['password'] ?? '');
$peran = (string)($b['peran'] ?? '');
if ($nama === '' || panjang($nama) > 100) respon(['error' => 'Nama wajib diisi (maksimal 100 karakter).'], 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || panjang($email) > 100) respon(['error' => 'Format email tidak valid.'], 422);
if (strlen($pw) < 6) respon(['error' => 'Password minimal 6 karakter.'], 422);
if (!in_array($peran, ['siswa', 'guru_admin', 'alumni'], true)) respon(['error' => 'Peran tidak valid.'], 422);

$cek = $pdo->prepare('SELECT COUNT(*) FROM pengguna WHERE email = ?');
$cek->execute([$email]);
if ((int)$cek->fetchColumn() > 0) respon(['error' => 'Email sudah terdaftar.'], 409);
$pdo->prepare('INSERT INTO pengguna (nama, email, kata_sandi, peran) VALUES (?, ?, ?, ?)')
    ->execute([$nama, $email, password_hash($pw, PASSWORD_DEFAULT), $peran]);
respon(['ok' => true]);
