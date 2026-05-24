<?php
session_start();
require_once '../Database.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Pemilik') {
    header("Location: ../index.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();

// Format nama file berdasarkan tanggal dan jam backup
$nama_file = "Backup_AgroPOS_" . date("Y-m-d_H-i-s") . ".sql";

// Header agar browser mendownload file teks (.sql)
header('Content-Type: text/plain');
header("Content-Disposition: attachment; filename=\"$nama_file\"");

$sqlScript = "-- ===========================================\n";
$sqlScript .= "-- BACKUP DATABASE AGROPOS MARTAPURA\n";
$sqlScript .= "-- Waktu Backup: " . date('d-m-Y H:i:s') . "\n";
$sqlScript .= "-- ===========================================\n\n";

// 1. Ambil daftar semua tabel
$tables = array();
$stmt_tables = $conn->query("SHOW TABLES");
while($row = $stmt_tables->fetch(PDO::FETCH_NUM)){
    $tables[] = $row[0];
}

// 2. Loop setiap tabel untuk membuat struktur dan datanya
foreach ($tables as $table) {
    // Struktur Tabel (CREATE TABLE)
    $stmt_create = $conn->query("SHOW CREATE TABLE $table");
    $row_create = $stmt_create->fetch(PDO::FETCH_NUM);
    $sqlScript .= "\n-- Struktur untuk tabel `$table`\n";
    $sqlScript .= "DROP TABLE IF EXISTS `$table`;\n";
    $sqlScript .= $row_create[1] . ";\n\n";

    // Isi Data Tabel (INSERT INTO)
    $stmt_data = $conn->query("SELECT * FROM $table");
    $columnCount = $stmt_data->columnCount();

    if ($stmt_data->rowCount() > 0) {
        $sqlScript .= "-- Data untuk tabel `$table`\n";
    }

    while ($row = $stmt_data->fetch(PDO::FETCH_NUM)) {
        $sqlScript .= "INSERT INTO `$table` VALUES(";
        for ($j = 0; $j < $columnCount; $j++) {
            if (isset($row[$j])) {
                // Mencegah error jika ada tanda kutip di dalam data
                $sqlScript .= "'" . addslashes($row[$j]) . "'";
            } else {
                $sqlScript .= "NULL";
            }
            if ($j < ($columnCount - 1)) {
                $sqlScript .= ", ";
            }
        }
        $sqlScript .= ");\n";
    }
    $sqlScript .= "\n";
}

// Langsung print (download) isinya
echo $sqlScript;
exit;
?>