<?php
// AMBIL DATA KHUSUS INVENTARIS
$stmt_prod = $conn->prepare("SELECT * FROM products");
$stmt_prod->execute();
$products = $stmt_prod->fetchAll(PDO::FETCH_ASSOC);

$hari_ini = date('Y-m-d');
$stmt_today = $conn->prepare("SELECT SUM(total_harga) as total, COUNT(*) as transaksi FROM transaksi WHERE DATE(waktu_transaksi) = :tgl");
$stmt_today->bindParam(':tgl', $hari_ini);
$stmt_today->execute();
$res_today = $stmt_today->fetch(PDO::FETCH_ASSOC);
$omzet_hari_ini = $res_today['total'] ?? 0;
$trx_hari_ini = $res_today['transaksi'] ?? 0;

$stmt_items = $conn->prepare("SELECT p.nama_produk, SUM(t.jumlah_beli) as total_qty FROM transaksi t JOIN products p ON t.id_produk = p.id_produk WHERE DATE(t.waktu_transaksi) = :tgl GROUP BY t.id_produk ORDER BY total_qty DESC LIMIT 3");
$stmt_items->bindParam(':tgl', $hari_ini);
$stmt_items->execute();
$barang_terjual = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

$stmt_kasir = $conn->prepare("SELECT username_kasir, COUNT(*) as total_trx FROM transaksi WHERE DATE(waktu_transaksi) = :tgl GROUP BY username_kasir ORDER BY total_trx DESC LIMIT 1");
$stmt_kasir->bindParam(':tgl', $hari_ini);
$stmt_kasir->execute();
$kasir_aktif = $stmt_kasir->fetch(PDO::FETCH_ASSOC);

$stmt_alert = $conn->prepare("SELECT nama_produk, tgl_kadaluarsa FROM products WHERE tgl_kadaluarsa BETWEEN :tgl AND DATE_ADD(:tgl, INTERVAL 30 DAY) LIMIT 1");
$stmt_alert->bindParam(':tgl', $hari_ini);
$stmt_alert->execute();
$alert_tgl = $stmt_alert->fetch(PDO::FETCH_ASSOC);

$stmt_pie = $conn->prepare("SELECT tipe_produk, COUNT(*) as jumlah FROM products GROUP BY tipe_produk");
$stmt_pie->execute();
$data_pie = $stmt_pie->fetchAll(PDO::FETCH_ASSOC);
$labels_pie = []; $values_pie = [];
foreach ($data_pie as $row) { $labels_pie[] = $row['tipe_produk']; $values_pie[] = $row['jumlah']; }

// ==========================================
// TAMBAHAN: FITUR PERINGATAN (STOK & KADALUARSA)
// ==========================================
$stmt_habis = $conn->prepare("SELECT nama_produk FROM products WHERE stok = 0");
$stmt_habis->execute();
$stok_habis = $stmt_habis->fetchAll(PDO::FETCH_ASSOC);

$stmt_kritis = $conn->prepare("SELECT nama_produk, stok FROM products WHERE stok <= 5 AND stok > 0");
$stmt_kritis->execute();
$stok_kritis = $stmt_kritis->fetchAll(PDO::FETCH_ASSOC);

