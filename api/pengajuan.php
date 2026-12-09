<?php
require __DIR__ . '/../config/koneksi.php';
$u = wajib_siswa();
$uid = (int)$u['id_pengguna'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare('SELECT p.id_pengajuan, t.nama_perusahaan, p.tanggal_ajukan, p.status
        FROM pengajuan p JOIN tempat_pkl t ON t.id_tempat = p.id_tempat
        WHERE p.id_pengguna = ? ORDER BY p.tanggal_ajukan DESC, p.id_pengajuan DESC');
    $st->execute([$uid]);
    respon(['pengajuan' => $st->fetchAll()]);
}

metode('POST');
$idTempat = (int)(body()['id_tempat'] ?? 0);
if ($idTempat <= 0) respon(['error' => 'Pilih tempat PKL terlebih dahulu.'], 422);

$pdo->beginTransaction();
try {
    $st = $pdo->prepare("SELECT t.nama_perusahaan, t.kuota,
        (SELECT COUNT(*) FROM pengajuan p WHERE p.id_tempat = t.id_tempat AND p.status IN ('diterima','selesai')) AS terisi
        FROM tempat_pkl t WHERE t.id_tempat = ? FOR UPDATE");
    $st->execute([$idTempat]);
    $t = $st->fetch();
    if (!$t) { $pdo->rollBack(); respon(['error' => 'Tempat PKL tidak ditemukan.'], 404); }
    if ((int)$t['terisi'] >= (int)$t['kuota']) { $pdo->rollBack(); respon(['error' => 'Kuota tempat PKL ini sudah penuh.'], 409); }

    $st = $pdo->prepare("SELECT COUNT(*) AS total, SUM(id_tempat = ?) AS sama FROM pengajuan WHERE id_pengguna = ? AND status <> 'ditolak'");
    $st->execute([$idTempat, $uid]);
    $c = $st->fetch();
    if ((int)$c['sama'] > 0) { $pdo->rollBack(); respon(['error' => 'Kamu sudah mengajukan ke tempat PKL ini.'], 409); }
    if ((int)$c['total'] >= BATAS_PENGAJUAN) { $pdo->rollBack(); respon(['error' => 'Batas pengajuan (' . BATAS_PENGAJUAN . ' tempat) sudah tercapai.'], 409); }

    $pdo->prepare("INSERT INTO pengajuan (id_pengguna, id_tempat, status, tanggal_ajukan) VALUES (?, ?, 'menunggu', CURDATE())")
        ->execute([$uid, $idTempat]);
    $idPengajuan = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO notifikasi (id_pengguna, id_pengajuan, judul, pesan, tanggal_notifikasi, status_baca)
        VALUES (?, ?, 'Pengajuan terkirim', ?, CURDATE(), 'belum')")
        ->execute([$uid, $idPengajuan, 'Pengajuan ke ' . $t['nama_perusahaan'] . ' berhasil dikirim dan menunggu verifikasi.']);
    $pdo->prepare("INSERT INTO notifikasi (id_pengguna, id_pengajuan, judul, pesan, tanggal_notifikasi, status_baca)
        SELECT id_pengguna, ?, 'Pengajuan baru', ?, CURDATE(), 'belum' FROM pengguna WHERE peran = 'guru_admin'")
        ->execute([$idPengajuan, $u['nama'] . ' mengajukan PKL ke ' . $t['nama_perusahaan'] . '.']);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
respon(['ok' => true, 'message' => 'Pengajuan tempat PKL berhasil dikirim dan menunggu verifikasi.']);
