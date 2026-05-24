<?php
// Ambil daftar produk untuk pilihan di form
$stmt = $conn->prepare("SELECT * FROM products WHERE stok > 0");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row">
    <div class="col-md-5">
        <div class="card shadow-sm mb-4 border-0">
            <div class="card-header bg-white border-bottom-0 pt-4"><h5 class="mb-0 text-primary fw-bold"><i class="bi bi-upc-scan me-2"></i>Input Barang</h5></div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">PILIH PRODUK</label>
                        <select name="id_produk" class="form-select bg-light" required>
                            <option value="">-- Silakan Pilih Barang --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= $p['id_produk'] ?>">
                                    <?= $p['nama_produk'] ?> (Stok: <?= $p['stok'] ?> | Rp <?= number_format($p['harga'], 0, ',', '.') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-muted small fw-bold">JUMLAH BELI</label>
                        <input type="number" name="jumlah" class="form-control bg-light" min="1" value="1" required>
                    </div>
                    <button type="submit" name="tambah_keranjang" class="btn btn-primary w-100 fw-bold rounded-pill shadow-sm"><i class="bi bi-cart-plus me-2"></i>Tambah ke Keranjang</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white pt-4 pb-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-success fw-bold"><i class="bi bi-basket2 me-2"></i>Keranjang Belanja</h5>
                <?php if(count($_SESSION['keranjang']) > 0): ?>
                    <a href="?reset=true" class="btn btn-outline-danger btn-sm rounded-pill px-3">Kosongkan</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light"><tr><th class="ps-4">Barang</th><th>Jml</th><th class="pe-4 text-end">Subtotal</th></tr></thead>
                    <tbody>
                        <?php 
                        $grand_total = 0;
                        if (count($_SESSION['keranjang']) > 0): 
                            foreach ($_SESSION['keranjang'] as $item): 
                                $subtotal = $item['harga'] * $item['jumlah'];
                                $grand_total += $subtotal;
                        ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= $item['nama'] ?></td>
                                <td><span class="badge bg-secondary rounded-pill"><?= $item['jumlah'] ?></span></td>
                                <td class="pe-4 text-end text-success fw-bold">Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                            </tr>
                        <?php 
                            endforeach; 
                        else: 
                        ?>
                            <tr><td colspan="3" class="text-center text-muted py-5"><i class="bi bi-cart-x fs-1 d-block mb-2 opacity-50"></i>Keranjang masih kosong</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
           <?php if(count($_SESSION['keranjang']) > 0): ?>
            <div class="card-footer bg-white border-top-0 p-4">
                <!-- Simpan grand_total di dalam atribut data-total agar bisa dibaca JavaScript -->
                <h4 class="text-end mb-4 fw-bold" id="totalBelanja" data-total="<?= $grand_total ?>">
                    Total: Rp <?= number_format($grand_total, 0, ',', '.') ?>
                </h4>
                
                <form method="POST" action="">
                    <!-- Input Uang Pembeli -->
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">UANG DIBAYARKAN (Rp)</label>
                        <input type="number" name="uang_bayar" id="uangBayar" class="form-control form-control-lg fw-bold text-end bg-light" placeholder="0" required onkeyup="hitungKembalian()" min="<?= $grand_total ?>">
                    </div>

                    <!-- Tampilan Kembalian Real-time -->
                    <div class="mb-4 d-flex justify-content-between align-items-center bg-light p-3 border rounded">
                        <span class="text-muted fw-bold">KEMBALIAN:</span>
                        <span class="fs-4 fw-bold text-secondary" id="textKembalian">Rp 0</span>
                    </div>

                    <button type="submit" name="proses_pembayaran" id="btnProses" class="btn btn-success w-100 btn-lg fw-bold rounded-pill shadow" disabled>
                        <i class="bi bi-cash-coin me-2"></i>Proses Pembayaran
                    </button>
                </form>
            </div>

            <!-- Script Pintar untuk Menghitung Otomatis -->
            <script>
            function hitungKembalian() {
                // Ambil nilai total belanja dan uang yang diketik kasir
                let total = parseInt(document.getElementById('totalBelanja').getAttribute('data-total'));
                let bayar = parseInt(document.getElementById('uangBayar').value) || 0;
                let kembalian = bayar - total;
                
                let textKembalian = document.getElementById('textKembalian');
                let btnProses = document.getElementById('btnProses');

                // Logika Validasi Informatika
                if (bayar >= total) {
                    // Jika uang pas atau lebih: Tampilkan warna hijau dan aktifkan tombol bayar
                    textKembalian.innerHTML = "Rp " + kembalian.toLocaleString('id-ID');
                    textKembalian.className = "fs-4 fw-bold text-success";
                    btnProses.disabled = false;
                } else {
                    // Jika uang kurang: Tampilkan warna merah dan matikan tombol bayar
                    textKembalian.innerHTML = "Uang Kurang!";
                    textKembalian.className = "fs-5 fw-bold text-danger";
                    btnProses.disabled = true;
                }
            }
            </script>
            <?php endif; ?>
        </div>
    </div>
</div>