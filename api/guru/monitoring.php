<?php
require __DIR__ . '/../../config/koneksi.php';
$u = wajib_guru();
$pdo = db();

const BOBOT = ['kedisiplinan' => 0.20, 'tanggung_jawab' => 0.20, 'keterampilan' => 0.30, 'kerja_sama' => 0.15, 'sikap' => 0.15];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $lap = $pdo->query('SELECT m.id_monitoring, s.nama AS siswa, m.tanggal_monitoring, m.aktivitas, m.deskripsi_kegiatan, m.progres
        FROM monitoring m JOIN pengajuan p ON p.id_pengajuan = m.id_pengajuan
        JOIN pengguna s ON s.id_pengguna = p.id_pengguna
        ORDER BY m.tanggal_monitoring DESC, m.id_monitoring DESC')->fetchAll();
    $sis = $pdo->query("SELECT p.id_pengajuan, s.nama AS siswa, t.nama_perusahaan, n.nilai, n.catatan
        FROM pengajuan p JOIN pengguna s ON s.id_pengguna = p.id_pengguna
        JOIN tempat_pkl t ON t.id_tempat = p.id_tempat
        LEFT JOIN penilaian n ON n.id_pengajuan = p.id_pengajuan
        WHERE p.status IN ('diterima','selesai') ORDER BY s.nama")->fetchAll();
    foreach ($sis as &$r) { if ($r['nilai'] !== null) $r['nilai'] = (float)$r['nilai']; }
    respon(['laporan' => $lap, 'siswa' => $sis]);
}

metode('POST');
$b = body();
$idPeng = (int)($b['id_pengajuan'] ?? 0);
$total = 0.0;
foreach (BOBOT as $k => $w) {
    $v = $b[$k] ?? null;
    if (!is_numeric($v) || $v < 0 || $v > 100) respon(['error' => 'Semua nilai harus berupa angka 0 sampai 100.'], 422);
    $total += (float)$v * $w;
}
$nilai = round($total, 2);
$cat = trim((string)($b['catatan'] ?? ''));

$st = $pdo->prepare("SELECT id_pengguna FROM pengajuan WHERE id_pengajuan = ? AND status IN ('diterima','selesai')");
$st->execute([$idPeng]);
$siswaId = $st->fetchColumn();
if ($siswaId === false) respon(['error' => 'Siswa belum memiliki pengajuan PKL yang diterima.'], 409);

$pdo->prepare('INSERT INTO penilaian (id_pengajuan, id_pengguna, nilai, catatan, tanggal_penilaian) VALUES (?, ?, ?, ?, CURDATE())
    ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), catatan = VALUES(catatan), id_pengguna = VALUES(id_pengguna), tanggal_penilaian = VALUES(tanggal_penilaian)')
    ->execute([$idPeng, $u['id_pengguna'], $nilai, $cat === '' ? null : $cat]);
notif((int)$siswaId, $idPeng, 'Nilai PKL tersedia', 'Nilai akhir PKL kamu sudah diinput oleh guru pembimbing.');
respon(['ok' => true, 'nilai' => $nilai]);
