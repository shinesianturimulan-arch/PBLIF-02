<?php

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require 'fungsi.php';


$q = trim($_GET['q'] ?? '');
$where = ''; $p = [];
if ($q !== '') { $like = "%$q%"; $where = "AND (m.kode_mk LIKE ? OR m.nama_mk LIKE ? OR m.dosen LIKE ?)"; $p = [$like, $like, $like]; }

$data = ambil($koneksi, "SELECT m.*, (SELECT COUNT(*) FROM tugas t WHERE t.id_mk = m.id_mk AND t.id_user = m.id_user) AS jumlah
                         FROM mata_kuliah m WHERE m.id_user = ? $where ORDER BY m.nama_mk", array_merge([user_id()], $p));

// Menentukan apakah modal form tampil (tambah / ubah / ada error)
$old = form_lama(); $row = []; $tampil = false;
if ($old) { $row = $old['data']; $tampil = true; }
elseif (isset($_GET['edit'])) {
    $r = ambil($koneksi, "SELECT * FROM mata_kuliah WHERE id_mk = ? AND id_user = ?", [(int)$_GET['edit'], user_id()]);
    if ($r) { $row = $r[0]; $row['id'] = $r[0]['id_mk']; $tampil = true; }
} elseif (($_GET['aksi'] ?? '') === 'tambah') { $tampil = true; }
$edit = !empty($row['id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mata Kuliah - MNORA</title>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
<div class="app two-col">
    <?php sidebar('matakuliah'); ?>

    <main class="main glass">
        <form id="fcari" method="get"></form>

        <div class="page-head">
            <h1>Mata Kuliah</h1>
            <div class="search"><i class='bx bx-search'></i>
                <input form="fcari" type="text" name="q" value="<?= e($q) ?>" placeholder="Cari kode, nama, atau dosen..." autocomplete="off"></div>
            <a class="btn" href="matakuliah.php?aksi=tambah"><i class='bx bx-plus'></i> Tambah Mata Kuliah</a>
        </div>

        <div class="table-wrap">
            <table class="tugas-table">
                <thead><tr><th>Kode</th><th>Nama Mata Kuliah</th><th>Dosen</th><th>Jumlah Tugas</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if ($data): foreach ($data as $m): ?>
                    <tr>
                        <td><?= e($m['kode_mk']) ?></td>
                        <td class="judul"><?= e($m['nama_mk']) ?></td>
                        <td><?= e($m['dosen']) ?></td>
                        <td><a href="tugas.php?mk=<?= $m['id_mk'] ?>" style="color:inherit"><?= (int)$m['jumlah'] ?></a></td>
                        <td class="aksi">
                            <a class="mini" href="matakuliah.php?edit=<?= $m['id_mk'] ?>" title="Ubah"><i class='bx bx-edit-alt'></i></a>
                            <a class="mini hapus" href="#hapus-<?= $m['id_mk'] ?>" title="Hapus"><i class='bx bx-trash'></i></a>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="5" class="empty">Data tidak ditemukan</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Konfirmasi hapus (CSS :target, tanpa JavaScript) -->
<?php foreach ($data as $m): ?>
<div class="overlay pop" id="hapus-<?= $m['id_mk'] ?>">
    <div class="modal glass"><h2>Konfirmasi</h2>
        <p>Hapus mata kuliah "<?= e($m['nama_mk']) ?>"?</p>
        <form method="post" action="hapus_matakuliah.php" class="form-actions">
            <input type="hidden" name="id" value="<?= $m['id_mk'] ?>">
            <a class="btn ghost" href="#">Batal</a><button class="btn" type="submit">Ya, hapus</button>
        </form></div>
</div>
<?php endforeach; ?>

<!-- Form tambah / ubah -->
<div class="overlay pop <?= $tampil ? 'tampil' : '' ?>">
    <form class="modal glass" method="post" action="<?= $edit ? 'ubah_matakuliah.php' : 'tambah_matakuliah.php' ?>">
        <h2><?= $edit ? 'Ubah' : 'Tambah' ?> Mata Kuliah</h2>
        <input type="hidden" name="id" value="<?= nilai($row, 'id') ?>">
        <div class="form-grid">
            <div class="field"><label for="kode_mk">Kode <span>*</span></label><input id="kode_mk" name="kode_mk" maxlength="10" placeholder="Contoh: MK001" value="<?= nilai($row, 'kode_mk') ?>" required><?= pesan_err($old, 'kode_mk') ?></div>
            <div class="field"><label for="nama_mk">Nama Mata Kuliah <span>*</span></label><input id="nama_mk" name="nama_mk" maxlength="100" placeholder="Nama mata kuliah" value="<?= nilai($row, 'nama_mk') ?>" required><?= pesan_err($old, 'nama_mk') ?></div>
            <div class="field full"><label for="dosen">Dosen <span>*</span></label><input id="dosen" name="dosen" maxlength="100" placeholder="Nama dosen pengampu" value="<?= nilai($row, 'dosen') ?>" required><?= pesan_err($old, 'dosen') ?></div>
        </div>
        <div class="form-actions"><a class="btn ghost" href="matakuliah.php">Batal</a><button class="btn" type="submit">Simpan</button></div>
    </form>
</div>
<?php tampil_flash(); ?>
</body>
</html>
