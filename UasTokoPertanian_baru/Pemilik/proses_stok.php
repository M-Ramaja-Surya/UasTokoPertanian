<?php
session_start();
require_once '../Database.php';
require_once '../produk.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db   = new Database();
    $conn = $db->getConnection();

    $id              = $_POST['id_produk'];
    $tambah          = (int)$_POST['jumlah_tambah'];
    $harga_beli_baru = (int)$_POST['harga_beli_baru'];
    $tgl_baru        = isset($_POST['tgl_kadaluarsa']) && !empty($_POST['tgl_kadaluarsa']) ? $_POST['tgl_kadaluarsa'] : null;

    // Ambil data produk dari database
    $stmt = $conn->prepare("SELECT * FROM products WHERE id_produk = :id");
    $stmt->execute([':id' => $id]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($p) {
        // Pilih class sesuai tipe produk
        if ($p['tipe_produk'] === 'Bahan') {
            $produk = new BahanKimiaOrganik(
                $p['id_produk'], $p['nama_produk'], $p['harga'], $harga_beli_baru,
                $p['stok'], $p['jenis_bahan'], $tgl_baru ?? $p['tgl_kadaluarsa']
            );
        } else if ($p['tipe_produk'] === 'Bibit') {
            $produk = new BibitPertanian(
                $p['id_produk'], $p['nama_produk'], $p['harga'], $harga_beli_baru,
                $p['stok'], $p['jenis_tanaman'], $tgl_baru ?? $p['tgl_kadaluarsa']
            );
        } else {
            $produk = new AlatPertanian(
                $p['id_produk'], $p['nama_produk'], $p['harga'], $harga_beli_baru,
                $p['stok'], $p['masa_garansi']
            );
        }

        // Pakai tambahStok() dulu di object ✅
        if ($produk->tambahStok($tambah)) {
            // Kalau valid baru update ke database ✅
            $stok_baru = $p['stok'] + $tambah;
            $produk->updateStokKeBasisData($stok_baru, $harga_beli_baru, $tgl_baru);
        }
    }

    header("Location: dashboard_pemilik.php");
    exit;
}