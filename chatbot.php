<?php
// chatbot.php - Asisten pengaduan berbasis aturan (gratis, tanpa API eksternal)
// Membaca database langsung. Mahasiswa hanya melihat data miliknya, admin melihat semua.

session_start();
include "koneksi.php";
header('Content-Type: application/json; charset=utf-8');

function balas($teks, $kode = 200) {
    http_response_code($kode);
    echo json_encode(['jawaban' => $teks], JSON_UNESCAPED_UNICODE);
    exit;
}

$in    = json_decode(file_get_contents('php://input'), true);
$pesan = trim($in['pesan'] ?? '');
if ($pesan === '' || mb_strlen($pesan) > 200) {
    balas('Pertanyaan kosong atau terlalu panjang.', 400);
}
$p = mb_strtolower($pesan);

// ---------------------------------------------------------------
// ACARA MAHASISWA (info publik, bisa ditanya tamu maupun yang sudah login)
// "ada event apa?", "acara yang akan datang", "agenda kegiatan"
// ---------------------------------------------------------------
if (preg_match('/event|acara|kegiatan|seminar|lomba|workshop|agenda|kalender/u', $p)) {
    $hariIni = date('Y-m-d');
    $st = mysqli_prepare($conn,
        "SELECT nama_acara, tanggal_acara, waktu, lokasi, deskripsi
         FROM acara WHERE tanggal_acara >= ? ORDER BY tanggal_acara ASC LIMIT 5");
    mysqli_stmt_bind_param($st, 's', $hariIni);
    mysqli_stmt_execute($st);
    $acara = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);

    if (!$acara) {
        balas('Belum ada acara mahasiswa yang akan datang.');
    }
    $t = "Acara mahasiswa yang akan datang:\n";
    foreach ($acara as $a) {
        $t .= "\n- " . $a['nama_acara'] . "\n  " . date('d-m-Y', strtotime($a['tanggal_acara']));
        if ($a['waktu'] !== null && $a['waktu'] !== '')   $t .= ", " . $a['waktu'];
        if ($a['lokasi'] !== null && $a['lokasi'] !== '') $t .= " - " . $a['lokasi'];
        if ($a['deskripsi'] !== null && $a['deskripsi'] !== '') $t .= "\n  " . $a['deskripsi'];
    }
    balas($t);
}

// ---------------------------------------------------------------
// MODE TAMU (belum login, mis. di halaman login):
// hanya info umum dan angka agregat, tanpa data pengaduan pribadi.
// ---------------------------------------------------------------
if (!isset($_SESSION['id_user'])) {

    $_SESSION['cb_tamu'] = ($_SESSION['cb_tamu'] ?? 0) + 1;
    if ($_SESSION['cb_tamu'] > 50) {
        balas('Batas pertanyaan tercapai. Silakan login atau coba lagi nanti.', 429);
    }

    if (preg_match('/jumlah|total|berapa/u', $p)) {
        $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM pengaduan"));
        balas("Total pengaduan yang tercatat di sistem: " . $r['n']);
    }

    if (preg_match('/status|rekap|ringkasan/u', $p)) {
        $q = mysqli_query($conn, "SELECT status, COUNT(*) AS n FROM pengaduan GROUP BY status");
        $t = "Rekap status pengaduan:\n";
        while ($s = mysqli_fetch_assoc($q)) {
            $t .= "- {$s['status']}: {$s['n']}\n";
        }
        balas(trim($t));
    }

    if (preg_match('/cara|bagaimana|gimana|ajukan|membuat|buat/u', $p)) {
        balas("Cara membuat pengaduan:\n"
            . "1. Login sebagai mahasiswa.\n"
            . "2. Di halaman Pengajuan Laporan, klik + Buat Pengaduan.\n"
            . "3. Isi nama pengaduan, kategori, penjelasan, dan (opsional) unggah bukti.\n"
            . "4. Klik Simpan Pengaduan. Status awal: Menunggu.");
    }

    if (preg_match('/login|masuk|akun|password|daftar|lupa/u', $p)) {
        balas("Untuk masuk, gunakan akun yang terdaftar di sistem. "
            . "Jika belum punya akun atau lupa password, hubungi admin.");
    }

    balas("Halo! Saya asisten pengaduan fasilitas kampus.\n\n"
        . "Sebelum login, kamu bisa tanya:\n"
        . "- jumlah pengaduan\n"
        . "- rekap status\n"
        . "- cara membuat pengaduan\n"
        . "- cara login\n"
        . "- acara yang akan datang\n\n"
        . "Login dulu untuk melihat detail dan status pengaduanmu.");
}

