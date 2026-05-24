<?php
session_start();
require_once '../Database.php';
require_once '../produk.php';

// Proteksi halaman
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Pemilik') {
    header("Location: ../index.php");
    exit;
}

if (isset($_POST['simpan'])) {
    $id         = $_POST['id_produk'];
    $nama       = $_POST['nama_produk'];
    $harga_beli = $_POST['harga_beli'];
    $harga      = $_POST['harga'];
    $stok       = $_POST['stok'];
    $tipe       = $_POST['tipe_produk'];

    $berhasil = false;

    if ($tipe === 'Bahan') {
        $jenis   = isset($_POST['jenis_bahan']) && $_POST['jenis_bahan'] != '' ? $_POST['jenis_bahan'] : 'N/A';
        $tgl_exp = !empty($_POST['tgl_kadaluarsa']) ? $_POST['tgl_kadaluarsa'] : null;
        $produk   = new BahanKimiaOrganik($id, $nama, $harga, $harga_beli, $stok, $jenis, $tgl_exp);
        $berhasil = $produk->simpan();

    } else if ($tipe === 'Alat') {
        $garansi  = !empty($_POST['masa_garansi']) ? $_POST['masa_garansi'] : null;
        $produk   = new AlatPertanian($id, $nama, $harga, $harga_beli, $stok, $garansi);
        $berhasil = $produk->simpan();

    } else if ($tipe === 'Bibit') {
        $jenis_tanaman = isset($_POST['jenis_tanaman']) ? $_POST['jenis_tanaman'] : 'Lainnya';
        $tgl_exp       = !empty($_POST['tgl_kadaluarsa_bibit']) ? $_POST['tgl_kadaluarsa_bibit'] : null;
        $produk        = new BibitPertanian($id, $nama, $harga, $harga_beli, $stok, $jenis_tanaman, $tgl_exp);
        $berhasil      = $produk->simpan();
    }

    if ($berhasil) {
        header("Location: dashboard_pemilik.php");
        exit;
    } else {
        $error = "Gagal menyimpan data!";
    }
}

// ==========================================
// LOGIKA ID OTOMATIS
// ==========================================
$db   = new Database();
$conn = $db->getConnection();

// 1. ID untuk Alat (ALT-01, ALT-02, ...)
$stmt_alt = $conn->prepare("SELECT id_produk FROM products WHERE id_produk LIKE 'ALT-%' ORDER BY CAST(SUBSTRING(id_produk, 5) AS UNSIGNED) DESC LIMIT 1");
$stmt_alt->execute();
$last_alt = $stmt_alt->fetch(PDO::FETCH_ASSOC);
if ($last_alt) {
    $angka_alt   = (int) preg_replace('/[^0-9]/', '', $last_alt['id_produk']);
    $next_alt_id = "ALT-" . sprintf("%02d", $angka_alt + 1);
} else {
    $next_alt_id = "ALT-01";
}

// 2. ID untuk Bahan Kimia (OBT-KIM-01, OBT-KIM-02, ...)
$stmt_kim = $conn->prepare("SELECT id_produk FROM products WHERE id_produk LIKE 'OBT-KIM-%' ORDER BY CAST(SUBSTRING(id_produk, 9) AS UNSIGNED) DESC LIMIT 1");
$stmt_kim->execute();
$last_kim = $stmt_kim->fetch(PDO::FETCH_ASSOC);
if ($last_kim) {
    $angka_kim   = (int) preg_replace('/[^0-9]/', '', $last_kim['id_produk']);
    $next_kim_id = "OBT-KIM-" . sprintf("%02d", $angka_kim + 1);
} else {
    $next_kim_id = "OBT-KIM-01";
}

// 3. ID untuk Bahan Organik (OBT-ORG-01, OBT-ORG-02, ...)
$stmt_org = $conn->prepare("SELECT id_produk FROM products WHERE id_produk LIKE 'OBT-ORG-%' ORDER BY CAST(SUBSTRING(id_produk, 9) AS UNSIGNED) DESC LIMIT 1");
$stmt_org->execute();
$last_org = $stmt_org->fetch(PDO::FETCH_ASSOC);
if ($last_org) {
    $angka_org   = (int) preg_replace('/[^0-9]/', '', $last_org['id_produk']);
    $next_org_id = "OBT-ORG-" . sprintf("%02d", $angka_org + 1);
} else {
    $next_org_id = "OBT-ORG-01";
}

