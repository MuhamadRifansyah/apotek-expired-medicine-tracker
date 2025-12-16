<?php
// Wajib ada di setiap halaman yang terproteksi
require 'cek_login.php';
// Menghubungkan ke file koneksi
require 'config/koneksi.php';
// Memanggil header
include 'template/header.php';
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Kelola Kategori Obat</h1>
    </div>

    <?php
    if (isset($_GET['status'])) {
        $status = $_GET['status'];
        if ($status == 'tambah_sukses') {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Kategori baru telah ditambahkan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($status == 'edit_sukses') {
            echo '<div class="alert alert-info alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Kategori telah diperbarui.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($status == 'hapus_sukses') {
            echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Kategori telah dihapus.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        }
    }
    ?>

    <a href="./modules/kategori/tambah.php" class="btn btn-success mb-3">
        <i class="fas fa-plus fa-sm"></i> Tambah Kategori
    </a>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Kategori</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="dataTableKategori" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT * FROM kategori_obat ORDER BY kategori ASC";
                        $result = mysqli_query($koneksi, $query);
                        $no = 1;

                        while ($row = mysqli_fetch_assoc($result)) {
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['kategori']); ?></td>
                                <td><?= date('d F Y, H:i', strtotime($row['dibuat_pada'])); ?></td>
                                <td>
                                    <form action="./modules/kategori/edit.php" method="POST" style="display: inline-block;">
                                        <input type="hidden" name="kategori_lama" value="<?= htmlspecialchars($row['kategori']); ?>">
                                        <button type="submit" class="btn btn-warning btn-circle btn-sm" title="Edit Data">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </form>
                                    
                                    <a href="./modules/kategori/hapus.php?kategori=<?= urlencode($row['kategori']); ?>" class="btn btn-danger btn-circle btn-sm" onclick="return confirm('Menghapus kategori akan mengupdate semua obat terkait. Anda yakin?')" title="Hapus Data">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<?php
// Memanggil footer
include 'template/footer.php';
?>