$admin = (($_SESSION['role'] ?? '') === 'admin');
$uid   = (int)$_SESSION['id_user'];

/*
 * Menjalankan query dengan prepared statement.
 * {F} diganti filter akses: admin = semua data, mahasiswa = hanya miliknya.
 */
function data($conn, $admin, $uid, $sql, $tipe = '', $par = []) {
    $sql = str_replace('{F}', $admin ? '1=1' : 'p.id_user = ?', $sql);
    if (!$admin) {
        $tipe = 'i' . $tipe;
        array_unshift($par, $uid);
    }
    $st = mysqli_prepare($conn, $sql);
    if ($tipe !== '') {
        mysqli_stmt_bind_param($st, $tipe, ...$par);
    }
    mysqli_stmt_execute($st);
    return mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
}

function baris($r, $admin) {
    $s = "#{$r['id_pengaduan']} - {$r['nama_pengaduan']} ({$r['kategori']}) - {$r['status']}, "
       . substr($r['tanggal_pengaduan'], 0, 10);
    if ($admin && isset($r['nama_lengkap'])) {
        $s .= " - oleh " . $r['nama_lengkap'];
    }
    return $s;
}

function daftar($rows, $admin) {
    return implode("\n", array_map(function ($r) use ($admin) {
        return baris($r, $admin);
    }, $rows));
}

$SEL = "SELECT p.id_pengaduan, p.nama_pengaduan, p.kategori, p.status, p.tanggal_pengaduan, u.nama_lengkap
        FROM pengaduan p JOIN users u ON p.id_user = u.id_user";

