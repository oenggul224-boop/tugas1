<?php
session_start();
include 'koneksi.php';

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

if (isset($_POST['login'])) {

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $query = mysqli_query($conn, "
        SELECT * FROM users
        WHERE username='$username'
        AND password='$password'
    ");

    if (mysqli_num_rows($query) > 0) {

        $data = mysqli_fetch_assoc($query);

        $_SESSION['id_user'] = $data['id_user'];
        $_SESSION['nama'] = $data['nama_lengkap'];
        $_SESSION['role'] = $data['role'];

        // Redirect berdasarkan role
        if ($data['role'] == 'admin') {

            header("Location: index.php");
            exit;

        } elseif ($data['role'] == 'mahasiswa') {

            header("Location: pengajuan-laporan.php");
            exit;
        }

    } else {

        $error = "Username atau Password salah!";

    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - Pengaduan Fasilitas Kampus</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Sora:wght@500;600&display=swap" rel="stylesheet">
<link href="assets/kampus.css" rel="stylesheet">
</head>
<body>
<main class="login">
    <section class="login-hero">
        <a class="brand" href="login.php">
            <img src="assets/logo-nusa-mandiri.png" alt="Logo Universitas Nusa Mandiri">
            <span><b>Universitas Nusa Mandiri</b><small>Layanan mahasiswa</small></span>
        </a>
        <div>
            <h1>Fasilitas kampus yang rusak, cepat terlapor.</h1>
            <p>Laporkan AC, WiFi, atau kursi yang bermasalah dan pantau statusnya sampai selesai.</p>
        </div>
        <div class="orbit" aria-hidden="true"></div>
    </section>

    <section class="login-form">
        <div class="panel login-card">
            <h2>Masuk</h2>
            <p>Gunakan akun mahasiswa atau admin.</p>

            <?php if(isset($error)){ ?>
                <div class="alert alert-bad" role="alert"><?= h($error) ?></div>
            <?php } ?>

            <form method="POST">
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" type="text" name="username" class="input" autocomplete="username" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" class="input" autocomplete="current-password" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary btn-block">Masuk</button>
            </form>
        </div>
    </section>
</main>
</body>
</html>
