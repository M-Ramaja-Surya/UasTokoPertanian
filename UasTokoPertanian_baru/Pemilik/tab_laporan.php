<?php
// ==========================================
// 1. TANGKAP FILTER WAKTU DARI URL
// ==========================================
$filter_waktu = $_GET['filter_waktu'] ?? 'semua';
$filter_bulan = $_GET['filter_bulan'] ?? date('Y-m');

// ==========================================
// 2. LOGIKA QUERY BERDASARKAN WAKTU
// ==========================================
$query_lap = "SELECT t.*, p.nama_produk, p.harga_beli FROM transaksi t JOIN products p ON t.id_produk = p.id_produk WHERE 1=1";
$params = [];

if ($filter_waktu == 'hari_ini') {
    $query_lap .= " AND DATE(t.waktu_transaksi) = CURDATE()";
} else if ($filter_waktu == '1minggu') {
    $query_lap .= " AND DATE(t.waktu_transaksi) >= DATE_SUB(CURDATE(), INTERVAL 1 WEEK)";
} else if ($filter_waktu == '1bulan') {
    $query_lap .= " AND DATE(t.waktu_transaksi) >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
} else if ($filter_waktu == 'pilih_bulan') {
    $query_lap .= " AND DATE_FORMAT(t.waktu_transaksi, '%Y-%m') = :bulan";
    $params[':bulan'] = $filter_bulan;
}

$query_lap .= " ORDER BY t.waktu_transaksi DESC";

$stmt_lap = $conn->prepare($query_lap);
$stmt_lap->execute($params);
$laporan = $stmt_lap->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 3. HITUNG TOTAL AWAL
// ==========================================
$total_omset = 0;
$total_modal = 0;

foreach($laporan as $l) {
    $total_omset += $l['total_harga'];
    $harga_beli = $l['harga_beli'] ?? 0;
    $total_modal += ($harga_beli * $l['jumlah_beli']);
}
$keuntungan = $total_omset - $total_modal;
$total_trx = count($laporan);

// ==========================================
// 4. LOGIKA ITEM TERLARIS (DINAMIS SESUAI FILTER)
// ==========================================
$query_top = "SELECT p.nama_produk, SUM(t.jumlah_beli) as total_qty 
              FROM transaksi t 
              JOIN products p ON t.id_produk = p.id_produk 
              WHERE 1=1";

if ($filter_waktu == 'hari_ini') {
    $query_top .= " AND DATE(t.waktu_transaksi) = CURDATE()";
} else if ($filter_waktu == '1minggu') {
    $query_top .= " AND DATE(t.waktu_transaksi) >= DATE_SUB(CURDATE(), INTERVAL 1 WEEK)";
} else if ($filter_waktu == '1bulan') {
    $query_top .= " AND DATE(t.waktu_transaksi) >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
} else if ($filter_waktu == 'pilih_bulan') {
    $query_top .= " AND DATE_FORMAT(t.waktu_transaksi, '%Y-%m') = :bulan_top";
}

$query_top .= " GROUP BY t.id_produk ORDER BY total_qty DESC LIMIT 5";
$stmt_top = $conn->prepare($query_top);

