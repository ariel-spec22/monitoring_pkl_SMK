<?php
require __DIR__ . '/../../config/koneksi.php';
$u = wajib_alumni();
$uid = (int)$u['id_pengguna'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare('SELECT r.id_pengalaman_ulasan, t.nama_perusahaan, r.judul, r.isi_pengalaman, r.tanggal_dibuat
        FROM pengalaman_ulasan r JOIN tempat_pkl t ON t.id_tempat = r.id_tempat
        WHERE r.id_pengguna = ? ORDER BY r.tanggal_dibuat DESC, r.id_pengalaman_ulasan DESC');
    $st->execute([$uid]);
    respon(['pengalaman' => $st->fetchAll()]);
}

metode('POST');
$b = body();
$idTempat = (int)($b['id_tempat'] ?? 0);
$judul = trim((string)($b['judul'] ?? ''));
$bagian = [
    'Kegiatan' => trim((string)($b['kegiatan'] ?? '')),
    'Kendala' => trim((string)($b['kendala'] ?? '')),
    'Solusi' => trim((string)($b['solusi'] ?? '')),
    'Tips untuk siswa' => trim((string)($b['tips'] ?? '')),
];
if ($idTempat <= 0) respon(['error' => 'Pilih tempat PKL terlebih dahulu.'], 422);
if ($judul === '' || panjang($judul) > 150) respon(['error' => 'Judul pengalaman wajib diisi (maksimal 150 karakter).'], 422);
if ($bagian['Kegiatan'] === '') respon(['error' => 'Kegiatan utama selama PKL wajib diisi.'], 422);
foreach ($bagian as $isi) if (panjang($isi) > 2000) respon(['error' => 'Setiap isian maksimal 2000 karakter.'], 422);

if (!tempat_dilaksanakan($uid, $idTempat)) respon(['error' => 'Kamu hanya bisa menulis pengalaman untuk tempat PKL yang sudah kamu laksanakan.'], 409);
$cek = $pdo->prepare('SELECT COUNT(*) FROM tempat_pkl WHERE id_tempat = ?');
$cek->execute([$idTempat]);
if ((int)$cek->fetchColumn() === 0) respon(['error' => 'Tempat PKL tidak ditemukan.'], 404);

$teks = [];
foreach ($bagian as $label => $isi) if ($isi !== '') $teks[] = $label . ': ' . $isi;
$pdo->prepare('INSERT INTO pengalaman_ulasan (id_pengguna, id_tempat, judul, isi_pengalaman, tanggal_dibuat) VALUES (?, ?, ?, ?, CURDATE())')
    ->execute([$uid, $idTempat, $judul, implode("\n", $teks)]);
respon(['ok' => true, 'message' => 'Pengalaman berhasil dibagikan.']);
