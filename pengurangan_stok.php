<?php
// pengurangan_stok.php
require 'cek_login.php';
require 'config/koneksi.php';
include 'template/header.php';

$errors = [];
$success_message = '';

// Ambil daftar obat (batch) untuk dropdown
$query_batch_obat = "
    SELECT bo.id_batch, bo.batch_number, bo.stok, bo.tanggal_kadaluarsa, o.nama_obat, o.merk_obat
    FROM batch_obat bo
    JOIN obat o ON bo.id_obat = o.id_obat
    WHERE bo.stok > 0 -- Hanya tampilkan batch dengan stok > 0
    ORDER BY o.nama_obat ASC, bo.tanggal_kadaluarsa ASC
";
$result_batch_obat = mysqli_query($koneksi, $query_batch_obat);
$list_batch_obat = [];
if ($result_batch_obat) {
    while ($row = mysqli_fetch_assoc($result_batch_obat)) {
        $list_batch_obat[] = $row;
    }
}

// Ambil riwayat pengurangan stok
// Join dengan batch_obat dan obat (master) untuk mendapatkan detail nama obat dan batch number
$query_history = "
    SELECT ps.*, bo.batch_number, o.nama_obat AS nama_obat_master
    FROM pengurangan_stok ps
    LEFT JOIN batch_obat bo ON ps.id_batch = bo.id_batch
    LEFT JOIN obat o ON bo.id_obat = o.id_obat
    ORDER BY ps.tanggal_pengurangan DESC
";
$result_history = mysqli_query($koneksi, $query_history);
$history_data = [];
if ($result_history) {
    while ($row_history = mysqli_fetch_assoc($result_history)) {
        $history_data[] = $row_history;
    }
}
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Form Pengurangan Stok Obat</h1>
    </div>

    <?php
    if (isset($_GET['status'])) {
        if ($_GET['status'] == 'sukses') {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    Stok berhasil dikurangkan dan riwayat disimpan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($_GET['status'] == 'gagal') {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    Gagal mengurangi stok. Pastikan jumlah valid dan stok mencukupi.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        }
    }
    ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Input Pengurangan Stok</h6>
        </div>
        <div class="card-body">
            <form action="proses_pengurangan_stok.php" method="POST">
                <div class="mb-3">
                    <label for="id_batch" class="form-label">Pilih Batch Obat (*)</label>
                    <select class="form-select" id="id_batch" name="id_batch" required>
                        <option value="">-- Pilih Batch Obat --</option>
                        <?php foreach ($list_batch_obat as $batch): ?>
                            <option value="<?= $batch['id_batch']; ?>" data-stok="<?= $batch['stok']; ?>">
                                <?= htmlspecialchars($batch['nama_obat']); ?> (Batch: <?= htmlspecialchars($batch['batch_number']); ?> | Stok: <?= $batch['stok']; ?> | Exp: <?= date('d-m-Y', strtotime($batch['tanggal_kadaluarsa'])); ?>)
                            </option>
                        <?php endforeach; ?>
                        <?php if (empty($list_batch_obat)): ?>
                            <option value="" disabled>Belum ada stok obat yang tersedia.</option>
                        <?php endif; ?>
                    </select>
                    <div class="form-text">Stok batch saat ini: <span id="currentStok">0</span></div>
                </div>

                <div class="mb-3">
                    <label for="jumlah" class="form-label">Jumlah yang Dikurangkan (*)</label>
                    <input type="number" class="form-control" id="jumlah" name="jumlah" min="1" required>
                </div>

                <div class="mb-3">
                    <label for="alasan" class="form-label">Alasan Pengurangan (*)</label>
                    <select class="form-select" id="alasan" name="alasan" required>
                        <option value="">-- Pilih Alasan --</option>
                        <option value="Kadaluarsa">Kadaluarsa</option>
                        <option value="Rusak">Rusak</option>
                        <option value="Dikembalikan ke Supplier (Retur)">Dikembalikan ke Supplier (Retur)</option>
                        <option value="Hilang">Hilang</option>
                        <option value="Lain-lain">Lain-lain</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="tanggal_pengurangan" class="form-label">Tanggal Pengurangan</label>
                    <input type="date" class="form-control" id="tanggal_pengurangan" name="tanggal_pengurangan" value="<?= date('Y-m-d'); ?>" required>
                </div>

                <hr>
                <button type="submit" name="submit" class="btn btn-primary">Submit Pengurangan</button>
            </form>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Riwayat Pengurangan Stok</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="dataTablePenguranganStok" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Obat (Master)</th>
                            <th>Batch Number</th>
                            <th>Jumlah Dikurangkan</th>
                            <th>Alasan</th>
                            <th>Tanggal Pengurangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($history_data as $data): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($data['nama_obat_master'] ?? 'Obat (Master) Dihapus'); ?></td>
                                <td><?= htmlspecialchars($data['batch_number'] ?? 'Batch Dihapus'); ?></td>
                                <td><?= htmlspecialchars($data['jumlah']); ?></td>
                                <td><?= htmlspecialchars($data['alasan']); ?></td>
                                <td><?= date('d-m-Y H:i:s', strtotime($data['tanggal_pengurangan'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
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
    // Update current stok display when a batch is selected
    $('#id_batch').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const stok = selectedOption.data('stok');
        $('#currentStok').text(stok || 0); // Display 0 if no stok or not selected
        $('#jumlah').attr('max', stok); // Set max value for reduction input
    });

    $('#id_batch').trigger('change');

    // Initialize DataTable for history
    $('#dataTablePenguranganStok').DataTable({
        "order": [[5, "desc"]] // Urutkan berdasarkan tanggal pengurangan terbaru
    });
});
</script>