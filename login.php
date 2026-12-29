<?php
require 'fungsi.php';

$username = trim($_POST['username'] ?? '');
$pesan = '';
$ok = false;

// Ambil flash message dari register lalu hapus agar tidak muncul lagi
if (!empty($_SESSION['flash'])) {
    $pesan = $_SESSION['flash']['pesan'] ?? '';
    $ok = !empty($_SESSION['flash']['ok']);
    unset($_SESSION['flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $pesan = 'Username dan password wajib diisi.';
        $ok = false;
    } else {
        $rows = ambil($koneksi, "SELECT id_user, nama, username, password FROM pengguna WHERE username = ? LIMIT 1", [$username]);
        $user = $rows[0] ?? null;

        if ($user && password_verify($password, $user['password'])) {
            // Bersihkan data sesi lama sebelum set user baru
            $_SESSION = [];
            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id'       => (int) $user['id_user'],
                'nama'     => $user['nama'],
                'username' => $user['username'],
            ];

            kembali('dashboard.php');
        }

        $pesan = 'Username atau password salah.';
        $ok = false;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Aplikasi Daftar Tugas dan Jadwal Belajar Mahasiswa</title>

    <link rel="stylesheet" href="style1.css">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
</head>

<body>

    <div class="wrapper">

        <form action="login.php" method="post" id="formLogin">

            <h1>Login</h1>

            <?php if ($pesan): ?>
                <div class="info <?= $ok ? '' : 'gagal' ?>"><?= e($pesan) ?></div>
            <?php endif; ?>

            <div class="input-box">
                <input type="text" name="username" placeholder="Username" value="<?= e($username) ?>" required>
                <i class='bx bxs-user'></i>
            </div>

            <div class="input-box">
                <input type="password" name="password" placeholder="Password" required>
                <i class='bx bxs-lock-alt'></i>
            </div>

            <div class="remember-forgot">
                <label>
                    <input type="checkbox" name="remember">
                    Remember me
                </label>
                <a href="#">Forgot password?</a>
            </div>

            <button type="submit" class="btn">Login</button>

            <div class="register-link">
                <p>
                    Don't have an account?
                    <a href="register.php">Register</a>
                </p>
            </div>

        </form>

    </div>

</body>

</html>