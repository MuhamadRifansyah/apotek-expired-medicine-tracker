<?php
require '../../cek_login.php';
require '../../config/koneksi.php';

$id_obat = ''; // Ini id_master_obat
$nama_obat = '';
$kategori = '';
$merk_obat = '';
$kode_obat = ''; // Variabel untuk menyimpan kode_obat
$errors = [];

// --- LOGIKA UNTUK MEMPROSES FORM UPDATE ---
if (isset($_POST['update'])) {
    $id_obat = $_POST['id_obat'];
    $nama_obat = trim($_POST['nama_obat']);
    $kategori = trim($_POST['kategori']);
    $merk_obat = trim($_POST['merk_obat']);
    $kode_obat = trim($_POST['kode_obat']); // Ambil nilai dari form

    // --- VALIDASI DATA ---
    if (empty($nama_obat) || empty($kategori)) {
        $errors[] = "Nama Obat dan Kategori tidak boleh kosong.";
    } 
    // Validasi kode_obat: tidak boleh kosong dan harus unik
    if (empty($kode_obat)) {
        $errors[] = "Kode Obat wajib diisi.";
    } else {
        // Cek duplikasi kode_obat (jika UNIQUE di DB)
        // Memastikan kode_obat unik kecuali untuk obat yang sedang diedit
        $sql_cek_kode = "SELECT id_obat FROM obat WHERE kode_obat = ? AND id_obat != ?";
        $stmt_cek_kode = mysqli_prepare($koneksi, $sql_cek_kode);
        mysqli_stmt_bind_param($stmt_cek_kode, "si", $kode_obat, $id_obat);
        mysqli_stmt_execute($stmt_cek_kode);
        $result_cek_kode = mysqli_stmt_get_result($stmt_cek_kode);
        if (mysqli_num_rows($result_cek_kode) > 0) {
            $errors[] = "Kode Obat '" . htmlspecialchars($kode_obat) . "' sudah ada. Gunakan kode lain.";
        }
    }

    // Cek duplikasi master obat (nama, kategori, merk) - ini tetap ada
    // Memastikan kombinasi nama, kategori, merk unik kecuali untuk obat yang sedang diedit
    $sql_cek_master = "SELECT id_obat FROM obat WHERE nama_obat = ? AND kategori = ? AND merk_obat = ? AND id_obat != ?";
    $stmt_cek_master = mysqli_prepare($koneksi, $sql_cek_master);
    mysqli_stmt_bind_param($stmt_cek_master, "sssi", $nama_obat, $kategori, $merk_obat, $id_obat);
    mysqli_stmt_execute($stmt_cek_master);
    $result_cek_master = mysqli_stmt_get_result($stmt_cek_master);
    if (mysqli_num_rows($result_cek_master) > 0) {
        $errors[] = "Master Obat dengan nama, kategori, dan merk tersebut sudah ada.";
    }

    // Jika tidak ada error, lanjutkan proses update
    if (empty($errors)) {
        // PERBAIKAN: Query UPDATE dan mysqli_stmt_bind_param disinkronkan.
        // Query memiliki 5 tanda tanya (nama, kategori, merk, kode, id)
        $sql = "UPDATE obat SET nama_obat = ?, kategori = ?, merk_obat = ?, kode_obat = ? WHERE id_obat = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        // String tipe data harus 'ssssi' (4 string untuk nama, kategori, merk, kode; 1 integer untuk id_obat)
        mysqli_stmt_bind_param($stmt, "ssssi", $nama_obat, $kategori, $merk_obat, $kode_obat, $id_obat);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: ../../master_obat.php?status=edit_sukses");
            exit;
        } else {
            $errors[] = "Gagal memperbarui Master Obat: " . mysqli_stmt_error($stmt);
        }
    }
    
} else {
    // --- LOGIKA SAAT HALAMAN PERTAMA KALI DIBUKA (Mengambil data Master Obat dari DB) ---
    if (isset($_POST['id'])) {
        $id_obat = $_POST['id'];
        $sql = "SELECT * FROM obat WHERE id_obat = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id_obat);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $obat_master = mysqli_fetch_assoc($result);

        if (!$obat_master) {
            header("Location: ../../master_obat.php");
            exit;
        }

        $nama_obat = $obat_master['nama_obat'];
        $kategori = $obat_master['kategori'];
        $merk_obat = $obat_master['merk_obat'];
        $kode_obat = $obat_master['kode_obat']; // Ambil nilai kode_obat dari database
    } else {
        // Jika halaman diakses tanpa data, kembalikan
        header("Location: ../../master_obat.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Master Obat - Sistem Informasi Apotek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header py-3">
                    <h4 class="m-0 font-weight-bold text-primary">Edit Master Obat: <?= htmlspecialchars($nama_obat) ?></h4>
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
                        <button type="submit" name="update" class="btn btn-primary">Update Master Obat</button>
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