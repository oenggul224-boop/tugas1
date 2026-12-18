<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

/* DAFTAR KELAS */
$kelas_list = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");

if(isset($_POST['simpan'])){

    $nama_pengaduan = trim($_POST['nama_pengaduan']);
    $kategori       = $_POST['kategori'];
    $penjelasan     = trim($_POST['penjelasan']);
    $id_kelas       = intval($_POST['id_kelas'] ?? 0);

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

    if($id_kelas <= 0){

        echo "
        <script>
            alert('Silakan pilih kelas terlebih dahulu');
            window.history.back();
        </script>";
        exit;
    }

    $stmt = mysqli_prepare($conn, "
        INSERT INTO pengaduan
        (id_user, id_kelas, nama_pengaduan, penjelasan, kategori, status, upload_file)
        VALUES (?, ?, ?, ?, ?, 'Menunggu', ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iissss",
        $id_user,
        $id_kelas,
        $nama_pengaduan,
        $penjelasan,
        $kategori,
        $upload_file
    );

    $query = mysqli_stmt_execute($stmt);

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

$aktif = 'buat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Buat Pengaduan - Pengaduan Fasilitas</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Sora:wght@500;600&display=swap" rel="stylesheet">
<link href="assets/kampus.css" rel="stylesheet">
</head>
<body>
<?php include "nav.php"; ?>

<main class="wrap" style="max-width:820px">

    <div class="page-head">
        <div>
            <h1>Buat pengaduan</h1>
            <p>Jelaskan fasilitas yang bermasalah. Lampirkan foto atau PDF (maks. 5 MB) agar lebih cepat ditangani.</p>
        </div>
    </div>

    <div class="panel">
        <div class="panel-body">
            <form method="POST" enctype="multipart/form-data">

                <div class="field">
                    <label for="nama_pengaduan">Nama pengaduan</label>
                    <input id="nama_pengaduan" type="text" name="nama_pengaduan" class="input" placeholder="Contoh: Proyektor ruang 3.2 tidak menyala" required>
                </div>

                <div class="grid2">
                    <div class="field">
                        <label for="id_kelas">Kelas</label>
                        <select id="id_kelas" name="id_kelas" class="input" required>
                            <option value="">Pilih kelas</option>
                            <?php while($k = mysqli_fetch_assoc($kelas_list)){ ?>
                                <option value="<?= (int)$k['id_kelas']; ?>"><?= h($k['nama_kelas']); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="kategori">Kategori</label>
                        <select id="kategori" name="kategori" class="input" required>
                            <option value="">Pilih kategori</option>
                            <option value="Ruang Kelas">Ruang Kelas</option>
                            <option value="Laboratorium">Laboratorium</option>
                            <option value="WiFi">WiFi</option>
                            <option value="Toilet">Toilet</option>
                            <option value="Listrik">Listrik</option>
                            <option value="AC">AC</option>
                            <option value="Kursi dan Meja">Kursi dan Meja</option>
                            <option value="Parkiran">Parkiran</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="penjelasan">Penjelasan</label>
                    <textarea id="penjelasan" name="penjelasan" class="input" rows="5" placeholder="Apa yang rusak, di mana, dan sejak kapan?" required></textarea>
                </div>

                <div class="field">
                    <label for="upload_file">Bukti (opsional)</label>
                    <input id="upload_file" type="file" name="upload_file" class="input" accept=".jpg,.jpeg,.png,.gif,.pdf">
                </div>

                <div class="field">
                    <label>Status awal</label>
                    <input type="text" class="input" value="Menunggu" readonly>
                </div>

                <div class="actions" style="justify-content:space-between;margin-top:8px">
                    <a href="pengajuan-laporan.php" class="btn">Kembali</a>
                    <button type="submit" name="simpan" class="btn btn-primary">Kirim pengaduan</button>
                </div>

            </form>
        </div>
    </div>

</main>
</body>
</html>
