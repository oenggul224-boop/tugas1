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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Acara Mahasiswa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Kelola Acara Mahasiswa</h4>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Kembali ke Dashboard</a>
    </div>

    <?php if ($pesan !== '') { ?>
        <div class="alert alert-info"><?= h($pesan) ?></div>
    <?php } ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header">Tambah Acara</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="aksi" value="tambah">

                <div class="col-md-6">
                    <label class="form-label">Nama Acara</label>
                    <input type="text" name="nama_acara" class="form-control" maxlength="255" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal_acara" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Waktu</label>
                    <input type="text" name="waktu" class="form-control" maxlength="50" placeholder="09.00 WIB">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Lokasi</label>
                    <input type="text" name="lokasi" class="form-control" maxlength="255" placeholder="Aula Kampus">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Deskripsi singkat</label>
                    <input type="text" name="deskripsi" class="form-control" maxlength="255">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Simpan Acara</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">Daftar Acara</div>
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Acara</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows) { ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada acara.</td></tr>
                <?php } ?>
                <?php foreach ($rows as $r) { ?>
                    <tr>
                        <td>
                            <?= h($r['nama_acara']) ?>
                            <?php if ($r['deskripsi'] !== null && $r['deskripsi'] !== '') { ?>
                                <div class="small text-muted"><?= h($r['deskripsi']) ?></div>
                            <?php } ?>
                        </td>
                        <td><?= h(date('d-m-Y', strtotime($r['tanggal_acara']))) ?></td>
                        <td><?= h($r['waktu']) ?></td>
                        <td><?= h($r['lokasi']) ?></td>
                        <td>
                            <?php if ($r['tanggal_acara'] >= $hariIni) { ?>
                                <span class="badge bg-success">Akan datang</span>
                            <?php } else { ?>
                                <span class="badge bg-secondary">Selesai</span>
                            <?php } ?>
                        </td>
                        <td class="text-end">
                            <form method="POST" onsubmit="return confirm('Hapus acara ini?');">
                                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id_acara" value="<?= (int)$r['id_acara'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
