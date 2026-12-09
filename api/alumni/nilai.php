<?php
require __DIR__ . '/../../config/koneksi.php';
metode('GET');
$u = wajib_alumni();
$uid = (int)$u['id_pengguna'];
$st = db()->prepare("SELECT t.id_tempat, t.nama_perusahaan, n.nilai, n.catatan, n.tanggal_penilaian,
    EXISTS (SELECT 1 FROM pengalaman_ulasan r WHERE r.id_pengguna = :a AND r.id_tempat = p.id_tempat AND r.rating IS NOT NULL) AS sudah_rating
    FROM pengajuan p
    JOIN tempat_pkl t ON t.id_tempat = p.id_tempat
    LEFT JOIN penilaian n ON n.id_pengajuan = p.id_pengajuan
    WHERE p.id_pengguna = :b AND p.status = 'selesai'
    ORDER BY p.tanggal_ajukan DESC, p.id_pengajuan DESC");
$st->execute([':a' => $uid, ':b' => $uid]);

$hasil = [];
foreach ($st->fetchAll() as $r) {
    $terkunci = !(bool)$r['sudah_rating'];
    // Nilai HANYA dikirim jika alumni sudah memberi rating/ulasan untuk tempat tersebut.
    $hasil[] = $terkunci
        ? ['id_tempat' => (int)$r['id_tempat'], 'nama_perusahaan' => $r['nama_perusahaan'], 'terkunci' => true]
        : ['id_tempat' => (int)$r['id_tempat'], 'nama_perusahaan' => $r['nama_perusahaan'], 'terkunci' => false,
           'nilai' => $r['nilai'] === null ? null : (float)$r['nilai'], 'catatan' => $r['catatan'], 'tanggal_penilaian' => $r['tanggal_penilaian']];
}
respon(['nilai' => $hasil]);
