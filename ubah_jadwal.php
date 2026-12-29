<?php
require 'fungsi.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') kembali('jadwal.php');

$id      = (int)($_POST['id'] ?? 0);
$mk      = (int)($_POST['id_mk'] ?? 0);
$topik   = trim($_POST['topik'] ?? '');
$tgl     = $_POST['tanggal'] ?? '';
$mulai   = $_POST['jam_mulai'] ?? '';
$selesai = $_POST['jam_selesai'] ?? '';

$err = [];
if (!$mk) $err['id_mk'] = 'Wajib diisi.';
if ($topik === '') $err['topik'] = 'Wajib diisi.';
elseif (strlen($topik) > 150) $err['topik'] = 'Maksimal 150 karakter.';
if (!tgl_valid($tgl)) $err['tanggal'] = 'Wajib diisi.';
if (!jam_valid($mulai)) $err['jam_mulai'] = 'Wajib diisi.';
if (!jam_valid($selesai)) $err['jam_selesai'] = 'Wajib diisi.';
elseif (jam_valid($mulai) && substr($selesai, 0, 5) <= substr($mulai, 0, 5)) $err['jam_selesai'] = 'Jam selesai harus setelah jam mulai.';
if ($mk && !ambil($koneksi, "SELECT id_mk FROM mata_kuliah WHERE id_mk = ? AND id_user = ?", [$mk, user_id()])) $err['id_mk'] = 'Mata kuliah tidak ditemukan.';
if ($err) { simpan_error($err); flash('Gagal menyimpan, periksa isian.', false); kembali('jadwal.php'); }

try {
    jalankan($koneksi, "UPDATE jadwal_belajar SET id_mk = ?, tanggal = ?, jam_mulai = ?, jam_selesai = ?, topik = ? WHERE id_jadwal = ? AND id_user = ?",
        [$mk, $tgl, $mulai, $selesai, $topik, $id, user_id()]);
    flash('Jadwal berhasil diubah.');
} catch (mysqli_sql_exception $e) {
    flash('Gagal menyimpan data.', false);
}
kembali('jadwal.php');
