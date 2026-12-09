<?php
require __DIR__ . '/../../config/koneksi.php';
metode('GET');
$u = wajib_alumni();
$uid = (int)$u['id_pengguna'];
$st = db()->prepare("SELECT t.id_tempat, t.nama_perusahaan, t.lokasi,
    EXISTS (SELECT 1 FROM pengalaman_ulasan r WHERE r.id_pengguna = :a AND r.id_tempat = t.id_tempat AND r.rating IS NOT NULL) AS sudah_rating
    FROM tempat_pkl t
    WHERE EXISTS (SELECT 1 FROM pengajuan p WHERE p.id_pengguna = :b AND p.id_tempat = t.id_tempat AND p.status = 'selesai')
    ORDER BY t.nama_perusahaan");
$st->execute([':a' => $uid, ':b' => $uid]);
$rows = $st->fetchAll();
foreach ($rows as &$r) $r['sudah_rating'] = (bool)$r['sudah_rating'];
respon(['tempat' => $rows]);
