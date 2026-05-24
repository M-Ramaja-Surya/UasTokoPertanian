<?php
session_start();
require_once '../Database.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Pemilik') {
    header("Location: ../index.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Master Dashboard - AgroPOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #1b4332; --secondary-color: #2d6a4f; }
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .header-bg { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); padding: 40px 0 100px 0; color: white; }
        .main-container { margin-top: -70px; }
        .nav-tabs { border: none; gap: 10px; }
        .nav-tabs .nav-link { border: none; border-radius: 10px; color: white; background: rgba(255,255,255,0.1); font-weight: 600; padding: 12px 25px; transition: 0.3s; }
        .nav-tabs .nav-link.active { background: white !important; color: var(--primary-color) !important; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .icon-shadow { text-shadow: 0 0 15px rgba(0, 123, 255, 0.6); color: #007bff; }
        .btn-plus-stok { color: var(--secondary-color); cursor: pointer; transition: 0.2s; }
        .btn-plus-stok:hover { transform: scale(1.2); }
        
        /* EFEK HOVER TERANGKAT (BARU DITAMBAHKAN) */
        .hover-lift {
            transition: transform 0.3s ease-out, box-shadow 0.3s ease-out;
        }
        .hover-lift:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(25, 135, 84, 0.15) !important;
            z-index: 10;
        }
    </style>
</head>
<body>

<div class="header-bg">
    <div class="container d-flex justify-content-between align-items-center text-start">
        <div>
            <h2 class="fw-bold mb-0 text-white">AgroPOS Martapura</h2>
            <p class="opacity-75 mb-0 text-white">Sistem Manajemen Terpadu Informatika</p>
        </div>
        <div class="text-end">
            <span class="d-block small opacity-75 text-white">Selamat Datang,</span>
            <span class="fw-bold me-2 text-white"><?= $_SESSION['username'] ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger rounded-pill px-3 shadow">Keluar</a>
        </div>
    </div>
</div>

<div class="container main-container pb-5">
    <ul class="nav nav-tabs mb-4" id="masterTab" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#barang" type="button"><i class="bi bi-box-seam me-2 icon-shadow"></i>Inventaris</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#laporan" type="button"><i class="bi bi-file-earmark-bar-graph me-2 icon-shadow"></i>Laporan</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#user" type="button"><i class="bi bi-people me-2 icon-shadow"></i>Kelola User</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="barang" role="tabpanel">
            <?php include 'tab_inventaris.php'; ?>
        </div>
        
        <div class="tab-pane fade" id="laporan" role="tabpanel">
            <?php include 'tab_laporan.php'; ?>
        </div>
        
        <div class="tab-pane fade" id="user" role="tabpanel">
            <?php include 'tab_user.php'; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</body>
</html>