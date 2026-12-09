<?php
require __DIR__ . '/../config/koneksi.php';
$u = wajib_siswa();
$uid = (int)$u['id_pengguna'];
$pdo = db();

// pengajuan yang sudah diterima (tempat PKL aktif siswa)
$aktif = $pdo->prepare("SELECT p.id_pengajuan, t.nama_perusahaan FROM pengajuan p
    JOIN tempat_pkl t ON t.id_tempat = p.id_tempat
    WHERE p.id_pengguna = ? AND p.status = 'diterima' ORDER BY p.id_pengajuan DESC LIMIT 1");
$aktif->execute([$uid]);
$aktif = $aktif->fetch() ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare('SELECT m.id_monitoring, m.tanggal_monitoring, m.aktivitas, m.deskripsi_kegiatan, m.progres
        FROM monitoring m JOIN pengajuan p ON p.id_pengajuan = m.id_pengajuan
        WHERE p.id_pengguna = ? ORDER BY m.tanggal_monitoring DESC, m.id_monitoring DESC');
    $st->execute([$uid]);
    respon(['aktif' => $aktif, 'monitoring' => $st->fetchAll()]);
}

metode('POST');
$b = body();

if (($b['aksi'] ?? '') === 'hapus') {
    $st = $pdo->prepare('DELETE m FROM monitoring m JOIN pengajuan p ON p.id_pengajuan = m.id_pengajuan
        WHERE m.id_monitoring = ? AND p.id_pengguna = ?');
    $st->execute([(int)($b['id'] ?? 0), $uid]);
    if ($st->rowCount() === 0) respon(['error' => 'Laporan tidak ditemukan.'], 404);
    respon(['ok' => true]);
}

if (!$aktif) respon(['error' => 'Kamu belum punya pengajuan PKL yang diterima.'], 409);
$tgl = trim((string)($b['tanggal'] ?? ''));
$akt = trim((string)($b['aktivitas'] ?? ''));
$des = trim((string)($b['deskripsi'] ?? ''));
$pro = trim((string)($b['progres'] ?? ''));
if (!tanggal_valid($tgl)) respon(['error' => 'Tanggal tidak valid.'], 422);
if ($akt === '' || panjang($akt) > 150) respon(['error' => 'Judul kegiatan wajib diisi (maksimal 150 karakter).'], 422);
if ($pro === '' || panjang($pro) > 50) respon(['error' => 'Progres wajib diisi (maksimal 50 karakter).'], 422);

$pdo->prepare('INSERT INTO monitoring (id_pengajuan, tanggal_monitoring, aktivitas, deskripsi_kegiatan, progres) VALUES (?, ?, ?, ?, ?)')
    ->execute([$aktif['id_pengajuan'], $tgl, $akt, $des === '' ? null : $des, $pro]);
respon(['ok' => true]);
