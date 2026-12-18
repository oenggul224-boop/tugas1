<?php
// kelola-acara.php - halaman admin untuk menambah / menghapus acara mahasiswa
session_start();
include "koneksi.php";

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nama   = trim($_POST['nama_acara'] ?? '');
        $tgl    = $_POST['tanggal_acara'] ?? '';
        $waktu  = trim($_POST['waktu'] ?? '');
        $lokasi = trim($_POST['lokasi'] ?? '');
        $desk   = trim($_POST['deskripsi'] ?? '');

        $d = DateTime::createFromFormat('Y-m-d', $tgl);

        if ($nama !== '' && $d && $d->format('Y-m-d') === $tgl) {
            $st = mysqli_prepare($conn,
                "INSERT INTO acara (nama_acara, tanggal_acara, waktu, lokasi, deskripsi)
                 VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($st, 'sssss', $nama, $tgl, $waktu, $lokasi, $desk);
            mysqli_stmt_execute($st);
            $_SESSION['flash'] = "Acara berhasil ditambahkan.";
        } else {
            $_SESSION['flash'] = "Nama acara dan tanggal wajib diisi dengan benar.";
        }
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id_acara'] ?? 0);
        $st = mysqli_prepare($conn, "DELETE FROM acara WHERE id_acara = ?");
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        $_SESSION['flash'] = "Acara dihapus.";
    }

    header("Location: kelola-acara.php");
    exit;
}

$pesan = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$rows = mysqli_fetch_all(
    mysqli_query($conn, "SELECT * FROM acara ORDER BY tanggal_acara DESC"),
    MYSQLI_ASSOC
);
$hariIni = date('Y-m-d');

$aktif = 'acara';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Acara - Pengaduan Fasilitas</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Sora:wght@500;600&display=swap" rel="stylesheet">
<link href="assets/kampus.css" rel="stylesheet">
</head>
<body>
<?php include "nav.php"; ?>

<main class="wrap">

    <div class="page-head">
        <div>
            <h1>Kelola acara</h1>
            <p>Acara yang ditambahkan di sini bisa ditanyakan mahasiswa lewat asisten pengaduan.</p>
        </div>
        <div class="actions"><a href="index.php" class="btn">Kembali ke dashboard</a></div>
    </div>

    <?php if ($pesan !== '') { ?>
        <div class="alert" role="status"><?= h($pesan) ?></div>
    <?php } ?>

    <div class="panel" style="margin-bottom:22px">
        <div class="panel-head"><h2>Tambah acara</h2></div>
        <div class="panel-body">
            <form method="POST">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="aksi" value="tambah">

                <div class="grid2">
                    <div class="field">
                        <label for="nama_acara">Nama acara</label>
                        <input id="nama_acara" type="text" name="nama_acara" class="input" maxlength="255" required>
                    </div>
                    <div class="grid2" style="gap:0 14px">
                        <div class="field">
                            <label for="tanggal_acara">Tanggal</label>
                            <input id="tanggal_acara" type="date" name="tanggal_acara" class="input" required>
                        </div>
                        <div class="field">
                            <label for="waktu">Waktu</label>
                            <input id="waktu" type="text" name="waktu" class="input" maxlength="50" placeholder="09.00 WIB">
                        </div>
                    </div>
                    <div class="field">
                        <label for="lokasi">Lokasi</label>
                        <input id="lokasi" type="text" name="lokasi" class="input" maxlength="255" placeholder="Aula Kampus">
                    </div>
                    <div class="field">
                        <label for="deskripsi">Deskripsi singkat</label>
                        <input id="deskripsi" type="text" name="deskripsi" class="input" maxlength="255">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Simpan acara</button>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Daftar acara</h2></div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>Acara</th><th>Tanggal</th><th>Waktu</th><th>Lokasi</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                <?php if (!$rows) { ?>
                    <tr><td colspan="6" class="empty">Belum ada acara.</td></tr>
                <?php } ?>
                <?php foreach ($rows as $r) { ?>
                    <tr>
                        <td>
                            <span class="judul"><?= h($r['nama_acara']) ?></span>
                            <?php if ($r['deskripsi'] !== null && $r['deskripsi'] !== '') { ?>
                                <span class="desc"><?= h($r['deskripsi']) ?></span>
                            <?php } ?>
                        </td>
                        <td><?= h(date('d-m-Y', strtotime($r['tanggal_acara']))) ?></td>
                        <td><?= h($r['waktu']) ?></td>
                        <td><?= h($r['lokasi']) ?></td>
                        <td>
                            <?php if ($r['tanggal_acara'] >= $hariIni) { ?>
                                <span class="badge b-akan">Akan datang</span>
                            <?php } else { ?>
                                <span class="badge b-lewat">Selesai</span>
                            <?php } ?>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Hapus acara ini?');">
                                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id_acara" value="<?= (int)$r['id_acara'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

</main>
</body>
</html>
