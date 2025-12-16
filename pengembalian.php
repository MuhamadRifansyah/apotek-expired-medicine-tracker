<?php
// pengembalian.php
require 'cek_login.php';
require 'config/koneksi.php';

// Fungsi untuk mengecek dan memindahkan obat kadaluarsa secara otomatis
// Cek status di batch_obat, jika kadaluarsa dan belum ada di pengembalian_obat, masukkan
function deteksiObatKadaluarsa($koneksi) {
    $sql_detect = "
        SELECT
            bo.id_batch,
            o.nama_obat,
            bo.tanggal_kadaluarsa,
            bo.stok,
            bo.supplier, -- Ambil supplier dari batch_obat
            bo.batch_number -- Ambil batch_number dari batch_obat
        FROM
            batch_obat bo
        JOIN
            obat o ON bo.id_obat = o.id_obat
        WHERE
            bo.status = 'Kadaluarsa'
            AND bo.stok > 0
            AND NOT EXISTS (
                SELECT 1 FROM pengembalian_obat po WHERE po.id_batch = bo.id_batch
            )
    ";
    $result_detect = mysqli_query($koneksi, $sql_detect);

    if ($result_detect) {
        while ($row = mysqli_fetch_assoc($result_detect)) {
            $id_batch = $row['id_batch'];
            $nama_obat = $row['nama_obat'];
            $tanggal_kadaluarsa = $row['tanggal_kadaluarsa'];
            $stok_saat_kadaluarsa = $row['stok'];
            $supplier = $row['supplier']; // Nilai supplier yang benar dari batch_obat
            $batch_number = $row['batch_number']; // Nilai batch_number yang benar dari batch_obat

            // Masukkan ke tabel pengembalian_obat
            // Pastikan field list ini sesuai dengan CREATE TABLE pengembalian_obat terbaru Anda
            $sql_insert = "INSERT INTO pengembalian_obat (id_batch, nama_obat, tanggal_kadaluarsa, stok, supplier, batch_number) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert = mysqli_prepare($koneksi, $sql_insert);
            mysqli_stmt_bind_param($stmt_insert, "isssis", $id_batch, $nama_obat, $tanggal_kadaluarsa, $stok_saat_kadaluarsa, $supplier, $batch_number);
            mysqli_stmt_execute($stmt_insert);
            mysqli_stmt_close($stmt_insert);
        }
    }
}

// Panggil fungsi ini agar deteksi berjalan saat halaman diakses
deteksiObatKadaluarsa($koneksi);

include 'template/header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Pengelolaan Obat Kadaluarsa (Pengembalian)</h1>
    </div>

    <?php
    if (isset($_GET['status'])) {
        $status = $_GET['status'];
        if ($status == 'kembali_sukses') {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Status pengembalian obat telah diperbarui.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($status == 'kembali_gagal') {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Gagal!</strong> Terjadi kesalahan saat memperbarui status pengembalian.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        }
    }
    ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Obat Kadaluarsa untuk Pengembalian</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="dataTablePengembalian" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Obat</th>
                            <th>Batch</th>
                            <th>Tanggal Kadaluarsa</th>
                            <th>Stok Kadaluarsa</th>
                            <th>Supplier</th>
                            <th>Status Pengembalian</th>
                            <th>Tanggal Dikembalikan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // PERUBAHAN UTAMA DI SINI: Join dengan batch_obat dan obat (master)
                        // untuk mendapatkan nama_obat, batch_number, dan supplier TERKINI.
                        $query_pengembalian = "
                            SELECT 
                                po.*, -- Ambil semua kolom dari pengembalian_obat
                                o.nama_obat AS nama_obat_master, -- Nama obat dari master
                                bo.batch_number AS batch_number_actual, -- Batch number terkini
                                bo.supplier AS supplier_actual -- Supplier terkini dari batch_obat
                            FROM 
                                pengembalian_obat po
                            LEFT JOIN 
                                batch_obat bo ON po.id_batch = bo.id_batch
                            LEFT JOIN
                                obat o ON bo.id_obat = o.id_obat
                            ORDER BY 
                                po.status ASC, po.tanggal_kadaluarsa ASC
                        ";
                        $result_pengembalian = mysqli_query($koneksi, $query_pengembalian);
                        $no = 1;

                        if ($result_pengembalian) {
                            while ($row_pengembalian = mysqli_fetch_assoc($result_pengembalian)) {
                                $status_class = '';
                                if ($row_pengembalian['status'] == 'Sudah Dikembalikan') {
                                    $status_class = 'text-success fw-bold';
                                } elseif ($row_pengembalian['status'] == 'Belum Dikembalikan') {
                                    $status_class = 'text-danger fw-bold';
                                }

                                // Gunakan nama_obat dari master jika ada, kalau tidak pakai yang tersimpan di po
                                $display_nama_obat = htmlspecialchars($row_pengembalian['nama_obat_master'] ?? $row_pengembalian['nama_obat']);
                                // Gunakan batch_number dari batch_obat jika ada, kalau tidak pakai yang tersimpan di po
                                $display_batch_number = htmlspecialchars($row_pengembalian['batch_number_actual'] ?? $row_pengembalian['batch_number']);
                                // Gunakan supplier dari batch_obat jika ada, kalau tidak pakai yang tersimpan di po
                                $display_supplier = htmlspecialchars($row_pengembalian['supplier_actual'] ?? $row_pengembalian['supplier']);

                                // Jika supplier_actual (dari batch_obat) kosong atau '0', tampilkan yang tersimpan di po (atau '-')
                                if (empty($display_supplier) || $display_supplier == '0') {
                                    $display_supplier = htmlspecialchars($row_pengembalian['supplier'] ?? '-');
                                }
                        ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= $display_nama_obat; ?></td>
                                    <td><?= $display_batch_number; ?></td>
                                    <td><?= date('d-m-Y', strtotime($row_pengembalian['tanggal_kadaluarsa'])); ?></td>
                                    <td><?= htmlspecialchars($row_pengembalian['stok']); ?></td>
                                    <td><?= $display_supplier; ?></td>
                                    <td class="<?= $status_class; ?>"><?= htmlspecialchars($row_pengembalian['status']); ?></td>
                                    <td>
                                        <?php
                                        echo $row_pengembalian['tanggal_kembali'] ? date('d-m-Y H:i:s', strtotime($row_pengembalian['tanggal_kembali'])) : '-';
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($row_pengembalian['status'] == 'Belum Dikembalikan'): ?>
                                            <a href="proses_kembalikan.php?id=<?= $row_pengembalian['id_pengembalian']; ?>" class="btn btn-primary btn-sm" onclick="return confirm('Anda yakin ingin mengubah status menjadi \'Sudah Dikembalikan\'? Ini juga akan mengurangi stok dari batch terkait.')">
                                                <i class="fas fa-redo me-1"></i>Kembalikan
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary btn-sm" disabled>Sudah Dikembalikan</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='9' class='text-center'>Tidak ada data obat kadaluarsa.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
include 'template/footer.php';
?>

<script>
    $(document).ready(function() {
        $('#dataTablePengembalian').DataTable({
            "order": [[6, "asc"], [3, "asc"]] // Urutkan berdasarkan status (Belum/Sudah) lalu tanggal kadaluarsa
        });
    });
</script>