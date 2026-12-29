<?php
require 'fungsi.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') kembali('matakuliah.php');

$id    = (int)($_POST['id'] ?? 0);
$kode  = trim($_POST['kode_mk'] ?? '');
$nama  = trim($_POST['nama_mk'] ?? '');
$dosen = trim($_POST['dosen'] ?? '');

$err = [];
if ($kode === '') $err['kode_mk'] = 'Wajib diisi.';
elseif (strlen($kode) > 10) $err['kode_mk'] = 'Maksimal 10 karakter.';
elseif (ambil($koneksi, "SELECT id_mk FROM mata_kuliah WHERE kode_mk = ? AND id_user = ? AND id_mk <> ?", [$kode, user_id(), $id])) $err['kode_mk'] = 'Kode sudah dipakai.';
if ($nama === '')  $err['nama_mk'] = 'Wajib diisi.';
if ($dosen === '') $err['dosen'] = 'Wajib diisi.';
if ($err) { simpan_error($err); flash('Gagal menyimpan, periksa isian.', false); kembali('matakuliah.php'); }

try {
    jalankan($koneksi, "UPDATE mata_kuliah SET kode_mk = ?, nama_mk = ?, dosen = ? WHERE id_mk = ? AND id_user = ?", [$kode, $nama, $dosen, $id, user_id()]);
    flash('Mata kuliah berhasil diubah.');
} catch (mysqli_sql_exception $e) {
    flash('Gagal menyimpan data.', false);
}
kembali('matakuliah.php');
