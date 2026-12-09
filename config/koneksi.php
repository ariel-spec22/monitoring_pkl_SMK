<?php
declare(strict_types=1);

/* ====== PENGATURAN DATABASE (sesuaikan dengan XAMPP kamu) ====== */
define('DB_HOST', getenv('PKL_DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('PKL_DB_PORT') ?: '3306');            // ganti 3307 jika port MySQL kamu diubah
define('DB_NAME', getenv('PKL_DB_NAME') ?: 'monitoring_pkl');  // nama database di phpMyAdmin
define('DB_USER', getenv('PKL_DB_USER') ?: 'root');
define('DB_PASS', getenv('PKL_DB_PASS') !== false ? getenv('PKL_DB_PASS') : '');
/* =============================================================== */

const BATAS_PENGAJUAN = 2; // maksimal pengajuan aktif (tidak ditolak) per siswa

session_name('pkl_sid');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respon(array $data, int $kode = 200): never {
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

set_exception_handler(function (Throwable $e) {
    error_log('[PKL] ' . $e->getMessage());
    $pesan = $e instanceof PDOException && str_contains($e->getMessage(), 'connect')
        ? 'Database tidak dapat dihubungi. Pastikan MySQL di XAMPP menyala dan config/koneksi.php sudah benar.'
        : 'Terjadi kesalahan pada server.';
    respon(['error' => $pesan], 500);
});

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function metode(string $m): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $m) respon(['error' => 'Metode tidak diizinkan.'], 405);
}

function body(): array {
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
        respon(['error' => 'Permintaan tidak valid.'], 415);
    }
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

function wajib_login(): array {
    if (empty($_SESSION['uid'])) respon(['error' => 'Silakan login terlebih dahulu.'], 401);
    $st = db()->prepare('SELECT id_pengguna, nama, email, peran FROM pengguna WHERE id_pengguna = ?');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch();
    if (!$u) { $_SESSION = []; respon(['error' => 'Sesi tidak valid.'], 401); }
    return $u;
}

function wajib_peran(string $peran): array {
    $u = wajib_login();
    if ($u['peran'] !== $peran) respon(['error' => 'Akses ditolak untuk peran akun ini.'], 403);
    return $u;
}

function wajib_peran_salah_satu(array $perans): array {
    $u = wajib_login();
    if (!in_array($u['peran'], $perans, true)) respon(['error' => 'Akses ditolak untuk peran akun ini.'], 403);
    return $u;
}

function wajib_siswa(): array { return wajib_peran('siswa'); }
function wajib_alumni(): array { return wajib_peran('alumni'); }
function wajib_guru(): array { return wajib_peran('guru_admin'); }

function notif(int $idPengguna, ?int $idPengajuan, string $judul, string $pesan): void {
    db()->prepare("INSERT INTO notifikasi (id_pengguna, id_pengajuan, judul, pesan, tanggal_notifikasi, status_baca)
        VALUES (?, ?, ?, ?, CURDATE(), 'belum')")->execute([$idPengguna, $idPengajuan, $judul, $pesan]);
}

function tanggal_valid(string $t): bool {
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

function panjang(string $s): int {
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : (int)preg_match_all('/./su', $s);
}

function potong(string $s, int $n): string {
    if (function_exists('mb_substr')) return mb_substr($s, 0, $n, 'UTF-8');
    return implode('', array_slice(preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY), 0, $n));
}

// Tempat PKL dianggap "sudah dilaksanakan" bila alumni punya pengajuan berstatus selesai di tempat itu.
function tempat_dilaksanakan(int $idPengguna, int $idTempat): bool {
    $st = db()->prepare("SELECT COUNT(*) FROM pengajuan WHERE id_pengguna = ? AND id_tempat = ? AND status = 'selesai'");
    $st->execute([$idPengguna, $idTempat]);
    return (int)$st->fetchColumn() > 0;
}
