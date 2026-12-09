<?php
require __DIR__ . '/../../config/koneksi.php';
$u = wajib_guru();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    respon(['tempat' => $pdo->query('SELECT id_tempat, nama_perusahaan, lokasi, bidang_kegiatan, persyaratan, kuota
        FROM tempat_pkl ORDER BY nama_perusahaan')->fetchAll()]);
}

metode('POST');
$b = body();

if (($b['aksi'] ?? '') === 'hapus') {
    $id = (int)($b['id'] ?? 0);
    $ada = $pdo->prepare('SELECT (SELECT COUNT(*) FROM pengajuan WHERE id_tempat = :a) + (SELECT COUNT(*) FROM pengalaman_ulasan WHERE id_tempat = :b)');
    $ada->execute([':a' => $id, ':b' => $id]);
    if ((int)$ada->fetchColumn() > 0) respon(['error' => 'Tempat PKL ini sudah dipakai pengajuan atau ulasan, jadi tidak bisa dihapus.'], 409);
    $st = $pdo->prepare('DELETE FROM tempat_pkl WHERE id_tempat = ?');
    $st->execute([$id]);
    if ($st->rowCount() === 0) respon(['error' => 'Tempat PKL tidak ditemukan.'], 404);
    respon(['ok' => true]);
}

$id = (int)($b['id'] ?? 0);
$nama = trim((string)($b['nama_perusahaan'] ?? ''));
$lok = trim((string)($b['lokasi'] ?? ''));
$bid = trim((string)($b['bidang_kegiatan'] ?? ''));
$per = trim((string)($b['persyaratan'] ?? ''));
$kuota = filter_var($b['kuota'] ?? null, FILTER_VALIDATE_INT);
if ($nama === '' || panjang($nama) > 150) respon(['error' => 'Nama perusahaan wajib diisi (maksimal 150 karakter).'], 422);
if ($lok === '' || panjang($lok) > 200) respon(['error' => 'Lokasi wajib diisi (maksimal 200 karakter).'], 422);
if ($bid === '' || panjang($bid) > 100) respon(['error' => 'Bidang kegiatan wajib diisi (maksimal 100 karakter).'], 422);
if ($kuota === false || $kuota < 0 || $kuota > 1000) respon(['error' => 'Kuota harus berupa angka 0 sampai 1000.'], 422);
$per = $per === '' ? null : $per;

if ($id > 0) {
    $st = $pdo->prepare('UPDATE tempat_pkl SET nama_perusahaan = ?, lokasi = ?, bidang_kegiatan = ?, persyaratan = ?, kuota = ? WHERE id_tempat = ?');
    $st->execute([$nama, $lok, $bid, $per, $kuota, $id]);
    $ada = $pdo->prepare('SELECT COUNT(*) FROM tempat_pkl WHERE id_tempat = ?');
    $ada->execute([$id]);
    if ((int)$ada->fetchColumn() === 0) respon(['error' => 'Tempat PKL tidak ditemukan.'], 404);
} else {
    $pdo->prepare('INSERT INTO tempat_pkl (id_pengguna, nama_perusahaan, lokasi, bidang_kegiatan, persyaratan, kuota) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$u['id_pengguna'], $nama, $lok, $bid, $per, $kuota]);
}
respon(['ok' => true]);
