<?php
// obat.php
require 'cek_login.php';
require 'config/koneksi.php';
include 'template/header.php';

// Logika update status otomatis batch_obat
// Pastikan ini juga ada di index.php, laporan_data.php, dan detail_dashboard.php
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

?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Kelola Stok Obat</h1>
    </div>

    <?php
    if (isset($_GET['status'])) {
        $status = $_GET['status'];
        if ($status == 'tambah_sukses') {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Batch obat baru telah ditambahkan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($status == 'edit_sukses') {
            echo '<div class="alert alert-info alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Batch obat telah diperbarui.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($status == 'hapus_sukses') {
            echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Batch obat telah dihapus.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        }
    }
    ?>

    <a href="modules/batch_obat/tambah.php" class="btn btn-success mb-3">
        <i class="fas fa-plus fa-sm"></i> Tambah Batch Obat
    </a>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Stok Obat per Batch</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
            <table class="table table-bordered" id="dataTableObat" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Obat (Master)</th>
                            <th>Batch & Supplier</th>
                            <th>Tgl Input</th>
                            <th>Tgl Kadaluarsa</th>
                            <th>Reminder</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Join batch_obat dengan obat (master) untuk mendapatkan detail nama obat
                        // PERUBAHAN DI SINI: Tambahkan kondisi WHERE untuk menyembunyikan status 'Dikembalikan'
                        $query = "SELECT bo.*, o.nama_obat, o.kategori, o.merk_obat
                                  FROM batch_obat bo
                                  JOIN obat o ON bo.id_obat = o.id_obat
                                  WHERE bo.status != 'Dikembalikan' -- HANYA tampilkan yang BUKAN status 'Dikembalikan'
                                  ORDER BY o.nama_obat ASC, bo.tanggal_kadaluarsa ASC";
                        $result = mysqli_query($koneksi, $query);
                        $no = 1;

                        while ($row = mysqli_fetch_assoc($result)) {
                            $tgl_kadaluarsa_time = strtotime($row['tanggal_kadaluarsa']);
                            $tgl_sekarang_time = time();

                            // Kelas status visual berdasarkan kolom 'status' di batch_obat
                            $status_class = '';
                            if ($row['status'] == 'Kadaluarsa') {
                                $status_class = 'text-danger fw-bold';
                            } elseif ($row['status'] == 'Mendekati') {
                                $status_class = 'text-warning fw-bold';
                            } elseif ($row['status'] == 'Dikembalikan') {
                                // Ini tidak akan tercapai karena sudah difilter WHERE di atas
                                $status_class = 'text-info fw-bold';
                            } elseif ($row['status'] == 'Aman') {
                                $status_class = 'text-success';
                            }
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['nama_obat']); ?></strong><br>
                                    <small class="text-muted">Kategori: <?= htmlspecialchars($row['kategori']); ?> | Merk: <?= htmlspecialchars($row['merk_obat']); ?></small>
                                </td>
                                <td>
                                    Batch: <?= htmlspecialchars($row['batch_number']); ?><br>
                                    <small class="text-muted">Supplier: <?= htmlspecialchars($row['supplier']); ?></small>
                                </td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_input'])); ?></td>
                                <td><?= date('d-m-Y', $tgl_kadaluarsa_time); ?></td>
                                <td><?= htmlspecialchars($row['reminder_hari']); ?> hari</td>
                                <td><?= $row['stok']; ?></td>
                                <td class="<?= $status_class; ?>">
                                    <?= htmlspecialchars($row['status']); ?>
                                </td>
                                <td>
                                    <form action="modules/batch_obat/edit.php" method="POST" style="display: inline-block;">
                                        <input type="hidden" name="id" value="<?= $row['id_batch']; ?>">
                                        <button type="submit" class="btn btn-warning btn-circle btn-sm" title="Edit Batch">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </form>
                                    
                                    <a href="modules/batch_obat/hapus.php?id=<?= $row['id_batch']; ?>" class="btn btn-danger btn-circle btn-sm" onclick="return confirm('Anda yakin ingin menghapus batch obat ini?')" title="Hapus Batch">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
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
        $('#dataTableObat').DataTable(); // Inisialisasi DataTable
    });
</script>