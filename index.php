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

    $id_pengaduan   = intval($_POST['id_pengaduan']);
    $nama_pengaduan = $_POST['nama_pengaduan'];
    $penjelasan     = $_POST['penjelasan'];
    $kategori       = $_POST['kategori'];
    $status         = $_POST['status'];
    $id_kelas       = intval($_POST['id_kelas'] ?? 0);
    $id_kelas       = $id_kelas > 0 ? $id_kelas : null;
    $alasan         = trim($_POST['alasan_penolakan'] ?? '');

    // Jika ditolak, alasan wajib diisi
    if($status === 'Ditolak' && $alasan === ''){
        echo "
        <script>
            alert('Alasan penolakan wajib diisi jika status Ditolak');
            window.history.back();
        </script>";
        exit;
    }

    // Jika bukan ditolak, kosongkan alasan
    if($status !== 'Ditolak'){
        $alasan = null;
    }

    $stmt = mysqli_prepare($conn, "
        UPDATE pengaduan
        SET
        nama_pengaduan=?,
        penjelasan=?,
        kategori=?,
        status=?,
        id_kelas=?,
        alasan_penolakan=?
        WHERE id_pengaduan=?
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "ssssisi",
        $nama_pengaduan,
        $penjelasan,
        $kategori,
        $status,
        $id_kelas,
        $alasan,
        $id_pengaduan
    );

    mysqli_stmt_execute($stmt);

    header("Location:index.php");
    exit;
}

