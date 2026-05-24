<?php
$hari_ini = date('Y-m-d');
$usr_kasir = $_SESSION['username'];

$stmt_riwayat = $conn->prepare("SELECT t.*, p.nama_produk 
                                FROM transaksi t 
                                JOIN products p ON t.id_produk = p.id_produk 
                                WHERE t.username_kasir = :kasir AND DATE(t.waktu_transaksi) = :tgl 
                                ORDER BY t.waktu_transaksi DESC");
$stmt_riwayat->execute([':kasir' => $usr_kasir, ':tgl' => $hari_ini]);
$riwayat_kasir = $stmt_riwayat->fetchAll(PDO::FETCH_ASSOC);

$total_setoran = 0;
?>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white pt-4 pb-3">
        <h5 class="mb-0 text-primary fw-bold"><i class="bi bi-journal-text me-2"></i>Setoran Anda Hari Ini</h5>
        <small class="text-muted">Hanya menampilkan transaksi yang Anda proses pada tanggal <?= date('d M Y') ?></small>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th class="ps-4">Waktu</th><th>Barang</th><th class="text-center">Qty</th><th class="text-end pe-4">Total Harga</th></tr>
            </thead>
            <tbody>
                <?php if(count($riwayat_kasir) > 0): ?>
                    <?php foreach($riwayat_kasir as $r): $total_setoran += $r['total_harga']; ?>
                    <tr>
                        <td class="ps-4 text-muted small"><?= date('H:i', strtotime($r['waktu_transaksi'])) ?> WIB</td>
                        <td class="fw-bold"><?= $r['nama_produk'] ?></td>
                        <td class="text-center"><?= $r['jumlah_beli'] ?></td>
                        <td class="text-end pe-4 fw-bold text-success">Rp <?= number_format($r['total_harga'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada transaksi hari ini.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot class="table-primary">
                <tr>
                    <td colspan="3" class="text-end fw-bold">TOTAL UANG DI LACI (SETORAN):</td>
                    <td class="text-end pe-4 fw-bold fs-5">Rp <?= number_format($total_setoran, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>