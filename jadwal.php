<?php

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require 'fungsi.php';

$q      = trim($_GET['q'] ?? '');
$mk     = (int)($_GET['mk'] ?? 0);
$dari   = tgl_valid($_GET['dari'] ?? '') ? $_GET['dari'] : '';
$sampai = tgl_valid($_GET['sampai'] ?? '') ? $_GET['sampai'] : '';
$hari   = date('Y-m-d');

$where = ["j.id_user = ?"]; $p = [user_id()];
if ($q !== '') { $like = "%$q%"; $where[] = "(j.topik LIKE ? OR m.nama_mk LIKE ?)"; array_push($p, $like, $like); }
if ($mk)     { $where[] = "j.id_mk = ?";   $p[] = $mk; }
if ($dari)   { $where[] = "j.tanggal >= ?"; $p[] = $dari; }
if ($sampai) { $where[] = "j.tanggal <= ?"; $p[] = $sampai; }

$data = ambil($koneksi, "SELECT j.*, m.nama_mk FROM jadwal_belajar j JOIN mata_kuliah m ON m.id_mk = j.id_mk AND m.id_user = j.id_user"
    . ($where ? " WHERE " . implode(" AND ", $where) : "") . " ORDER BY j.tanggal, j.jam_mulai", $p);
$daftarMk = ambil($koneksi, "SELECT id_mk, nama_mk FROM mata_kuliah WHERE id_user = ? ORDER BY nama_mk", [user_id()]);

// Menentukan apakah modal form tampil (tambah / ubah / ada error)
$old = form_lama(); $row = []; $tampil = false;
if ($old) { $row = $old['data']; $tampil = true; }
elseif (isset($_GET['edit'])) {
    $r = ambil($koneksi, "SELECT * FROM jadwal_belajar WHERE id_jadwal = ? AND id_user = ?", [(int)$_GET['edit'], user_id()]);
    if ($r) {
        $row = $r[0]; $row['id'] = $r[0]['id_jadwal'];
        $row['jam_mulai'] = substr($row['jam_mulai'], 0, 5); $row['jam_selesai'] = substr($row['jam_selesai'], 0, 5);
        $tampil = true;
    }
} elseif (($_GET['aksi'] ?? '') === 'tambah') { $row = ['tanggal' => $hari]; $tampil = true; }
$edit = !empty($row['id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Belajar - MNORA</title>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
<div class="app two-col">
    <?php sidebar('jadwal'); ?>

    <main class="main glass">
        <form id="fcari" method="get"></form>

        <div class="page-head">
            <h1>Jadwal Belajar</h1>
            <div class="search"><i class='bx bx-search'></i>
                <input form="fcari" type="text" name="q" value="<?= e($q) ?>" placeholder="Cari topik atau mata kuliah..." autocomplete="off"></div>
            <a class="btn" href="jadwal.php?aksi=tambah"><i class='bx bx-plus'></i> Tambah</a>
        </div>

        <div class="filters">
            <div class="field"><label for="fMk">Mata Kuliah</label>
                <select form="fcari" id="fMk" name="mk"><option value="">Semua</option>
                    <?php foreach ($daftarMk as $m): ?><option value="<?= $m['id_mk'] ?>" <?= $mk == $m['id_mk'] ? 'selected' : '' ?>><?= e($m['nama_mk']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="field"><label for="fDari">Tanggal dari</label><input form="fcari" type="date" id="fDari" name="dari" value="<?= e($dari) ?>"></div>
            <div class="field"><label for="fSampai">Sampai</label><input form="fcari" type="date" id="fSampai" name="sampai" value="<?= e($sampai) ?>"></div>
            <div class="filter-aksi"><button class="btn" type="submit" form="fcari">Cari</button><a class="btn ghost" href="jadwal.php">Reset</a></div>
        </div>

        <div class="table-wrap">
            <table class="tugas-table">
                <thead><tr><th>Tanggal</th><th>Waktu</th><th>Topik</th><th>Mata Kuliah</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if ($data): foreach ($data as $j): ?>
                    <tr>
                        <td><?= tgl($j['tanggal']) ?><?= $j['tanggal'] === $hari ? " <span class='badge sedang'>Hari ini</span>" : "" ?></td>
                        <td><?= substr($j['jam_mulai'], 0, 5) ?> - <?= substr($j['jam_selesai'], 0, 5) ?></td>
                        <td class="judul"><?= e($j['topik']) ?></td>
                        <td><?= e($j['nama_mk']) ?></td>
                        <td class="aksi">
                            <a class="mini" href="jadwal.php?edit=<?= $j['id_jadwal'] ?>" title="Ubah"><i class='bx bx-edit-alt'></i></a>
                            <a class="mini hapus" href="#hapus-<?= $j['id_jadwal'] ?>" title="Hapus"><i class='bx bx-trash'></i></a>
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
<?php foreach ($data as $j): ?>
<div class="overlay pop" id="hapus-<?= $j['id_jadwal'] ?>">
    <div class="modal glass"><h2>Konfirmasi</h2>
        <p>Hapus jadwal belajar "<?= e($j['topik']) ?>"?</p>
        <form method="post" action="hapus_jadwal.php" class="form-actions">
            <input type="hidden" name="id" value="<?= $j['id_jadwal'] ?>">
            <a class="btn ghost" href="#">Batal</a><button class="btn" type="submit">Ya, hapus</button>
        </form></div>
</div>
<?php endforeach; ?>

<!-- Form tambah / ubah -->
<div class="overlay pop <?= $tampil ? 'tampil' : '' ?>">
    <form class="modal glass" method="post" action="<?= $edit ? 'ubah_jadwal.php' : 'tambah_jadwal.php' ?>">
        <h2><?= $edit ? 'Ubah' : 'Tambah' ?> Jadwal</h2>
        <input type="hidden" name="id" value="<?= nilai($row, 'id') ?>">
        <div class="form-grid">
            <div class="field full"><label for="id_mk">Mata Kuliah <span>*</span></label>
                <select id="id_mk" name="id_mk" required><option value="">Pilih mata kuliah</option>
                    <?php foreach ($daftarMk as $m): ?><option value="<?= $m['id_mk'] ?>" <?= pilih($row, 'id_mk', $m['id_mk']) ?>><?= e($m['nama_mk']) ?></option><?php endforeach; ?>
                </select><?= pesan_err($old, 'id_mk') ?></div>
            <div class="field full"><label for="topik">Topik <span>*</span></label><input id="topik" name="topik" maxlength="150" placeholder="Topik yang dipelajari" value="<?= nilai($row, 'topik') ?>" required><?= pesan_err($old, 'topik') ?></div>
            <div class="field full"><label for="tanggal">Tanggal <span>*</span></label><input type="date" id="tanggal" name="tanggal" value="<?= nilai($row, 'tanggal') ?>" required><?= pesan_err($old, 'tanggal') ?></div>
            <div class="field"><label for="jam_mulai">Jam Mulai <span>*</span></label><input type="time" id="jam_mulai" name="jam_mulai" value="<?= nilai($row, 'jam_mulai') ?>" required><?= pesan_err($old, 'jam_mulai') ?></div>
            <div class="field"><label for="jam_selesai">Jam Selesai <span>*</span></label><input type="time" id="jam_selesai" name="jam_selesai" value="<?= nilai($row, 'jam_selesai') ?>" required><?= pesan_err($old, 'jam_selesai') ?></div>
        </div>
        <div class="form-actions"><a class="btn ghost" href="jadwal.php">Batal</a><button class="btn" type="submit">Simpan</button></div>
    </form>
</div>
<?php tampil_flash(); ?>
</body>
</html>
