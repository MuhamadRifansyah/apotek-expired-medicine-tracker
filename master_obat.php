<?php
// master_obat.php
require 'cek_login.php';
require 'config/koneksi.php';
include 'template/header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Manajemen Master Obat</h1>
    </div>

    <?php
    if (isset($_GET['status'])) {
        $status = $_GET['status'];
        if ($status == 'tambah_sukses') {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Master Obat baru telah ditambahkan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($status == 'edit_sukses') {
            echo '<div class="alert alert-info alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Master Obat telah diperbarui.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($status == 'hapus_sukses') {
            echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <strong>Berhasil!</strong> Master Obat telah dihapus.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($status == 'hapus_gagal_relasi') {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Gagal!</strong> Master Obat tidak dapat dihapus karena masih ada data stok/batch yang terkait. Hapus data stok terkait terlebih dahulu.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        } elseif ($status == 'hapus_gagal') {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Gagal!</strong> Master Obat tidak ditemukan atau gagal dihapus.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
        }
    }
    ?>

    <a href="./modules/master_obat/tambah.php" class="btn btn-success mb-3">
        <i class="fas fa-plus fa-sm"></i> Tambah Master Obat
    </a>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Master Obat</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="dataTableMasterObat" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Obat</th>
                            <th>Kategori</th>
                            <th>Merk Obat</th>
                            <th>Kode Obat</th> <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT * FROM obat ORDER BY nama_obat ASC"; // Dari tabel master 'obat'
                        $result = mysqli_query($koneksi, $query);
                        $no = 1;

                        while ($row = mysqli_fetch_assoc($result)) {
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['nama_obat']); ?></td>
                                <td><?= htmlspecialchars($row['kategori']); ?></td>
                                <td><?= htmlspecialchars($row['merk_obat']); ?></td>
                                <td><?= htmlspecialchars($row['kode_obat']); ?></td> <td>
                                    <form action="./modules/master_obat/edit.php" method="POST" style="display: inline-block;">
                                        <input type="hidden" name="id" value="<?= $row['id_obat']; ?>">
                                        <button type="submit" class="btn btn-warning btn-circle btn-sm" title="Edit Master Obat">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </form>
                                    
                                    <a href="./modules/master_obat/hapus.php?id=<?= $row['id_obat']; ?>" class="btn btn-danger btn-circle btn-sm" onclick="return confirm('Menghapus Master Obat akan menghapus semua Batch Obat yang terkait. Anda yakin?')" title="Hapus Master Obat">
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
include 'template/footer.php';
?>
<script>
    $(document).ready(function() {
        $('#dataTableMasterObat').DataTable();
    });
</script>