$stmt_exp = $conn->prepare("SELECT nama_produk, tgl_kadaluarsa FROM products WHERE tgl_kadaluarsa IS NOT NULL AND tgl_kadaluarsa <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND tgl_kadaluarsa >= CURDATE()");
$stmt_exp->execute();
$barang_exp = $stmt_exp->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row mb-4">
    <div class="col-12">
        <?php if (count($stok_habis) > 0): ?>
            <div class="alert alert-danger shadow-sm border-0 border-start border-danger border-4 d-flex align-items-center mb-2">
                <i class="bi bi-x-octagon-fill fs-4 me-3 text-danger"></i>
                <div>
                    <h6 class="fw-bold mb-1">STOK HABIS!</h6>
                    <small>Barang berikut kosong dan tidak bisa dijual: 
                        <?php 
                        $nama_habis = array_column($stok_habis, 'nama_produk');
                        echo "<b>" . implode("</b>, <b>", $nama_habis) . "</b>"; 
                        ?>
                    </small>
                </div>
            </div>
        <?php endif; ?>

        <?php if (count($stok_kritis) > 0): ?>
            <div class="alert alert-warning shadow-sm border-0 border-start border-warning border-4 d-flex align-items-center mb-2">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
                <div>
                    <h6 class="fw-bold mb-1">Peringatan: Stok Menipis!</h6>
                    <small>Segera lakukan restock untuk barang: 
                        <?php foreach($stok_kritis as $k) echo "<b>{$k['nama_produk']} (Sisa: {$k['stok']})</b>, "; ?>
                    </small>
                </div>
            </div>
        <?php endif; ?>

        <?php if (count($barang_exp) > 0): ?>
            <div class="alert alert-info shadow-sm border-0 border-start border-info border-4 d-flex align-items-center mb-2">
                <i class="bi bi-calendar-x-fill fs-4 me-3 text-info"></i>
                <div>
                    <h6 class="fw-bold mb-1">Peringatan: Mendekati Masa Kadaluarsa!</h6>
                    <small>Cek produk Organik/Kimia berikut karena akan kadaluarsa dalam waktu dekat: 
                        <?php foreach($barang_exp as $e) echo "<b>{$e['nama_produk']} (Exp: ".date('d M Y', strtotime($e['tgl_kadaluarsa'])).")</b>, "; ?>
                    </small>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row mb-4 text-start">
    <div class="col-md-8 mb-3">
        <div class="card card-custom p-4 h-100 shadow-sm d-flex flex-row align-items-center hover-lift">
            <div class="flex-grow-1 border-end me-4">
                <h6 class="text-muted fw-bold small mb-1">OMZET HARI INI</h6>
                <h1 class="fw-bold text-success mb-0">Rp <?= number_format($omzet_hari_ini, 0, ',', '.') ?></h1>
                <p class="text-muted mb-1 small fw-bold"><i class="bi bi-check2-circle me-1"></i> <?= $trx_hari_ini ?> transaksi</p>
                <?php if($kasir_aktif): ?>
                    <div class="badge bg-light text-success border small mb-1" style="font-size: 10px;"><i class="bi bi-person-badge me-1"></i> Kasir Tersibuk: <?= $kasir_aktif['username_kasir'] ?></div><br>
                <?php endif; ?>
                <?php if($alert_tgl): ?>
                    <div class="mt-2 p-2 bg-light rounded border-start border-danger border-4 d-inline-block" style="font-size: 10px;">
                        <span class="text-danger fw-bold"><i class="bi bi-alarm me-1"></i> PENJADWALAN:</span><br>
                        <span class="text-dark"><b><?= $alert_tgl['nama_produk'] ?></b> exp: <?= date('d M Y', strtotime($alert_tgl['tgl_kadaluarsa'])) ?></span>
                    </div>
                <?php endif; ?>
            </div>
            <div style="min-width: 250px;">
                <h6 class="text-muted fw-bold small mb-2">ITEM TERLARIS HARI INI</h6>
                <?php if(count($barang_terjual) > 0): ?>
                    <?php foreach($barang_terjual as $bt): ?>
                        <div class="d-flex justify-content-between mb-1 border-bottom pb-1"><span class="small text-dark fw-bold"><?= $bt['nama_produk'] ?></span><span class="badge bg-success rounded-pill" style="font-size: 10px;"><?= $bt['total_qty'] ?> terjual</span></div>
                    <?php endforeach; ?>
                <?php else: ?><p class="small text-muted italic mb-0">Belum ada transaksi.</p><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card card-custom h-100 bg-white p-4 shadow-sm text-center hover-lift">
            <div class="d-flex justify-content-between mb-2"><div class="w-50 border-end"><span class="text-muted small d-block">ITEM</span><span class="fw-bold fs-4"><?= count($products) ?></span></div><div class="w-50"><span class="text-muted small d-block text-danger">KRITIS</span><span class="fw-bold fs-4 text-danger"><?= count(array_filter($products, function($p){return $p['stok'] < 5;})) ?></span></div></div>
            <div style="height: 100px;" class="mb-3"><canvas id="categoryChart"></canvas></div>
            <div class="d-grid gap-2"><a href="tambah_produk.php" class="btn btn-success fw-bold rounded-pill shadow-sm btn-sm text-white">+ Tambah Produk</a></div>
        </div>
    </div>
</div>

