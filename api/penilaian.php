<?php
require __DIR__ . '/../config/koneksi.php';
metode('GET');
$u = wajib_siswa();
$st = db()->prepare('SELECT n.nilai, n.catatan, n.tanggal_penilaian, t.nama_perusahaan
    FROM penilaian n JOIN pengajuan p ON p.id_pengajuan = n.id_pengajuan
    JOIN tempat_pkl t ON t.id_tempat = p.id_tempat
    WHERE p.id_pengguna = ? ORDER BY n.tanggal_penilaian DESC, n.id_penilaian DESC LIMIT 1');
$st->execute([$u['id_pengguna']]);
$n = $st->fetch() ?: null;
if ($n) $n['nilai'] = (float)$n['nilai'];
respon(['nama' => $u['nama'], 'penilaian' => $n]);
