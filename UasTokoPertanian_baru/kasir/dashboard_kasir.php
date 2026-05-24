<?php
ob_start();
session_start();
require_once '../Database.php'; // Naik 1 folder

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Kasir') {
    header("Location: ../index.php"); // Naik 1 folder
    exit;
}

$db = new Database();
$conn = $db->getConnection();
$pesan = "";
$struk_html = "";

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}
if (isset($_GET['reset'])) {
    $_SESSION['keranjang'] = [];
    header("Location: dashboard_kasir.php");
    exit;
}

// 1. Panggil file logika transaksi di belakang layar
include 'proses_transaksi.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kasir - AgroPOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .nav-tabs .nav-link { font-weight: 600; color: #495057; }
        .nav-tabs .nav-link.active { color: #0d6efd; font-weight: bold; border-bottom: 3px solid #0d6efd; }
        @media screen { .struk-print { display: none; } }
        @media print {
            @page { size: 58mm auto; margin: 0; } 
            body { margin: 0; padding: 2mm; background-color: white; }
            .struk-print { display: block; width: 100%; font-family: 'Courier New', Courier, monospace; font-size: 11px; color: black; }
            .d-print-none { display: none !important; }
        }
    </style>
</head>
<body>

<!-- Bagian Struk yang akan di-print tersembunyi di sini -->
<?= $struk_html ?>

<!-- NAVBAR (Warna Biru untuk membedakan dari Pemilik yang warna Hijau) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 d-print-none shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#"><i class="bi bi-cart-check me-2"></i>AgroPOS (Panel Kasir)</a>
        <div class="navbar-nav ms-auto align-items-center">
            <span class="nav-link text-white me-3"><i class="bi bi-person-circle me-1"></i> <?= $_SESSION['username'] ?></span>
            <a class="btn btn-danger btn-sm rounded-pill px-3 shadow" href="../logout.php">Keluar</a>
        </div>
    </div>
</nav>

<div class="container d-print-none pb-5">
    <?= $pesan ?>

    <?php if(empty($pesan) || strpos($pesan, 'Gagal') !== false): ?>
        
        <!-- NAVIGASI TAB MODULAR -->
        <ul class="nav nav-tabs mb-4" id="kasirTab" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#transaksi" type="button"><i class="bi bi-shop me-2"></i>Transaksi Baru</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#riwayat" type="button"><i class="bi bi-clock-history me-2"></i>Riwayat Hari Ini</button></li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: TRANSAKSI -->
            <div class="tab-pane fade show active" id="transaksi" role="tabpanel">
                <?php include 'tab_transaksi.php'; ?>
            </div>
            
            <!-- TAB 2: RIWAYAT -->
            <div class="tab-pane fade" id="riwayat" role="tabpanel">
                <?php include 'tab_riwayat.php'; ?>
            </div>
        </div>

    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>