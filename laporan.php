<?php
// laporan.php
require 'cek_login.php';
require 'config/koneksi.php';
include 'template/header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Laporan Analisis Obat</h1>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Grafik Komposisi Obat per Kategori</h6>
                </div>
                <div class="card-body">
                    <div style="height: 350px;">
                        <canvas id="kategoriChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Grafik Status Obat</h6>
                </div>
                <div class="card-body">
                    <div style="height: 350px;">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Rincian Data Obat</h6>
            <div>
                <button id="export-excel" class="btn btn-success btn-sm"><i class="fas fa-file-excel"></i> Export ke Excel</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
            <table class="table table-bordered" id="laporanTable" width="100%" cellspacing="0">
    <thead class="thead-light">
        <tr>
            <th>Nama Obat</th>
            <th>Kategori</th>
            <th>Stok</th>
            <th>Tgl Kadaluarsa</th>
            <th>Batch Number</th>
            <th>Supplier</th>
            <th>Status</th>
        </tr>
        <tr id="filters">
            <th></th> <th class="filter-th"></th> <th></th> <th></th> <th></th> <th class="filter-th"></th> <th class="filter-th"></th> </tr>
    </thead>
    <tbody>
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
// Variabel global untuk menyimpan instance chart agar bisa dihancurkan nanti


// Fungsi untuk memuat data laporan
function loadLaporanData() {
    $.ajax({
        url: 'api/laporan_data.php', // Pastikan path ini benar
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            // Hancurkan DataTable yang sudah ada jika ada
            if ($.fn.DataTable.isDataTable('#laporanTable')) {
                $('#laporanTable').DataTable().destroy();
            }

            // Inisialisasi DataTable dengan data baru
            var laporanTable = $('#laporanTable').DataTable({
                data: response.list_obat,
                columns: [
                    { data: 'nama_obat' },
                    { data: 'kategori' },
                    { data: 'stok' },
                    { data: 'tanggal_kadaluarsa_display' },
                    { data: 'batch_number' },
                    { data: 'supplier' },
                    { data: 'status' }
                ],
                orderCellsTop: true,
                fixedHeader: true,
                initComplete: function () {
                    var api = this.api();

                    // Filter Kategori (Indeks 1)
                    api.columns(1).every(function () {
                        var column = this;
                        var select = $('<select class="form-select form-select-sm"><option value="">Semua Kategori</option></select>')
                            .appendTo($('#filters th').eq(column.index()).empty())
                            .on('change', function () {
                                var val = $.fn.dataTable.util.escapeRegex($(this).val());
                                column.search(val ? '^' + val + '$' : '', true, false).draw();
                            });
                        column.data().unique().sort().each(function (d, j) {
                            select.append('<option value="' + d + '">' + d + '</option>');
                        });
                    });

                    // Filter Supplier (Indeks 5)
                    api.columns(5).every(function () {
                        var column = this;
                        var select = $('<select class="form-select form-select-sm"><option value="">Semua Supplier</option></select>')
                            .appendTo($('#filters th').eq(column.index()).empty())
                            .on('change', function () {
                                var val = $.fn.dataTable.util.escapeRegex($(this).val());
                                column.search(val ? '^' + val + '$' : '', true, false).draw();
                            });
                        column.data().unique().sort().each(function (d, j) {
                            select.append('<option value="' + d + '">' + d + '</option>');
                        });
                    });

                    // Filter Status (Indeks 6)
                    api.columns(6).every(function () {
                        var column = this;
                        var select = $('<select class="form-select form-select-sm"><option value="">Semua Status</option></select>')
                            .appendTo($('#filters th').eq(column.index()).empty())
                            .on('change', function () {
                                var val = $.fn.dataTable.util.escapeRegex($(this).val());
                                column.search(val ? '^' + val + '$' : '', true, false).draw();
                            });
                        var statuses = ['Aman', 'Mendekati', 'Kadaluarsa', 'Dikembalikan'];
                        $.each(statuses, function(i, d) {
                            select.append('<option value="' + d + '">' + d + '</option>');
                        });
                    });
                }
            });

            // Update Charts
            updateCharts(response.stats_obat, response.kategori_stats); // Kirim kategori_stats baru
        },
        error: function(xhr, status, error) {
            console.error("Gagal memuat data laporan:", error);
            // Menampilkan error dari server jika ada
            let errorMessage = '<tr><td colspan="7" class="text-center text-danger">Gagal memuat laporan. Silakan coba lagi.</td></tr>';
            if (xhr.responseText) {
                errorMessage += '<tr><td colspan="7" class="text-center text-info">Pesan Server: <pre>' + xhr.responseText.substring(0, 500) + '...</pre></td></tr>';
            }
            $('#laporanTable tbody').html(errorMessage);
        }
    });
}

