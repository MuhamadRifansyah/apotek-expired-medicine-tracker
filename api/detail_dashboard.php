<?php
// api/detail_dashboard.php
error_reporting(E_ALL); // Aktifkan semua laporan kesalahan untuk debugging
ini_set('display_errors', 1); // Tampilkan kesalahan di layar untuk debugging

header('Content-Type: application/json');
require '../config/koneksi.php'; // Pastikan path ini benar dari api/ ke config/

$type = isset($_GET['type']) ? $_GET['type'] : '';

$sql_query = "";
$data = [];

// Logika update status otomatis (sama seperti di index.php dan obat.php)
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

// Tentukan query untuk mendapatkan detail obat berdasarkan jenis yang diminta
switch ($type) {
    case 'tersedia': // Ini adalah kategori "Aman"
        $sql_query = "SELECT o.nama_obat, o.kategori, bo.stok, bo.tanggal_kadaluarsa, bo.reminder_hari, bo.batch_number, bo.supplier
                      FROM batch_obat bo JOIN obat o ON bo.id_obat = o.id_obat
                      WHERE bo.status = 'Aman'";
        break;
        
    case 'mendekati':
        $sql_query = "SELECT o.nama_obat, o.kategori, bo.stok, bo.tanggal_kadaluarsa, bo.reminder_hari, bo.batch_number, bo.supplier
                      FROM batch_obat bo JOIN obat o ON bo.id_obat = o.id_obat
                      WHERE bo.status = 'Mendekati'";
        break;

    case 'kadaluarsa':
        $sql_query = "SELECT o.nama_obat, o.kategori, bo.stok, bo.tanggal_kadaluarsa, bo.reminder_hari, bo.batch_number, bo.supplier
                      FROM batch_obat bo JOIN obat o ON bo.id_obat = o.id_obat
                      WHERE bo.status = 'Kadaluarsa'";
        break;
    case 'dikembalikan':
        // Perbaikan di sini: Ambil semua data yang mungkin diperlukan,
        // menggunakan COALESCE untuk memastikan nilai tidak NULL saat ditampilkan.
        $sql_query = "SELECT
                            COALESCE(o.nama_obat, po.nama_obat) AS nama_obat,
                            COALESCE(o.kategori, 'Tidak Diketahui') AS kategori, -- Beri default string jika kategori asli NULL
                            po.stok, -- Ini adalah stok yang dicatat di pengembalian_obat
                            po.tanggal_kadaluarsa,
                            COALESCE(bo.reminder_hari, 0) AS reminder_hari, -- Beri default 0 jika reminder_hari NULL
                            COALESCE(bo.batch_number, po.batch_number) AS batch_number, -- Prioritaskan dari batch_obat, fallback ke pengembalian_obat
                            COALESCE(bo.supplier, po.supplier) AS supplier -- Prioritaskan dari batch_obat, fallback ke pengembalian_obat
                        FROM pengembalian_obat po
                        LEFT JOIN batch_obat bo ON po.id_batch = bo.id_batch
                        LEFT JOIN obat o ON bo.id_obat = o.id_obat -- Join ke tabel master_obat untuk nama & kategori
                        WHERE po.status = 'Sudah Dikembalikan'";
        break;
}

if (!empty($sql_query)) {
    $result = mysqli_query($koneksi, $sql_query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            // Ini PENTING: Membuat properti 'tanggal_kadaluarsa_display'
            $row['tanggal_kadaluarsa_display'] = date('d-m-Y', strtotime($row['tanggal_kadaluarsa']));
            
            // Tambahan keamanan: Pastikan properti ini ada, meskipun query sudah menggunakan COALESCE.
            // Ini akan memastikan JavaScript tidak error jika suatu properti tetap null/undefined.
            $row['nama_obat'] = $row['nama_obat'] ?? 'N/A';
            $row['kategori'] = $row['kategori'] ?? 'N/A';
            $row['stok'] = $row['stok'] ?? 0; // Pastikan stok selalu angka atau 0
            $row['batch_number'] = $row['batch_number'] ?? 'N/A';
            $row['supplier'] = $row['supplier'] ?? 'N/A';
            $row['reminder_hari'] = $row['reminder_hari'] ?? 0; // Default untuk reminder_hari

            $data[] = $row;
        }
    } else {
        error_log("SQL Error in api/detail_dashboard.php for type " . $type . ": " . mysqli_error($koneksi));
        http_response_code(500);
        echo json_encode(['error' => 'Query database failed', 'details' => mysqli_error($koneksi), 'sql' => $sql_query]);
        exit;
    }
}

echo json_encode($data);