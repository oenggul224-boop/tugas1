<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

/* HAPUS DATA */
if(isset($_GET['hapus'])){

    $id = intval($_GET['hapus']);

    mysqli_query($conn,"
        DELETE FROM pengaduan
        WHERE id_pengaduan='$id'
        AND id_user='$id_user'
    ");

    header("Location: pengajuan-laporan.php");
    exit;
}

/* TAMPILKAN DATA MILIK USER */
$data = mysqli_query($conn,"
    SELECT *
    FROM pengaduan
    WHERE id_user='$id_user'
    ORDER BY id_pengaduan DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Pengajuan Laporan Mahasiswa</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h1>Pengajuan Laporan Mahasiswa</h1>

        <div>

            <a href="buat-pengajuan-laporan.php"
               class="btn btn-primary">
                + Buat Pengaduan
            </a>

            <a href="logout.php"
               class="btn btn-danger">
                Logout
            </a>

        </div>

    </div>

    <div class="card shadow">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped align-middle">

                    <thead class="table-dark">

                    <tr>
                        <th>ID</th>
                        <th>Nama Pengaduan</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>File</th>
                        <th width="120">Aksi</th>
                    </tr>

                    </thead>

                    <tbody>

                    <?php if(mysqli_num_rows($data) > 0){ ?>

                        <?php while($row = mysqli_fetch_assoc($data)){ ?>

                            <tr>

                                <td>
                                    <?php echo $row['id_pengaduan']; ?>
                                </td>

                                <td>
                                    <strong>
                                        <?php echo $row['nama_pengaduan']; ?>
                                    </strong>
                                    <br>
                                    <?php echo $row['penjelasan']; ?>
                                </td>

                                <!-- KATEGORI -->
                                <td>
                                    <?php echo $row['kategori']; ?>
                                </td>

                                <!-- STATUS -->
                                <td>

                                    <?php
                                    if($row['status']=='Menunggu'){
                                        echo '<span class="badge bg-warning">Menunggu</span>';
                                    }
                                    elseif($row['status']=='Diproses'){
                                        echo '<span class="badge bg-info">Diproses</span>';
                                    }
                                    elseif($row['status']=='Selesai'){
                                        echo '<span class="badge bg-success">Selesai</span>';
                                    }
                                    elseif($row['status']=='Ditolak'){
                                        echo '<span class="badge bg-danger">Ditolak</span>';
                                    }
                                    ?>
                                </td>

                                <!-- FILE -->
                                <td>

                                    <?php if(!empty($row['upload_file'])) { ?>

                                        <a
                                            href="uploads/<?php echo $row['upload_file']; ?>"
                                            target="_blank"
                                            class="btn btn-info btn-sm">

                                            Lihat File

                                        </a>

                                    <?php } else { ?>

                                        <span class="text-muted">
                                            Tidak Ada File
                                        </span>

                                    <?php } ?>

                                </td>

                                <!-- AKSI -->
                                <td>

                                    <a
                                        href="pengajuan-laporan.php?hapus=<?php echo $row['id_pengaduan']; ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Yakin ingin menghapus data ini?')">

                                        Hapus

                                    </a>

                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>

                            <td colspan="6" class="text-center">

                                Belum ada pengaduan

                            </td>

                        </tr>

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