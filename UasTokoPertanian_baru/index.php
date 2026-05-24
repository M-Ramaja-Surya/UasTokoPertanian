<?php
session_start();
require_once 'Database.php';

// Membuat koneksi database untuk proses Login & Dashboard
$db = new Database();
$conn = $db->getConnection();

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Mencari user di database
    $query = "SELECT * FROM users WHERE username = :username AND password = :password";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':password', $password);
    $stmt->execute();

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Jika berhasil, simpan sesi dan arahkan sesuai hak akses
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] == 'Pemilik') {
            header("Location: pemilik/dashboard_pemilik.php");
        } else if ($user['role'] == 'Kasir') {
            header("Location: kasir/dashboard_kasir.php");
        }
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}

// ==========================================
// 2. MENGAMBIL DATA ASLI UNTUK DASHBOARD
// ==========================================
$total_produk = 0;
$stok_menipis = 0;
$total_users = 0;
$total_trx = 0; 

try {
    // 1. Menghitung total macam produk
    $stmt1 = $conn->query("SELECT COUNT(*) as total FROM products");
    if($stmt1) $total_produk = $stmt1->fetch(PDO::FETCH_ASSOC)['total'];

    // 2. Menghitung barang yang stoknya menipis (< 10)
    $stmt2 = $conn->query("SELECT COUNT(*) as menipis FROM products WHERE stok < 10");
    if($stmt2) $stok_menipis = $stmt2->fetch(PDO::FETCH_ASSOC)['menipis'];

    // 3. Menghitung total akun
    $stmt3 = $conn->query("SELECT COUNT(*) as users FROM users");
    if($stmt3) $total_users = $stmt3->fetch(PDO::FETCH_ASSOC)['users'];

    // 4. MENGHITUNG TRANSAKSI HARI INI ASLI DARI TABEL 'transaksi'
    $stmt4 = $conn->query("SELECT COUNT(*) as trx FROM transaksi WHERE DATE(waktu_transaksi) = CURDATE()");
    if($stmt4) $total_trx = $stmt4->fetch(PDO::FETCH_ASSOC)['trx'];

} catch (PDOException $e) {
    // Abaikan jika tabel belum ada agar halaman tidak error blank
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal - 2R Bangkit Jaya Perkasa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <style>
        /* TEMA HIJAU PUTIH EKSKLUSIF */
        body { font-family: Arial, Helvetica, sans-serif; background-color: #f4f9f6; color: #2d3748; }
        
        /* HEADER */
        .top-header { background-color: #ffffff; border-bottom: 2px solid #e8f5e9; padding: 15px 0; }
        .header-title-left { font-size: 1.4rem; font-weight: bold; color: #198754; letter-spacing: 1px; margin-bottom: 0; line-height: 1.2; }
        .header-title-right { font-size: 1.3rem; color: #198754; margin-bottom: 0; letter-spacing: 0.5px; } /* Ubah jadi hijau */
        
        /* CONTAINER UTAMA */
        .main-container { background-color: #ffffff; max-width: 1200px; margin: 30px auto; border-radius: 12px; box-shadow: 0 10px 30px rgba(25, 135, 84, 0.05); overflow: hidden; border: 1px solid #e8f5e9; }
        
        /* PANEL LOGIN */
        .login-panel { padding: 40px; border-right: 1px solid #e8f5e9; background-color: #ffffff; }
        .login-wrapper { max-width: 350px; margin: 0 auto; }
        .login-title { font-size: 1.5rem; font-weight: bold; color: #198754; margin-bottom: 5px; }
        
        /* FORM INPUT */
        .form-control-flat { border-radius: 6px; background-color: #fcfdfc; border: 1px solid #c3e6cb; padding: 10px 15px; color: #198754; font-weight: 500; }
        .form-control-flat:focus { box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.15); border-color: #198754; background-color: #fff; }
        .form-control-flat::placeholder { color: #a3b8aa; font-weight: normal; }
        
        /* TOMBOL */
        .btn-login { background-color: #198754; color: #fff; border-radius: 6px; font-weight: bold; padding: 10px 20px; border: none; width: 100%; transition: all 0.2s; }
        .btn-login:hover { background-color: #146c43; color: #fff; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(25, 135, 84, 0.2); }
        
        /* KOTAK INFO */
        .info-box { background-color: #f4f9f6; border: 1px solid #d1e7dd; padding: 15px; margin-top: 30px; border-radius: 8px; }

        /* PANEL DASHBOARD */
        .dashboard-panel { padding: 40px; background-color: #fcfdfc; }
        
        /* WIDGET STATISTIK (ALL GREEN THEME) */
        .stat-card { background-color: #ffffff; border: 1px solid #d1e7dd; border-radius: 10px; padding: 15px; display: flex; align-items: center; transition: all 0.2s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 15px rgba(25, 135, 84, 0.08); border-color: #198754; }
        
        /* Ikon seragam hijau lembut dengan teks hijau tua */
        .stat-icon { width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-right: 15px; background-color: #e8f5e9; color: #198754; }
    </style>
</head>
<body>

    <header class="top-header">
        <div class="container-fluid" style="max-width: 1200px;">
            <div class="row align-items-center">
                <div class="col-8 col-md-6 d-flex align-items-center">
                    <img src="logo_2r.jpeg" alt="Logo" style="height: 75px; margin-right: 20px; mix-blend-mode: multiply;">
                    <div>
                        <h2 class="header-title-left">2R BANGKIT JAYA</h2>
                        <span style="font-size: 0.9rem; letter-spacing: 1px; color: #146c43; font-weight: bold;">PERKASA</span>
                    </div>
                </div>
                <div class="col-4 col-md-6 text-end d-none d-sm-block">
                    <h2 class="header-title-right">SISTEM MANAJEMEN</h2>
                    <span style="font-size: 0.9rem; font-weight: bold; color: #198754;">Toko Pertanian Terpadu</span>
                </div>
            </div>
        </div>
    </header>

    <div class="container-fluid main-container p-0">
        <div class="row g-0">
            
            <div class="col-lg-6 login-panel d-flex flex-column justify-content-center">
                <div class="login-wrapper w-100">
                    <div class="text-center mb-4">
                        <h3 class="login-title">Portal Akses</h3>
                        <p class="text-muted small">Silakan masuk menggunakan akun Anda</p>
                    </div>
                    
                    <?php if(isset($error)): ?>
                        <div class="alert alert-danger p-2 small mb-3 text-center border-0" style="background-color: #f8d7da; color: #842029;">
                            <i class="bi bi-exclamation-circle me-1"></i> <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label small fw-bold" style="color: #198754;">Username / ID</label>
                            <input type="text" name="username" class="form-control form-control-flat" placeholder="Ketik username..." required autofocus>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold" style="color: #198754;">Password</label>
                            <input type="password" name="password" class="form-control form-control-flat" placeholder="Ketik password..." required>
                        </div>
                        <button type="submit" name="login" class="btn btn-login">
                            Masuk Sistem <i class="bi bi-box-arrow-in-right ms-1"></i>
                        </button>
                    </form>

                    <div class="info-box">
                        <h6 class="fw-bold" style="font-size: 0.9rem; color: #146c43;"><i class="bi bi-shield-check me-1"></i> Informasi Pengujian</h6>
                        <p class="mb-2" style="font-size: 0.8rem; line-height: 1.5; color: #4a5568;">Gunakan data akses di bawah ini untuk menguji fitur aplikasi:</p>
                        <ul class="mb-0 ps-3 fw-bold" style="font-size: 0.8rem; color: #146c43;">
                            <li class="mb-1">Pemilik: <span class="fw-normal" style="color: #198754;">owner_tani / adminpass123</span></li>
                            <li>Kasir: <span class="fw-normal" style="color: #198754;">kasir_01 / kasirtoko</span></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 dashboard-panel">
                <h5 class="fw-bold mb-1" style="color: #146c43;"><i class="bi bi-speedometer2 me-2"></i>Status Sistem Saat Ini</h5>
                <p class="small mb-4" style="color: #4a5568;">Real-time pantauan ringkasan data inventaris dari database.</p>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
                            <div>
                                <h6 class="small mb-0" style="color: #4a5568;">Total Inventaris</h6>
                                <h4 class="fw-bold mb-0" style="color: #146c43;"><?= number_format($total_produk) ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-cart-check"></i></div>
                            <div>
                                <h6 class="small mb-0" style="color: #4a5568;">Transaksi Hari Ini</h6>
                                <h4 class="fw-bold mb-0" style="color: #146c43;"><?= number_format($total_trx) ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
                            <div>
                                <h6 class="small mb-0" style="color: #4a5568;">Stok Menipis (<10)</h6>
                                <h4 class="fw-bold mb-0" style="color: #146c43;"><?= number_format($stok_menipis) ?> <span class="fs-6 fw-normal" style="color: #a3b8aa;">Item</span></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-people"></i></div>
                            <div>
                                <h6 class="small mb-0" style="color: #4a5568;">Pengguna Terdaftar</h6>
                                <h4 class="fw-bold mb-0" style="color: #146c43;"><?= number_format($total_users) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>