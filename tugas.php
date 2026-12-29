<?php

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require 'fungsi.php';

$q      = trim($_GET['q'] ?? '');
$st     = $_GET['status'] ?? '';
$pr     = $_GET['prioritas'] ?? '';
$mk     = (int)($_GET['mk'] ?? 0);
$dari   = tgl_valid($_GET['dari'] ?? '') ? $_GET['dari'] : '';
$sampai = tgl_valid($_GET['sampai'] ?? '') ? $_GET['sampai'] : '';

$where = ["t.id_user = ?"]; $p = [user_id()];
if ($q !== '') {
    $like = "%$q%";
    $where[] = "(t.judul LIKE ? OR m.nama_mk LIKE ? OR t.status LIKE ? OR t.deadline LIKE ? OR DATE_FORMAT(t.deadline, '%d/%m/%Y') LIKE ?)";
    array_push($p, $like, $like, $like, $like, $like);
}
if (in_array($st, STATUS, true))    { $where[] = "t.status = ?";    $p[] = $st; }
if (in_array($pr, PRIORITAS, true)) { $where[] = "t.prioritas = ?"; $p[] = $pr; }
if ($mk)     { $where[] = "t.id_mk = ?";     $p[] = $mk; }
if ($dari)   { $where[] = "t.deadline >= ?"; $p[] = $dari; }
if ($sampai) { $where[] = "t.deadline <= ?"; $p[] = $sampai; }

$data = ambil($koneksi, "SELECT t.*, m.nama_mk FROM tugas t JOIN mata_kuliah m ON m.id_mk = t.id_mk AND m.id_user = t.id_user"
    . ($where ? " WHERE " . implode(" AND ", $where) : "") . " ORDER BY t.deadline, t.id_tugas", $p);
$daftarMk = ambil($koneksi, "SELECT id_mk, nama_mk FROM mata_kuliah WHERE id_user = ? ORDER BY nama_mk", [user_id()]);

function link_status($s) { return '?' . http_build_query(array_merge($_GET, ['status' => $s])); }