// 1. Detail satu pengaduan: "detail pengaduan nomor 5"
if (preg_match('/(?:\bnomor|\bno\.?|\bid|#)\s*(\d+)/u', $p, $m)) {
    $r = data($conn, $admin, $uid,
        "SELECT p.*, u.nama_lengkap FROM pengaduan p JOIN users u ON p.id_user = u.id_user
         WHERE {F} AND p.id_pengaduan = ?", 'i', [(int)$m[1]]);
    if (!$r) {
        balas("Pengaduan #{$m[1]} tidak ditemukan.");
    }
    $r = $r[0];
    $teks = "Pengaduan #{$r['id_pengaduan']}\n"
          . "Judul: {$r['nama_pengaduan']}\n"
          . "Kategori: {$r['kategori']}\n"
          . "Status: {$r['status']}\n"
          . "Tanggal: {$r['tanggal_pengaduan']}\n"
          . "Penjelasan: {$r['penjelasan']}";
    if ($admin) {
        $teks .= "\nPelapor: {$r['nama_lengkap']}";
    }
    balas($teks);
}

// 2. Pencarian kata kunci: "cari wifi", "pengaduan tentang proyektor"
if (preg_match('/(?:cari|tentang|soal|terkait)\s+(.+)$/u', $p, $m)) {
    $kw = '%' . addcslashes(mb_substr(trim($m[1]), 0, 50), '%_') . '%';
    $rows = data($conn, $admin, $uid,
        "$SEL WHERE {F} AND (p.nama_pengaduan LIKE ? OR p.penjelasan LIKE ? OR p.kategori LIKE ?)
         ORDER BY p.id_pengaduan DESC LIMIT 10", 'sss', [$kw, $kw, $kw]);
    balas($rows ? "Hasil pencarian:\n" . daftar($rows, $admin) : "Tidak ada pengaduan yang cocok.");
}

// 3. Status: "yang masih menunggu", "pengaduan selesai", "rekap status"
$stat = data($conn, $admin, $uid,
    "SELECT p.status, COUNT(*) AS n FROM pengaduan p WHERE {F} GROUP BY p.status");
foreach ($stat as $s) {
    if ($s['status'] !== '' && preg_match('/\b' . preg_quote(mb_strtolower($s['status']), '/') . '\b/u', $p)) {
        $rows = data($conn, $admin, $uid,
            "$SEL WHERE {F} AND p.status = ? ORDER BY p.id_pengaduan DESC LIMIT 10", 's', [$s['status']]);
        balas("Pengaduan berstatus {$s['status']} ({$s['n']}):\n" . daftar($rows, $admin));
    }
}
if (preg_match('/status|rekap|ringkasan/u', $p)) {
    if (!$stat) {
        balas('Belum ada pengaduan.');
    }
    $t = "Rekap status:\n";
    foreach ($stat as $s) {
        $t .= "- {$s['status']}: {$s['n']}\n";
    }
    balas(trim($t));
}

// 4. Kategori: "kategori terbanyak", "pengaduan wifi"
$kat = data($conn, $admin, $uid,
    "SELECT p.kategori, COUNT(*) AS n FROM pengaduan p WHERE {F} GROUP BY p.kategori ORDER BY n DESC");
foreach ($kat as $k) {
    if ($k['kategori'] !== '' && preg_match('/\b' . preg_quote(mb_strtolower($k['kategori']), '/') . '\b/u', $p)) {
        $rows = data($conn, $admin, $uid,
            "$SEL WHERE {F} AND p.kategori = ? ORDER BY p.id_pengaduan DESC LIMIT 10", 's', [$k['kategori']]);
        balas("Pengaduan kategori {$k['kategori']} ({$k['n']}):\n" . daftar($rows, $admin));
    }
}
if (strpos($p, 'kategori') !== false) {
    if (!$kat) {
        balas('Belum ada pengaduan.');
    }
    $t = "Jumlah per kategori:\n";
    foreach ($kat as $k) {
        $t .= "- {$k['kategori']}: {$k['n']}\n";
    }
    balas(trim($t));
}

// 5. Jumlah total
if (preg_match('/jumlah|total|berapa/u', $p)) {
    $r = data($conn, $admin, $uid, "SELECT COUNT(*) AS n FROM pengaduan p WHERE {F}");
    balas("Total pengaduan " . ($admin ? "di sistem" : "milikmu") . ": " . $r[0]['n']);
}

// 6. Terbaru
if (preg_match('/terbaru|terakhir|baru/u', $p)) {
    $rows = data($conn, $admin, $uid, "$SEL WHERE {F} ORDER BY p.id_pengaduan DESC LIMIT 5");
    balas($rows ? "5 pengaduan terbaru:\n" . daftar($rows, $admin) : 'Belum ada pengaduan.');
}

// 7. Cara membuat pengaduan
if (preg_match('/cara|bagaimana|gimana|ajukan|membuat|buat/u', $p)) {
    balas("Cara membuat pengaduan:\n"
        . "1. Login sebagai mahasiswa.\n"
        . "2. Di halaman Pengajuan Laporan, klik + Buat Pengaduan.\n"
        . "3. Isi nama pengaduan, kategori, penjelasan, dan (opsional) unggah bukti.\n"
        . "4. Klik Simpan Pengaduan. Status awal: Menunggu.");
}

// Bawaan: sapaan / menu bantuan
$menu = "Kamu bisa tanya, misalnya:\n"
      . "- jumlah pengaduan\n"
      . "- rekap status\n"
      . "- pengaduan yang masih menunggu\n"
      . "- kategori terbanyak\n"
      . "- pengaduan wifi\n"
      . "- cari proyektor\n"
      . "- pengaduan terbaru\n"
      . "- detail pengaduan nomor 3\n"
      . "- cara membuat pengaduan\n"
      . "- acara yang akan datang";
$sapa = preg_match('/\b(halo|hai|hi|bantuan|help|menu)\b/u', $p);
balas(($sapa ? "Halo! Saya asisten pengaduan." : "Maaf, saya belum paham pertanyaanmu.") . "\n\n" . $menu);
