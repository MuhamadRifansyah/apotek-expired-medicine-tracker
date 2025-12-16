<?php
// modules/batch_obat/edit.php
require '../../cek_login.php';
require '../../config/koneksi.php';

$id_batch = '';
$id_obat = ''; // Ini id_master_obat dari tabel 'obat'
$batch_number = '';
$tanggal_input = '';
$tanggal_kadaluarsa = '';
$reminder_hari = '';
$stok = '';
$supplier = '';
$errors = [];

if (isset($_POST['update'])) {
    $id_batch = (int)$_POST['id_batch'];
    $id_obat = (int)$_POST['id_obat'];
    $batch_number = trim($_POST['batch_number']);
    $tanggal_input = $_POST['tanggal_input'];
    $tanggal_kadaluarsa = $_POST['tanggal_kadaluarsa'];
    $reminder_hari = (int)$_POST['reminder_hari'];
    $stok = (int)$_POST['stok'];
    $supplier = trim($_POST['supplier']);

    // Validasi input
    if (empty($id_obat) || empty($batch_number) || empty($tanggal_input) || empty($tanggal_kadaluarsa) || $stok <= 0) {
        $errors[] = "Field bertanda (*) wajib diisi.";
    }
    
    if (empty($errors)) {
        // Query untuk UPDATE tabel batch_obat
        $sql = "UPDATE batch_obat SET id_obat = ?, batch_number = ?, tanggal_input = ?, tanggal_kadaluarsa = ?, reminder_hari = ?, stok = ?, supplier = ? WHERE id_batch = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        // Tipe data: i (id_obat), s (batch_number), s (tanggal_input), s (tanggal_kadaluarsa), i (reminder_hari), i (stok), s (supplier), i (id_batch)
        mysqli_stmt_bind_param($stmt, "isssiisi", $id_obat, $batch_number, $tanggal_input, $tanggal_kadaluarsa, $reminder_hari, $stok, $supplier, $id_batch);

        if (mysqli_stmt_execute($stmt)) {
            // Redirect ke halaman Kelola Stok Obat setelah sukses
            header("Location: ../../obat.php?status=edit_sukses");
            exit;
        } else {
            $errors[] = "Gagal memperbarui Batch Obat: " . mysqli_stmt_error($stmt);
        }
    }
} else {
    // Logika saat halaman pertama kali dibuka (ambil data batch berdasarkan ID)
    if (isset($_POST['id'])) { // ID yang dikirim sekarang adalah id_batch
        $id_batch = (int)$_POST['id'];
        $sql = "SELECT * FROM batch_obat WHERE id_batch = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id_batch);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $batch_data = mysqli_fetch_assoc($result);

        if (!$batch_data) {
            // Jika data batch tidak ditemukan, redirect
            header("Location: ../../obat.php");
            exit;
        }

        // Isi variabel dengan data dari database
        $id_obat = $batch_data['id_obat'];
        $batch_number = $batch_data['batch_number'];
        $tanggal_input = $batch_data['tanggal_input'];
        $tanggal_kadaluarsa = $batch_data['tanggal_kadaluarsa'];
        $reminder_hari = $batch_data['reminder_hari'];
        $stok = $batch_data['stok'];
        $supplier = $batch_data['supplier'];

    } else {
        // Jika halaman diakses tanpa ID batch, redirect
        header("Location: ../../obat.php");
        exit;
    }
}

// Ambil daftar Master Obat dari tabel 'obat' untuk dropdown di form
$master_obat_query = mysqli_query($koneksi, "SELECT id_obat, nama_obat, merk_obat FROM obat ORDER BY nama_obat ASC");
$master_obat_list = [];
if ($master_obat_query) {
    while ($row = mysqli_fetch_assoc($master_obat_query)) {
        $master_obat_list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Batch Obat - Sistem Informasi Apotek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header py-3">
                    <h4 class="m-0 font-weight-bold text-primary">Edit Batch Obat: <?= htmlspecialchars($batch_number) ?></h4>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form action="" method="POST">
                        <input type="hidden" name="id_batch" value="<?= htmlspecialchars($id_batch); ?>">

                        <div class="mb-3">
                            <label for="id_obat" class="form-label">Master Obat (*)</label>
                            <select class="form-select" id="id_obat" name="id_obat" required>
                                <option value="">-- Pilih Master Obat --</option>
                                <?php foreach ($master_obat_list as $mo): ?>
                                    <option value="<?= $mo['id_obat']; ?>" <?= ($mo['id_obat'] == $id_obat) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($mo['nama_obat']); ?> (<?= htmlspecialchars($mo['merk_obat']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="batch_number" class="form-label">Nomor Batch (*)</label>
                            <input type="text" class="form-control" name="batch_number" value="<?= htmlspecialchars($batch_number); ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tanggal_input" class="form-label">Tanggal Input (*)</label>
                                <input type="date" class="form-control" name="tanggal_input" value="<?= htmlspecialchars($tanggal_input); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="tanggal_kadaluarsa" class="form-label">Tanggal Kadaluarsa (*)</label>
                                <input type="date" class="form-control" name="tanggal_kadaluarsa" value="<?= htmlspecialchars($tanggal_kadaluarsa); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="reminder_hari" class="form-label">Set Reminder (hari)</label>
                            <input type="number" class="form-control" name="reminder_hari" value="<?= htmlspecialchars($reminder_hari); ?>" required min="1">
                        </div>
                        <div class="mb-3">
                            <label for="stok" class="form-label">Stok (*)</label>
                            <input type="number" class="form-control" name="stok" value="<?= htmlspecialchars($stok); ?>" required min="1">
                        </div>
                        <div class="mb-3">
                            <label for="supplier" class="form-label">Supplier</label>
                            <input type="text" class="form-control" name="supplier" value="<?= htmlspecialchars($supplier); ?>">
                        </div>
                        <hr>
                        <button type="submit" name="update" class="btn btn-primary">Update Batch</button>
                        <a href="../../obat.php" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>