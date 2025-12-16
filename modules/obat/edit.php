<?php
// Bagian PHP tetap sama persis
require '../../cek_login.php';
require '../../config/koneksi.php';

$id_obat = '';
$nama_obat = '';
$kategori = '';
$merk_obat = '';
$stok = '';
$tanggal_input = '';
$tanggal_kadaluarsa = '';
$reminder_hari = '';
$batch = '';
$supplier = ''; // <-- Tambahkan variabel ini
$errors = [];

if (isset($_POST['update'])) {
    $id_obat = $_POST['id_obat'];
    $nama_obat = $_POST['nama_obat'];
    $kategori = $_POST['kategori'];
    $merk_obat = $_POST['merk_obat'];
    $stok = $_POST['stok'];
    $tanggal_input = $_POST['tanggal_input'];
    $tanggal_kadaluarsa = $_POST['tanggal_kadaluarsa'];
    $reminder_hari = $_POST['reminder_hari'];
    $batch = $_POST['batch'];
    $supplier = $_POST['supplier']; // <-- Ambil nilai dari form

    if (empty($nama_obat) || empty($kategori) || $stok === '' || empty($tanggal_kadaluarsa) || empty($tanggal_input)) {
        $errors[] = "Field yang ditandai (*) wajib diisi.";
    }

    if (empty($errors)) {
        // <-- Tambahkan 'supplier=?' ke dalam query UPDATE
        // Perhatikan urutan parameter di mysqli_stmt_bind_param harus sesuai dengan urutan di query
        $sql = "UPDATE obat SET nama_obat=?, kategori=?, merk_obat=?, stok=?, tanggal_input=?, tanggal_kadaluarsa=?, reminder_hari=?, batch=?, supplier=? WHERE id_obat=?";
        $stmt = mysqli_prepare($koneksi, $sql);
        // <-- Tambahkan 's' untuk tipe data string (supplier)
        mysqli_stmt_bind_param($stmt, "sssisssisi", $nama_obat, $kategori, $merk_obat, $stok, $tanggal_input, $tanggal_kadaluarsa, $reminder_hari, $batch, $supplier, $id_obat);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: ../../obat.php?status=edit_sukses");
            exit;
        } else {
            $errors[] = "Gagal memperbarui data: " . mysqli_stmt_error($stmt);
        }
    }
} else {
    if (isset($_POST['id'])) {
        $id_obat = $_POST['id'];
        $sql = "SELECT * FROM obat WHERE id_obat = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id_obat);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $obat = mysqli_fetch_assoc($result);

        if (!$obat) {
            header("Location: ../../obat.php");
            exit;
        }

        $nama_obat = $obat['nama_obat'];
        $kategori = $obat['kategori'];
        $merk_obat = $obat['merk_obat'];
        $stok = $obat['stok'];
        $tanggal_input = $obat['tanggal_input'];
        $tanggal_kadaluarsa = $obat['tanggal_kadaluarsa'];
        $reminder_hari = $obat['reminder_hari'];
        $batch = $obat['batch'];
        $supplier = $obat['supplier']; // <-- Ambil nilai supplier dari database
    } else {
        header("Location: ../../obat.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Obat - Sistem Informasi Apotek</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header py-3">
                    <h4 class="m-0 font-weight-bold text-primary">Edit Data Obat: <?= htmlspecialchars($nama_obat) ?></h4>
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
                        <input type="hidden" name="id_obat" value="<?= htmlspecialchars($id_obat); ?>">

                        <div class="mb-3">
                            <label for="nama_obat" class="form-label">Nama Obat (*)</label>
                            <input type="text" class="form-control" name="nama_obat" value="<?= htmlspecialchars($nama_obat); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="kategori" class="form-label">Kategori Obat (*)</label>
                            <select class="form-select" name="kategori" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php
                                    $kategori_result = mysqli_query($koneksi, "SELECT kategori FROM kategori_obat");
                                    while ($kat = mysqli_fetch_assoc($kategori_result)) {
                                        $selected = ($kat['kategori'] == $kategori) ? 'selected' : '';
                                        echo "<option value='" . htmlspecialchars($kat['kategori']) . "' $selected>" . htmlspecialchars($kat['kategori']) . "</option>";
                                    }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="merk_obat" class="form-label">Merk Obat</label>
                            <input type="text" class="form-control" name="merk_obat" value="<?= htmlspecialchars($merk_obat); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="stok" class="form-label">Stok (*)</label>
                            <input type="number" class="form-control" name="stok" value="<?= htmlspecialchars($stok); ?>" required min="0">
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="tanggal_input" class="form-label">Tanggal Input (*)</label>
                                <input type="date" class="form-control" name="tanggal_input" value="<?= htmlspecialchars($tanggal_input); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="tanggal_kadaluarsa" class="form-label">Tanggal Kadaluarsa (*)</label>
                                <input type="date" class="form-control" name="tanggal_kadaluarsa" value="<?= htmlspecialchars($tanggal_kadaluarsa); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="reminder_hari" class="form-label">Set Reminder (hari)</label>
                                <input type="number" class="form-control" name="reminder_hari" value="<?= htmlspecialchars($reminder_hari); ?>" required min="1">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="batch" class="form-label">Nomor Batch</label>
                            <input type="text" class="form-control" name="batch" value="<?= htmlspecialchars($batch); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="supplier" class="form-label">Supplier</label>
                            <input type="text" class="form-control" name="supplier" value="<?= htmlspecialchars($supplier); ?>">
                        </div>
                        <hr>
                        <button type="submit" name="update" class="btn btn-primary">Update Data</button>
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