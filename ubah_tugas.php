<?php
require 'fungsi.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') kembali('tugas.php');

$id    = (int)($_POST['id'] ?? 0);
$mk    = (int)($_POST['id_mk'] ?? 0);
$judul = trim($_POST['judul'] ?? '');
$dib   = $_POST['tgl_diberikan'] ?? '';
$dl    = $_POST['deadline'] ?? '';
$pr    = $_POST['prioritas'] ?? '';
$st    = $_POST['status'] ?? '';
$cat   = trim($_POST['catatan'] ?? '');

$err = [];
if ($judul === '') $err['judul'] = 'Wajib diisi.';
elseif (strlen($judul) > 150) $err['judul'] = 'Maksimal 150 karakter.';
if (!$mk) $err['id_mk'] = 'Wajib diisi.';
if (!tgl_valid($dib)) $err['tgl_diberikan'] = 'Wajib diisi.';
if (!tgl_valid($dl)) $err['deadline'] = 'Wajib diisi.';
elseif (tgl_valid($dib) && $dl < $dib) $err['deadline'] = 'Deadline tidak boleh sebelum tanggal diberikan.';
if (!in_array($pr, PRIORITAS, true)) $err['prioritas'] = 'Wajib diisi.';
if (!in_array($st, STATUS, true)) $err['status'] = 'Wajib diisi.';
if ($mk && !ambil($koneksi, "SELECT id_mk FROM mata_kuliah WHERE id_mk = ? AND id_user = ?", [$mk, user_id()])) $err['id_mk'] = 'Mata kuliah tidak ditemukan.';
if ($err) { simpan_error($err); flash('Gagal menyimpan, periksa isian.', false); kembali('tugas.php'); }

try {
    jalankan($koneksi, "UPDATE tugas SET id_mk = ?, judul = ?, tgl_diberikan = ?, deadline = ?, prioritas = ?, status = ?, catatan = ? WHERE id_tugas = ? AND id_user = ?",
        [$mk, $judul, $dib, $dl, $pr, $st, $cat, $id, user_id()]);
    flash('Tugas berhasil diubah.');
} catch (mysqli_sql_exception $e) {
    flash('Gagal menyimpan data.', false);
}
kembali('tugas.php');
