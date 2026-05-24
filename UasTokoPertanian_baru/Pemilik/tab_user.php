<?php
// AMBIL DATA KHUSUS USER
$stmt_user = $conn->prepare("SELECT * FROM users");
$stmt_user->execute();
$users = $stmt_user->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row text-start text-dark">
    <div class="col-md-4">
        <div class="card card-custom p-4 shadow-sm mb-4">
            <h6 class="fw-bold text-success mb-3">Daftarkan User Baru</h6>
            <form action="pengguna.php" method="POST">
                <input type="text" name="username" class="form-control mb-2" placeholder="Username" required>
                <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
                <select name="role" class="form-select mb-3"><option value="Kasir">Kasir</option><option value="Pemilik">Pemilik</option></select>
                <button type="submit" name="tambah" class="btn btn-success w-100 text-white fw-bold rounded-pill">Simpan User</button>
            </form>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card card-custom p-4 shadow-sm">
            <h6 class="fw-bold mb-3">Daftar Pengguna Sistem</h6>
            <table class="table align-middle">
                <thead><tr><th>Username</th><th>Role</th><th class="text-center">Aksi</th></tr></thead>
                <tbody>
                    <?php foreach($users as $u): ?>
                    <tr>
                        <td class="fw-bold"><i class="bi bi-person-circle me-2 text-success"></i><?= $u['username'] ?></td>
                        <td><span class="badge bg-light text-dark border"><?= $u['role'] ?></span></td>
                        <td class="text-center">
                            <?php if($u['username'] != $_SESSION['username']): ?>
                                <div class="btn-group gap-2">
                                    <a href="edit_user.php?username=<?= $u['username'] ?>" class="btn btn-sm btn-outline-warning border-1 rounded">Edit</a>
                                    <a href="pengguna.php?hapus=<?= $u['username'] ?>" class="btn btn-sm btn-outline-danger border-1 rounded" onclick="return confirm('Hapus user ini?')">Hapus</a>
                                </div>
                            <?php else: ?><span class="text-muted small italic">Akun Anda</span><?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>