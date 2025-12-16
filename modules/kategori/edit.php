<?php
require '../../cek_login.php';
require '../../config/koneksi.php';

// Inisialisasi variabel
$kategori_lama = '';
$kategori_baru = '';
$errors = [];

// --- LOGIKA UNTUK MEMPROSES FORM UPDATE ---
if (isset($_POST['update'])) {
    $kategori_lama = $_POST['kategori_lama'];
    $kategori_baru = trim($_POST['kategori_baru']);

    // --- VALIDASI DATA ---
    if (empty($kategori_baru)) {
        $errors[] = "Nama kategori tidak boleh kosong.";
    } elseif ($kategori_baru === $kategori_lama) {
        // Jika tidak ada perubahan, langsung redirect saja
        header("Location: ../../kategori.php");
        exit;
    } else {
        // Cek duplikasi dengan nama kategori lain yang sudah ada
        $sql_cek = "SELECT kategori FROM kategori_obat WHERE kategori = ?";
        $stmt_cek = mysqli_prepare($koneksi, $sql_cek);
        mysqli_stmt_bind_param($stmt_cek, "s", $kategori_baru);
        mysqli_stmt_execute($stmt_cek);
        $result_cek = mysqli_stmt_get_result($stmt_cek);

        if (mysqli_num_rows($result_cek) > 0) {
            $errors[] = "Kategori dengan nama '" . htmlspecialchars($kategori_baru) . "' sudah ada.";
        }
    }

    // Jika tidak ada error, lanjutkan proses update
    if (empty($errors)) {
        // Karena ada ON UPDATE CASCADE di database,
        // Cukup update tabel kategori_obat, maka data di tabel obat akan ikut berubah.
        $sql = "UPDATE kategori_obat SET kategori = ? WHERE kategori = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $kategori_baru, $kategori_lama);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: ../../kategori.php?status=edit_sukses");
            exit;
        } else {
            $errors[] = "Gagal memperbarui data: " . mysqli_stmt_error($stmt);
        }
    }
    // Jika ada error validasi, kita perlu mengisi ulang variabel untuk ditampilkan di form
    // $kategori_baru sudah diisi dari POST, $kategori_lama juga
    
} else {
    // --- LOGIKA SAAT HALAMAN PERTAMA KALI DIBUKA ---
    if (isset($_POST['kategori_lama'])) {
        $kategori_lama = $_POST['kategori_lama'];
        // Isi form dengan nama kategori yang lama
        $kategori_baru = $kategori_lama;
    } else {
        // Jika halaman diakses tanpa data, kembalikan
        header("Location: ../../kategori.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kategori Obat - Sistem Informasi Apotek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header py-3">
                    <h4 class="m-0 font-weight-bold text-primary">Edit Kategori</h4>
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
                        <input type="hidden" name="kategori_lama" value="<?= htmlspecialchars($kategori_lama); ?>">
                        
                        <div class="mb-3">
                            <label for="kategori_baru" class="form-label">Nama Kategori</label>
                            <input type="text" class="form-control" id="kategori_baru" name="kategori_baru" value="<?= htmlspecialchars($kategori_baru); ?>" required autofocus>
                            <div class="form-text">Mengubah nama kategori akan memperbarui semua obat yang terkait dengan kategori ini.</div>
                        </div>
                        <hr>
                        <button type="submit" name="update" class="btn btn-primary">Update</button>
                        <a href="/apotek/kategori.php" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>