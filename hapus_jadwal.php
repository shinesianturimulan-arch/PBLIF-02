<?php
require 'fungsi.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') kembali('jadwal.php');
try {
    jalankan($koneksi, "DELETE FROM jadwal_belajar WHERE id_jadwal = ? AND id_user = ?", [(int)($_POST['id'] ?? 0), user_id()]);
    flash('Jadwal berhasil dihapus.');
} catch (mysqli_sql_exception $e) {
    flash('Gagal menghapus data.', false);
}
kembali('jadwal.php');
