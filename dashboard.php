<?php
// dashboard.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
require '../config/koneksi.php';

$type = isset($_GET['type']) ? $_GET['type'] : '';

$sql_query = "";
$data = [];

// Logika update status otomatis (pastikan ada di sini)
$today = date('Y-m-d');
mysqli_query($koneksi, "
    UPDATE batch_obat
    SET status = 'Mendekati'
    WHERE DATEDIFF(tanggal_kadaluarsa, '$today') <= reminder_hari
    AND tanggal_kadaluarsa > '$today'
    AND status != 'Kadaluarsa' AND status != 'Dikembalikan'
");
mysqli_query($koneksi, "
    UPDATE batch_obat
    SET status = 'Kadaluarsa'
    WHERE tanggal_kadaluarsa <= '$today'
    AND status != 'Dikembalikan'
");

// Tentukan query berdasarkan type (menggunakan DATEDIFF untuk Aman/Mendekati/Kadaluarsa)
switch ($type) {
    case 'tersedia':
        $sql_query = "SELECT o.nama_obat, o.kategori, bo.stok, bo.tanggal_kadaluarsa, bo.reminder_hari, bo.batch_number, bo.supplier
                      FROM batch_obat bo JOIN obat o ON bo.id_obat = o.id_obat
                      WHERE DATEDIFF(bo.tanggal_kadaluarsa, CURDATE()) > bo.reminder_hari";
        break;
    case 'mendekati':
        $sql_query = "SELECT o.nama_obat, o.kategori, bo.stok, bo.tanggal_kadaluarsa, bo.reminder_hari, bo.batch_number, bo.supplier
                      FROM batch_obat bo JOIN obat o ON bo.id_obat = o.id_obat
                      WHERE DATEDIFF(bo.tanggal_kadaluarsa, CURDATE()) BETWEEN 0 AND bo.reminder_hari";
        break;
    case 'kadaluarsa':
        $sql_query = "SELECT o.nama_obat, o.kategori, bo.stok, bo.tanggal_kadaluarsa, bo.reminder_hari, bo.batch_number, bo.supplier
                      FROM batch_obat bo JOIN obat o ON bo.id_obat = o.id_obat
                      WHERE bo.tanggal_kadaluarsa < CURDATE()";
        break;
    case 'dikembalikan': // Untuk kardus Obat Dikembalikan
        $sql_query = "SELECT po.nama_obat, o.kategori, po.stok, po.tanggal_kadaluarsa, bo.reminder_hari, po.batch_number, po.supplier
                      FROM pengembalian_obat po
                      LEFT JOIN batch_obat bo ON po.id_batch = bo.id_batch
                      LEFT JOIN obat o ON bo.id_obat = o.id_obat
                      WHERE po.status = 'Sudah Dikembalikan'";
        break;
}

if (!empty($sql_query)) {
    $result = mysqli_query($koneksi, $sql_query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            // Ini PENTING: Membuat properti 'tanggal_kadaluarsa_display'
            $row['tanggal_kadaluarsa_display'] = date('d-m-Y', strtotime($row['tanggal_kadaluarsa']));
            $data[] = $row;
        }
    } else {
        // Log SQL error agar bisa dilihat di response AJAX
        error_log("SQL Error in dashboard.php for type " . $type . ": " . mysqli_error($koneksi));
    }
}

echo json_encode($data);
?>