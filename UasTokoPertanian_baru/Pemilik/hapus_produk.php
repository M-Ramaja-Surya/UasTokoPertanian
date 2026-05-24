<?php
session_start();
require_once '../Database.php';

// Proteksi Halaman: Hanya Pemilik yang bisa menghapus
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Pemilik') {
    header("Location: ../index.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    $db = new Database();
    $conn = $db->getConnection();

    // Query untuk menghapus produk berdasarkan ID
    $query = "DELETE FROM products WHERE id_produk = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $id);

    if ($stmt->execute()) {
        header("Location: dashboard_pemilik.php?status=terhapus");
    } else {
        header("Location: dashboard_pemilik.php?status=gagal");
    }
} else {
    header("Location: dashboard_pemilik.php");
}
exit;