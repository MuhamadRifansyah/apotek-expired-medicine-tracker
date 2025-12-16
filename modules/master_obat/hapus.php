<?php
// modules/master_obat/hapus.php
require '../../cek_login.php';
require '../../config/koneksi.php';

if (isset($_GET['id'])) {
    $id_obat = (int)$_GET['id'];

    // Cek apakah ada batch_obat yang masih terhubung dengan master obat ini
    $sql_check_batches = "SELECT COUNT(id_batch) as total_batches FROM batch_obat WHERE id_obat = ?";
    $stmt_check = mysqli_prepare($koneksi, $sql_check_batches);
    mysqli_stmt_bind_param($stmt_check, "i", $id_obat);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);
    $data_check = mysqli_fetch_assoc($result_check);
    mysqli_stmt_close($stmt_check);

    if ($data_check['total_batches'] > 0) {
        // Jika masih ada batch_obat yang terhubung, tidak bisa dihapus
        header("Location: ../../master_obat.php?status=hapus_gagal_relasi");
        exit;
    }

    // Jika tidak ada batch_obat yang terhubung, lanjutkan penghapusan
    $sql = "DELETE FROM obat WHERE id_obat = ?";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_obat);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            header("Location: ../../master_obat.php?status=hapus_sukses");
            exit;
        } else {
            header("Location: ../../master_obat.php?status=hapus_gagal"); // Tidak ditemukan atau tidak terhapus
            exit;
        }
    } else {
        header("Location: ../../master_obat.php?status=hapus_gagal_db");
        exit;
    }
} else {
    header("Location: ../../master_obat.php");
    exit;
}
?>