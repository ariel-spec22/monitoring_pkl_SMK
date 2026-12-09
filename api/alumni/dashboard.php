<?php
require __DIR__ . '/../../config/koneksi.php';
metode('GET');
$u = wajib_alumni();
$st = db()->prepare('SELECT COUNT(*) AS pengalaman, COALESCE(SUM(rating IS NOT NULL), 0) AS ulasan FROM pengalaman_ulasan WHERE id_pengguna = ?');
$st->execute([$u['id_pengguna']]);
$r = $st->fetch();
respon(['user' => $u, 'pengalaman' => (int)$r['pengalaman'], 'ulasan' => (int)$r['ulasan']]);
