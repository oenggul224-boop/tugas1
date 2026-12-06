<?php

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_pengaduan_fasilitas_mahasiswa";

// Membuat koneksi
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set timezone Indonesia
date_default_timezone_set('Asia/Jakarta');

?>