// DATA
$data = mysqli_query($conn,"
    SELECT p.*, u.nama_lengkap, k.nama_kelas
    FROM pengaduan p
    JOIN users u
    ON p.id_user = u.id_user
    LEFT JOIN kelas k
    ON p.id_kelas = k.id_kelas
    ORDER BY p.id_pengaduan DESC
");

// DAFTAR KELAS (untuk dropdown di modal edit)
$kelas_rows = [];
$rk = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
while($k = mysqli_fetch_assoc($rk)){
    $kelas_rows[] = $k;
}

// RINGKASAN STATUS (untuk kartu statistik)
$ringkas = ['Menunggu'=>0,'Diproses'=>0,'Selesai'=>0,'Ditolak'=>0];
$rs = mysqli_query($conn, "SELECT status, COUNT(*) AS n FROM pengaduan GROUP BY status");
while($r = mysqli_fetch_assoc($rs)){
    if(isset($ringkas[$r['status']])) $ringkas[$r['status']] = (int)$r['n'];
}
$total = array_sum($ringkas);

$aktif = 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Admin - Pengaduan Fasilitas</title>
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
            <h1>Dashboard pengaduan</h1>
            <p>Tinjau laporan mahasiswa, ubah statusnya, dan beri alasan bila laporan ditolak.</p>
        </div>
        <div class="actions">
            <a href="export.php" class="btn">Ekspor CSV</a>
            <a href="kelola-acara.php" class="btn btn-primary">Kelola acara</a>
        </div>
    </div>

    <div class="stats">
        <div class="stat" style="--c:var(--blue-soft)"><span>Total laporan</span><strong><?= $total ?></strong></div>
        <div class="stat" style="--c:var(--warn)"><span>Menunggu</span><strong><?= $ringkas['Menunggu'] ?></strong></div>
        <div class="stat" style="--c:var(--info)"><span>Diproses</span><strong><?= $ringkas['Diproses'] ?></strong></div>
        <div class="stat" style="--c:var(--ok)"><span>Selesai</span><strong><?= $ringkas['Selesai'] ?></strong></div>
        <div class="stat" style="--c:var(--bad)"><span>Ditolak</span><strong><?= $ringkas['Ditolak'] ?></strong></div>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Data pengaduan mahasiswa</h2></div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>ID</th><th>Mahasiswa</th><th>Pengaduan</th><th>Kelas</th>
                    <th>Kategori</th><th>Status</th><th>File</th><th>Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php if(mysqli_num_rows($data) == 0){ ?>
                    <tr><td colspan="8" class="empty">Belum ada pengaduan masuk.</td></tr>
                <?php } ?>

                <?php
                $modal = '';
                while($row = mysqli_fetch_assoc($data)){
                    ob_start(); ?>
                <tr>
                    <td class="id">#<?= (int)$row['id_pengaduan']; ?></td>
                    <td><?= h($row['nama_lengkap']); ?></td>
                    <td>
                        <span class="judul"><?= h($row['nama_pengaduan']); ?></span>
                        <span class="desc"><?= h($row['penjelasan']); ?></span>
                    </td>
                    <td><?= !empty($row['nama_kelas']) ? h($row['nama_kelas']) : '<span class="muted">-</span>'; ?></td>
                    <td><span class="tag"><?= h($row['kategori']); ?></span></td>
                    <td>
                        <?= badge_status($row['status']); ?>
                        <?php if($row['status'] == "Ditolak" && !empty($row['alasan_penolakan'])){ ?>
                            <div class="reason"><b>Alasan</b><?= nl2br(h($row['alasan_penolakan'])); ?></div>
                        <?php } ?>
                    </td>
                    <td>
                        <?php if(!empty($row['upload_file'])){ ?>
                            <a href="uploads/<?= rawurlencode($row['upload_file']); ?>" target="_blank" class="btn btn-sm">Lihat file</a>
                        <?php } else { ?>
                            <span class="muted">Tidak ada</span>
                        <?php } ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button type="button" class="btn btn-sm" data-open="edit<?= (int)$row['id_pengaduan']; ?>">Edit</button>
                            <a href="index.php?hapus=<?= (int)$row['id_pengaduan']; ?>" class="btn btn-sm btn-danger"
                               onclick="return confirm('Yakin hapus data?')">Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php
                    echo ob_get_clean();
                    ob_start(); ?>
                <dialog id="edit<?= (int)$row['id_pengaduan']; ?>">
                    <form method="POST">
                        <div class="panel-head">
                            <h2>Edit pengaduan #<?= (int)$row['id_pengaduan']; ?></h2>
                            <button type="button" class="x" data-close aria-label="Tutup">&times;</button>
                        </div>
                        <div class="panel-body">
                            <input type="hidden" name="id_pengaduan" value="<?= (int)$row['id_pengaduan']; ?>">

                            <div class="field">
                                <label>Nama pengaduan</label>
                                <input type="text" name="nama_pengaduan" class="input" value="<?= h($row['nama_pengaduan']); ?>">
                            </div>
                            <div class="field">
                                <label>Penjelasan</label>
                                <textarea name="penjelasan" class="input"><?= h($row['penjelasan']); ?></textarea>
                            </div>
                            <div class="grid2">
                                <div class="field">
                                    <label>Kelas</label>
                                    <select name="id_kelas" class="input">
                                        <option value="">Pilih kelas</option>
                                        <?php foreach($kelas_rows as $k){ ?>
                                            <option value="<?= (int)$k['id_kelas']; ?>" <?= ($row['id_kelas'] == $k['id_kelas']) ? 'selected' : ''; ?>>
                                                <?= h($k['nama_kelas']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <label>Kategori</label>
                                    <input type="text" name="kategori" class="input" value="<?= h($row['kategori']); ?>">
                                </div>
                            </div>
                            <div class="field">
                                <label>Status</label>
                                <select name="status" class="input" onchange="toggleAlasan(<?= (int)$row['id_pengaduan']; ?>, this.value)">
                                    <?php foreach(['Menunggu','Diproses','Selesai','Ditolak'] as $st){ ?>
                                        <option value="<?= $st ?>" <?= ($row['status']==$st) ? 'selected' : ''; ?>><?= $st ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="field" id="alasanWrap<?= (int)$row['id_pengaduan']; ?>" style="<?= ($row['status']=='Ditolak') ? '' : 'display:none;'; ?>">
                                <label for="alasan<?= (int)$row['id_pengaduan']; ?>">Alasan penolakan <span class="req">*</span></label>
                                <textarea name="alasan_penolakan" id="alasan<?= (int)$row['id_pengaduan']; ?>" class="input" rows="3"
                                          placeholder="Jelaskan alasan laporan ini ditolak"
                                          <?= ($row['status']=='Ditolak') ? 'required' : ''; ?>><?= h($row['alasan_penolakan'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <div class="dlg-foot">
                            <button type="button" class="btn" data-close>Batal</button>
                            <button type="submit" name="update" class="btn btn-primary">Simpan perubahan</button>
                        </div>
                    </form>
                </dialog>
                <?php
                    $modal .= ob_get_clean();
                } ?>
                </tbody>
            </table>
        </div>
    </div>

    <?= $modal; ?>

</main>

<script src="assets/kampus.js"></script>
<script>
// Tampilkan kolom alasan hanya saat status = Ditolak
function toggleAlasan(id, status){
    var wrap = document.getElementById('alasanWrap' + id);
    var input = document.getElementById('alasan' + id);
    if(status === 'Ditolak'){ wrap.style.display = ''; input.required = true; }
    else { wrap.style.display = 'none'; input.required = false; }
}
</script>
</body>
</html>
