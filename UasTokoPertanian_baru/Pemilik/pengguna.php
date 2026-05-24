<?php
session_start();
require_once '../Database.php';

// Proteksi Halaman: Hanya Role Pemilik yang boleh mengelola akun
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Pemilik') {
    header("Location: ../index.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();
$pesan = "";

// 1. Logika Tambah Pengguna Baru
if (isset($_POST['tambah'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    $role = $_POST['role'];

    // Cek apakah username sudah ada
    $stmt_cek = $conn->prepare("SELECT * FROM users WHERE username = :u");
    $stmt_cek->bindParam(':u', $user);
    $stmt_cek->execute();
    
    if ($stmt_cek->rowCount() > 0) {
        $pesan = "<div class='alert alert-danger'>Username sudah terdaftar!</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (:u, :p, :r)");
        $stmt->bindParam(':u', $user);
        $stmt->bindParam(':p', $pass);
        $stmt->bindParam(':r', $role);
        $stmt->execute();
        $pesan = "<div class='alert alert-success'>Akun berhasil didaftarkan!</div>";
    }
}

// 2. Logika Hapus Pengguna
if (isset($_GET['hapus'])) {
    $user_hapus = $_GET['hapus'];
    // Mencegah menghapus akun sendiri agar tidak terkunci keluar
    if ($user_hapus != $_SESSION['username']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE username = :u");
        $stmt->bindParam(':u', $user_hapus);
        $stmt->execute();
        header("Location: pengguna.php");
    } else {
        $pesan = "<div class='alert alert-warning'>Anda tidak bisa menghapus akun sendiri!</div>";
    }
}

// 3. Ambil semua daftar pengguna
$stmt = $conn->prepare("SELECT * FROM users");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - AgroPOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #2d6a4f; --bg-light: #f8f9fa; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', sans-serif; }
        .header-section { background: linear-gradient(135deg, var(--primary-color), #40916c); padding: 40px 0; color: white; border-radius: 0 0 25px 25px; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .btn-success { background-color: var(--primary-color); border: none; }
    </style>
</head>
<body>

<div class="header-section text-center mb-5">
    <div class="container">
        <h3 class="fw-bold"><i class="bi bi-people-fill me-2"></i>Manajemen Pengguna</h3>
        <p class="opacity-75">Kelola akses kasir dan admin sistem AgroPOS</p>
    </div>
</div>

<div class="container">
    <div class="mb-4">
        <a href="dashboard_pemilik.php" class="btn btn-outline-dark fw-bold btn-sm shadow-sm">
            <i class="bi bi-arrow-left me-2"></i>Kembali ke Dashboard
        </a>
    </div>

    <?= $pesan ?>

    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card p-4 h-100">
                <h5 class="fw-bold text-success mb-4">Tambah Akun Baru</h5>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">USERNAME</label>
                        <input type="text" name="username" class="form-control form-control-lg" placeholder="Masukkan username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">PASSWORD</label>
                        <input type="password" name="password" class="form-control form-control-lg" placeholder="******" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">HAK AKSES (ROLE)</label>
                        <select name="role" class="form-select form-select-lg">
                            <option value="Kasir">Kasir</option>
                            <option value="Pemilik">Pemilik (Admin)</option>
                        </select>
                    </div>
                    <button type="submit" name="tambah" class="btn btn-success btn-lg w-100 fw-bold">
                        Daftarkan Akun
                    </button>
                </form>
            </div>
        </div>

        <div class="col-md-8 mb-4">
            <div class="card p-4 h-100">
                <h5 class="fw-bold text-dark mb-4">Daftar Pengguna Aktif</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light text-muted">
                            <tr style="font-size: 12px; letter-spacing: 1px;">
                                <th>USERNAME</th>
                                <th>HAK AKSES</th>
                                <th class="text-center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $u): ?>
                            <tr>
                                <td class="fw-bold text-dark">
                                    <i class="bi bi-person-circle me-2 text-success"></i><?= $u['username'] ?>
                                </td>
                                <td>
                                    <span class="badge <?= $u['role'] == 'Pemilik' ? 'bg-dark' : 'bg-info text-dark' ?> px-3">
                                        <?= $u['role'] ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if($u['username'] != $_SESSION['username']): ?>
                                    <a href="?hapus=<?= $u['username'] ?>" class="btn btn-outline-danger btn-sm border-0 fw-bold" onclick="return confirm('Hapus akun ini?')">
                                        <i class="bi bi-person-x me-1"></i> Hapus
                                    </a>
                                    <?php else: ?>
                                    <span class="text-muted small italic">Akun Sedang Digunakan</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="text-center text-muted my-5">
    <small>&copy; 2026 AgroPOS • Sistem Keamanan Pengguna</small>
</footer>

</body>
</html>