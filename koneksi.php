<?php
// Koneksi ke database MySQL
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "pbl"; // Nama Database

try {
    $koneksi = mysqli_connect($host, $user, $pass, $db);
    mysqli_set_charset($koneksi, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Gagal konek database: " . htmlspecialchars($e->getMessage()) . "<br>Jalankan dulu <a href='setup-database.php'>setup-database.php</a>.");
}
