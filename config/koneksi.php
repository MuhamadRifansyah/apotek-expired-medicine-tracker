<?php

// Konfigurasi koneksi database
$host     = "localhost";    // Nama host server database, biasanya "localhost"
$user     = "root";         // Username database, default XAMPP adalah "root"
$pass     = "";             // Password database, default XAMPP kosong
$db       = "db_apotek";    // Nama database yang Anda buat

// Membuat koneksi ke database
$koneksi = mysqli_connect($host, $user, $pass, $db);

// Memeriksa apakah koneksi berhasil atau gagal
if (!$koneksi) {
    // Jika koneksi gagal, hentikan eksekusi script dan tampilkan pesan error
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

?>