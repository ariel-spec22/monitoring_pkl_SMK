<?php
require __DIR__ . '/../../config/koneksi.php';
metode('GET');
$u = wajib_guru();
$pdo = db();
$s = $pdo->query("SELECT
    (SELECT COUNT(*) FROM pengguna) AS akun,
    (SELECT COUNT(*) FROM tempat_pkl) AS tempat,
    (SELECT COUNT(*) FROM pengajuan WHERE status = 'menunggu') AS menunggu,
    (SELECT COUNT(*) FROM monitoring) AS monitoring")->fetch();
$terbaru = $pdo->query('SELECT s.nama, t.nama_perusahaan, p.tanggal_ajukan, p.status
    FROM pengajuan p JOIN pengguna s ON s.id_pengguna = p.id_pengguna
    JOIN tempat_pkl t ON t.id_tempat = p.id_tempat
    ORDER BY p.tanggal_ajukan DESC, p.id_pengajuan DESC LIMIT 5')->fetchAll();
respon(['user' => $u, 'stat' => array_map('intval', $s), 'terbaru' => $terbaru]);