<div class="card card-custom p-4 shadow-sm text-start hover-lift">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold text-dark mb-0">Daftar Produk</h5>
        <div class="col-md-4">
            <div class="input-group"><span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-primary"></i></span><input type="text" id="searchInput" class="form-control border-start-0" placeholder="Cari barang..."></div>
        </div>
    </div>
    <table class="table table-hover align-middle" id="productTable">
        <thead><tr class="text-muted small"><th>ID</th><th>PRODUK & DETAIL</th><th class="text-center">KATEGORI</th><th class="text-center">STOK</th><th>HARGA</th><th class="text-center">AKSI</th></tr></thead>
        <tbody>
            <?php foreach($products as $p): ?>
            <tr>
                <td class="small fw-bold text-muted"><?= $p['id_produk'] ?></td>
                <td>
                    <div class="fw-bold text-dark productName"><?= $p['nama_produk'] ?></div>
                    <?php if($p['tipe_produk'] == 'Alat'): ?><small class="text-muted" style="font-size: 11px;"><i class="bi bi-shield-check me-1 text-success"></i> Garansi: <?= !empty($p['masa_garansi']) ? $p['masa_garansi'] : '-' ?></small>
                    <?php else: ?><small class="text-muted" style="font-size: 11px;"><i class="bi bi-calendar-x me-1 text-danger"></i> Exp: <?= !empty($p['tgl_kadaluarsa']) ? date('d/m/Y', strtotime($p['tgl_kadaluarsa'])) : '-' ?></small><?php endif; ?>
                </td>
                <td class="text-center"><span class="badge rounded-pill <?= $p['tipe_produk'] == 'Bahan' ? 'bg-info text-dark' : 'bg-warning text-dark' ?>"><?= $p['tipe_produk'] ?></span></td>
                <td class="text-center"><span class="fw-bold <?= $p['stok'] < 5 ? 'text-danger' : '' ?>"><?= $p['stok'] ?></span><i class="bi bi-plus-circle-fill btn-plus-stok ms-2" data-bs-toggle="modal" data-bs-target="#modalStok<?= $p['id_produk'] ?>"></i></td>
                <td class="fw-bold text-dark">Rp <?= number_format($p['harga'], 0, ',', '.') ?></td>
                <td class="text-center"><div class="btn-group gap-2"><a href="edit_produk.php?id=<?= $p['id_produk'] ?>" class="btn btn-sm btn-outline-warning border-1 rounded">Edit</a><a href="hapus_produk.php?id=<?= $p['id_produk'] ?>" class="btn btn-sm btn-outline-danger border-1 rounded" onclick="return confirm('Hapus?')">Hapus</a></div></td>
            </tr>
            <div class="modal fade" id="modalStok<?= $p['id_produk'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content card-custom shadow border-0">
                        <div class="modal-header border-0 pb-0"><h6 class="fw-bold mb-0">Update Stok</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <form action="proses_stok.php" method="POST">
                            <div class="modal-body p-3 text-start">
                                <input type="hidden" name="id_produk" value="<?= $p['id_produk'] ?>">
                                <p class="small text-muted mb-3"><?= $p['nama_produk'] ?></p>
                                
                                <div class="mb-3">
                                    <label class="small fw-bold opacity-75">JUMLAH TAMBAHAN</label>
                                    <input type="number" name="jumlah_tambah" class="form-control" placeholder="0" required min="1">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="small fw-bold opacity-75">HARGA BELI/MODAL BARU (Rp)</label>
                                    <small class="d-block text-muted mb-1" style="font-size: 10px;">*Abaikan jika harga modal tidak berubah</small>
                                    <input type="number" name="harga_beli_baru" class="form-control border-primary" value="<?= isset($p['harga_beli']) ? $p['harga_beli'] : 0 ?>" required min="0">
                                </div>

                                <?php if($p['tipe_produk'] == 'Bahan'): ?><div class="mb-2"><label class="small fw-bold opacity-75">EXPIRED BARU (OPTIONAL)</label><input type="date" name="tgl_kadaluarsa" class="form-control" value="<?= $p['tgl_kadaluarsa'] ?>"></div><?php endif; ?>
                            </div>
                            <div class="modal-footer border-0 p-3 pt-0"><button type="submit" class="btn btn-success w-100 text-white fw-bold rounded-pill py-2">SIMPAN</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
    setTimeout(function() {
        document.getElementById('searchInput').addEventListener('keyup', function() {
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll('#productTable tbody tr');
            rows.forEach(row => { let name = row.querySelector('.productName').innerText.toLowerCase(); row.style.display = name.includes(filter) ? "" : "none"; });
        });
        new Chart(document.getElementById('categoryChart'), {
            type: 'doughnut', data: { labels: <?= json_encode($labels_pie) ?>, datasets: [{ data: <?= json_encode($values_pie) ?>, backgroundColor: ['#1b4332', '#ffc107', '#40916c'], borderWidth: 0 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, cutout: '70%' }
        });
    }, 500);
</script>