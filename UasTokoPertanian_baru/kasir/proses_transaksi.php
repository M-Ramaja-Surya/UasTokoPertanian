<?php
require_once '../produk.php';

// LOGIKA MENAMBAH BARANG KE KERANJANG
if (isset($_POST['tambah_keranjang'])) {
    $id_produk   = $_POST['id_produk'];
    $jumlah_beli = (int)$_POST['jumlah'];

    $db   = new Database();
    $conn = $db->getConnection();

    $stmt_cek = $conn->prepare("SELECT * FROM products WHERE id_produk = :id");
    $stmt_cek->bindParam(':id', $id_produk);
    $stmt_cek->execute();
    $p = $stmt_cek->fetch(PDO::FETCH_ASSOC);

    if ($p && $p['stok'] >= $jumlah_beli) {
        if (isset($_SESSION['keranjang'][$id_produk])) {
            $_SESSION['keranjang'][$id_produk]['jumlah'] += $jumlah_beli;
        } else {
            $_SESSION['keranjang'][$id_produk] = [
                'nama'          => $p['nama_produk'],
                'harga'         => $p['harga'],
                'jumlah'        => $jumlah_beli,
                'stok_asli'     => $p['stok'],
                'tipe'          => $p['tipe_produk'],
                'jenis'         => $p['jenis_bahan'],
                'tgl_exp'       => $p['tgl_kadaluarsa'],
                'garansi'       => $p['masa_garansi'],
                'jenis_tanaman' => $p['jenis_tanaman'],
            ];
        }
    } else {
        $pesan = "<div class='alert alert-danger d-print-none shadow-sm'><i class='bi bi-exclamation-triangle-fill me-2'></i>Gagal! Stok {$p['nama_produk']} tidak mencukupi.</div>";
    }
}

// LOGIKA PEMBAYARAN
if (isset($_POST['proses_pembayaran']) && count($_SESSION['keranjang']) > 0) {
    $total_belanja_semua = 0;
    $waktu = date('d-m-Y H:i:s');

    $struk_html = "
    <div class='struk-print'>
        <h4 style='text-align:center; margin-bottom: 0;'>AgroPOS Martapura</h4>
        <p style='text-align:center; font-size:12px; margin-top: 0;'>Sistem Pertanian Terpadu<br>{$waktu}</p>
        <hr style='border-top: 1px dashed #000;'>
        Kasir: {$_SESSION['username']}<br>
        <hr style='border-top: 1px dashed #000;'>";

    $db   = new Database();
    $conn = $db->getConnection();

    foreach ($_SESSION['keranjang'] as $id => $item) {
        $total_harga_item     = $item['harga'] * $item['jumlah'];
        $total_belanja_semua += $total_harga_item;

        // Buat object sesuai tipe produk
        if ($item['tipe'] === 'Bahan') {
            $produk = new BahanKimiaOrganik(
                $id, $item['nama'], $item['harga'], 0,
                $item['stok_asli'], $item['jenis'], $item['tgl_exp']
            );
        } else if ($item['tipe'] === 'Bibit') {
            $produk = new BibitPertanian(
                $id, $item['nama'], $item['harga'], 0,
                $item['stok_asli'], $item['jenis_tanaman'], $item['tgl_exp']
            );
        } else {
            $produk = new AlatPertanian(
                $id, $item['nama'], $item['harga'], 0,
                $item['stok_asli'], $item['garansi']
            );
        }

        // Validasi di object dulu, kalau valid baru kurangi di database ✅
        if ($produk->kurangiStok($item['jumlah'])) {
            $produk->kurangiStokDiBasisData($item['jumlah']);
        }

        // Tampilkan cekStatusBarang() di struk ✅
        $status = $produk->cekStatusBarang();

        // Catat transaksi ke database
        $stmt_log = $conn->prepare("INSERT INTO transaksi (id_produk, username_kasir, jumlah_beli, total_harga) VALUES (:id, :kasir, :jumlah, :total)");
        $stmt_log->execute([':id' => $id, ':kasir' => $_SESSION['username'], ':jumlah' => $item['jumlah'], ':total' => $total_harga_item]);

        $struk_html .= "
            {$item['nama']}<br>
            {$item['jumlah']} x Rp " . number_format($item['harga'], 0, ',', '.') . " = Rp " . number_format($total_harga_item, 0, ',', '.') . "<br>
            <small style='color:#888; font-size:10px;'>{$status}</small><br>";
    }

    $struk_html .= "
        <hr style='border-top: 1px dashed #000;'>
        <b>TOTAL: Rp " . number_format($total_belanja_semua, 0, ',', '.') . "</b>
        <hr style='border-top: 1px dashed #000;'>
        <p style='text-align:center; font-size:12px;'>Terima Kasih Telah Berbelanja</p>
    </div>";

    $_SESSION['keranjang'] = [];

    $pesan = "
    <div class='alert alert-success d-print-none shadow-sm'>
        <h5 class='alert-heading'><i class='bi bi-check-circle-fill me-2'></i>Pembayaran Berhasil!</h5>
        <p class='mb-0'>Total belanjaan: <b>Rp " . number_format($total_belanja_semua, 0, ',', '.') . "</b></p>
        <hr>
        <div class='d-flex gap-2'>
            <button type='button' onclick='window.print()' class='btn btn-warning btn-sm fw-bold shadow-sm'><i class='bi bi-printer me-1'></i> Cetak Struk</button>
            <a href='dashboard_kasir.php' class='btn btn-primary btn-sm fw-bold shadow-sm'><i class='bi bi-plus-circle me-1'></i> Transaksi Baru</a>
        </div>
    </div>";
}
?>