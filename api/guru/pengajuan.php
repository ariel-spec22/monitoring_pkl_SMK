<?php
require __DIR__ . '/../../config/koneksi.php';
wajib_guru();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    respon(['pengajuan' => $pdo->query("SELECT p.id_pengajuan, s.nama AS siswa, t.nama_perusahaan, p.tanggal_ajukan, p.status
        FROM pengajuan p JOIN pengguna s ON s.id_pengguna = p.id_pengguna
        JOIN tempat_pkl t ON t.id_tempat = p.id_tempat
        ORDER BY (p.status = 'menunggu') DESC, p.tanggal_ajukan DESC, p.id_pengajuan DESC")->fetchAll()]);
}

metode('POST');
$b = body();
$id = (int)($b['id'] ?? 0);
$status = (string)($b['status'] ?? '');
if (!in_array($status, ['diterima', 'ditolak'], true)) respon(['error' => 'Keputusan tidak valid.'], 422);

$pdo->beginTransaction();
try {
    $st = $pdo->prepare('SELECT p.id_pengajuan, p.id_pengguna, p.id_tempat, p.status, t.nama_perusahaan, t.kuota
        FROM pengajuan p JOIN tempat_pkl t ON t.id_tempat = p.id_tempat WHERE p.id_pengajuan = ? FOR UPDATE');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) { $pdo->rollBack(); respon(['error' => 'Pengajuan tidak ditemukan.'], 404); }
    if ($p['status'] === 'selesai') { $pdo->rollBack(); respon(['error' => 'Pengajuan yang sudah selesai tidak bisa diubah.'], 409); }
    if ($p['status'] === $status) { $pdo->rollBack(); respon(['error' => 'Pengajuan sudah berstatus ' . $status . '.'], 409); }

    if ($status === 'diterima') {
        $c = $pdo->prepare("SELECT COUNT(*) FROM pengajuan WHERE id_tempat = ? AND status IN ('diterima','selesai') AND id_pengajuan <> ?");
        $c->execute([$p['id_tempat'], $id]);
        if ((int)$c->fetchColumn() >= (int)$p['kuota']) { $pdo->rollBack(); respon(['error' => 'Kuota tempat PKL ini sudah penuh.'], 409); }
    }
    $pdo->prepare('UPDATE pengajuan SET status = ? WHERE id_pengajuan = ?')->execute([$status, $id]);
    notif((int)$p['id_pengguna'], $id, 'Pengajuan ' . $status,
        'Pengajuan PKL kamu ke ' . $p['nama_perusahaan'] . ' ' . ($status === 'diterima' ? 'diterima.' : 'ditolak.'));
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
respon(['ok' => true]);
