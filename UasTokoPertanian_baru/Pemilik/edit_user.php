<?php
session_start();
require_once '../Database.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Pemilik') {
    header("Location: ../index.php"); exit;
}

$db = new Database();
$conn = $db->getConnection();
$user_to_edit = $_GET['username'];

// Ambil data user yang mau diedit
$stmt = $conn->prepare("SELECT * FROM users WHERE username = :un");
$stmt->bindParam(':un', $user_to_edit);
$stmt->execute();
$data = $stmt->fetch(PDO::FETCH_ASSOC);

// Proses Update
if (isset($_POST['update'])) {
    $new_role = $_POST['role'];
    $pass = $_POST['password'];

    if (!empty($pass)) {
        // Jika password diisi, update password & role
        $sql = "UPDATE users SET password = :ps, role = :rl WHERE username = :un";
        $stmt_up = $conn->prepare($sql);
        $stmt_up->bindParam(':ps', $pass);
    } else {
        // Jika password kosong, hanya update role
        $sql = "UPDATE users SET role = :rl WHERE username = :un";
        $stmt_up = $conn->prepare($sql);
    }
    
    $stmt_up->bindParam(':rl', $new_role);
    $stmt_up->bindParam(':un', $user_to_edit);
    
    if ($stmt_up->execute()) {
        header("Location: dashboard_pemilik.php");
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit User - AgroPOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm border-0" style="border-radius: 15px;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold text-success mb-4">Edit User: <?= $user_to_edit ?></h5>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="small fw-bold text-muted">Role / Akses</label>
                                <select name="role" class="form-select">
                                    <option value="Kasir" <?= $data['role'] == 'Kasir' ? 'selected' : '' ?>>Kasir</option>
                                    <option value="Pemilik" <?= $data['role'] == 'Pemilik' ? 'selected' : '' ?>>Pemilik</option>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="small fw-bold text-muted">Password Baru (Kosongkan jika tidak diganti)</label>
                                <input type="password" name="password" class="form-control" placeholder="******">
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" name="update" class="btn btn-success fw-bold">Simpan Perubahan</button>
                                <a href="dashboard_pemilik.php" class="btn btn-light text-muted">Batal</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>