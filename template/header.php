<?php
// Selalu mulai session di baris paling atas
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Menentukan halaman yang sedang aktif
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventaris Apotek</title>

    <link rel="icon" href="assets/img/favicon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">

</head>
<body>

<div class="d-flex" id="wrapper">
    <div class="bg-dark border-right" id="sidebar-wrapper">
        <div class="sidebar-heading text-white">
            <img src="assets/img/logo.png" alt="Logo Apotek" class="me-2" style="height: 60px; border-radius: 5px;">
            Apotek XYZ
        </div>
        <div class="list-group list-group-flush">
            <a href="index.php" class="list-group-item list-group-item-action bg-dark text-white <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
            </a>
            <a href="obat.php" class="list-group-item list-group-item-action bg-dark text-white <?php echo ($currentPage == 'obat.php') ? 'active' : ''; ?>">
                <i class="fas fa-cubes me-2"></i>Kelola Stok Obat </a>
            <a href="master_obat.php" class="list-group-item list-group-item-action bg-dark text-white <?php echo ($currentPage == 'master_obat.php') ? 'active' : ''; ?>">
                <i class="fas fa-flask me-2"></i>Master Obat </a>
            <a href="kategori.php" class="list-group-item list-group-item-action bg-dark text-white <?php echo ($currentPage == 'kategori.php') ? 'active' : ''; ?>">
                <i class="fas fa-tags me-2"></i>Kategori
            </a>
            <a href="pengembalian.php" class="list-group-item list-group-item-action bg-dark text-white <?php echo ($currentPage == 'pengembalian.php') ? 'active' : ''; ?>">
                <i class="fas fa-undo me-2"></i>Pengembalian
            </a>
            <a href="pengurangan_stok.php" class="list-group-item list-group-item-action bg-dark text-white <?php echo ($currentPage == 'pengurangan_stok.php') ? 'active' : ''; ?>">
                <i class="fas fa-minus-circle me-2"></i>Pengurangan Stok
            </a>
            <a href="laporan.php" class="list-group-item list-group-item-action bg-dark text-white <?php echo ($currentPage == 'laporan.php') ? 'active' : ''; ?>">
                <i class="fas fa-file-alt me-2"></i>Laporan
            </a>
        </div>
    </div>
    <div id="page-content-wrapper">
        <nav class="navbar navbar-expand-lg navbar-white bg-white border-bottom shadow-sm py-3">
            <div class="container-fluid">
                <button class="btn btn-dark d-lg-none" id="menu-toggle">☰</button>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-dark" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <a class="dropdown-item" href="./logout.php" onclick="return confirm('Anda yakin ingin logout?')">Logout</a>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        <div class="container-fluid p-4">