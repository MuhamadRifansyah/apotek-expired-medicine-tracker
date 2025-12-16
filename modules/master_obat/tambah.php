<?php
// modules/master_obat/tambah.php
require '../../cek_login.php';
require '../../config/koneksi.php';

$nama_obat = '';
$kategori = '';
$merk_obat = '';
$kode_obat = ''; // <-- Tambahkan variabel ini
$errors = [];

if (isset($_POST['submit'])) {
    $nama_obat = trim($_POST['nama_obat']);
    $kategori = trim($_POST['kategori']);
    $merk_obat = trim($_POST['merk_obat']);
    $kode_obat = trim($_POST['kode_obat']); // <-- Ambil nilai dari form

    // Validasi
    if (empty($nama_obat) || empty($kategori)) {
        $errors[] = "Nama Obat dan Kategori wajib diisi.";
    } 
    // Opsional: Validasi kode_obat jika NOT NULL atau UNIQUE
    if (empty($kode_obat)) {
        $errors[] = "Kode Obat wajib diisi."; // Jika Anda membuatnya NOT NULL di DB
    } else {
        // Cek duplikasi kode_obat (jika UNIQUE di DB)
        $sql_cek_kode = "SELECT id_obat FROM obat WHERE kode_obat = ?";
        $stmt_cek_kode = mysqli_prepare($koneksi, $sql_cek_kode);
        mysqli_stmt_bind_param($stmt_cek_kode, "s", $kode_obat);
        mysqli_stmt_execute($stmt_cek_kode);
        $result_cek_kode = mysqli_stmt_get_result($stmt_cek_kode);
        if (mysqli_num_rows($result_cek_kode) > 0) {
            $errors[] = "Kode Obat '" . htmlspecialchars($kode_obat) . "' sudah ada. Gunakan kode lain.";
        }
    }

    // Cek duplikasi master obat (nama, kategori, merk) - ini tetap ada
    $sql_cek_master = "SELECT id_obat FROM obat WHERE nama_obat = ? AND kategori = ? AND merk_obat = ?";
    $stmt_cek_master = mysqli_prepare($koneksi, $sql_cek_master);
    mysqli_stmt_bind_param($stmt_cek_master, "sss", $nama_obat, $kategori, $merk_obat);
    mysqli_stmt_execute($stmt_cek_master);
    $result_cek_master = mysqli_stmt_get_result($stmt_cek_master);
    if (mysqli_num_rows($result_cek_master) > 0) {
        $errors[] = "Master Obat dengan nama, kategori, dan merk tersebut sudah ada.";
    }


    if (empty($errors)) {
        // <-- Tambahkan 'kode_obat' ke dalam query INSERT
        $sql = "INSERT INTO obat (nama_obat, kategori, merk_obat, kode_obat) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        // <-- Tambahkan 's' untuk tipe data string (kode_obat)
        mysqli_stmt_bind_param($stmt, "ssss", $nama_obat, $kategori, $merk_obat, $kode_obat);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: ../../master_obat.php?status=tambah_sukses");
            exit;
        } else {
            $errors[] = "Gagal menyimpan Master Obat: " . mysqli_stmt_error($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Master Obat - Sistem Informasi Apotek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header py-3">
                    <h4 class="m-0 font-weight-bold text-primary">Tambah Master Obat Baru</h4>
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
                            <label for="nama_obat" class="form-label">Nama Obat (*)</label>
                            <input type="text" class="form-control" id="nama_obat" name="nama_obat" value="<?= htmlspecialchars($nama_obat); ?>" required autofocus>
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
                            <input type="text" class="form-control" id="merk_obat" name="merk_obat" value="<?= htmlspecialchars($merk_obat); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="kode_obat" class="form-label">Kode Obat (*)</label>
                            <input type="text" class="form-control" id="kode_obat" name="kode_obat" value="<?= htmlspecialchars($kode_obat); ?>" required>
                        </div>
                        <hr>
                        <button type="submit" name="submit" class="btn btn-primary">Tambah Master Obat</button>
                        <a href="../../master_obat.php" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>