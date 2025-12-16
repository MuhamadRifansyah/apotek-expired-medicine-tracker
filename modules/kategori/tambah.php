<?php
require '../../cek_login.php';
require '../../config/koneksi.php';

// Inisialisasi variabel
$kategori = '';
$errors = [];

// Cek apakah form sudah disubmit
if (isset($_POST['submit'])) {
    $kategori = trim($_POST['kategori']);

    // --- VALIDASI DATA ---
    // 1. Validasi tidak boleh kosong
    if (empty($kategori)) {
        $errors[] = "Nama kategori tidak boleh kosong.";
    } else {
        // 2. Validasi duplikat (karena 'kategori' adalah Primary Key)
        $sql_cek = "SELECT kategori FROM kategori_obat WHERE kategori = ?";
        $stmt_cek = mysqli_prepare($koneksi, $sql_cek);
        mysqli_stmt_bind_param($stmt_cek, "s", $kategori);
        mysqli_stmt_execute($stmt_cek);
        $result_cek = mysqli_stmt_get_result($stmt_cek);

        if (mysqli_num_rows($result_cek) > 0) {
            $errors[] = "Kategori dengan nama '" . htmlspecialchars($kategori) . "' sudah ada. Silakan gunakan nama lain.";
        }
    }

    // Jika tidak ada error, lanjutkan proses penyimpanan
    if (empty($errors)) {
        $sql = "INSERT INTO kategori_obat (kategori) VALUES (?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "s", $kategori);

        if (mysqli_stmt_execute($stmt)) {
            // Redirect ke halaman utama kategori dengan pesan sukses
            header("Location: ../../kategori.php?status=tambah_sukses");
            exit;
        } else {
            $errors[] = "Gagal menyimpan data ke database: " . mysqli_stmt_error($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Kategori Obat - Sistem Informasi Apotek</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header py-3">
                    <h4 class="m-0 font-weight-bold text-primary">Tambah Kategori Baru</h4>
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
                            <label for="kategori" class="form-label">Nama Kategori</label>
                            <input type="text" class="form-control" id="kategori" name="kategori" value="<?= htmlspecialchars($kategori); ?>" required autofocus>
                        </div>
                        <hr>
                        <button type="submit" name="submit" class="btn btn-primary">Tambah</button>
                        <a href="/Apotek/kategori.php" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>