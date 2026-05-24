<?php
require_once 'Database.php';

// ==========================================
// 1. CLASS INDUK (Superclass)
// ==========================================
class ProdukPertanian {
    protected $idProduk;
    protected $namaProduk;
    private $stok;
    private $harga;
    private $hargaBeli;
    protected $db;

    public function __construct($id, $nama, $harga, $hargaBeli, $stokAwal = 0) {
        $this->idProduk   = $id;
        $this->namaProduk = $nama;
        $this->harga      = $harga;
        $this->hargaBeli  = $hargaBeli;
        $this->stok       = $stokAwal;

        $database = new Database();
        $this->db = $database->getConnection();
    }

    // ==========================================
    // GETTER
    // ==========================================
    public function getIdProduk()   { return $this->idProduk; }
    public function getNamaProduk() { return $this->namaProduk; }
    public function getStok()       { return $this->stok; }
    public function getHarga()      { return $this->harga; }
    public function getHargaBeli()  { return $this->hargaBeli; }

    // ==========================================
    // SETTER STANDAR
    // ==========================================
    public function setNamaProduk($nama) {
        if (!empty($nama)) {
            $this->namaProduk = $nama;
        }
    }

    public function setHarga($harga) {
        if ($harga >= 0) {
            $this->harga = $harga;
        }
    }

    public function setHargaBeli($hargaBeli) {
        if ($hargaBeli >= 0) {
            $this->hargaBeli = $hargaBeli;
        }
    }

    public function setStok($stok) {
        if ($stok >= 0) {
            $this->stok = $stok;
        }
    }

    // ==========================================
    // SETTER DENGAN LOGIKA (tambah & kurangi)
    // ==========================================
    public function tambahStok($jumlah) {
        if ($jumlah > 0) {
            $this->stok += $jumlah;
            return true;
        }
        return false;
    }

    public function kurangiStok($jumlah) {
        if ($jumlah > 0 && $this->stok >= $jumlah) {
            $this->stok -= $jumlah;
            return true;
        }
        return false;
    }

    // ==========================================
    // METHOD DATABASE
    // ==========================================
    public function simpanKeBasisData($tipe, $jenisBahan = 'N/A', $tglKadaluarsa = null, $masaGaransi = null, $jenisTanaman = null) {
        $query = "INSERT INTO products 
                    (id_produk, nama_produk, harga_beli, harga, stok, tipe_produk, jenis_bahan, tgl_kadaluarsa, masa_garansi, jenis_tanaman) 
                  VALUES 
                    (:id, :nama, :harga_beli, :harga, :stok, :tipe, :jenis, :tgl, :garansi, :jenis_tanaman)";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id',            $this->idProduk);
        $stmt->bindParam(':nama',          $this->namaProduk);
        $stmt->bindParam(':harga_beli',    $this->hargaBeli);
        $stmt->bindParam(':harga',         $this->harga);
        $stmt->bindParam(':stok',          $this->stok);
        $stmt->bindParam(':tipe',          $tipe);
        $stmt->bindParam(':jenis',         $jenisBahan);
        $stmt->bindParam(':tgl',           $tglKadaluarsa);
        $stmt->bindParam(':garansi',       $masaGaransi);
        $stmt->bindParam(':jenis_tanaman', $jenisTanaman);
        return $stmt->execute();
    }

    public function updateKeBasisData($tglKadaluarsa = null, $masaGaransi = null, $jenisTanaman = null) {
        $query = "UPDATE products SET 
                    nama_produk    = :nama,
                    harga          = :harga,
                    stok           = :stok,
                    tgl_kadaluarsa = :tgl,
                    masa_garansi   = :garansi,
                    jenis_tanaman  = :jenis_tanaman
                  WHERE id_produk  = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':nama',          $this->namaProduk);
        $stmt->bindParam(':harga',         $this->harga);
        $stmt->bindParam(':stok',          $this->stok);
        $stmt->bindParam(':tgl',           $tglKadaluarsa);
        $stmt->bindParam(':garansi',       $masaGaransi);
        $stmt->bindParam(':jenis_tanaman', $jenisTanaman);
        $stmt->bindParam(':id',            $this->idProduk);
        return $stmt->execute();
    }

    public function updateStokKeBasisData($stokBaru, $hargaBeliBaru, $tglKadaluarsa = null) {
        $this->setStok($stokBaru);
        $this->setHargaBeli($hargaBeliBaru);
        if ($tglKadaluarsa) {
            $query = "UPDATE products SET stok = :s, harga_beli = :h, tgl_kadaluarsa = :t WHERE id_produk = :id";
            $stmt  = $this->db->prepare($query);
            $stmt->execute([':s' => $this->stok, ':h' => $this->hargaBeli, ':t' => $tglKadaluarsa, ':id' => $this->idProduk]);
        } else {
            $query = "UPDATE products SET stok = :s, harga_beli = :h WHERE id_produk = :id";
            $stmt  = $this->db->prepare($query);
            $stmt->execute([':s' => $this->stok, ':h' => $this->hargaBeli, ':id' => $this->idProduk]);
        }
        return true;
    }

    public function kurangiStokDiBasisData($jumlah) {
        $stmt = $this->db->prepare("SELECT stok FROM products WHERE id_produk = :id");
        $stmt->execute([':id' => $this->idProduk]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && $row['stok'] >= $jumlah) {
            $stokBaru = $row['stok'] - $jumlah;
            $upd = $this->db->prepare("UPDATE products SET stok = :stok WHERE id_produk = :id");
            return $upd->execute([':stok' => $stokBaru, ':id' => $this->idProduk]);
        }
        return false;
    }
}

