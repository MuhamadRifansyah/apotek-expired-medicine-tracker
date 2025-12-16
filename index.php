<?php
// Wajib ada di setiap halaman yang terproteksi
require 'cek_login.php';
// Menghubungkan ke file koneksi
require 'config/koneksi.php';

// Logika update status otomatis batch_obat (penting untuk Dashboard)
// Pastikan ini juga ada di obat.php dan laporan_data.php untuk konsistensi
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

// Memanggil header
include 'template/header.php';
?>

<?php
    // --- BLOK KODE UNTUK MENGHITUNG TOTAL BERDASARKAN KOLOM 'status' DI batch_obat ---

    // 1. Menghitung Obat Kategori "Aman"
    $query_aman = "SELECT COUNT(id_batch) as total FROM batch_obat WHERE status = 'Aman'";
    $result_aman = mysqli_query($koneksi, $query_aman);
    $data_aman = mysqli_fetch_assoc($result_aman);
    $total_aman = $data_aman['total'];

    // 2. Menghitung Obat "Mendekati Kadaluarsa"
    $query_mendekati_exp = "SELECT COUNT(id_batch) as total FROM batch_obat WHERE status = 'Mendekati'";
    $result_mendekati_exp = mysqli_query($koneksi, $query_mendekati_exp);
    $data_mendekati_exp = mysqli_fetch_assoc($result_mendekati_exp);
    $total_mendekati_exp = $data_mendekati_exp['total'];

    // 3. Menghitung Obat yang "Sudah Kadaluarsa"
    $query_exp = "SELECT COUNT(id_batch) as total FROM batch_obat WHERE status = 'Kadaluarsa'";
    $result_exp = mysqli_query($koneksi, $query_exp);
    $data_exp = mysqli_fetch_assoc($result_exp);
    $total_exp = $data_exp['total'];

    // 4. Menghitung Obat yang "Dikembalikan"
    $query_dikembalikan = "SELECT COUNT(id_batch) as total FROM batch_obat WHERE status = 'Dikembalikan'";
    $result_dikembalikan = mysqli_query($koneksi, $query_dikembalikan);
    $data_dikembalikan = mysqli_fetch_assoc($result_dikembalikan);
    $total_dikembalikan = $data_dikembalikan['total'];


    // Ganti nama variabel agar sesuai dengan kardus di HTML
    $total_tersedia = $total_aman;
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
    </div>

    <div class="row">

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Obat Aman </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_tersedia; ?> Batch</div>
                            <a href="#" class="stretched-link card-link" data-type="tersedia" data-title="Obat Aman"></a>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-pills fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Mendekati Kadaluarsa </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_mendekati_exp; ?> Batch</div>
                            <a href="#" class="stretched-link card-link" data-type="mendekati" data-title="Obat Mendekati Kadaluarsa"></a>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Obat Kadaluarsa </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_exp; ?> Batch</div>
                            <a href="#" class="stretched-link card-link" data-type="kadaluarsa" data-title="Obat Kadaluarsa"></a>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Obat Dikembalikan </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_dikembalikan; ?> Batch</div>
                            <a href="#" class="stretched-link card-link" data-type="dikembalikan" data-title="Obat Dikembalikan"></a>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-undo fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Selamat Datang di Sistem Informasi Apotek</h6>
                </div>
                <div class="card-body">
                    <p>Gunakan menu navigasi di sebelah kiri untuk mengelola data obat, kategori, retur pengembalian, pengurangan stok dan melihat laporan. Halaman dashboard ini memberikan ringkasan cepat kondisi stok obat Anda saat ini.</p>
                    
                </div>
            </div>
        </div>
    </div>


</div>

<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalLabel">Detail Obat</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="modal-table-content">
                    <p class="text-center">Memuat data...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
// Pastikan kode script.js yang lengkap sudah dimuat di sini atau di template/footer.php
// Jika Anda punya script.js terpisah, pastikan ini tidak duplikasi dan bagian dashboard ini yang dipakai.
</script>

<?php
// Memanggil footer
include 'template/footer.php';
?>