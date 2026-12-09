<?php
require __DIR__ . '/../config/koneksi.php';
metode('GET');
$u = wajib_login();
$st = db()->prepare("SELECT COUNT(*) FROM notifikasi WHERE id_pengguna = ? AND status_baca = 'belum'");
$st->execute([$u['id_pengguna']]);
respon(['user' => $u, 'notif_belum' => (int)$st->fetchColumn()]);
