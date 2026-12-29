<?php

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require 'fungsi.php';

$mk     = (int)($_GET['mk'] ?? 0);
$dari   = tgl_valid($_GET['dari'] ?? '') ? $_GET['dari'] : '';
$sampai = tgl_valid($_GET['sampai'] ?? '') ? $_GET['sampai'] : '';

$where = ["t.id_user = ?"]; $p = [user_id()];
if ($mk)     { $where[] = "t.id_mk = ?";     $p[] = $mk; }
if ($dari)   { $where[] = "t.deadline >= ?"; $p[] = $dari; }
if ($sampai) { $where[] = "t.deadline <= ?"; $p[] = $sampai; }

// Semua angka rekap dihitung dari data tugas di database
$data = ambil($koneksi, "SELECT t.*, m.nama_mk FROM tugas t JOIN mata_kuliah m ON m.id_mk = t.id_mk AND m.id_user = t.id_user"
    . ($where ? " WHERE " . implode(" AND ", $where) : "") . " ORDER BY t.deadline, t.id_tugas", $p);
$daftarMk = ambil($koneksi, "SELECT id_mk, nama_mk FROM mata_kuliah WHERE id_user = ? ORDER BY nama_mk", [user_id()]);

$jml = fn($rows, $s) => count(array_filter($rows, fn($t) => $t['status'] === $s));
$total = count($data);
$selesai = $jml($data, 'Selesai');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap - MNORA</title>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
<div class="app two-col">
    <?php sidebar('rekap'); ?>

    <main class="main glass">
        <form id="fcari" method="get"></form>
        <div class="page-head"><h1>Rekap Tugas</h1></div>

        <div class="filters">
            <div class="field"><label for="fMk">Mata Kuliah</label>
                <select form="fcari" id="fMk" name="mk"><option value="">Semua</option>
                    <?php foreach ($daftarMk as $m): ?><option value="<?= $m['id_mk'] ?>" <?= $mk == $m['id_mk'] ? 'selected' : '' ?>><?= e($m['nama_mk']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="field"><label for="fDari">Deadline dari</label><input form="fcari" type="date" id="fDari" name="dari" value="<?= e($dari) ?>"></div>
            <div class="field"><label for="fSampai">Sampai</label><input form="fcari" type="date" id="fSampai" name="sampai" value="<?= e($sampai) ?>"></div>
            <div class="filter-aksi"><button class="btn" type="submit" form="fcari">Tampilkan</button><a class="btn ghost" href="rekap.php">Reset</a></div>
        </div>

        <div class="stats">
            <div class="stat"><b><?= $total ?></b><small>Total tugas</small></div>
            <div class="stat"><b><?= $selesai ?></b><small>Selesai</small></div>
            <div class="stat"><b><?= $total - $selesai ?></b><small>Belum selesai</small></div>
        </div>

        <h3 class="sub">Rekap berdasarkan status</h3>
        <div class="table-wrap"><table class="tugas-table">
            <thead><tr><th>Status</th><th>Jumlah</th></tr></thead>
            <tbody>
            <?php foreach (STATUS as $s): ?>
                <tr><td><span class="status"><i class="dot <?= kelas_status($s) ?>"></i><?= $s ?></span></td><td><?= $jml($data, $s) ?></td></tr>
            <?php endforeach; ?>
                <tr class="total-row"><td>Total</td><td><?= $total ?></td></tr>
            </tbody></table></div>

        <h3 class="sub">Rekap per mata kuliah</h3>
        <div class="table-wrap"><table class="tugas-table">
            <thead><tr><th>Mata Kuliah</th><th>Belum Mulai</th><th>Dikerjakan</th><th>Selesai</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($daftarMk as $m):
                if ($mk && $m['id_mk'] != $mk) continue;
                $d = array_filter($data, fn($t) => $t['id_mk'] == $m['id_mk']); ?>
                <tr><td><?= e($m['nama_mk']) ?></td>
                    <?php foreach (STATUS as $s): ?><td><?= $jml($d, $s) ?></td><?php endforeach; ?>
                    <td><?= count($d) ?></td></tr>
            <?php endforeach; ?>
                <tr class="total-row"><td>Total</td>
                    <?php foreach (STATUS as $s): ?><td><?= $jml($data, $s) ?></td><?php endforeach; ?>
                    <td><?= $total ?></td></tr>
            </tbody></table></div>

        <h3 class="sub">Daftar tugas pada rentang deadline</h3>
        <div class="table-wrap"><table class="tugas-table">
            <thead><tr><th>Judul</th><th>Mata Kuliah</th><th>Deadline</th><th>Status</th><th>Prioritas</th></tr></thead>
            <tbody>
            <?php if ($data): foreach ($data as $t): ?>
                <tr><td class="judul"><?= e($t['judul']) ?></td><td><?= e($t['nama_mk']) ?></td><td><?= tgl($t['deadline']) ?></td>
                    <td><span class="status"><i class="dot <?= kelas_status($t['status']) ?>"></i><?= $t['status'] ?></span></td>
                    <td><span class="badge <?= strtolower($t['prioritas']) ?>"><?= $t['prioritas'] ?></span></td></tr>
            <?php endforeach; ?>
                <tr class="total-row"><td colspan="5">Total: <?= $total ?> tugas</td></tr>
            <?php else: ?>
                <tr><td colspan="5" class="empty">Data tidak ditemukan</td></tr>
            <?php endif; ?>
            </tbody></table></div>
    </main>
</div>
<?php tampil_flash(); ?>
</body>
</html>
