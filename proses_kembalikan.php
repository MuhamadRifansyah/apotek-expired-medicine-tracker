<?php
// proses_kembalikan.php
require 'cek_login.php';
require 'config/koneksi.php';

if (isset($_GET['id'])) {
    $id_pengembalian = (int)$_GET['id'];

    // Ambil data pengembalian obat dari tabel pengembalian_obat
    // Termasuk id_batch dan stok yang dicatat saat kadaluarsa
    $sql_get_data = "SELECT id_batch, stok FROM pengembalian_obat WHERE id_pengembalian = ?";
    $stmt_get_data = mysqli_prepare($koneksi, $sql_get_data);
    mysqli_stmt_bind_param($stmt_get_data, "i", $id_pengembalian);
    mysqli_stmt_execute($stmt_get_data);
    $result_get_data = mysqli_stmt_get_result($stmt_get_data);
    $data_pengembalian = mysqli_fetch_assoc($result_get_data);
    mysqli_stmt_close($stmt_get_data);

    if ($data_pengembalian) {
        $id_batch = $data_pengembalian['id_batch'];
        $stok_kadaluarsa = $data_pengembalian['stok']; // Stok yang dicatat di pengembalian_obat

        // Mulai transaksi untuk memastikan konsistensi data
        mysqli_begin_transaction($koneksi);
        $success = true;

        try {
            // 1. Update status di tabel pengembalian_obat menjadi 'Sudah Dikembalikan'
            $sql_update_pengembalian = "UPDATE pengembalian_obat SET status = 'Sudah Dikembalikan', tanggal_kembali = NOW() WHERE id_pengembalian = ?";
            $stmt_update_pengembalian = mysqli_prepare($koneksi, $sql_update_pengembalian);
            mysqli_stmt_bind_param($stmt_update_pengembalian, "i", $id_pengembalian);
            if (!mysqli_stmt_execute($stmt_update_pengembalian)) {
                $success = false;
                error_log("Error update status pengembalian: " . mysqli_stmt_error($stmt_update_pengembalian));
            }
            mysqli_stmt_close($stmt_update_pengembalian);

            // 2. Update status di tabel batch_obat menjadi 'Dikembalikan'
            // Ini akan membuat batch tersebut tidak lagi Aman/Mendekati/Kadaluarsa di sistem inventaris
            if ($success && $id_batch) {
                $sql_update_batch_status = "UPDATE batch_obat SET status = 'Dikembalikan' WHERE id_batch = ?";
                $stmt_update_batch_status = mysqli_prepare($koneksi, $sql_update_batch_status);
                mysqli_stmt_bind_param($stmt_update_batch_status, "i", $id_batch);
                if (!mysqli_stmt_execute($stmt_update_batch_status)) {
                    $success = false;
                    error_log("Error update status batch_obat: " . mysqli_stmt_error($stmt_update_batch_status));
                }
                mysqli_stmt_close($stmt_update_batch_status);
            }

            // 3. Kurangi stok di tabel batch_obat
            // Ini penting untuk mengurangi stok fisik dari inventaris aktif
            if ($success && $id_batch && $stok_kadaluarsa > 0) {
                $sql_update_batch_stok = "UPDATE batch_obat SET stok = GREATEST(0, stok - ?) WHERE id_batch = ? AND stok >= ?";
                $stmt_update_batch_stok = mysqli_prepare($koneksi, $sql_update_batch_stok);
                mysqli_stmt_bind_param($stmt_update_batch_stok, "iii", $stok_kadaluarsa, $id_batch, $stok_kadaluarsa);
                if (!mysqli_stmt_execute($stmt_update_batch_stok)) {
                    $success = false;
                    error_log("Error update stok batch_obat: " . mysqli_stmt_error($stmt_update_batch_stok));
                }
                mysqli_stmt_close($stmt_update_batch_stok);
            }

            if ($success) {
                mysqli_commit($koneksi);
                header("Location: pengembalian.php?status=kembali_sukses");
            } else {
                mysqli_rollback($koneksi);
                header("Location: pengembalian.php?status=kembali_gagal");
            }

        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            error_log("Exception saat proses pengembalian: " . $e->getMessage());
            header("Location: pengembalian.php?status=kembali_gagal");
        }

    } else {
        header("Location: pengembalian.php?status=kembali_gagal"); // ID pengembalian tidak ditemukan
    }
} else {
    header("Location: pengembalian.php"); // Tidak ada ID yang diberikan
}
exit;
?>