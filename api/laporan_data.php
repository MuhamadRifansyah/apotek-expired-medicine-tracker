<?php
// api/laporan_data.php
error_reporting(E_ALL); // Aktifkan semua laporan kesalahan untuk debugging
ini_set('display_errors', 1); // Tampilkan kesalahan di layar untuk debugging

header('Content-Type: application/json');
require '../config/koneksi.php'; // Pastikan path ini benar dari api/ ke config/

// Logika update status otomatis batch_obat
// Ini penting untuk memastikan status di batch_obat selalu up-to-date
$today = date('Y-m-d');
mysqli_query($koneksi, "
    UPDATE batch_obat
    SET status = 'Mendekati'
    WHERE DATEDIFF(tanggal_kadaluarsa, CURDATE()) <= reminder_hari
    AND tanggal_kadaluarsa > CURDATE()
    AND status != 'Kadaluarsa' AND status != 'Dikembalikan'
");
mysqli_query($koneksi, "
    UPDATE batch_obat
    SET status = 'Kadaluarsa'
    WHERE tanggal_kadaluarsa <= CURDATE()
    AND status != 'Dikembalikan'
");


// ========================================================================
// --- Mengambil data laporan dari batch_obat dan join dengan obat master ---
// ========================================================================
$query_list = "
    SELECT
        o.nama_obat,
        o.kategori,
        bo.stok,
        bo.tanggal_kadaluarsa,
        bo.batch_number,
        bo.supplier,
        bo.status    -- Status langsung diambil dari kolom status di batch_obat
    FROM
        batch_obat bo
    JOIN
        obat o ON bo.id_obat = o.id_obat
    ORDER BY
        o.nama_obat ASC, bo.tanggal_kadaluarsa ASC
";

$result_list = mysqli_query($koneksi, $query_list);
$data_obat = [];
if ($result_list) {
    while ($row = mysqli_fetch_assoc($result_list)) {
        // Formatting tanggal untuk tampilan dan konsistensi di JS
        $row['tanggal_kadaluarsa_display'] = date('d-m-Y', strtotime($row['tanggal_kadaluarsa']));
        $data_obat[] = $row;
    }
} else {
    // Log SQL error agar bisa dilihat di response AJAX
    error_log("SQL Error in api/laporan_data.php query_list: " . mysqli_error($koneksi));
    // Kirim respons error ke JS jika query gagal
    http_response_code(500); // Set HTTP status code ke 500 (Internal Server Error)
    echo json_encode(['error' => 'Query list failed', 'details' => mysqli_error($koneksi)]);
    exit; // Hentikan eksekusi script
}

// --- Hitung data untuk ringkasan status dari batch_obat (untuk chart) ---
// Status Aman
$query_aman = "SELECT COUNT(id_batch) as total FROM batch_obat WHERE status = 'Aman'";
$result_aman = mysqli_query($koneksi, $query_aman);
$total_aman = mysqli_fetch_assoc($result_aman)['total'];

// Status Mendekati Kadaluarsa
$query_mendekati = "SELECT COUNT(id_batch) as total FROM batch_obat WHERE status = 'Mendekati'";
$result_mendekati = mysqli_query($koneksi, $query_mendekati);
$total_mendekati = mysqli_fetch_assoc($result_mendekati)['total'];

// Status Sudah Kadaluarsa
$query_kadaluarsa = "SELECT COUNT(id_batch) as total FROM batch_obat WHERE status = 'Kadaluarsa'";
$result_kadaluarsa = mysqli_query($koneksi, $query_kadaluarsa);
$total_kadaluarsa = mysqli_fetch_assoc($result_kadaluarsa)['total'];

// Status Dikembalikan
$query_dikembalikan = "SELECT COUNT(id_batch) as total FROM batch_obat WHERE status = 'Dikembalikan'";
$result_dikembalikan = mysqli_query($koneksi, $query_dikembalikan);
$total_dikembalikan = mysqli_fetch_assoc($result_dikembalikan)['total'];


// --- Hitung data untuk Grafik Komposisi per Kategori ---
$query_kategori_counts = "SELECT o.kategori, COUNT(bo.id_batch) as total_batches
                          FROM batch_obat bo
                          JOIN obat o ON bo.id_obat = o.id_obat
                          GROUP BY o.kategori";
$result_kategori_counts = mysqli_query($koneksi, $query_kategori_counts);
$kategori_counts = [];
if ($result_kategori_counts) {
    while ($row = mysqli_fetch_assoc($result_kategori_counts)) {
        $kategori_counts[$row['kategori']] = (int)$row['total_batches'];
    }
} else {
    error_log("SQL Error fetching category counts in laporan_data.php: " . mysqli_error($koneksi));
}


// Gabungkan semua data menjadi satu output JSON
$response = [
    "list_obat" => $data_obat, // Data rinci untuk tabel
    "stats_obat" => [ // Statistik untuk chart status obat
        "aman" => (int)$total_aman,
        "mendekati" => (int)$total_mendekati,
        "kadaluarsa" => (int)$total_kadaluarsa,
        "dikembalikan" => (int)$total_dikembalikan
    ],
    "kategori_stats" => $kategori_counts // Statistik untuk chart kategori
];

echo json_encode($response);