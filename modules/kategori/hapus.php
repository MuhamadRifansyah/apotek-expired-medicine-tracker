<?php
// Wajib ada untuk memulai sesi dan proteksi
require '../../cek_login.php';
// Menghubungkan ke file koneksi dan BASE_URL
require '../../config/koneksi.php';

// Memeriksa apakah nama kategori dikirim melalui URL (metode GET)
if (isset($_GET['kategori'])) {
    // Mengambil nama kategori dari URL
    $kategori = $_GET['kategori'];

    // Menyiapkan perintah SQL DELETE menggunakan prepared statement
    $sql = "DELETE FROM kategori_obat WHERE kategori = ?";
    $stmt = mysqli_prepare($koneksi, $sql);

    // Mengikat parameter kategori ke statement
    // "s" berarti tipe datanya adalah string
    mysqli_stmt_bind_param($stmt, "s", $kategori);

    // Menjalankan statement
    if (mysqli_stmt_execute($stmt)) {
        // Jika penghapusan berhasil, periksa apakah ada baris yang terpengaruh
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            // Arahkan kembali ke halaman kategori dengan status sukses
            header("Location: /Apotek/kategori.php?status=hapus_sukses");
            exit;
        } else {
            // Jika tidak ada baris yang terhapus (misal, kategori tidak ditemukan)
            header("Location: /Apotek/kategori.php?status=hapus_gagal");
            exit;
        }
    } else {
        // Jika query gagal dieksekusi
        header("Location: /Apotek/kategori.php?status=hapus_gagal");
        exit;
    }
} else {
    // Jika tidak ada nama kategori yang dikirim, kembalikan saja ke halaman utama kategori
    header("Location: /Apotek/kategori.php");
    exit;
}
?>