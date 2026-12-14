<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

if(isset($_POST['simpan'])){

    $nama_pengaduan = mysqli_real_escape_string($conn, $_POST['nama_pengaduan']);
    $kategori       = mysqli_real_escape_string($conn, $_POST['kategori']);
    $penjelasan     = mysqli_real_escape_string($conn, $_POST['penjelasan']);

    $upload_file = "";

    if(isset($_FILES['upload_file']) && $_FILES['upload_file']['error'] == 0){

        $ext   = strtolower(pathinfo($_FILES['upload_file']['name'], PATHINFO_EXTENSION));
        $boleh = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];

        if(in_array($ext, $boleh) && $_FILES['upload_file']['size'] <= 5 * 1024 * 1024){

            $nama_file = time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;

            move_uploaded_file(
                $_FILES['upload_file']['tmp_name'],
                "uploads/" . $nama_file
            );

            $upload_file = $nama_file;
        }
    }

    $query = mysqli_query($conn,"
        INSERT INTO pengaduan
        (
            id_user,
            nama_pengaduan,
            penjelasan,
            kategori,
            status,
            upload_file
        )
        VALUES
        (
            '$id_user',
            '$nama_pengaduan',
            '$penjelasan',
            '$kategori',
            'Menunggu',
            '$upload_file'
        )
    ");

    if($query){
        echo "
        <script>
            alert('Pengaduan berhasil dikirim');
            window.location='pengajuan-laporan.php';
        </script>";
    }else{
        echo "
        <script>
            alert('Pengaduan gagal dikirim');
        </script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Buat Pengaduan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="row justify-content-center">

        <div class="col-md-8">

            <div class="card shadow">

                <div class="card-header bg-primary text-white">
                    <h4>Form Pengaduan Mahasiswa</h4>
                </div>

                <div class="card-body">

                    <form method="POST" enctype="multipart/form-data">

                        <!-- Nama Pengaduan -->
                        <div class="mb-3">

                            <label class="form-label">
                                Nama Pengaduan
                            </label>

                            <input
                                type="text"
                                name="nama_pengaduan"
                                class="form-control"
                                required>

                        </div>

                        <!-- Kategori -->
                        <div class="mb-3">

                            <label class="form-label">
                                Kategori
                            </label>

                            <select
                                name="kategori"
                                class="form-select"
                                required>

                                <option value="">
                                    -- Pilih Kategori --
                                </option>

                                <option value="Ruang Kelas">
                                    Ruang Kelas
                                </option>

                                <option value="Laboratorium">
                                    Laboratorium
                                </option>

                                <option value="WiFi">
                                    WiFi
                                </option>

                                <option value="Toilet">
                                    Toilet
                                </option>

                                <option value="Listrik">
                                    Listrik
                                </option>

                                <option value="AC">
                                    AC
                                </option>

                                <option value="Kursi dan Meja">
                                    Kursi dan Meja
                                </option>

                                <option value="Parkiran">
                                    Parkiran
                                </option>

                                <option value="Lainnya">
                                    Lainnya
                                </option>

                            </select>

                        </div>

                        <!-- Penjelasan -->
                        <div class="mb-3">

                            <label class="form-label">
                                Penjelasan
                            </label>

                            <textarea
                                name="penjelasan"
                                class="form-control"
                                rows="5"
                                required></textarea>

                        </div>

                        <!-- Upload -->
                        <div class="mb-3">

                            <label class="form-label">
                                Upload Bukti
                            </label>

                            <input
                                type="file"
                                name="upload_file"
                                class="form-control">

                        </div>

                        <!-- Status -->
                        <div class="mb-3">

                            <label class="form-label">
                                Status
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="Menunggu"
                                readonly>

                        </div>

                        <!-- AKSI -->
                        <div class="d-flex justify-content-between">

                            <a
                                href="pengajuan-laporan.php"
                                class="btn btn-secondary">
                                Kembali
                            </a>

                            <button
                                type="submit"
                                name="simpan"
                                class="btn btn-primary">
                                Simpan Pengaduan
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>