// Menentukan apakah modal form tampil (tambah / ubah / ada error)
$old = form_lama(); $row = []; $tampil = false;
if ($old) { $row = $old['data']; $tampil = true; }
elseif (isset($_GET['edit'])) {
    $r = ambil($koneksi, "SELECT * FROM tugas WHERE id_tugas = ? AND id_user = ?", [(int)$_GET['edit'], user_id()]);
    if ($r) { $row = $r[0]; $row['id'] = $r[0]['id_tugas']; $tampil = true; }
} elseif (($_GET['aksi'] ?? '') === 'tambah') {
    $row = ['tgl_diberikan' => date('Y-m-d'), 'status' => 'Belum Mulai']; $tampil = true;
}
$edit = !empty($row['id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas - MNORA</title>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
<div class="app two-col">
    <?php sidebar('tugas'); ?>

    <main class="main glass">
        <form id="fcari" method="get"></form>

        <div class="page-head">
            <h1>Tugas</h1>
            <div class="search"><i class='bx bx-search'></i>
                <input form="fcari" type="text" name="q" value="<?= e($q) ?>" placeholder="Cari judul, mata kuliah, status, deadline..." autocomplete="off"></div>
            <a class="btn" href="tugas.php?aksi=tambah"><i class='bx bx-plus'></i> Tambah Tugas</a>
        </div>

        <input form="fcari" type="hidden" name="status" value="<?= e($st) ?>">
        <div class="pills">
            <a class="pill <?= $st === '' ? 'active' : '' ?>" href="<?= link_status('') ?>">Semua</a>
            <?php foreach (STATUS as $s): ?>
                <a class="pill <?= $st === $s ? 'active' : '' ?>" href="<?= link_status($s) ?>"><?= $s ?></a>
            <?php endforeach; ?>
        </div>

        <div class="filters">
            <div class="field"><label for="fMk">Mata Kuliah</label>
                <select form="fcari" id="fMk" name="mk"><option value="">Semua</option>
                    <?php foreach ($daftarMk as $m): ?><option value="<?= $m['id_mk'] ?>" <?= $mk == $m['id_mk'] ? 'selected' : '' ?>><?= e($m['nama_mk']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="field"><label for="fPrio">Prioritas</label>
                <select form="fcari" id="fPrio" name="prioritas"><option value="">Semua</option>
                    <?php foreach (PRIORITAS as $x): ?><option <?= $pr === $x ? 'selected' : '' ?>><?= $x ?></option><?php endforeach; ?>
                </select></div>
            <div class="field"><label for="fDari">Deadline dari</label><input form="fcari" type="date" id="fDari" name="dari" value="<?= e($dari) ?>"></div>
            <div class="field"><label for="fSampai">Sampai</label><input form="fcari" type="date" id="fSampai" name="sampai" value="<?= e($sampai) ?>"></div>
            <div class="filter-aksi"><button class="btn" type="submit" form="fcari">Cari</button><a class="btn ghost" href="tugas.php">Reset</a></div>
        </div>

        <div class="table-wrap">
            <table class="tugas-table">
                <thead><tr><th>No</th><th>Judul</th><th>Mata Kuliah</th><th>Tanggal Diberikan</th><th>Deadline</th><th>Status</th><th>Prioritas</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if ($data): $no = 1; foreach ($data as $t): ?>
                    <tr class="<?= $t['status'] === 'Selesai' ? 'selesai-row' : '' ?>">
                        <td><?= $no++ ?></td>
                        <td class="judul"><?= e($t['judul']) ?></td>
                        <td><?= e($t['nama_mk']) ?></td>
                        <td><?= tgl($t['tgl_diberikan']) ?></td>
                        <td><?= tgl($t['deadline']) ?></td>
                        <td><span class="status"><i class="dot <?= kelas_status($t['status']) ?>"></i><?= $t['status'] ?></span></td>
                        <td><span class="badge <?= strtolower($t['prioritas']) ?>"><?= $t['prioritas'] ?></span></td>
                        <td class="aksi">
                            <a class="mini" href="tugas.php?edit=<?= $t['id_tugas'] ?>" title="Ubah"><i class='bx bx-edit-alt'></i></a>
                            <a class="mini hapus" href="#hapus-<?= $t['id_tugas'] ?>" title="Hapus"><i class='bx bx-trash'></i></a>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="8" class="empty">Data tidak ditemukan</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Konfirmasi hapus (CSS :target, tanpa JavaScript) -->
<?php foreach ($data as $t): ?>
<div class="overlay pop" id="hapus-<?= $t['id_tugas'] ?>">
    <div class="modal glass"><h2>Konfirmasi</h2>
        <p>Hapus tugas "<?= e($t['judul']) ?>"?</p>
        <form method="post" action="hapus_tugas.php" class="form-actions">
            <input type="hidden" name="id" value="<?= $t['id_tugas'] ?>">
            <a class="btn ghost" href="#">Batal</a><button class="btn" type="submit">Ya, hapus</button>
        </form></div>
</div>
<?php endforeach; ?>

<!-- Form tambah / ubah -->
<div class="overlay pop <?= $tampil ? 'tampil' : '' ?>">
    <form class="modal glass" method="post" action="<?= $edit ? 'ubah_tugas.php' : 'tambah_tugas.php' ?>">
        <h2><?= $edit ? 'Ubah' : 'Tambah' ?> Tugas</h2>
        <input type="hidden" name="id" value="<?= nilai($row, 'id') ?>">
        <div class="form-grid">
            <div class="field full">
                <label for="judul">Judul Tugas <span>*</span></label><input id="judul" name="judul" maxlength="150" placeholder="Masukkan judul tugas" value="<?= nilai($row, 'judul') ?>" required><?= pesan_err($old, 'judul') ?></div>
            <div class="field full">
                <label for="id_mk">Mata Kuliah <span>*</span></label>
                <select id="id_mk" name="id_mk" required>
                    <option value="">Pilih mata kuliah</option>
                    <?php foreach ($daftarMk as $m): ?>
                        <option value="<?= $m['id_mk'] ?>" <?= pilih($row, 'id_mk', $m['id_mk']) ?>><?= e($m['nama_mk']) ?></option><?php endforeach; ?>
                </select><?= pesan_err($old, 'id_mk') ?></div>
            <div class="field"><label for="tgl_diberikan">Tanggal Diberikan <span>*</span></label><input type="date" id="tgl_diberikan" name="tgl_diberikan" value="<?= nilai($row, 'tgl_diberikan') ?>" required><?= pesan_err($old, 'tgl_diberikan') ?></div>
            <div class="field"><label for="deadline">Deadline <span>*</span></label><input type="date" id="deadline" name="deadline" value="<?= nilai($row, 'deadline') ?>" required><?= pesan_err($old, 'deadline') ?></div>
            <div class="field"><label for="prioritas">Prioritas <span>*</span></label>
                <select id="prioritas" name="prioritas" required><option value="">Pilih prioritas</option>
                    <?php foreach (PRIORITAS as $x): ?><option <?= pilih($row, 'prioritas', $x) ?>><?= $x ?></option><?php endforeach; ?>
                </select><?= pesan_err($old, 'prioritas') ?></div>
            <div class="field"><label for="status">Status <span>*</span></label>
                <select id="status" name="status" required><option value="">Pilih status</option>
                    <?php foreach (STATUS as $x): ?><option <?= pilih($row, 'status', $x) ?>><?= $x ?></option><?php endforeach; ?>
                </select><?= pesan_err($old, 'status') ?></div>
            <div class="field full"><label for="catatan">Catatan</label><textarea id="catatan" name="catatan" placeholder="Tulis catatan (opsional)"><?= nilai($row, 'catatan') ?></textarea></div>
        </div>
        <div class="form-actions"><a class="btn ghost" href="tugas.php">Batal</a><button class="btn" type="submit">Simpan</button></div>
    </form>
</div>
<?php tampil_flash(); ?>
</body>
</html>