// 4. ID untuk Bibit Padi (BBT-PAD-01, BBT-PAD-02, ...)
$stmt_pad = $conn->prepare("SELECT id_produk FROM products WHERE id_produk LIKE 'BBT-PAD-%' ORDER BY CAST(SUBSTRING(id_produk, 9) AS UNSIGNED) DESC LIMIT 1");
$stmt_pad->execute();
$last_pad = $stmt_pad->fetch(PDO::FETCH_ASSOC);
if ($last_pad) {
    $angka_pad   = (int) preg_replace('/[^0-9]/', '', $last_pad['id_produk']);
    $next_pad_id = "BBT-PAD-" . sprintf("%02d", $angka_pad + 1);
} else {
    $next_pad_id = "BBT-PAD-01";
}

// 5. ID untuk Bibit Sayuran (BBT-SAY-01, BBT-SAY-02, ...)
$stmt_say = $conn->prepare("SELECT id_produk FROM products WHERE id_produk LIKE 'BBT-SAY-%' ORDER BY CAST(SUBSTRING(id_produk, 9) AS UNSIGNED) DESC LIMIT 1");
$stmt_say->execute();
$last_say = $stmt_say->fetch(PDO::FETCH_ASSOC);
if ($last_say) {
    $angka_say   = (int) preg_replace('/[^0-9]/', '', $last_say['id_produk']);
    $next_say_id = "BBT-SAY-" . sprintf("%02d", $angka_say + 1);
} else {
    $next_say_id = "BBT-SAY-01";
}

// 6. ID untuk Bibit Buah-buahan (BBT-BUA-01, BBT-BUA-02, ...)
$stmt_bua = $conn->prepare("SELECT id_produk FROM products WHERE id_produk LIKE 'BBT-BUA-%' ORDER BY CAST(SUBSTRING(id_produk, 9) AS UNSIGNED) DESC LIMIT 1");
$stmt_bua->execute();
$last_bua = $stmt_bua->fetch(PDO::FETCH_ASSOC);
if ($last_bua) {
    $angka_bua   = (int) preg_replace('/[^0-9]/', '', $last_bua['id_produk']);
    $next_bua_id = "BBT-BUA-" . sprintf("%02d", $angka_bua + 1);
} else {
    $next_bua_id = "BBT-BUA-01";
}

