<?php
require __DIR__ . '/../config/koneksi.php';
metode('GET');
$u = wajib_siswa();
$uid = $u['id_pengguna'];
$pdo = db();

$jumlah = function (string $sql, array $p = []) use ($pdo) {
    $st = $pdo->prepare($sql); $st->execute($p); return (int)$st->fetchColumn();
};

$nilai = $pdo->prepare('SELECT n.nilai FROM penilaian n JOIN pengajuan p ON p.id_pengajuan = n.id_pengajuan
    WHERE p.id_pengguna = ? ORDER BY n.tanggal_penilaian DESC, n.id_penilaian DESC LIMIT 1');
$nilai->execute([$uid]);
$n = $nilai->fetchColumn();

$tips = $pdo->query('SELECT r.judul, r.isi_pengalaman, r.rating, r.komentar, a.nama AS alumni, t.nama_perusahaan
    FROM pengalaman_ulasan r
    JOIN pengguna a ON a.id_pengguna = r.id_pengguna
    JOIN tempat_pkl t ON t.id_tempat = r.id_tempat
    ORDER BY r.tanggal_dibuat DESC, r.id_pengalaman_ulasan DESC LIMIT 3')->fetchAll();

respon([
    'user' => $u,
    'tempat_pkl' => $jumlah('SELECT COUNT(*) FROM tempat_pkl'),
    'pengajuan_aktif' => $jumlah("SELECT COUNT(*) FROM pengajuan WHERE id_pengguna = ? AND status <> 'ditolak'", [$uid]),
    'batas_pengajuan' => BATAS_PENGAJUAN,
    'laporan_monitoring' => $jumlah('SELECT COUNT(*) FROM monitoring m JOIN pengajuan p ON p.id_pengajuan = m.id_pengajuan WHERE p.id_pengguna = ?', [$uid]),
    'nilai_akhir' => $n === false ? null : (float)$n,
    'tips' => $tips,
]);
