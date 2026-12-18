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

    if (preg_match('/\bkelas\b/u', str_replace('ruang kelas', '', $p))) {
        $kl = mysqli_fetch_all(mysqli_query($conn, "SELECT nama_kelas FROM kelas ORDER BY nama_kelas ASC"), MYSQLI_ASSOC);
        if (!$kl) {
            balas('Belum ada data kelas.');
        }
        $t = "Pilihan kelas pada form pengaduan:\n";
        foreach ($kl as $k) {
            $t .= "- {$k['nama_kelas']}\n";
        }
        balas(trim($t));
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
            . "3. Isi nama pengaduan, pilih kelas dan kategori, tulis penjelasan, dan (opsional) unggah bukti.\n"
            . "4. Klik Simpan Pengaduan. Status awal: Menunggu.\n"
            . "5. Jika laporan ditolak, alasan penolakan tampil di halaman Pengajuan Laporan.");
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
        . "- daftar kelas\n"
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
    if (!empty($r['nama_kelas'])) {
        $s .= " - kelas " . $r['nama_kelas'];
    }
    if ($admin && isset($r['nama_lengkap'])) {
        $s .= " - oleh " . $r['nama_lengkap'];
    }
    if (($r['status'] ?? '') === 'Ditolak') {
        $s .= "\n  Alasan ditolak: " . (!empty($r['alasan_penolakan']) ? $r['alasan_penolakan'] : 'tidak ada keterangan');
    }
    return $s;
}

function daftar($rows, $admin) {
    return implode("\n", array_map(function ($r) use ($admin) {
        return baris($r, $admin);
    }, $rows));
}

$SEL = "SELECT p.id_pengaduan, p.nama_pengaduan, p.kategori, p.status, p.tanggal_pengaduan,
               p.alasan_penolakan, u.nama_lengkap, k.nama_kelas
        FROM pengaduan p
        JOIN users u ON p.id_user = u.id_user
        LEFT JOIN kelas k ON p.id_kelas = k.id_kelas";

