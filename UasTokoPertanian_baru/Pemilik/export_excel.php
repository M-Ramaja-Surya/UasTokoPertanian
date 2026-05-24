<?php
session_start();
// Ingat pakai ../ karena file ini ada di dalam folder pemilik/
require_once '../Database.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Pemilik') {
    header("Location: ../index.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();

// Ambil semua data transaksi
$stmt = $conn->prepare("SELECT t.*, p.nama_produk 
                        FROM transaksi t 
                        JOIN products p ON t.id_produk = p.id_produk 
                        ORDER BY t.waktu_transaksi DESC");
$stmt->execute();
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// HEADER AJAIB: Memberitahu browser untuk mendownload file Excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Penjualan_AgroPOS_Martapura.xls");
?>

<!-- Format Tabel yang akan dibaca oleh Excel -->
<table border="1">
    <thead>
        <tr>
            <th colspan="5" style="font-size: 16px; font-weight: bold; text-align: center;">
                LAPORAN PENJUALAN AGROPOS MARTAPURA
            </th>
        </tr>
        <tr>
            <th>Waktu Transaksi</th>
            <th>Kasir</th>
            <th>Nama Produk</th>
            <th>Jumlah Beli (Qty)</th>
            <th>Total Harga (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $total_semua = 0;
        foreach($laporan as $l): 
            $total_semua += $l['total_harga'];
        ?>
        <tr>
            <td><?= date('d/m/Y H:i', strtotime($l['waktu_transaksi'])) ?></td>
            <td><?= $l['username_kasir'] ?></td>
            <td><?= $l['nama_produk'] ?></td>
            <td><?= $l['jumlah_beli'] ?></td>
            <td><?= $l['total_harga'] ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4" style="text-align: right; font-weight: bold;">TOTAL PENDAPATAN</td>
            <td style="font-weight: bold;"><?= $total_semua ?></td>
        </tr>
    </tfoot>
</table>