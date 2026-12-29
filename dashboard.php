<?php
require 'fungsi.php';
require_login();

$uid   = user_id();
$aktif = ambil(
    $koneksi,
    "SELECT t.*, m.nama_mk
     FROM tugas t
     JOIN mata_kuliah m ON m.id_mk = t.id_mk AND m.id_user = t.id_user
     WHERE t.id_user = ? AND t.status <> 'Selesai'
     ORDER BY t.deadline, t.id_tugas",
    [$uid]
);
$mendekati = array_slice($aktif, 0, 4);
$batas     = date('Y-m-d', strtotime('+7 days'));
$mingguIni = count(array_filter($aktif, fn($t) => $t['deadline'] <= $batas));

$terbaru = ambil(
    $koneksi,
    "SELECT t.*, m.nama_mk
     FROM tugas t
     JOIN mata_kuliah m ON m.id_mk = t.id_mk AND m.id_user = t.id_user
     WHERE t.id_user = ?
     ORDER BY t.id_tugas DESC LIMIT 5",
    [$uid]
);
$hari   = date('Y-m-d');
$jadwal = ambil(
    $koneksi,
    "SELECT j.*, m.nama_mk
     FROM jadwal_belajar j
     JOIN mata_kuliah m ON m.id_mk = j.id_mk AND m.id_user = j.id_user
     WHERE j.id_user = ? AND j.tanggal >= ?
     ORDER BY j.tanggal, j.jam_mulai LIMIT 5",
    [$uid, $hari]
);

$namaDepanDefault = explode(' ', $_SESSION['user']['nama'] ?? 'User')[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - MNORA</title>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="dashboard.css?v=2">
</head>
<body>
<div class="app">

    <?php sidebar('dashboard'); ?>

    <main class="main glass">

        <div class="greeting">
            <h1>
                <span id="sapaan">Good Afternoon</span>,
                <span id="nama" spellcheck="false"><?= e($namaDepanDefault) ?></span>
                <button class="edit-name" id="editNama" type="button" aria-label="Ubah nama" title="Ubah nama">
                    <i class='bx bx-edit-alt'></i>
                </button>
            </h1>
            <div class="alert">
                <i class='bx bxs-error-circle'></i>
                <span>You have <?= $mingguIni ?> assignment<?= $mingguIni == 1 ? '' : 's' ?> due this week!</span>
            </div>
        </div>

        <div class="section-head">
            <h2>Tugas Mendekati Deadline</h2>
            <a href="tugas.php">View all</a>
        </div>

        <div class="deadline-grid">
            <?php foreach ($mendekati as $t): $p = progres($t['status']); ?>
                <div class="task-card" style="cursor:pointer" onclick="location.href='tugas.php?q=<?= urlencode($t['judul']) ?>'">
                    <i class='bx bx-file'></i>
                    <h3><?= e($t['judul']) ?></h3>
                    <p class="course"><?= e($t['nama_mk']) ?></p>
                    <p class="due">Due: <?= teks_sisa(sisa_hari($t['deadline'])) ?></p>
                    <div class="progress">
                        <div class="bar">
                            <span style="width:<?= $p ?>%"></span>
                        </div>
                    <?= $p ?>%</div>
                </div>
            <?php endforeach; ?>
            <?php if (!$mendekati): ?>
                <p class="empty">Tidak ada tugas yang mendekati deadline.</p>
            <?php endif; ?>
        </div>

        <div class="section-head">
            <h2>Tugas</h2>
            <a href="tugas.php?aksi=tambah" class="btn new-task-btn">
                <i class='bx bx-plus' aria-hidden="true"></i><span>New Task</span>
            </a>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th></th>
                        <th>Judul</th>
                        <th>Mata Kuliah</th>
                        <th>Tanggal Diberikan</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th>Prioritas</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($terbaru as $t): ?>
                    <tr data-id="<?= (int)$t['id_tugas'] ?>">
                        <td><input type="checkbox" class="check" <?= $t['status'] === 'Selesai' ? 'checked' : '' ?>></td>
                        <td class="judul"><?= e($t['judul']) ?></td>
                        <td><?= e($t['nama_mk']) ?></td>
                        <td><?= tgl($t['tgl_diberikan']) ?></td>
                        <td><?= tgl($t['deadline']) ?></td>
                        <td><span class="status"><i class="dot <?= kelas_status($t['status']) ?>"></i><?= e($t['status']) ?></span></td>
                        <td><span class="badge <?= strtolower(e($t['prioritas'])) ?>"><?= e($t['prioritas']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$terbaru): ?>
                    <tr><td colspan="7" class="empty">Belum ada tugas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <aside class="right glass">
        <div class="top-actions">
            <button class="icon-btn notif" type="button" aria-label="Notifikasi"><i class='bx bxs-bell'></i></button>
            <a href="logout.php" class="icon-btn" aria-label="Keluar" onclick="return confirm('Yakin ingin keluar?')"><i class='bx bx-log-out'></i></a>
        </div>

        <h2>Class Schedule</h2>
        <?php foreach ($jadwal as $j): ?>
            <div class="day">
                <span><?= strtoupper(date('D', strtotime($j['tanggal']))) ?></span>
                <div class="event<?= $j['tanggal'] === $hari ? ' pink' : '' ?>" style="cursor:pointer" onclick="location.href='jadwal.php'">
                    <b><?= e($j['topik']) ?></b>
                    <small><?= e($j['nama_mk']) ?> &middot; <?= date('d/m', strtotime($j['tanggal'])) ?>, <?= substr($j['jam_mulai'], 0, 5) ?> - <?= substr($j['jam_selesai'], 0, 5) ?></small>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$jadwal): ?>
            <p class="empty">Belum ada jadwal mendatang.</p>
        <?php endif; ?>
    </aside>

</div>

<?php tampil_flash(); ?>
<script src="app.js"></script>
<script>
    const jam = new Date().getHours();
    document.getElementById("sapaan").textContent = jam < 12 ? "Good Morning" : jam < 18 ? "Good Afternoon" : "Good Evening";

    const namaEl = document.getElementById("nama");
    const DEFAULT_NAMA = <?= json_encode($namaDepanDefault) ?>;
    const KUNCI_NAMA = "namaUser_" + <?= json_encode((string)$uid) ?>;
    namaEl.textContent = localStorage.getItem(KUNCI_NAMA) || DEFAULT_NAMA;

    function mulaiEdit() {
        namaEl.contentEditable = "true"; namaEl.classList.add("editing"); namaEl.focus();
        const r = document.createRange(); r.selectNodeContents(namaEl);
        const s = getSelection(); s.removeAllRanges(); s.addRange(r);
    }
    function simpanNama() {
        namaEl.contentEditable = "false"; namaEl.classList.remove("editing");
        const nama = namaEl.textContent.trim().slice(0, 20) || DEFAULT_NAMA;
        namaEl.textContent = nama; localStorage.setItem(KUNCI_NAMA, nama);
    }
    document.getElementById("editNama").addEventListener("click", mulaiEdit);
    namaEl.addEventListener("click", () => { if (namaEl.contentEditable !== "true") mulaiEdit(); });
    namaEl.addEventListener("blur", simpanNama);
    namaEl.addEventListener("keydown", ev => { if (ev.key === "Enter") { ev.preventDefault(); namaEl.blur(); } });
</script>
</body>
</html>