// 1. Detail satu pengaduan: "detail pengaduan nomor 5"
if (preg_match('/(?:\bnomor|\bno\.?|\bid|#)\s*(\d+)/u', $p, $m)) {
    $r = data($conn, $admin, $uid,
        "SELECT p.*, u.nama_lengkap, k.nama_kelas
         FROM pengaduan p
         JOIN users u ON p.id_user = u.id_user
         LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
         WHERE {F} AND p.id_pengaduan = ?", 'i', [(int)$m[1]]);
    if (!$r) {
        balas("Pengaduan #{$m[1]} tidak ditemukan.");
    }
    $r = $r[0];
    $teks = "Pengaduan #{$r['id_pengaduan']}\n"
          . "Judul: {$r['nama_pengaduan']}\n"
          . "Kelas: " . (!empty($r['nama_kelas']) ? $r['nama_kelas'] : '-') . "\n"
          . "Kategori: {$r['kategori']}\n"
          . "Status: {$r['status']}\n"
          . "Tanggal: {$r['tanggal_pengaduan']}\n"
          . "Penjelasan: {$r['penjelasan']}";
    if ($r['status'] === 'Ditolak') {
        $teks .= "\nAlasan penolakan: " . (!empty($r['alasan_penolakan']) ? $r['alasan_penolakan'] : 'tidak ada keterangan dari admin');
    }
    if ($admin) {
        $teks .= "\nPelapor: {$r['nama_lengkap']}";
    }
    balas($teks);
}

// 1b. Pengaduan per kelas: "pengaduan kelas TI-1A", "ti 2b"
$daftarKelas = mysqli_fetch_all(
    mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC"), MYSQLI_ASSOC);
$norm = function ($x) {
    return preg_replace('/[^a-z0-9]/u', '', mb_strtolower($x));
};
$pn = $norm($p);
foreach ($daftarKelas as $k) {
    $nk = $norm($k['nama_kelas']);
    if ($nk !== '' && strpos($pn, $nk) !== false) {
        $rows = data($conn, $admin, $uid,
            "$SEL WHERE {F} AND p.id_kelas = ? ORDER BY p.id_pengaduan DESC LIMIT 10", 'i', [(int)$k['id_kelas']]);
        balas($rows
            ? "Pengaduan kelas {$k['nama_kelas']}:\n" . daftar($rows, $admin)
            : "Belum ada pengaduan dari kelas {$k['nama_kelas']}.");
    }
}

// 2. Pencarian kata kunci: "cari wifi", "pengaduan tentang proyektor"
if (preg_match('/(?:cari|tentang|soal|terkait)\s+(.+)$/u', $p, $m)) {
    $kw = '%' . addcslashes(mb_substr(trim($m[1]), 0, 50), '%_') . '%';
    $rows = data($conn, $admin, $uid,
        "$SEL WHERE {F} AND (p.nama_pengaduan LIKE ? OR p.penjelasan LIKE ? OR p.kategori LIKE ?)
         ORDER BY p.id_pengaduan DESC LIMIT 10", 'sss', [$kw, $kw, $kw]);
    balas($rows ? "Hasil pencarian:\n" . daftar($rows, $admin) : "Tidak ada pengaduan yang cocok.");
}

// 2b. Alasan penolakan: "kenapa ditolak", "alasan penolakan", "pengaduan ditolak"
if (preg_match('/alasan|penolakan|ditolak|tolak/u', $p)) {
    $rows = data($conn, $admin, $uid,
        "$SEL WHERE {F} AND p.status = 'Ditolak' ORDER BY p.id_pengaduan DESC LIMIT 10");
    balas($rows
        ? "Pengaduan yang ditolak beserta alasannya:\n" . daftar($rows, $admin)
        : "Tidak ada pengaduan yang ditolak.");
}

// 2c. Kelas: "daftar kelas", "rekap per kelas", "kelas terbanyak"
//     ("ruang kelas" adalah kategori, bukan kelas, jadi diabaikan di sini)
if (preg_match('/\bkelas\b/u', str_replace('ruang kelas', '', $p))) {
    if (preg_match('/daftar|pilihan|apa saja|tersedia/u', $p)) {
        if (!$daftarKelas) {
            balas('Belum ada data kelas.');
        }
        $t = "Pilihan kelas pada form pengaduan:\n";
        foreach ($daftarKelas as $k) {
            $t .= "- {$k['nama_kelas']}\n";
        }
        balas(trim($t));
    }
    $kls = data($conn, $admin, $uid,
        "SELECT k.nama_kelas, COUNT(*) AS n
         FROM pengaduan p LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
         WHERE {F} GROUP BY k.nama_kelas ORDER BY n DESC");
    if (!$kls) {
        balas('Belum ada pengaduan.');
    }
    $nm = function ($r) {
        return $r['nama_kelas'] !== null ? $r['nama_kelas'] : 'Tanpa kelas';
    };
    if (preg_match('/terbanyak|paling banyak|tertinggi|sering/u', $p)) {
        balas("Kelas dengan pengaduan terbanyak: " . $nm($kls[0]) . " ({$kls[0]['n']} pengaduan).");
    }
    $t = "Jumlah pengaduan per kelas:\n";
    foreach ($kls as $r) {
        $t .= "- " . $nm($r) . ": {$r['n']}\n";
    }
    balas(trim($t));
}

// 3. Status: "yang masih menunggu", "pengaduan selesai", "rekap status"
$stat = data($conn, $admin, $uid,
    "SELECT p.status, COUNT(*) AS n FROM pengaduan p WHERE {F} GROUP BY p.status");
$statMap = [];
foreach ($stat as $x) {
    $statMap[$x['status']] = (int)$x['n'];
}
$semuaStatus = ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];
foreach ($semuaStatus as $nama) {
    if (preg_match('/\b' . preg_quote(mb_strtolower($nama), '/') . '\b/u', $p)) {
        $n = $statMap[$nama] ?? 0;
        if ($n === 0) {
            balas("Tidak ada pengaduan berstatus $nama.");
        }
        $rows = data($conn, $admin, $uid,
            "$SEL WHERE {F} AND p.status = ? ORDER BY p.id_pengaduan DESC LIMIT 10", 's', [$nama]);
        balas("Pengaduan berstatus $nama ($n):\n" . daftar($rows, $admin));
    }
}
if (preg_match('/status|rekap|ringkasan/u', $p)) {
    if (!$statMap) {
        balas('Belum ada pengaduan.');
    }
    $t = "Rekap status:\n";
    foreach ($semuaStatus as $nama) {
        $t .= "- $nama: " . ($statMap[$nama] ?? 0) . "\n";
    }
    balas(trim($t));
}

// 4. Kategori: "kategori terbanyak", "pengaduan wifi", "pengaduan toilet"
$kat = data($conn, $admin, $uid,
    "SELECT p.kategori, COUNT(*) AS n FROM pengaduan p WHERE {F} GROUP BY p.kategori ORDER BY n DESC");
$katMap = [];
foreach ($kat as $x) {
    $katMap[$x['kategori']] = (int)$x['n'];
}
$polaKategori = [
    'Ruang Kelas'    => 'ruang kelas',
    'Laboratorium'   => 'laboratorium|lab',
    'WiFi'           => 'wifi|wi-fi',
    'Toilet'         => 'toilet',
    'Listrik'        => 'listrik',
    'AC'             => 'ac',
    'Kursi dan Meja' => 'kursi|meja',
    'Parkiran'       => 'parkiran|parkir',
    'Lainnya'        => 'lainnya',
];
foreach ($polaKategori as $nama => $pola) {
    if (preg_match('/\b(?:' . $pola . ')\b/u', $p)) {
        $n = $katMap[$nama] ?? 0;
        if ($n === 0) {
            balas("Belum ada pengaduan kategori $nama.");
        }
        $rows = data($conn, $admin, $uid,
            "$SEL WHERE {F} AND p.kategori = ? ORDER BY p.id_pengaduan DESC LIMIT 10", 's', [$nama]);
        balas("Pengaduan kategori $nama ($n):\n" . daftar($rows, $admin));
    }
}
if (strpos($p, 'kategori') !== false) {
    if (!$kat) {
        balas('Belum ada pengaduan.');
    }
    if (preg_match('/terbanyak|paling banyak|tertinggi|sering/u', $p)) {
        balas("Kategori terbanyak: {$kat[0]['kategori']} ({$kat[0]['n']} pengaduan).");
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
        . "3. Isi nama pengaduan, pilih kelas dan kategori, tulis penjelasan, dan (opsional) unggah bukti.\n"
        . "4. Klik Simpan Pengaduan. Status awal: Menunggu.\n"
        . "5. Jika laporan ditolak, alasan penolakan tampil di halaman Pengajuan Laporan.");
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
      . "- pengaduan yang ditolak (alasan penolakan)\n"
      . "- daftar kelas\n"
      . "- pengaduan kelas TI-1A\n"
      . "- rekap per kelas\n"
      . "- cara membuat pengaduan\n"
      . "- acara yang akan datang";
$sapa = preg_match('/\b(halo|hai|hi|bantuan|help|menu)\b/u', $p);
balas(($sapa ? "Halo! Saya asisten pengaduan." : "Maaf, saya belum paham pertanyaanmu.") . "\n\n" . $menu);
