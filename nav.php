<?php
// nav.php - topbar bersama. Set $aktif sebelum include: 'dashboard' | 'acara' | 'laporan'
if (!function_exists('h')) {
    function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
$aktif    = $aktif ?? '';
$namaUser = $_SESSION['nama'] ?? 'Pengguna';
$peran    = $_SESSION['role'] ?? '';
$inisial  = strtoupper(mb_substr(trim($namaUser), 0, 1));
?>
<header class="topbar">
    <a class="brand" href="<?= $peran === 'admin' ? 'index.php' : 'pengajuan-laporan.php' ?>">
        <img src="assets/logo-nusa-mandiri.png" alt="Logo Universitas Nusa Mandiri">
        <span><b>Pengaduan Fasilitas</b><small>Universitas Nusa Mandiri</small></span>
    </a>
    <nav class="nav" aria-label="Menu utama">
        <?php if ($peran === 'admin') { ?>
            <a href="index.php" class="<?= $aktif === 'dashboard' ? 'on' : '' ?>">Dashboard</a>
            <a href="kelola-acara.php" class="<?= $aktif === 'acara' ? 'on' : '' ?>">Acara</a>
        <?php } else { ?>
            <a href="pengajuan-laporan.php" class="<?= $aktif === 'laporan' ? 'on' : '' ?>">Laporan saya</a>
            <a href="buat-pengajuan-laporan.php" class="<?= $aktif === 'buat' ? 'on' : '' ?>">Buat pengaduan</a>
        <?php } ?>
        <div class="user">
            <div class="avatar"><?= h($inisial) ?></div>
            <span><?= h($namaUser) ?></span>
            <a href="logout.php">Keluar</a>
        </div>
    </nav>
</header>
