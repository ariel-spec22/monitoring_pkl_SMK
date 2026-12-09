<?php
require __DIR__ . '/../config/koneksi.php';
$u = wajib_login();
if ($_SERVER['REQUEST_METHOD'] === 'GET') respon(['user' => $u]);

metode('POST');
$pw = (string)(body()['password_baru'] ?? '');
if (strlen($pw) < 6) respon(['error' => 'Password baru minimal 6 karakter.'], 422);
db()->prepare('UPDATE pengguna SET kata_sandi = ? WHERE id_pengguna = ?')
    ->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id_pengguna']]);
respon(['ok' => true, 'message' => 'Password berhasil diperbarui.']);