// 7. ID untuk Bibit Lainnya (BBT-LAN-01, BBT-LAN-02, ...)
$stmt_lan = $conn->prepare("SELECT id_produk FROM products WHERE id_produk LIKE 'BBT-LAN-%' ORDER BY CAST(SUBSTRING(id_produk, 9) AS UNSIGNED) DESC LIMIT 1");
$stmt_lan->execute();
$last_lan = $stmt_lan->fetch(PDO::FETCH_ASSOC);
if ($last_lan) {
    $angka_lan   = (int) preg_replace('/[^0-9]/', '', $last_lan['id_produk']);
    $next_lan_id = "BBT-LAN-" . sprintf("%02d", $angka_lan + 1);
} else {
    $next_lan_id = "BBT-LAN-01";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk Baru - AgroPOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <style>
        body { background-color: #f4fdf8; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card-custom { border: none; border-radius: 1.25rem; box-shadow: 0 10px 30px rgba(25, 135, 84, 0.08); overflow: hidden; }
        .card-header-custom { background: linear-gradient(135deg, #198754, #146c43); padding: 1.5rem 2rem; }
        .form-label { font-size: 0.8rem; letter-spacing: 0.5px; color: #6c757d; }
        .input-group-text { background-color: transparent; border-right: none; color: #198754; }
        .form-control, .form-select { border-left: none; padding: 0.75rem 1rem; }
        .form-control:focus, .form-select:focus { box-shadow: none; border-color: #198754; }
        .input-group:focus-within .input-group-text,
        .input-group:focus-within .form-control,
        .input-group:focus-within .form-select { border-color: #198754; }
        .dynamic-box { animation: fadeInDown 0.4s ease forwards; border-radius: 0.75rem; padding: 1.5rem; }
        .box-bahan { background-color: #f0fdf4; border-left: 5px solid #10b981; }
        .box-alat  { background-color: #fffbeb; border-left: 5px solid #f59e0b; }
        .box-bibit { background-color: #f0f9ff; border-left: 5px solid #3b82f6; }
        @keyframes fadeInDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .btn-custom-save { background-color: #198754; border: none; transition: all 0.3s; }
        .btn-custom-save:hover { background-color: #146c43; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(25,135,84,0.3); }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">

            <a href="dashboard_pemilik.php" class="text-decoration-none text-success mb-3 d-inline-block fw-bold">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Inventaris
            </a>

            <div class="card card-custom">
                <div class="card-header-custom text-white d-flex align-items-center">
                    <div class="bg-white bg-opacity-25 p-3 rounded-circle me-3">
                        <i class="bi bi-box-seam-fill fs-3"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold">Tambah Produk Baru</h4>
                        <small class="opacity-75">Masukkan detail inventaris ke dalam sistem AgroPOS</small>
                    </div>
                </div>

                <div class="card-body p-4 p-md-5">
                    <?php if(isset($error)): ?>
                        <div class="alert alert-danger rounded-3"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">

                        <div class="row g-4 mb-4">
                            <input type="hidden" name="id_produk" id="inputIDProduk" required>
                            <div class="col-md-12">
                                <label class="form-label fw-bold text-dark">NAMA PRODUK</label>
                                <div class="input-group shadow-sm rounded-3">
                                    <span class="input-group-text border-0 bg-white"><i class="bi bi-tag-fill text-success"></i></span>
                                    <input type="text" name="nama_produk" class="form-control border-0 bg-white" placeholder="Ketik nama produk di sini..." autofocus required>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-danger">MODAL / HARGA BELI</label>
                                <div class="input-group shadow-sm rounded-3">
                                    <span class="input-group-text text-danger">Rp</span>
                                    <input type="number" name="harga_beli" class="form-control" placeholder="0" required min="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-success">HARGA JUAL</label>
                                <div class="input-group shadow-sm rounded-3">
                                    <span class="input-group-text text-success">Rp</span>
                                    <input type="number" name="harga" class="form-control" placeholder="0" required min="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-dark">STOK AWAL</label>
                                <div class="input-group shadow-sm rounded-3">
                                    <span class="input-group-text"><i class="bi bi-boxes"></i></span>
                                    <input type="number" name="stok" class="form-control" placeholder="Jumlah..." required min="0">
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark">KATEGORI PRODUK</label>
                            <div class="input-group shadow-sm rounded-3">
                                <span class="input-group-text"><i class="bi bi-funnel-fill"></i></span>
                                <select name="tipe_produk" class="form-select" id="tipeProduk" required>
                                    <option value="" selected disabled>-- Pilih Klasifikasi Produk --</option>
                                    <option value="Bahan">Bahan Kimia / Organik (Pupuk, Obat)</option>
                                    <option value="Alat">Alat Pertanian (Traktor, Cangkul)</option>
                                    <option value="Bibit">Bibit Pertanian</option>
                                </select>
                            </div>
                        </div>

                        <!-- KOTAK BAHAN -->
                        <div id="opsiBahan" class="dynamic-box box-bahan mb-4" style="display: none;">
                            <h6 class="fw-bold text-success mb-3"><i class="bi bi-droplet-half me-2"></i>Detail Spesifikasi Bahan</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">JENIS BAHAN</label>
                                    <select name="jenis_bahan" id="jenisBahan" class="form-select shadow-sm rounded-3 border-0">
                                        <option value="">-- Tentukan Jenis --</option>
                                        <option value="Kimia">Zat Kimia</option>
                                        <option value="Organik">Bahan Organik</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">MASA KADALUARSA</label>
                                    <input type="date" name="tgl_kadaluarsa" class="form-control shadow-sm rounded-3 border-0">
                                </div>
                            </div>
                        </div>

                        <!-- KOTAK ALAT -->
                        <div id="opsiAlat" class="dynamic-box box-alat mb-4" style="display: none;">
                            <h6 class="fw-bold text-warning mb-3" style="color: #d97706 !important;"><i class="bi bi-tools me-2"></i>Detail Spesifikasi Alat</h6>
                            <div class="row">
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">MASA GARANSI</label>
                                    <div class="input-group shadow-sm rounded-3">
                                        <span class="input-group-text border-0 bg-white"><i class="bi bi-shield-check text-warning"></i></span>
                                        <input type="text" name="masa_garansi" class="form-control border-0" placeholder="Misal: 1 Tahun / Tidak Ada">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- KOTAK BIBIT -->
                        <div id="opsiBibit" class="dynamic-box box-bibit mb-4" style="display: none;">
                            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-flower1 me-2"></i>Detail Spesifikasi Bibit</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">JENIS TANAMAN</label>
                                    <select name="jenis_tanaman" id="jenisTanaman" class="form-select shadow-sm rounded-3 border-0">
                                        <option value="">-- Pilih Jenis Tanaman --</option>
                                        <option value="Padi">Padi</option>
                                        <option value="Sayuran">Sayuran</option>
                                        <option value="Buah-buahan">Buah-buahan</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">MASA KADALUARSA</label>
                                    <input type="date" name="tgl_kadaluarsa_bibit" class="form-control shadow-sm rounded-3 border-0">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-3 mt-5 pt-4 border-top">
                            <a href="dashboard_pemilik.php" class="btn btn-light px-4 fw-bold rounded-pill border shadow-sm text-muted">Batal</a>
                            <button type="submit" name="simpan" class="btn btn-success btn-custom-save px-5 fw-bold rounded-pill text-white shadow-sm">
                                <i class="bi bi-floppy2-fill me-2"></i>Simpan Produk
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    const idAlat = "<?= $next_alt_id ?>";
    const idKim  = "<?= $next_kim_id ?>";
    const idOrg  = "<?= $next_org_id ?>";
    const idPad  = "<?= $next_pad_id ?>";
    const idSay  = "<?= $next_say_id ?>";
    const idBua  = "<?= $next_bua_id ?>";
    const idLan  = "<?= $next_lan_id ?>";

    document.getElementById('tipeProduk').addEventListener('change', function() {
        var tipe    = this.value;
        var inputID = document.getElementById('inputIDProduk');

        document.getElementById('opsiBahan').style.display = 'none';
        document.getElementById('opsiAlat').style.display  = 'none';
        document.getElementById('opsiBibit').style.display = 'none';
        inputID.value = "";

        if (tipe === 'Bahan') {
            document.getElementById('opsiBahan').style.display = 'block';
            inputID.value = idKim; // default Kimia
        } else if (tipe === 'Alat') {
            document.getElementById('opsiAlat').style.display = 'block';
            inputID.value = idAlat;
        } else if (tipe === 'Bibit') {
            document.getElementById('opsiBibit').style.display = 'block';
            inputID.value = idPad; // default Padi
        }
    });

    // ID berubah saat pilih jenis bahan
    document.getElementById('jenisBahan').addEventListener('change', function() {
        var inputID = document.getElementById('inputIDProduk');
        if (this.value === 'Kimia')   inputID.value = idKim;
        if (this.value === 'Organik') inputID.value = idOrg;
    });

    // ID berubah saat pilih jenis tanaman
    document.getElementById('jenisTanaman').addEventListener('change', function() {
        var inputID = document.getElementById('inputIDProduk');
        if (this.value === 'Padi')        inputID.value = idPad;
        if (this.value === 'Sayuran')     inputID.value = idSay;
        if (this.value === 'Buah-buahan') inputID.value = idBua;
        if (this.value === 'Lainnya')     inputID.value = idLan;
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>