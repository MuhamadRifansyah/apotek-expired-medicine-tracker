// assets/js/script.js (VERSI FINAL DENGAN FIX EXPORT TO EXCEL)

// Helper function (diletakkan di luar $(document).ready() agar bisa diakses global)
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

// Variabel global untuk menyimpan instance chart agar bisa dihancurkan nanti
let kategoriChartInstance;
let statusChartInstance;

// --- KODE UTAMA YANG BERJALAN SAAT DOM DAN JQUERY SIAP ---
// Ini adalah satu-satunya blok $(document).ready() di file ini.
$(document).ready(function() {

    // --- LOGIKA TOGGLE SIDEBAR MENU ---
    $("#menu-toggle").click(function(e) {
        e.preventDefault();
        $("#wrapper").toggleClass("toggled");
    });

    // --- Variabel untuk instance DataTables (Deklarasikan di scope ini) ---
    // PENTING: Deklarasikan 'laporanTableInstance' di sini agar bisa diakses oleh fungsi export.
    let laporanTableInstance; 

    // --- Fungsi Utama untuk Memuat Data Laporan ---
    function loadLaporanData() {
        // Hanya jalankan jika elemen laporan ada
        if (!document.getElementById('laporanTable')) {
            return;
        }

        $.ajax({
            url: 'api/laporan_data.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                // Hancurkan DataTable yang sudah ada jika ada
                if ($.fn.DataTable.isDataTable('#laporanTable')) {
                    $('#laporanTable').DataTable().destroy();
                }

                // Inisialisasi DataTable dan ASSIGN KE VARIABEL laporanTableInstance
                laporanTableInstance = $('#laporanTable').DataTable({ 
                    "language": {
                        "url": "assets/js/datatables/id.json" // Pastikan path ini benar
                    },
                    "destroy": true, 
                    orderCellsTop: true,
                    fixedHeader: true,
                    data: response.list_obat, 
                    columns: [
                        { data: 'nama_obat' },             // Kolom 0
                        { data: 'kategori' },              // Kolom 1
                        { data: 'stok' },                  // Kolom 2
                        { data: 'tanggal_kadaluarsa_display' }, // Kolom 3
                        { data: 'batch_number' },          // Kolom 4
                        { data: 'supplier' },              // Kolom 5
                        { data: 'status' }                 // Kolom 6
                    ],
                    initComplete: function () {
                        let api = this.api(); // DataTables API instance

                        api.columns([1, 5, 6]).every(function () {
                            let column = this;
                            let header = $('#filters th').eq(column.index());
                            let select = $('<select class="form-select form-select-sm"><option value="">Semua</option></select>')
                                .appendTo(header.empty())
                                .on('change', function () {
                                    let val = $.fn.dataTable.util.escapeRegex($(this).val());
                                    column.search(val ? '^' + val + '$' : '', true, false).draw();
                                });
                            if (column.index() === 6) {
                                let statuses = ['Aman', 'Mendekati', 'Kadaluarsa', 'Dikembalikan'];
                                $.each(statuses, function(i, d) {
                                    select.append('<option value="' + d + '">' + d + '</option>');
                                });
                            } else {
                                column.data().unique().sort().each(function (d, j) {
                                    if (d) {
                                        select.append('<option value="' + d + '">' + d + '</option>');
                                    }
                                });
                            }
                        });
                    }
                });

                // Update Charts
                updateCharts(response.stats_obat, response.kategori_stats);

                // --- PENTING: PASANG EVENT LISTENER EXPORT EXCEL DI SINI ---
                // Ini memastikan tombol hanya aktif setelah DataTables siap dan terisi data
                // Pasang event listener setelah laporanTableInstance didefinisikan
                document.getElementById('export-excel').addEventListener('click', function() {
                    // Cek lagi untuk keamanan, meskipun seharusnya sudah diinisialisasi
                    if (typeof laporanTableInstance === 'undefined' || !$.fn.DataTable.isDataTable(laporanTableInstance)) {
                         alert("Tabel laporan belum dimuat atau tidak ditemukan. Mohon refresh halaman.");
                         return; // Hentikan eksekusi jika tabel tidak siap
                    }

                    const filteredData = laporanTableInstance.rows({ search: 'applied' }).data().toArray();
                    if (filteredData.length === 0) { alert("Tidak ada data untuk diekspor."); return; }
                    const ws_data = filteredData.map(item => {
                        return {
                            'Nama Obat': item.nama_obat, 
                            'Kategori': item.kategori, 
                            'Stok': item.stok,
                            'Tanggal Kadaluarsa': item.tanggal_kadaluarsa_display,
                            'Batch Number': item.batch_number, 
                            'Supplier': item.supplier, 
                            'Status': item.status
                        };
                    });
                    const worksheet = XLSX.utils.json_to_sheet(ws_data);
                    const workbook = XLSX.utils.book_new();
                    XLSX.utils.book_append_sheet(workbook, worksheet, "Laporan Obat");
                    XLSX.writeFile(workbook, "Laporan_Obat_" + new Date().toISOString().slice(0,10) + ".xlsx");
                });

            }, // End of success callback for loadLaporanData
            error: function(xhr, status, error) {
                console.error('Error fetching laporan data:', status, error, xhr.responseText);
                let errorMessage = '<tr><td colspan="7" class="text-center text-danger">Gagal memuat laporan. Silakan periksa koneksi atau konsol browser.</td></tr>';
                if (xhr.responseText) {
                    errorMessage += '<tr><td colspan="7" class="text-center text-info">Pesan Server: <pre>' + xhr.responseText.substring(0, 500) + '...</pre></td></tr>';
                }
                $('#laporanTable tbody').html(errorMessage);
            }
        });
    }

    // --- Fungsi untuk memperbarui Chart (Laporan) ---
    function updateCharts(stats, kategoriStats) {
        // Chart Komposisi Obat per Kategori
        const kategoriLabels = Object.keys(kategoriStats);
        const kategoriData = Object.values(kategoriStats);
        const ctxKategori = document.getElementById('kategoriChart').getContext('2d');
        if (window.kategoriChartInstance) { window.kategoriChartInstance.destroy(); }
        window.kategoriChartInstance = new Chart(ctxKategori, {
            type: 'pie',
            data: {
                labels: kategoriLabels,
                datasets: [{ data: kategoriData, backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796'], }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // Chart Status Obat
        const statusLabels = ['Aman', 'Mendekati Kadaluarsa', 'Sudah Kadaluarsa', 'Dikembalikan'];
        const statusData = [stats.aman, stats.mendekati, stats.kadaluarsa, stats.dikembalikan];
        const ctxStatus = document.getElementById('statusChart').getContext('2d');
        if (window.statusChartInstance) { window.statusChartInstance.destroy(); }
        window.statusChartInstance = new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{ data: statusData, backgroundColor: ['#1cc88a', '#f6c23e', '#e74a3b', '#2e59d9'], }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    // --- Fungsi untuk Memuat Detail Dashboard di Modal ---
    function loadDashboardDetailModal() {
        $('.card-link').on('click', function(e) {
            e.preventDefault();

            const type = $(this).data('type');
            const title = $(this).data('title');

            $('#detailModalLabel').text('Detail - ' + title);
            $('#modal-table-content').html('<p class="text-center">Memuat data...</p>');

            $('#detailModal').modal('show');

            $.ajax({
                url: 'api/detail_dashboard.php',
                type: 'GET',
                data: { type: type },
                dataType: 'json',
                success: function(data) {
                    let tableHtml = '';
                    if (data.length > 0) {
                        tableHtml += '<div class="table-responsive">';
                        tableHtml += '<table class="table table-bordered table-striped">';
                        tableHtml += '<thead class="thead-light"><tr><th>Nama Obat</th><th>Kategori</th><th>Stok</th><th>Tgl Kadaluarsa</th><th>Batch</th><th>Supplier</th></tr></thead>';
                        tableHtml += '<tbody>';

                        data.forEach(function(item) {
                            tableHtml += '<tr>';
                            tableHtml += '<td>' + item.nama_obat + '</td>';
                            tableHtml += '<td>' + item.kategori + '</td>';
                            tableHtml += '<td>' + item.stok + '</td>';
                            tableHtml += '<td>' + item.tanggal_kadaluarsa_display + '</td>';
                            tableHtml += '<td>' + item.batch_number + '</td>';
                            tableHtml += '<td>' + item.supplier + '</td>';
                            tableHtml += '</tr>';
                        });

                        tableHtml += '</tbody></table></div>';
                    } else {
                        tableHtml = '<p class="text-center">Tidak ada data untuk kategori ini.</p>';
                    }
                    
                    $('#modal-table-content').html(tableHtml);
                },
                error: function(xhr, status, error) {
                    console.error('Error fetching detail dashboard data:', status, error, xhr.responseText);
                    let errorMessage = '<p class="text-center text-danger">Gagal memuat data. Silakan coba lagi.</p>';
                    if (xhr.responseText) {
                        errorMessage += '<div class="alert alert-info mt-2">Pesan Server: <pre>' + xhr.responseText.substring(0, 500) + '...</pre></div>';
                    }
                    $('#modal-table-content').html(errorMessage);
                }
            });
        });
    }

    // Panggil fungsi-fungsi pemuatan data saat DOM dan jQuery siap
    // PENTING: Panggil loadLaporanData() jika elemen laporan ada
    if ($('#laporanTable').length) { 
        loadLaporanData();
    }

    // Panggil loadDashboardDetailModal() jika elemen modal dashboard ada
    if ($('#detailModal').length) {
        loadDashboardDetailModal();
    }
});