// ==========================================
// 2. CLASS ANAK: Bahan Kimia / Organik
// ==========================================
class BahanKimiaOrganik extends ProdukPertanian {
    private $jenisBahan;
    private $tanggalKadaluarsa;

    public function __construct($id, $nama, $harga, $hargaBeli, $stok, $jenisBahan, $tglKadaluarsa) {
        parent::__construct($id, $nama, $harga, $hargaBeli, $stok);
        $this->jenisBahan        = $jenisBahan;
        $this->tanggalKadaluarsa = $tglKadaluarsa;
    }

    // Getter
    public function getJenisBahan()        { return $this->jenisBahan; }
    public function getTanggalKadaluarsa() { return $this->tanggalKadaluarsa; }

    // Setter 
    public function setJenisBahan($jenis) {
        if (!empty($jenis)) {
            $this->jenisBahan = $jenis;
        }
    }

    public function setTanggalKadaluarsa($tgl) {
        $this->tanggalKadaluarsa = $tgl;
    }

    public function simpan() {
        return $this->simpanKeBasisData('Bahan', $this->jenisBahan, $this->tanggalKadaluarsa);
    }

    public function update() {
        return $this->updateKeBasisData($this->tanggalKadaluarsa);
    }

    public function cekStatusBarang() {
        return "Produk: {$this->namaProduk} ({$this->jenisBahan}) | Exp: {$this->tanggalKadaluarsa} | Stok: {$this->getStok()}";
    }
}

// ==========================================
// 3. CLASS ANAK: Alat Pertanian
// ==========================================
class AlatPertanian extends ProdukPertanian {
    private $masaGaransi;

    public function __construct($id, $nama, $harga, $hargaBeli, $stok, $masaGaransi) {
        parent::__construct($id, $nama, $harga, $hargaBeli, $stok);
        $this->masaGaransi = $masaGaransi;
    }

    // Getter
    public function getMasaGaransi() { return $this->masaGaransi; }

    // Setter standar
    public function setMasaGaransi($garansi) {
        $this->masaGaransi = $garansi;
    }

    public function simpan() {
        return $this->simpanKeBasisData('Alat', 'N/A', null, $this->masaGaransi);
    }

    public function update() {
        return $this->updateKeBasisData(null, $this->masaGaransi);
    }

    public function cekStatusBarang() {
        return "Alat: {$this->namaProduk} | Garansi: {$this->masaGaransi} | Stok: {$this->getStok()}";
    }
}

// ==========================================
// 4. CLASS ANAK: Bibit Pertanian
// ==========================================
class BibitPertanian extends ProdukPertanian {
    private $jenisTanaman;
    private $tanggalKadaluarsa;

    public function __construct($id, $nama, $harga, $hargaBeli, $stok, $jenisTanaman, $tglKadaluarsa) {
        parent::__construct($id, $nama, $harga, $hargaBeli, $stok);
        $this->jenisTanaman      = $jenisTanaman;
        $this->tanggalKadaluarsa = $tglKadaluarsa;
    }

    // Getter
    public function getJenisTanaman() {
        return $this->jenisTanaman;
        }
    public function getTanggalKadaluarsa() { 
        return $this->tanggalKadaluarsa;
        }

    // Setter standar
    public function setJenisTanaman($jenis) {
        if (!empty($jenis)) {
            $this->jenisTanaman = $jenis;
        }
    }

    public function setTanggalKadaluarsa($tgl) {
        $this->tanggalKadaluarsa = $tgl;
    }

    public function simpan() {
        return $this->simpanKeBasisData('Bibit', 'N/A', $this->tanggalKadaluarsa, null, $this->jenisTanaman);
    }

    public function update() {
        return $this->updateKeBasisData($this->tanggalKadaluarsa, null, $this->jenisTanaman);
    }

    public function cekStatusBarang() {
        return "Bibit: {$this->namaProduk} | Jenis: {$this->jenisTanaman} | Exp: {$this->tanggalKadaluarsa} | Stok: {$this->getStok()}";
    }
}
?>