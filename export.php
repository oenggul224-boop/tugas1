<?php
session_start();
include "koneksi.php";

// 1. Cek Login & Role Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// 2. Set Header untuk Pengunduhan File CSV
$filename = "data_pengaduan_" . date('Y-m-d_H-i-s') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// 3. Buka Stream Output PHP
$output = fopen('php://output', 'w');

// BOM (Byte Order Mark) agar karakter UTF-8 terbaca dengan benar di Microsoft Excel
fputs($output, "\xEF\xBB\xBF");

// 4. Baris Header untuk CSV
fputcsv($output, [
    'ID Pengaduan',
    'Nama Mahasiswa',
    'Nama Pengaduan',
    'Penjelasan',
    'Kelas',
    'Kategori',
    'Status',
    'Alasan Penolakan',
    'Tanggal Pengaduan',
    'File Lampiran'
]);

// 5. Query Data Pengaduan
$query = mysqli_query($conn, "
    SELECT p.id_pengaduan, u.nama_lengkap, p.nama_pengaduan, p.penjelasan, 
           k.nama_kelas, p.kategori, p.status, p.alasan_penolakan,
           p.tanggal_pengaduan, p.upload_file
    FROM pengaduan p
    JOIN users u ON p.id_user = u.id_user
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    ORDER BY p.id_pengaduan DESC
");

// 6. Loop & tulis baris data ke CSV
while ($row = mysqli_fetch_assoc($query)) {
    fputcsv($output, [
        $row['id_pengaduan'],
        $row['nama_lengkap'],
        $row['nama_pengaduan'],
        $row['penjelasan'],
        $row['nama_kelas'] ?? '-',
        $row['kategori'],
        $row['status'],
        $row['alasan_penolakan'] ?? '',
        $row['tanggal_pengaduan'],
        !empty($row['upload_file']) ? $row['upload_file'] : 'Tidak Ada'
    ]);
}

// 7. Tutup Stream
fclose($output);
exit;
?>