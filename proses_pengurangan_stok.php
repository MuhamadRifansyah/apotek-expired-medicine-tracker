<?php
// proses_pengurangan_stok.php
require 'cek_login.php';
require 'config/koneksi.php';

if (isset($_POST['submit'])) {
    $id_batch = (int)$_POST['id_batch'];
    $jumlah_dikurangkan = (int)$_POST['jumlah'];
    $alasan = $_POST['alasan'];
    $tanggal_pengurangan = $_POST['tanggal_pengurangan']; // Format YYYY-MM-DD dari input date

    // Validasi input
    if (empty($id_batch) || $jumlah_dikurangkan <= 0 || empty($alasan) || empty($tanggal_pengurangan)) {
        header("Location: pengurangan_stok.php?status=gagal");
        exit;
    }

    // Ambil stok batch_obat saat ini untuk validasi
    $sql_get_stok = "SELECT stok FROM batch_obat WHERE id_batch = ?";
    $stmt_get_stok = mysqli_prepare($koneksi, $sql_get_stok);
    mysqli_stmt_bind_param($stmt_get_stok, "i", $id_batch);
    mysqli_stmt_execute($stmt_get_stok);
    $result_stok = mysqli_stmt_get_result($stmt_get_stok);
    $batch_data = mysqli_fetch_assoc($result_stok);
    mysqli_stmt_close($stmt_get_stok);

    if (!$batch_data || $batch_data['stok'] < $jumlah_dikurangkan) {
        header("Location: pengurangan_stok.php?status=gagal"); // Stok tidak cukup atau batch tidak ditemukan
        exit;
    }

    // Mulai transaksi database
    mysqli_begin_transaction($koneksi);
    $success = true;

    try {
        // 1. Update stok di tabel batch_obat
        // Gunakan GREATEST(0, ...) untuk memastikan stok tidak menjadi negatif
        $sql_update_stok = "UPDATE batch_obat SET stok = GREATEST(0, stok - ?) WHERE id_batch = ?";
        $stmt_update_stok = mysqli_prepare($koneksi, $sql_update_stok);
        mysqli_stmt_bind_param($stmt_update_stok, "ii", $jumlah_dikurangkan, $id_batch);
        if (!mysqli_stmt_execute($stmt_update_stok)) {
            $success = false;
            error_log("Gagal update stok batch_obat: " . mysqli_stmt_error($stmt_update_stok));
        }
        mysqli_stmt_close($stmt_update_stok);

        // 2. Simpan riwayat pengurangan ke tabel pengurangan_stok
        if ($success) {
            $sql_insert_log = "INSERT INTO pengurangan_stok (id_batch, jumlah, alasan, tanggal_pengurangan) VALUES (?, ?, ?, ?)";
            $stmt_insert_log = mysqli_prepare($koneksi, $sql_insert_log);
            mysqli_stmt_bind_param($stmt_insert_log, "iiss", $id_batch, $jumlah_dikurangkan, $alasan, $tanggal_pengurangan);
            if (!mysqli_stmt_execute($stmt_insert_log)) {
                $success = false;
                error_log("Gagal insert log pengurangan stok: " . mysqli_stmt_error($stmt_insert_log));
            }
            mysqli_stmt_close($stmt_insert_log);
        }

        if ($success) {
            mysqli_commit($koneksi);
            header("Location: pengurangan_stok.php?status=sukses");
        } else {
            mysqli_rollback($koneksi);
            header("Location: pengurangan_stok.php?status=gagal");
        }

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        error_log("Exception in proses_pengurangan_stok: " . $e->getMessage());
        header("Location: pengurangan_stok.php?status=gagal");
    }

} else {
    header("Location: pengurangan_stok.php");
}
exit;
?>