<?php
// modules/batch_obat/tambah.php
require '../../cek_login.php';
require '../../config/koneksi.php';

$id_obat = '';
$batch_number = '';
$tanggal_input = date('Y-m-d'); // Set default ke tanggal hari ini
$tanggal_kadaluarsa = '';
$reminder_hari = 30; // Default reminder
$stok = '';
$supplier = '';
$errors = [];

if (isset($_POST['submit'])) {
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
        // Query untuk INSERT ke tabel batch_obat
        $sql = "INSERT INTO batch_obat (id_obat, batch_number, tanggal_input, tanggal_kadaluarsa, reminder_hari, stok, supplier) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        // Tipe data: i (id_obat), s (batch_number), s (tanggal_input), s (tanggal_kadaluarsa), i (reminder_hari), i (stok), s (supplier)
        mysqli_stmt_bind_param($stmt, "isssiis", $id_obat, $batch_number, $tanggal_input, $tanggal_kadaluarsa, $reminder_hari, $stok, $supplier);

        if (mysqli_stmt_execute($stmt)) {
            // Redirect ke halaman Kelola Stok Obat setelah sukses
            header("Location: ../../obat.php?status=tambah_sukses");
            exit;
        } else {
            $errors[] = "Gagal menyimpan Batch Obat: " . mysqli_stmt_error($stmt);
        }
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
    <title>Tambah Batch Obat - Sistem Informasi Apotek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header py-3">
                    <h4 class="m-0 font-weight-bold text-primary">Tambah Batch Obat Baru</h4>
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
                        <div class="mb-3">
                            <label for="id_obat" class="form-label">Pilih Master Obat (*)</label>
                            <select class="form-select" id="id_obat" name="id_obat" required>
                                <option value="">-- Pilih Master Obat --</option>
                                <?php foreach ($master_obat_list as $mo): ?>
                                    <option value="<?= $mo['id_obat']; ?>" <?= ($mo['id_obat'] == $id_obat) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($mo['nama_obat']); ?> (<?= htmlspecialchars($mo['merk_obat']); ?>)
                                    </option>
                                <?php endforeach; ?>
                                <?php if (empty($master_obat_list)): ?>
                                    <option value="" disabled>Belum ada Master Obat. Tambahkan dulu!</option>
                                <?php endif; ?>
                            </select>
                            <div class="form-text">Master obat belum ada? <a href="../master_obat/tambah.php">Tambah Master Obat Baru</a></div>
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
                        <button type="submit" name="submit" class="btn btn-primary">Tambah Batch</button>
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