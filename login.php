<?php
// --- BAGIAN LOGIKA PHP (Backend) ---
session_start();
require 'config/koneksi.php'; // Hubungkan ke database

// Jika user sudah login, tendang ke halaman dashboard
if (isset($_SESSION['login'])) {
    header('Location: index.php');
    exit;
}

// Cek apakah tombol login sudah ditekan
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // --- MENGGUNAKAN PREPARED STATEMENTS UNTUK MENCEGAH SQL INJECTION ---

    // 1. Siapkan statement SQL dengan placeholder (?)
    $sql = "SELECT * FROM admin WHERE username = ?";
    $stmt = mysqli_prepare($koneksi, $sql);

    // 2. Ikat parameter ke placeholder
    // "s" berarti tipe data parameternya adalah String
    mysqli_stmt_bind_param($stmt, "s", $username);

    // 3. Eksekusi statement
    mysqli_stmt_execute($stmt);

    // 4. Ambil hasilnya
    $result = mysqli_stmt_get_result($stmt);

    // Jika username ditemukan
    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        
        // Verifikasi password (bagian ini tetap sama karena sudah aman)
        if (password_verify($password, $row['password'])) {
            // Jika password benar, buat session
            $_SESSION['login'] = true;
            $_SESSION['username'] = $row['username'];
            
            // Arahkan ke dashboard
            header('Location: index.php');
            exit;
        }
    }
    
    // Jika username tidak ditemukan atau password salah
    $error = true;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Informasi Apotek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f0f2f5;
        }
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
            padding: 2rem;
            border: none;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card login-card">
            <div class="card-body">
                <h3 class="card-title text-center mb-4">Login Form</h3>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        Username atau password salah!
                    </div>
                <?php endif; ?>

                <form action="" method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary" name="login">Login</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>