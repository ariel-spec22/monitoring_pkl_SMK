<?php
require __DIR__ . '/../../config/koneksi.php';
$u = wajib_alumni();
$uid = (int)$u['id_pengguna'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare('SELECT r.id_pengalaman_ulasan, t.nama_perusahaan, r.rating, r.komentar, r.tanggal_dibuat
        FROM pengalaman_ulasan r JOIN tempat_pkl t ON t.id_tempat = r.id_tempat
        WHERE r.id_pengguna = ? AND r.rating IS NOT NULL ORDER BY r.tanggal_dibuat DESC, r.id_pengalaman_ulasan DESC');
    $st->execute([$uid]);
    respon(['ulasan' => $st->fetchAll()]);
}

metode('POST');
$b = body();
$idTempat = (int)($b['id_tempat'] ?? 0);
$rating = filter_var($b['rating'] ?? null, FILTER_VALIDATE_INT);
$komentar = trim((string)($b['komentar'] ?? ''));
if ($idTempat <= 0) respon(['error' => 'Pilih tempat PKL terlebih dahulu.'], 422);
if ($rating === false || $rating < 1 || $rating > 5) respon(['error' => 'Rating harus 1 sampai 5 bintang.'], 422);
if (panjang($komentar) > 1000) respon(['error' => 'Komentar maksimal 1000 karakter.'], 422);

if (!tempat_dilaksanakan($uid, $idTempat)) respon(['error' => 'Kamu hanya bisa memberi ulasan untuk tempat PKL yang sudah kamu laksanakan.'], 409);
$st = $pdo->prepare('SELECT nama_perusahaan FROM tempat_pkl WHERE id_tempat = ?');
$st->execute([$idTempat]);
$nama = $st->fetchColumn();
if ($nama === false) respon(['error' => 'Tempat PKL tidak ditemukan.'], 404);
$komentar = $komentar === '' ? null : $komentar;

// satu ulasan per tempat: perbarui baris milik alumni untuk tempat itu, jika belum ada buat baru
$ada = $pdo->prepare('SELECT id_pengalaman_ulasan FROM pengalaman_ulasan WHERE id_pengguna = ? AND id_tempat = ?
    ORDER BY (rating IS NULL) DESC, id_pengalaman_ulasan DESC LIMIT 1');
$ada->execute([$uid, $idTempat]);
$id = $ada->fetchColumn();
if ($id !== false) {
    $pdo->prepare('UPDATE pengalaman_ulasan SET rating = ?, komentar = ? WHERE id_pengalaman_ulasan = ? AND id_pengguna = ?')
        ->execute([$rating, $komentar, $id, $uid]);
} else {
    $pdo->prepare('INSERT INTO pengalaman_ulasan (id_pengguna, id_tempat, judul, isi_pengalaman, rating, komentar, tanggal_dibuat) VALUES (?, ?, ?, ?, ?, ?, CURDATE())')
        ->execute([$uid, $idTempat, potong('Ulasan ' . $nama, 150), $komentar ?? ('Memberi rating ' . $rating . ' dari 5.'), $rating, $komentar]);
}
respon(['ok' => true, 'message' => 'Ulasan dan rating berhasil disimpan.']);
