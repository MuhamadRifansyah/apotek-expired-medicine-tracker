<?php
// cek_kadaluarsa.php

// Pastikan skrip ini tidak diakses melalui URL browser langsung
if (php_sapi_name() !== 'cli' && !isset($_SERVER['HTTP_USER_AGENT'])) {
    die("Akses langsung tidak diizinkan.");
}

require __DIR__ . '/koneksi.php'; // Sesuaikan path ke koneksi.php

function deteksiDanPindahkanObatKadaluarsa($koneksi) {
    // 1. Pilih obat dari tabel `obat` yang tanggal kadaluarsanya <= hari ini
    // dan belum ada di tabel `pengembalian_obat`
    $sql_select_kadaluarsa = "
        SELECT
            o.id_obat,
            o.nama_obat,
            o.tanggal_kadaluarsa,
            o.stok,
            o.supplier
        FROM
            obat o
        WHERE
            o.tanggal_kadaluarsa <= CURDATE()
            AND NOT EXISTS (
                SELECT 1 FROM pengembalian_obat po WHERE po.id_obat = o.id_obat
            )
    ";

    $result = mysqli_query($koneksi, $sql_select_kadaluarsa);

    if (!$result) {
        error_log("Error deteksi obat kadaluarsa: " . mysqli_error($koneksi));
        return false;
    }

    $inserted_count = 0;
    while ($row = mysqli_fetch_assoc($result)) {
        $id_obat = $row['id_obat'];
        $nama_obat = $row['nama_obat'];
        $tanggal_kadaluarsa = $row['tanggal_kadaluarsa'];
        $stok_saat_kadaluarsa = $row['stok'];
        $supplier = $row['supplier'];

        // 2. Masukkan data obat kadaluarsa ke tabel `pengembalian_obat`
        $sql_insert = "
            INSERT INTO pengembalian_obat (id_obat, nama_obat, tanggal_kadaluarsa, stok, supplier, status)
            VALUES (?, ?, ?, ?, ?, 'Belum Dikembalikan')
        ";
        $stmt_insert = mysqli_prepare($koneksi, $sql_insert);

        if ($stmt_insert) {
            mysqli_stmt_bind_param($stmt_insert, "isiss", $id_obat, $nama_obat, $tanggal_kadaluarsa, $stok_saat_kadaluarsa, $supplier);
            if (mysqli_stmt_execute($stmt_insert)) {
                $inserted_count++;
                echo "Obat '{$nama_obat}' (ID: {$id_obat}) berhasil ditambahkan ke daftar pengembalian.\n";
            } else {
                error_log("Gagal memasukkan obat ID {$id_obat} ke pengembalian_obat: " . mysqli_stmt_error($stmt_insert));
                echo "Gagal memasukkan obat '{$nama_obat}' (ID: {$id_obat}) ke daftar pengembalian.\n";
            }
            mysqli_stmt_close($stmt_insert);
        } else {
            error_log("Gagal menyiapkan statement insert pengembalian_obat: " . mysqli_error($koneksi));
            echo "Gagal menyiapkan statement insert untuk obat '{$nama_obat}'.\n";
        }
    }

    echo "Deteksi selesai. {$inserted_count} obat kadaluarsa ditambahkan ke daftar pengembalian.\n";
    return true;
}

// Jalankan fungsi
deteksiDanPindahkanObatKadaluarsa($koneksi);

// Tutup koneksi database
mysqli_close($koneksi);
?>