// Fungsi untuk memperbarui Chart
function updateCharts(stats, kategoriStats) { // Menerima kategoriStats
    // Chart Komposisi Obat per Kategori (sekarang dinamis berdasarkan kategoriStats)
    const kategoriLabels = Object.keys(kategoriStats);
    const kategoriData = Object.values(kategoriStats);

    const kategoriCtx = document.getElementById('kategoriChart').getContext('2d');
    if (window.kategoriChartInstance) { // Hancurkan instance sebelumnya
        window.kategoriChartInstance.destroy();
    }
    window.kategoriChartInstance = new Chart(kategoriCtx, {
        type: 'pie',
        data: {
            labels: kategoriLabels,
            datasets: [{
                data: kategoriData,
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796'], // Tambah warna jika kategori banyak
                hoverBackgroundColor: ['#2e59d9', '#17a673', '#2c9faf', '#e0b22f', '#d93a2c', '#757788'],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }],
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            tooltips: {
                backgroundColor: "rgb(255,255,255)",
                bodyFontColor: "#858796",
                borderColor: '#dddfeb',
                borderWidth: 1,
                xPadding: 15,
                yPadding: 15,
                displayColors: false,
                caretPadding: 10,
                callbacks: {
                    label: function(tooltipItem, data) {
                        var label = data.labels[tooltipItem.index] || '';
                        if (label) {
                            label += ': ';
                        }
                        label += data.datasets[tooltipItem.datasetIndex].data[tooltipItem.index];
                        return label;
                    }
                }
            },
            legend: {
                display: true
            },
            cutoutPercentage: 80,
        },
    });

    // Chart Status Obat
    const statusLabels = [
        'Aman',
        'Mendekati Kadaluarsa',
        'Sudah Kadaluarsa',
        'Dikembalikan'
    ];
    const statusData = [
        stats.aman,
        stats.mendekati,
        stats.kadaluarsa,
        stats.dikembalikan
    ];
    const statusColors = ['#1cc88a', '#f6c23e', '#e74a3b', '#2e59d9'];

    const statusCtx = document.getElementById('statusChart').getContext('2d');
    if (window.statusChartInstance) { // Hancurkan instance sebelumnya
        window.statusChartInstance.destroy();
    }
    window.statusChartInstance = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusData,
                backgroundColor: statusColors,
                hoverBackgroundColor: statusColors.map(color => lightenDarkenColor(color, -20)),
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }],
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            tooltips: {
                backgroundColor: "rgb(255,255,255)",
                bodyFontColor: "#858796",
                borderColor: '#dddfeb',
                borderWidth: 1,
                xPadding: 15,
                yPadding: 15,
                displayColors: false,
                caretPadding: 10,
                callbacks: {
                    label: function(tooltipItem, data) {
                        var label = data.labels[tooltipItem.index] || '';
                        if (label) {
                            label += ': ';
                        }
                        label += data.datasets[tooltipItem.datasetIndex].data[tooltipItem.index];
                        return label;
                    }
                }
            },
            legend: {
                display: true,
                position: 'bottom'
            },
            cutoutPercentage: 70,
        },
    });
}

// Helper function to lighten/darken a color (optional)
function lightenDarkenColor(col, amt) {
    var usePound = false;
    if (col[0] == "#") {
        col = col.slice(1);
        usePound = true;
    }
    var num = parseInt(col,16);
    var r = (num >> 16) + amt;
    if (r > 255) r = 255;
    else if (r < 0) r = 0;
    var b = ((num >> 8) & 0x00FF) + amt;
    if (b > 255) b = 255;
    else if (b < 0) b = 0;
    var g = (num & 0x0000FF) + amt;
    if (g > 255) g = 255;
    else if (g < 0) g = 0;
    return (usePound?"#":"") + (g | (b << 8) | (r << 16)).toString(16);
}


// Export ke Excel
document.getElementById('export-excel').addEventListener('click', function() {
    var table = $('#laporanTable').DataTable();
    var data = table.rows({ search: 'applied' }).data().toArray();

    // Petakan data ke nama kolom yang diinginkan untuk Excel
    var ws_data = data.map(function(row) {
        return {
            'Nama Obat': row.nama_obat,
            'Kategori': row.kategori,
            'Stok': row.stok,
            'Tanggal Kadaluarsa': row.tanggal_kadaluarsa_display,
            'Batch Number': row.batch_number,
            'Supplier': row.supplier,
            'Status': row.status
        };
    });

    // Tambahkan baris header
    var ws_headers = [
        'Nama Obat', 'Kategori', 'Stok', 'Tanggal Kadaluarsa', 'Batch Number', 'Supplier', 'Status'
    ];
    ws_data.unshift(ws_headers);

    var ws = XLSX.utils.aoa_to_sheet(ws_data);
    var wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Laporan Obat");
    XLSX.writeFile(wb, "Laporan_Obat_" + new Date().toISOString().slice(0,10) + ".xlsx");
});


$(document).ready(function() {
    loadLaporanData();
});
</script>