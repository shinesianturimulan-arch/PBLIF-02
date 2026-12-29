<?php
require 'fungsi.php';

$nama = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    $ulang = $_POST['ulang'] ?? '';

    if ($nama === '') $err['nama'] = 'Wajib diisi.';
    elseif (mb_strlen($nama) > 50) $err['nama'] = 'Maksimal 50 karakter.';

    if ($username === '') $err['username'] = 'Wajib diisi.';
    elseif (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $username)) $err['username'] = '4-30 karakter: huruf, angka, atau _.';
    elseif (ambil($koneksi, "SELECT id_user FROM pengguna WHERE username = ?", [$username])) $err['username'] = 'Username sudah dipakai.';

    if (strlen($pass) < 6) $err['password'] = 'Minimal 6 karakter.';
    if ($ulang !== $pass) $err['ulang'] = 'Konfirmasi password tidak sama.';

    if (!$err) {
        try {
            jalankan($koneksi, "INSERT INTO pengguna (nama, username, password) VALUES (?, ?, ?)",
                [$nama, $username, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('Registrasi berhasil, silakan login.');
            kembali('login.php');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062) {
                $err['username'] = 'Username sudah dipakai.';
            } else {
                error_log('Registrasi gagal: ' . $ex->getMessage());
                $err['database'] = 'Registrasi gagal disimpan. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register - Aplikasi Daftar Tugas dan Jadwal Belajar Mahasiswa</title>

    <link rel="stylesheet" href="style1.css">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
</head>

<body>

    <div class="wrapper">

        <form action="register.php" method="post" novalidate>

            <h1>Register</h1>
            <?php if (isset($err['database'])): ?><small class="err"><?= e($err['database']) ?></small><?php endif; ?>

            <div class="input-box">
                <input type="text" name="nama" placeholder="Nama lengkap" maxlength="50" value="<?= e($nama) ?>" required>
                <i class='bx bxs-id-card'></i>
                <?php if (isset($err['nama'])): ?><small class="err"><?= e($err['nama']) ?></small><?php endif; ?>
            </div>

            <div class="input-box">
                <input type="text" name="username" placeholder="Username" maxlength="30" value="<?= e($username) ?>" required>
                <i class='bx bxs-user'></i>
                <?php if (isset($err['username'])): ?><small class="err"><?= e($err['username']) ?></small><?php endif; ?>
            </div>

            <div class="input-box">
                <input type="password" name="password" placeholder="Password (min. 6 karakter)" required>
                <i class='bx bxs-lock-alt'></i>
                <?php if (isset($err['password'])): ?><small class="err"><?= e($err['password']) ?></small><?php endif; ?>
            </div>

            <div class="input-box">
                <input type="password" name="ulang" placeholder="Ulangi password" required>
                <i class='bx bxs-lock'></i>
                <?php if (isset($err['ulang'])): ?><small class="err"><?= e($err['ulang']) ?></small><?php endif; ?>
            </div>

            <button type="submit" class="btn">Daftar</button>

            <div class="register-link">
                <p>
                    Already have an account?
                    <a href="login.php">Login</a>
                </p>
            </div>

        </form>

    </div>

</body>

</html>