if ($filter_waktu == 'pilih_bulan') {
    $stmt_top->execute([':bulan_top' => $filter_bulan]);
} else {
    $stmt_top->execute();
}
$top_items = $stmt_top->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid px-0 text-start text-dark">
    
    <div class="row mb-4">
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card bg-success text-white shadow-sm border-0 h-100 rounded-3 hover-lift">
                <div class="card-body p-4">
                    <h6 class="text-white-50 fw-bold mb-1"><i class="bi bi-wallet2 me-2"></i>TOTAL OMSET</h6>
                    <h2 class="fw-bold mb-0" id="cardOmset">Rp <?= number_format($total_omset, 0, ',', '.') ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card bg-primary text-white shadow-sm border-0 h-100 rounded-3 hover-lift">
                <div class="card-body p-4">
                    <h6 class="text-white-50 fw-bold mb-1"><i class="bi bi-graph-up-arrow me-2"></i>PROFIT BERSIH</h6>
                    <h2 class="fw-bold mb-0" id="cardProfit">Rp <?= number_format($keuntungan, 0, ',', '.') ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-dark shadow-sm border-0 h-100 rounded-3 hover-lift">
                <div class="card-body p-4">
                    <h6 class="text-dark-50 fw-bold mb-1"><i class="bi bi-receipt me-2"></i>TOTAL TRANSAKSI</h6>
                    <h2 class="fw-bold mb-0" id="cardTrx"><?= $total_trx ?> <span class="fs-5 fw-normal">Item</span></h2>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-5">
            <div class="card card-custom p-4 shadow-sm h-100 hover-lift">
                <h6 class="fw-bold mb-3 small opacity-75">FILTER PERIODE</h6>
                <form method="GET" action="" class="row g-2 align-items-center mb-0">
                    <div class="col-12 mb-2">
                        <select name="filter_waktu" id="filter_waktu" class="form-select border-success shadow-sm" onchange="toggleBulan()">
                            <option value="semua" <?= $filter_waktu == 'semua' ? 'selected' : '' ?>>Semua Waktu</option>
                            <option value="hari_ini" <?= $filter_waktu == 'hari_ini' ? 'selected' : '' ?>>Hari Ini</option>
                            <option value="1minggu" <?= $filter_waktu == '1minggu' ? 'selected' : '' ?>>1 Minggu Terakhir</option>
                            <option value="1bulan" <?= $filter_waktu == '1bulan' ? 'selected' : '' ?>>1 Bulan Terakhir</option>
                            <option value="pilih_bulan" <?= $filter_waktu == 'pilih_bulan' ? 'selected' : '' ?>>Pilih Bulan...</option>
                        </select>
                    </div>
                    <div class="col-12 mb-2" id="box_bulan" style="display: <?= $filter_waktu == 'pilih_bulan' ? 'block' : 'none' ?>;">
                        <input type="month" name="filter_bulan" class="form-control border-success shadow-sm" value="<?= $filter_bulan ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success w-100 fw-bold shadow-sm">Terapkan Filter</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card card-custom p-4 shadow-sm h-100 hover-lift">
                <h6 class="fw-bold mb-3 small opacity-75"><i class="bi bi-fire text-danger me-1"></i>ITEM TERLARIS PERIODE INI</h6>
                <div class="d-flex flex-wrap gap-2">
                    <?php if(count($top_items) > 0): ?>
                        <?php foreach($top_items as $top): ?>
                            <div class="p-2 border rounded bg-light d-flex justify-content-between align-items-center" style="min-width: 180px;">
                                <span class="small fw-bold text-truncate me-2" style="max-width: 120px;"><?= $top['nama_produk'] ?></span>
                                <span class="badge bg-danger rounded-pill"><?= $top['total_qty'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted small italic">Belum ada data transaksi.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-custom p-4 shadow-sm text-start text-dark hover-lift">
        <div class="d-flex justify-content-between mb-4 align-items-center">
            <h5 class="fw-bold mb-0">Riwayat Penjualan</h5>
            <div class="gap-2 d-flex align-items-center">
                <select id="filterKasir" class="form-select form-select-sm shadow-sm border-primary" style="width: 150px; cursor: pointer;">
                    <option value="">Semua Kasir</option>
                    <?php 
                    $daftar_kasir = array_unique(array_column($laporan, 'username_kasir'));
                    foreach($daftar_kasir as $k): ?>
                        <option value="<?= $k ?>"><?= $k ?></option>
                    <?php endforeach; ?>
                </select>
                <a href="export_excel.php" class="btn btn-success btn-sm px-3 shadow-sm text-white rounded-pill">Excel</a>
                <button onclick="window.print()" class="btn btn-secondary btn-sm px-3 shadow-sm rounded-pill">Cetak</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light"><tr><th>Waktu</th><th>Kasir</th><th>Barang</th><th class="text-center">Qty</th><th class="text-end pe-3">Total</th></tr></thead>
                <tbody id="bodyLaporan">
                    <?php 
                    $rev = 0; 
                    foreach($laporan as $l): 
                        $rev += $l['total_harga']; 
                        $harga_beli_baris = $l['harga_beli'] ?? 0;
                        $untung_per_baris = $l['total_harga'] - ($harga_beli_baris * $l['jumlah_beli']);
                    ?>
                    <tr class="baris-laporan">
                        <td class="small text-muted"><i class="bi bi-clock me-1"></i><?= date('d/m/Y H:i', strtotime($l['waktu_transaksi'])) ?></td>
                        <td class="nama-kasir"><span class="badge bg-light text-dark border"><?= $l['username_kasir'] ?></span></td>
                        <td class="fw-bold"><?= $l['nama_produk'] ?></td>
                        <td class="text-center"><span class="badge bg-success rounded-pill"><?= $l['jumlah_beli'] ?></span></td>
                        <td class="text-end fw-bold text-success cell-total pe-3" data-harga="<?= $l['total_harga'] ?>" data-untung="<?= $untung_per_baris ?>">Rp <?= number_format($l['total_harga'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-dark">
                    <tr><td colspan="4" class="text-end fw-bold text-white py-3">TOTAL PENDAPATAN DARI TABEL:</td><td class="text-end fw-bold text-white py-3 pe-3" id="totalLaporan">Rp <?= number_format($rev, 0, ',', '.') ?></td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
    function toggleBulan() {
        let filter = document.getElementById('filter_waktu').value;
        let boxBulan = document.getElementById('box_bulan');
        boxBulan.style.display = (filter === 'pilih_bulan') ? 'block' : 'none';
    }

    setTimeout(function() {
        document.getElementById('filterKasir').addEventListener('change', function() {
            let filterValue = this.value.toLowerCase();
            let rows = document.querySelectorAll('.baris-laporan');
            
            let currentOmset = 0;
            let currentProfit = 0;
            let currentTrx = 0;

            rows.forEach(row => {
                let kasir = row.querySelector('.nama-kasir').innerText.toLowerCase();
                let harga = parseFloat(row.querySelector('.cell-total').getAttribute('data-harga'));
                let untung = parseFloat(row.querySelector('.cell-total').getAttribute('data-untung'));
                
                if (filterValue === "" || kasir === filterValue) { 
                    row.style.display = ""; 
                    currentOmset += harga; 
                    currentProfit += untung;
                    currentTrx += 1;
                } else { 
                    row.style.display = "none"; 
                }
            });
            
            let formatRp = (angka) => "Rp " + angka.toLocaleString('id-ID');
            document.getElementById('totalLaporan').innerText = formatRp(currentOmset);
            document.getElementById('cardOmset').innerText = formatRp(currentOmset);
            document.getElementById('cardProfit').innerText = formatRp(currentProfit);
            document.getElementById('cardTrx').innerHTML = currentTrx + ' <span class="fs-5 fw-normal">Item</span>';
        });
    }, 500);

    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('filter_waktu')) {
            let tabLaporan = document.querySelectorAll('button, a, .nav-link');
            tabLaporan.forEach(tab => {
                if(tab.textContent.trim() === 'Laporan') {
                    tab.click();
                }
            });
        }
    });
</script>