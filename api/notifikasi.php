<?php
require __DIR__ . '/../config/koneksi.php';
$u = wajib_login();
$uid = (int)$u['id_pengguna'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare('SELECT id_notifikasi, judul, pesan, tanggal_notifikasi, status_baca FROM notifikasi
        WHERE id_pengguna = ? ORDER BY tanggal_notifikasi DESC, id_notifikasi DESC LIMIT 20');
    $st->execute([$uid]);
    $rows = $st->fetchAll();
    respon(['notifikasi' => $rows, 'belum' => count(array_filter($rows, fn($r) => $r['status_baca'] === 'belum'))]);
}

metode('POST');
$pdo->prepare("UPDATE notifikasi SET status_baca = 'sudah' WHERE id_pengguna = ? AND status_baca = 'belum'")->execute([$uid]);
respon(['ok' => true]);
