<?php
// Wajib ada untuk memulai sesi dan proteksi
require '../../cek_login.php';
// Menghubungkan ke file koneksi
require '../../config/koneksi.php';

// Memeriksa apakah ID dikirim melalui URL (metode GET)
if (isset($_GET['id'])) {
    // Mengambil dan membersihkan ID
    $id_obat = (int)$_GET['id'];

    // Menyiapkan perintah SQL DELETE menggunakan prepared statement untuk keamanan
    $sql = "DELETE FROM obat WHERE id_obat = ?";
    $stmt = mysqli_prepare($koneksi, $sql);

    // Mengikat parameter ID ke statement
    // "i" berarti tipe datanya adalah integer
    mysqli_stmt_bind_param($stmt, "i", $id_obat);

    // Menjalankan statement
    if (mysqli_stmt_execute($stmt)) {
        // Jika penghapusan berhasil, arahkan kembali ke halaman obat dengan status sukses
        header("Location: ../../obat.php?status=hapus_sukses");
        exit;
    } else {
        // Jika gagal, arahkan kembali dengan status gagal (opsional)
        header("Location: ../../obat.php?status=hapus_gagal");
        exit;
    }
} else {
    // Jika tidak ada ID yang dikirim, kembalikan saja ke halaman utama obat
    header("Location: ../../obat.php");
    exit;
}
?>