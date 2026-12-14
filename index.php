<?php
session_start();
include "koneksi.php";

// CEK LOGIN ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// HAPUS DATA
if(isset($_GET['hapus'])){

    $id = intval($_GET['hapus']);

    mysqli_query($conn,"
        DELETE FROM pengaduan
        WHERE id_pengaduan='$id'
    ");

    header("Location:index.php");
    exit;
}

// UPDATE DATA
if(isset($_POST['update'])){

    $id_pengaduan   = $_POST['id_pengaduan'];
    $nama_pengaduan = $_POST['nama_pengaduan'];
    $penjelasan     = $_POST['penjelasan'];
    $kategori       = $_POST['kategori'];
    $status         = $_POST['status'];

    mysqli_query($conn,"
        UPDATE pengaduan
        SET
        nama_pengaduan='$nama_pengaduan',
        penjelasan='$penjelasan',
        kategori='$kategori',
        status='$status'
        WHERE id_pengaduan='$id_pengaduan'
    ");

    header("Location:index.php");
    exit;
}

// DATA
$data = mysqli_query($conn,"
    SELECT p.*, u.nama_lengkap
    FROM pengaduan p
    JOIN users u
    ON p.id_user = u.id_user
    ORDER BY p.id_pengaduan DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Dashboard Admin</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>
<body class="bg-light">

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Dashboard Admin</h2>
    <div>
        <!-- Tombol Export CSV -->
        <a href="export.php" class="btn btn-success me-2">
            Export CSV
        </a>
        <a href="logout.php" class="btn btn-danger">
            Logout
        </a>
    </div>
</div>

    <div class="card shadow">

        <div class="card-header bg-primary text-white">
            Data Pengaduan Mahasiswa
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Mahasiswa</th>
                        <th>Nama Pengaduan</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>File</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php while($row = mysqli_fetch_assoc($data)){ ?>

                    <tr>

                        <td><?= $row['id_pengaduan']; ?></td>

                        <td><?= $row['nama_lengkap']; ?></td>

                        <td>
                            <strong><?= $row['nama_pengaduan']; ?></strong>
                            <br>
                            <?= $row['penjelasan']; ?>
                        </td>

                        <td><?= $row['kategori']; ?></td>

                        <td>

                            <?php

                            if($row['status'] == "Menunggu"){
                                echo '<span class="badge bg-warning">Menunggu</span>';
                            }
                            elseif($row['status'] == "Diproses"){
                                echo '<span class="badge bg-info">Diproses</span>';
                            }
                            elseif($row['status'] == "Selesai"){
                                echo '<span class="badge bg-success">Selesai</span>';
                            }
                            elseif($row['status'] == "Ditolak"){
                                echo '<span class="badge bg-danger">Ditolak</span>';
                            }

                            ?>

                        </td>

                        <td>

                            <?php if(!empty($row['upload_file'])){ ?>

                                <a
                                    href="uploads/<?= $row['upload_file']; ?>"
                                    target="_blank"
                                    class="btn btn-info btn-sm">
                                    Lihat File
                                </a>

                            <?php } else { ?>

                                <span class="text-muted">
                                    Tidak Ada
                                </span>

                            <?php } ?>

                        </td>

                        <td>

                            <button
                                class="btn btn-warning btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#edit<?= $row['id_pengaduan']; ?>">
                                Edit
                            </button>

                            <a
                                href="index.php?hapus=<?= $row['id_pengaduan']; ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Yakin hapus data?')">
                                Hapus
                            </a>

                        </td>

                    </tr>

                    <!-- MODAL EDIT -->
                    <div
                        class="modal fade"
                        id="edit<?= $row['id_pengaduan']; ?>"
                        tabindex="-1">

                        <div class="modal-dialog">

                            <div class="modal-content">

                                <form method="POST">

                                    <div class="modal-header">

                                        <h5 class="modal-title">
                                            Edit Pengaduan
                                        </h5>

                                        <button
                                            type="button"
                                            class="btn-close"
                                            data-bs-dismiss="modal">
                                        </button>

                                    </div>

                                    <div class="modal-body">

                                        <input
                                            type="hidden"
                                            name="id_pengaduan"
                                            value="<?= $row['id_pengaduan']; ?>">

                                        <div class="mb-3">

                                            <label>Nama Pengaduan</label>

                                            <input
                                                type="text"
                                                name="nama_pengaduan"
                                                class="form-control"
                                                value="<?= $row['nama_pengaduan']; ?>">

                                        </div>

                                        <div class="mb-3">

                                            <label>Penjelasan</label>

                                            <textarea
                                                name="penjelasan"
                                                class="form-control"><?= $row['penjelasan']; ?></textarea>

                                        </div>

                                        <div class="mb-3">

                                            <label>Kategori</label>

                                            <input
                                                type="text"
                                                name="kategori"
                                                class="form-control"
                                                value="<?= $row['kategori']; ?>">

                                        </div>

                                        <div class="mb-3">

                                            <label>Status</label>

                                            <select
                                                name="status"
                                                class="form-select">

                                                <option value="Menunggu" <?= ($row['status']=="Menunggu") ? 'selected' : ''; ?>>
                                                    Menunggu
                                                </option>

                                                <option value="Diproses" <?= ($row['status']=="Diproses") ? 'selected' : ''; ?>>
                                                    Diproses
                                                </option>

                                                <option value="Selesai" <?= ($row['status']=="Selesai") ? 'selected' : ''; ?>>
                                                    Selesai
                                                </option>

                                                <option value="Ditolak" <?= ($row['status']=="Ditolak") ? 'selected' : ''; ?>>
                                                    Ditolak
                                                </option>

                                            </select>

                                        </div>

                                    </div>

                                    <div class="modal-footer">

                                        <button
                                            type="button"
                                            class="btn btn-secondary"
                                            data-bs-dismiss="modal">
                                            Batal
                                        </button>

                                        <button
                                            type="submit"
                                            name="update"
                                            class="btn btn-success">
                                            Update
                                        </button>

                                    </div>

                                </form>

                            </div>

                        </div>

                    </div>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php include "chatbot-widget.php"; ?>

</body>
</html>