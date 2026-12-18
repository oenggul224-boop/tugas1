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
    SELECT p.*, k.nama_kelas
    FROM pengaduan p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE p.id_user='$id_user'
    ORDER BY p.id_pengaduan DESC
");

$aktif = 'laporan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Saya - Pengaduan Fasilitas</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Sora:wght@500;600&display=swap" rel="stylesheet">
<link href="assets/kampus.css" rel="stylesheet">
</head>
<body>
<?php include "nav.php"; ?>
<?php
function badge_status($s){
    $k = strtolower($s);
    return '<span class="badge b-'.h($k).'">'.h($s).'</span>';
}
?>

<main class="wrap">

    <div class="page-head">
        <div>
            <h1>Laporan saya</h1>
            <p>Semua pengaduan yang pernah kamu kirim beserta status terbarunya.</p>
        </div>
        <div class="actions">
            <a href="buat-pengajuan-laporan.php" class="btn btn-primary">Buat pengaduan</a>
        </div>
    </div>

    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>ID</th><th>Pengaduan</th><th>Kelas</th><th>Kategori</th><th>Status</th><th>File</th><th>Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php if(mysqli_num_rows($data) > 0){ ?>
                    <?php while($row = mysqli_fetch_assoc($data)){ ?>
                    <tr>
                        <td class="id">#<?= (int)$row['id_pengaduan']; ?></td>
                        <td>
                            <span class="judul"><?= h($row['nama_pengaduan']); ?></span>
                            <span class="desc"><?= h($row['penjelasan']); ?></span>
                        </td>
                        <td><?= !empty($row['nama_kelas']) ? h($row['nama_kelas']) : '<span class="muted">-</span>'; ?></td>
                        <td><span class="tag"><?= h($row['kategori']); ?></span></td>
                        <td>
                            <?= badge_status($row['status']); ?>
                            <?php if($row['status']=='Ditolak'){
                                $alasan = !empty($row['alasan_penolakan']) ? $row['alasan_penolakan'] : 'Tidak ada keterangan dari admin.'; ?>
                                <div class="reason"><b>Alasan penolakan</b><?= nl2br(h($alasan)); ?></div>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if(!empty($row['upload_file'])) { ?>
                                <a href="uploads/<?= rawurlencode($row['upload_file']); ?>" target="_blank" class="btn btn-sm">Lihat file</a>
                            <?php } else { ?>
                                <span class="muted">Tidak ada</span>
                            <?php } ?>
                        </td>
                        <td>
                            <a href="pengajuan-laporan.php?hapus=<?= (int)$row['id_pengaduan']; ?>" class="btn btn-sm btn-danger"
                               onclick="return confirm('Yakin ingin menghapus data ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr><td colspan="7" class="empty">Belum ada pengaduan. Tekan "Buat pengaduan" untuk melapor.</td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php include "chatbot-widget.php"; ?>
</body>
</html>
