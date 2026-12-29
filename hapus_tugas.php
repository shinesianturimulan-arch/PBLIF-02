<?php
require 'fungsi.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') kembali('tugas.php');
try {
    jalankan($koneksi, "DELETE FROM tugas WHERE id_tugas = ? AND id_user = ?", [(int)($_POST['id'] ?? 0), user_id()]);
    flash('Tugas berhasil dihapus.');
} catch (mysqli_sql_exception $e) {
    flash('Gagal menghapus data.', false);
}
kembali('tugas.php');
