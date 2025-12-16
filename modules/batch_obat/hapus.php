<?php
// modules/batch_obat/hapus.php
require '../../cek_login.php';
require '../../config/koneksi.php';

if (isset($_GET['id'])) {
    $id_batch = (int)$_GET['id'];

    // Opsional: Cek apakah batch ini terkait dengan pengembalian_obat atau pengurangan_stok
    // Jika perlu, Anda bisa menambahkan logika pengecekan di sini
    // untuk mencegah penghapusan jika ada riwayat terkait.
    // Atau pastikan FK di DB sudah ON DELETE SET NULL/CASCADE agar data riwayat tidak hilang.

    $sql = "DELETE FROM batch_obat WHERE id_batch = ?";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_batch);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            header("Location: ../../obat.php?status=hapus_sukses");
            exit;
        } else {
            // Jika id_batch tidak ditemukan atau tidak ada baris yang terpengaruh
            header("Location: ../../obat.php?status=hapus_gagal");
            exit;
        }
    } else {
        // Jika query gagal dieksekusi
        header("Location: ../../obat.php?status=hapus_gagal_db");
        exit;
    }
} else {
    // Jika tidak ada id yang diberikan
    header("Location: ../../obat.php");
    exit;
}
?>