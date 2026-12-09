<?php
require __DIR__ . '/../config/koneksi.php';
metode('GET');
$u = wajib_peran_salah_satu(['siswa', 'alumni']);
$uid = (int)$u['id_pengguna'];
$pdo = db();

$kolom = "t.id_tempat, t.nama_perusahaan, t.lokasi, t.bidang_kegiatan, t.persyaratan, t.kuota,
    GREATEST(t.kuota - (SELECT COUNT(*) FROM pengajuan p WHERE p.id_tempat = t.id_tempat AND p.status IN ('diterima','selesai')), 0) AS kuota_tersedia,
    (SELECT ROUND(AVG(r.rating), 1) FROM pengalaman_ulasan r WHERE r.id_tempat = t.id_tempat AND r.rating IS NOT NULL) AS rating";

// Alumni hanya boleh melihat tempat PKL yang sudah dilaksanakan DAN sudah ia beri rating.
$batas = '';
$pBatas = [];
if ($u['peran'] === 'alumni') {
    $batas = " AND EXISTS (SELECT 1 FROM pengajuan pj WHERE pj.id_pengguna = :al1 AND pj.id_tempat = t.id_tempat AND pj.status = 'selesai')
               AND EXISTS (SELECT 1 FROM pengalaman_ulasan ur WHERE ur.id_pengguna = :al2 AND ur.id_tempat = t.id_tempat AND ur.rating IS NOT NULL)";
    $pBatas = [':al1' => $uid, ':al2' => $uid];
}

if (isset($_GET['id'])) {                       // detail satu tempat + ulasan alumni
    $st = $pdo->prepare("SELECT $kolom FROM tempat_pkl t WHERE t.id_tempat = :id $batas");
    $st->execute([':id' => (int)$_GET['id']] + $pBatas);
    $t = $st->fetch();
    if (!$t) respon(['error' => 'Tempat PKL tidak ditemukan.'], 404);
    $ul = $pdo->prepare('SELECT r.judul, r.isi_pengalaman, r.rating, r.komentar, a.nama AS alumni
        FROM pengalaman_ulasan r JOIN pengguna a ON a.id_pengguna = r.id_pengguna
        WHERE r.id_tempat = ? ORDER BY r.tanggal_dibuat DESC, r.id_pengalaman_ulasan DESC');
    $ul->execute([(int)$_GET['id']]);
    respon(['tempat' => $t, 'ulasan' => $ul->fetchAll()]);
}

$q = trim((string)($_GET['q'] ?? ''));
$bidang = trim((string)($_GET['bidang'] ?? ''));
$like = '%' . addcslashes($q, '%_\\') . '%';
$st = $pdo->prepare("SELECT $kolom FROM tempat_pkl t
    WHERE (:q = '' OR t.nama_perusahaan LIKE :l1 OR t.lokasi LIKE :l2)
      AND (:b = '' OR t.bidang_kegiatan = :b2) $batas
    ORDER BY t.nama_perusahaan");
$st->execute([':q' => $q, ':l1' => $like, ':l2' => $like, ':b' => $bidang, ':b2' => $bidang] + $pBatas);
$daftar = $st->fetchAll();
$st2 = $pdo->prepare("SELECT DISTINCT t.bidang_kegiatan FROM tempat_pkl t WHERE 1 = 1 $batas ORDER BY t.bidang_kegiatan");
$st2->execute($pBatas);
$bd = $st2->fetchAll(PDO::FETCH_COLUMN);
respon(['tempat' => $daftar, 'bidang' => $bd]);
