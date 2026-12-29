<?php
// setup-database.php - buka sekali: localhost/<folder>/setup-database.php
// Membuat database + tabel (mata_kuliah, tugas, jadwal_belajar), tanpa data contoh.
// Tabel versi lama (tugas dengan kolom judul_tugas, jadwal_belajar dengan kolom hari)
// diganti nama menjadi *_lama dan datanya dipindahkan otomatis. Aman dijalankan ulang.
$host = "localhost"; $user = "root"; $pass = ""; $db = "pbl";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$k = new mysqli($host, $user, $pass);
$k->set_charset("utf8mb4");
$k->query("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4");
$k->select_db($db);

$adaTabel = fn($t) => $k->query("SHOW TABLES LIKE '$t'")->num_rows > 0;
$adaKolom = fn($t, $c) => $k->query("SHOW COLUMNS FROM `$t` LIKE '$c'")->num_rows > 0;
$pesan = [];

// 1. Amankan tabel versi lama
$tugasLama = $adaTabel('tugas') && $adaKolom('tugas', 'judul_tugas');
if ($tugasLama) { $k->query("RENAME TABLE tugas TO tugas_lama"); $pesan[] = "Tabel tugas lama diganti nama menjadi tugas_lama."; }
if ($adaTabel('jadwal_belajar') && $adaKolom('jadwal_belajar', 'hari')) {
    $k->query("RENAME TABLE jadwal_belajar TO jadwal_belajar_lama");
}
$tugasLama = $tugasLama || $adaTabel('tugas_lama');

// 2. Tabel baru
$k->query("CREATE TABLE IF NOT EXISTS mata_kuliah (
    id_mk   INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NULL,
    kode_mk VARCHAR(10)  NOT NULL,
    nama_mk VARCHAR(100) NOT NULL,
    dosen   VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_mata_kuliah_user_kode (id_user, kode_mk)
)");
$k->query("CREATE TABLE IF NOT EXISTS tugas (
    id_tugas      INT AUTO_INCREMENT PRIMARY KEY,
    id_user       INT NULL,
    id_mk         INT NOT NULL,
    judul         VARCHAR(150) NOT NULL,
    tgl_diberikan DATE NOT NULL,
    deadline      DATE NOT NULL,
    prioritas     ENUM('Tinggi','Sedang','Rendah') NOT NULL DEFAULT 'Sedang',
    status        ENUM('Belum Mulai','Dikerjakan','Selesai') NOT NULL DEFAULT 'Belum Mulai',
    catatan       TEXT NULL,
    FOREIGN KEY (id_mk) REFERENCES mata_kuliah(id_mk)
)");
$k->query("CREATE TABLE IF NOT EXISTS jadwal_belajar (
    id_jadwal   INT AUTO_INCREMENT PRIMARY KEY,
    id_user     INT NULL,
    id_mk       INT NOT NULL,
    tanggal     DATE NOT NULL,
    jam_mulai   TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    topik       VARCHAR(150) NOT NULL,
    FOREIGN KEY (id_mk) REFERENCES mata_kuliah(id_mk)
)");

$k->query("CREATE TABLE IF NOT EXISTS pengguna (
    id_user  INT AUTO_INCREMENT PRIMARY KEY,
    nama     VARCHAR(50)  NOT NULL,
    username VARCHAR(30)  NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
)");
$kolomPassword = $k->query("SHOW COLUMNS FROM pengguna LIKE 'password'")->fetch_assoc();
if ($kolomPassword && preg_match('/^varchar\((\d+)\)$/i', $kolomPassword['Type'], $panjangPassword) && (int)$panjangPassword[1] < 255) {
    $k->query("ALTER TABLE pengguna MODIFY password VARCHAR(255) NOT NULL");
    $pesan[] = "Kolom password pengguna diperbesar agar dapat menyimpan hash password.";
}

foreach (['mata_kuliah', 'tugas', 'jadwal_belajar'] as $tabelData) {
    if (!$adaKolom($tabelData, 'id_user')) {
        $k->query("ALTER TABLE `$tabelData` ADD id_user INT NULL");
    }
}
$indeksKodeLama = $k->query("SHOW INDEX FROM mata_kuliah WHERE Key_name = 'kode_mk'");
if ($indeksKodeLama->num_rows) {
    $k->query("ALTER TABLE mata_kuliah DROP INDEX kode_mk");
}
$indeksKodeAkun = $k->query("SHOW INDEX FROM mata_kuliah WHERE Key_name = 'uq_mata_kuliah_user_kode'");
if (!$indeksKodeAkun->num_rows) {
    $k->query("ALTER TABLE mata_kuliah ADD UNIQUE KEY uq_mata_kuliah_user_kode (id_user, kode_mk)");
}

$hitung = fn($t) => (int)$k->query("SELECT COUNT(*) FROM `$t`")->fetch_row()[0];

// ambil id_mk dari nama; buat baru bila belum ada
$idMk = function (string $nama, string $dosen = '-') use ($k): int {
    $s = $k->prepare("SELECT id_mk FROM mata_kuliah WHERE nama_mk = ?");
    $s->bind_param('s', $nama); $s->execute();
    if ($r = $s->get_result()->fetch_row()) return (int)$r[0];
    $n = (int)$k->query("SELECT COUNT(*) FROM mata_kuliah")->fetch_row()[0];
    do { $kode = 'MK' . sprintf('%03d', ++$n); $c = $k->prepare("SELECT 1 FROM mata_kuliah WHERE kode_mk = ?");
         $c->bind_param('s', $kode); $c->execute(); } while ($c->get_result()->num_rows);
    $i = $k->prepare("INSERT INTO mata_kuliah (kode_mk, nama_mk, dosen) VALUES (?, ?, ?)");
    $i->bind_param('sss', $kode, $nama, $dosen); $i->execute();
    return (int)$k->insert_id;
};

// 3. Pindahkan data lama (hanya jika ada tabel versi lama)
if ($tugasLama && $hitung('tugas') === 0) {
    $status = ['belum' => 'Belum Mulai', 'jalan' => 'Dikerjakan', 'selesai' => 'Selesai'];
    $ins = $k->prepare("INSERT INTO tugas (id_mk, judul, tgl_diberikan, deadline, prioritas, status, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $n = 0;
    foreach ($k->query("SELECT * FROM tugas_lama ORDER BY id_tugas") as $t) {
        $mk = $idMk(trim($t['mata_kuliah']));
        $judul = mb_substr($t['judul_tugas'], 0, 150);
        $prio = ucfirst(strtolower($t['prioritas']));
        $st = $status[$t['status']] ?? 'Belum Mulai';
        $cat = (string)$t['catatan'];
        $ins->bind_param('issssss', $mk, $judul, $t['tanggal_diberikan'], $t['deadline'], $prio, $st, $cat);
        $ins->execute(); $n++;
    }
    $pesan[] = "$n tugas lama dipindahkan ke struktur baru.";
}
if ($adaTabel('matakuliah')) {   // daftar nama dari halaman Mata Kuliah versi lama
    foreach ($k->query("SELECT nama_matkul FROM matakuliah") as $m) $idMk(trim($m['nama_matkul']));
}

$pesan[] = "Database dan tabel siap.";
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>Setup Database</title></head>
<body style="font-family:Arial;padding:30px">
    <h2>Setup selesai</h2>
    <ul><?php foreach ($pesan as $p) echo '<li>' . htmlspecialchars($p) . '</li>'; ?></ul>
    <p><a href="dashboard.php">Buka Dashboard</a></p>
</body></html>
