<?php
// fungsi.php - dipakai SEMUA halaman: koneksi, konstanta, flash, form, query, sidebar
require_once __DIR__ . '/koneksi.php';
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) session_start();

// Tabel pengguna (login & register), dibuat otomatis bila belum ada
$koneksi->query("CREATE TABLE IF NOT EXISTS pengguna (
    id_user  INT AUTO_INCREMENT PRIMARY KEY,
    nama     VARCHAR(50)  NOT NULL,
    username VARCHAR(30)  NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
)");
$kolomPassword = $koneksi->query("SHOW COLUMNS FROM pengguna LIKE 'password'")->fetch_assoc();
if ($kolomPassword && preg_match('/^varchar\((\d+)\)$/i', $kolomPassword['Type'], $panjangPassword) && (int)$panjangPassword[1] < 255) {
    $koneksi->query("ALTER TABLE pengguna MODIFY password VARCHAR(255) NOT NULL");
}

foreach (['mata_kuliah', 'tugas', 'jadwal_belajar'] as $tabelData) {
    $kolomPemilik = $koneksi->query("SHOW COLUMNS FROM `$tabelData` LIKE 'id_user'");
    if (!$kolomPemilik->num_rows) {
        $koneksi->query("ALTER TABLE `$tabelData` ADD id_user INT NULL");
    }
}
$indeksKodeLama = $koneksi->query("SHOW INDEX FROM mata_kuliah WHERE Key_name = 'kode_mk'");
if ($indeksKodeLama->num_rows) {
    $koneksi->query("ALTER TABLE mata_kuliah DROP INDEX kode_mk");
}
$indeksKodeAkun = $koneksi->query("SHOW INDEX FROM mata_kuliah WHERE Key_name = 'uq_mata_kuliah_user_kode'");
if (!$indeksKodeAkun->num_rows) {
    $koneksi->query("ALTER TABLE mata_kuliah ADD UNIQUE KEY uq_mata_kuliah_user_kode (id_user, kode_mk)");
}

const STATUS    = ['Belum Mulai', 'Dikerjakan', 'Selesai'];
const PRIORITAS = ['Tinggi', 'Sedang', 'Rendah'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function kembali($url) { header("Location: $url"); exit; }
function user_id(): int { return (int)($_SESSION['user']['id'] ?? 0); }
function require_login(): void {
    if (user_id() <= 0) kembali('login.php');
}

/* ---------- Pesan (toast) ---------- */
function flash($pesan, $ok = true) { $_SESSION['flash'] = ['pesan' => $pesan, 'ok' => $ok]; }
function tampil_flash() {
    if (empty($_SESSION['flash'])) return;
    $f = $_SESSION['flash']; unset($_SESSION['flash']);
    echo '<div class="toast ' . ($f['ok'] ? 'ok' : 'gagal') . '"><i class="bx ' . ($f['ok'] ? 'bx-check-circle' : 'bx-error-circle') . '"></i> ' . e($f['pesan']) . '</div>';
}

/* ---------- Form: simpan isian & error bila validasi gagal ---------- */
function simpan_error(array $err) { $_SESSION['form_lama'] = ['data' => $_POST, 'err' => $err]; }
function form_lama() { $o = $_SESSION['form_lama'] ?? null; unset($_SESSION['form_lama']); return $o; }
function pesan_err($old, $f) { return '<div class="pesan">' . e($old['err'][$f] ?? '') . '</div>'; }
function nilai($row, $k) { return e($row[$k] ?? ''); }
function pilih($row, $k, $v) { return isset($row[$k]) && (string)$row[$k] === (string)$v ? 'selected' : ''; }

/* ---------- Database (prepared statement) ---------- */
function jalankan(mysqli $db, string $sql, array $p = []) {
    $s = $db->prepare($sql);
    if ($p) $s->bind_param(implode('', array_map(fn($v) => is_int($v) ? 'i' : 's', $p)), ...$p);
    $s->execute();
    return $s;
}
function ambil(mysqli $db, string $sql, array $p = []): array {
    return jalankan($db, $sql, $p)->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* ---------- Tanggal & tampilan ---------- */
function tgl($d) { return $d ? date('d/m/Y', strtotime($d)) : ''; }
function tgl_valid($s) { $d = DateTime::createFromFormat('Y-m-d', (string)$s); return $d && $d->format('Y-m-d') === $s; }
function jam_valid($s) { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', (string)$s); }
function kelas_status($s) { return ['Belum Mulai' => 'belum', 'Dikerjakan' => 'jalan', 'Selesai' => 'selesai'][$s] ?? ''; }
function progres($s) { return ['Belum Mulai' => 0, 'Dikerjakan' => 50, 'Selesai' => 100][$s] ?? 0; }
function sisa_hari($tgl) { return (int)(new DateTime('today'))->diff(new DateTime($tgl))->format('%r%a'); }
function teks_sisa($n) { return $n < 0 ? 'Terlambat ' . abs($n) . ' hari' : ($n === 0 ? 'Hari ini' : $n . ' hari lagi'); }

/* ---------- Sidebar bersama ---------- */
function sidebar(string $aktif) {
    $menu = [
        'dashboard'  => ['dashboard.php',  'bxs-dashboard',      'Dashboard'],
        'tugas'      => ['tugas.php',      'bx-task',            'Tugas'],
        'jadwal'     => ['jadwal.php',     'bx-calendar',        'Jadwal Belajar'],
        'matakuliah' => ['matakuliah.php', 'bx-book-bookmark',   'Mata Kuliah'],
        'rekap'      => ['rekap.php',      'bx-bar-chart-alt-2', 'Rekap'],
        'keluar'     => ['logout.php',      'bx-log-out',         'Keluar'],
    ];
    echo '<aside class="sidebar glass"><div class="brand"><i class="bx bxs-graduation"></i> MNORA</div><nav class="menu">';
    foreach ($menu as $k => [$url, $ikon, $nama]) {
        $konfirmasi = $k === 'keluar' ? ' onclick="return confirm(\'Yakin ingin keluar?\')"' : '';
        echo '<a href="' . $url . '"' . ($k === $aktif ? ' class="active"' : '') . $konfirmasi . '><i class="bx ' . $ikon . '"></i> ' . $nama . '</a>';
    }
    echo '</nav></aside>';
}
