<?php
require 'fungsi.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') kembali('matakuliah.php');
$id = (int)($_POST['id'] ?? 0);

// Data master yang masih dipakai transaksi tidak boleh dihapus
$dipakai = ambil($koneksi, "SELECT (SELECT COUNT(*) FROM tugas WHERE id_mk = ? AND id_user = ?) + (SELECT COUNT(*) FROM jadwal_belajar WHERE id_mk = ? AND id_user = ?) AS n", [$id, user_id(), $id, user_id()])[0]['n'];
if ($dipakai > 0) {
    flash('Gagal: mata kuliah masih dipakai oleh tugas/jadwal.', false); kembali('matakuliah.php');
}
try {
    jalankan($koneksi, "DELETE FROM mata_kuliah WHERE id_mk = ? AND id_user = ?", [$id, user_id()]);
    flash('Mata kuliah berhasil dihapus.');
} catch (mysqli_sql_exception $e) {
    flash('Gagal menghapus data.', false);
}
kembali('matakuliah.php');
