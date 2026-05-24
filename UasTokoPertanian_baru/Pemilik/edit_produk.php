<?php
session_start();
require_once '../Database.php';
require_once '../produk.php';
require_once '../koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Pemilik') {
    header("Location: ../index.php");
    exit;
}

// Ambil data produk pakai ProdukManager
$manager = new ProdukManager();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $p  = $manager->ambilProduk($id);

    if (!$p) { die("Produk tidak ditemukan!"); }
}

// Update 
if (isset($_POST['update'])) {

    if ($p['tipe_produk'] === 'Bahan') {
        $tgl_exp = !empty($_POST['tgl_kadaluarsa']) ? $_POST['tgl_kadaluarsa'] : null;

        $produk = new BahanKimiaOrganik(
            $p['id_produk'], $p['nama_produk'], $p['harga'], $p['harga_beli'],
            $p['stok'], $p['jenis_bahan'], $p['tgl_kadaluarsa']
        );

        // setter untuk update nilai 
        $produk->setNamaProduk($_POST['nama_produk']);
        $produk->setHarga($_POST['harga']);
        $produk->setStok($_POST['stok']);
        $produk->setJenisBahan($p['jenis_bahan']);
        $produk->setTanggalKadaluarsa($tgl_exp);

        $berhasil = $produk->update();

    } else if ($p['tipe_produk'] === 'Alat') {
        $garansi = !empty($_POST['masa_garansi']) ? $_POST['masa_garansi'] : null;

        $produk = new AlatPertanian(
            $p['id_produk'], $p['nama_produk'], $p['harga'], $p['harga_beli'],
            $p['stok'], $p['masa_garansi']
        );

        // setter untuk update nilai 
        $produk->setNamaProduk($_POST['nama_produk']);
        $produk->setHarga($_POST['harga']);
        $produk->setStok($_POST['stok']);
        $produk->setMasaGaransi($garansi);

        $berhasil = $produk->update();

    } else if ($p['tipe_produk'] === 'Bibit') {
        $jenis_tanaman = !empty($_POST['jenis_tanaman']) ? $_POST['jenis_tanaman'] : $p['jenis_tanaman'];
        $tgl_exp       = !empty($_POST['tgl_kadaluarsa']) ? $_POST['tgl_kadaluarsa'] : null;

        $produk = new BibitPertanian(
            $p['id_produk'], $p['nama_produk'], $p['harga'], $p['harga_beli'],
            $p['stok'], $p['jenis_tanaman'], $p['tgl_kadaluarsa']
        );

        // setter untuk update nilai 
        $produk->setNamaProduk($_POST['nama_produk']);
        $produk->setHarga($_POST['harga']);
        $produk->setStok($_POST['stok']);
        $produk->setJenisTanaman($jenis_tanaman);
        $produk->setTanggalKadaluarsa($tgl_exp);

        $berhasil = $produk->update();
    }

    if ($berhasil) {
        header("Location: dashboard_pemilik.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Produk - AgroPOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5>Edit Produk: <?= $p['id_produk'] ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">

                        <div class="mb-3">
                            <label>Nama Produk</label>
                            <input type="text" name="nama_produk" class="form-control" value="<?= $p['nama_produk'] ?>" required>
                        </div>

                        <div class="row mb-3">
                            <div class="col">
                                <label>Harga (Rp)</label>
                                <input type="number" name="harga" class="form-control" value="<?= $p['harga'] ?>" required>
                            </div>
                            <div class="col">
                                <label>Stok</label>
                                <input type="number" name="stok" class="form-control" value="<?= $p['stok'] ?>" required>
                            </div>
                        </div>

                        <?php if ($p['tipe_produk'] === 'Bahan'): ?>
                        <div class="mb-3">
                            <label>Tanggal Kadaluarsa</label>
                            <input type="date" name="tgl_kadaluarsa" class="form-control" value="<?= $p['tgl_kadaluarsa'] ?>">
                        </div>

                        <?php elseif ($p['tipe_produk'] === 'Alat'): ?>
                        <div class="mb-3">
                            <label>Masa Garansi</label>
                            <input type="text" name="masa_garansi" class="form-control" value="<?= $p['masa_garansi'] ?>">
                        </div>

                        <?php elseif ($p['tipe_produk'] === 'Bibit'): ?>
                        <div class="mb-3">
                            <label>Jenis Tanaman</label>
                            <select name="jenis_tanaman" class="form-select">
                                <option value="Padi"        <?= $p['jenis_tanaman'] === 'Padi'        ? 'selected' : '' ?>>Padi</option>
                                <option value="Sayuran"     <?= $p['jenis_tanaman'] === 'Sayuran'     ? 'selected' : '' ?>>Sayuran</option>
                                <option value="Buah-buahan" <?= $p['jenis_tanaman'] === 'Buah-buahan' ? 'selected' : '' ?>>Buah-buahan</option>
                                <option value="Lainnya"     <?= $p['jenis_tanaman'] === 'Lainnya'     ? 'selected' : '' ?>>Lainnya</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Tanggal Kadaluarsa</label>
                            <input type="date" name="tgl_kadaluarsa" class="form-control" value="<?= $p['tgl_kadaluarsa'] ?>">
                        </div>
                        <?php endif; ?>

                        <button type="submit" name="update" class="btn btn-primary w-100">Simpan Perubahan</button>
                        <a href="dashboard_pemilik.php" class="btn btn-secondary w-100 mt-2">Batal</a>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>