<?php
session_start();
include '../../config/database.php';

// Ambil ID Produk dari URL
$id = (int)$_GET['id'];
$p = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM produk WHERE id=$id"));

if (!$p) {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Produk tidak ditemukan'];
    header('Location: index.php');
    exit;
}

// --- BAGIAN 1: LOGIC UPDATE PRODUK (POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $desc_panjang = mysqli_real_escape_string($conn, $_POST['deskripsi_panjang']);
    $desc_singkat = mysqli_real_escape_string($conn, $_POST['deskripsi_singkat']);
    $umkm_id = (int)$_POST['umkm_id'];
    $kategori_id = !empty($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : "NULL";
    $harga_asli   = max(0, (int)$_POST['harga_asli']);
    $stok = (int)$_POST['stok'];
    $bisa_reseller = isset($_POST['bisa_reseller']) ? 1 : 0;

    // Perhitungan Margin & Harga Jual
    $margin_type = $_POST['margin_type'];
    $margin_value = max(0, (int)$_POST['margin_value']);
    // Validasi final sebelum query UPDATE
    $margin_admin = ($margin_type === 'persen') ? round($harga_asli * $margin_value / 100) : $margin_value;
    if (($harga_asli + $margin_admin - $potongan_diskon) < $harga_asli) {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Update gagal: Diskon terlalu besar!'];
        header("Location: edit.php?id=$id");
        exit;
    }
    $harga_sebelum_diskon = $harga_asli + $margin_admin;

    // Diskon
    $diskon_tipe = !empty($_POST['diskon_tipe']) ? $_POST['diskon_tipe'] : NULL;
    $diskon_nilai = max(0, (int)$_POST['diskon_nilai']);
    $potongan_diskon = 0;
    if ($diskon_nilai > 0) {
        $potongan_diskon = ($diskon_tipe === 'persen') ? round($harga_sebelum_diskon * $diskon_nilai / 100) : $diskon_nilai;
    }
    $harga_jual = $harga_sebelum_diskon - $potongan_diskon;
    $harga_reseller = null;
    if ($bisa_reseller && isset($_POST['harga_reseller'])) {
        $harga_reseller = (int)$_POST['harga_reseller'];

        // 🚨 VALIDASI WAJIB
        if ($harga_reseller > $harga_jual) {
            $_SESSION['alert'] = [
                'type' => 'error',
                'message' => 'Harga reseller tidak boleh lebih besar dari harga jual'
            ];
            header("Location: edit.php?id=$id");
            exit;
        }
    }


    // Foto Utama
    $foto = $p['foto'];
    if (isset($_POST['hapus_foto']) && $_POST['hapus_foto'] == '1') {
        if ($foto && file_exists('../../assets/img/' . $foto)) unlink('../../assets/img/' . $foto);
        $foto = null;
    }
    if (!empty($_FILES['foto']['name'])) {
        if ($p['foto'] && file_exists('../../assets/img/' . $p['foto'])) unlink('../../assets/img/' . $p['foto']);
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto = 'produk_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], '../../assets/img/' . $foto);
    }

    // Galeri
    $galeri_lama = json_decode($p['foto_lain'], true) ?: [];
    if (!empty($_POST['hapus_galeri'])) {
        $hapus = json_decode($_POST['hapus_galeri'], true);
        foreach ($hapus as $h) {
            if (file_exists('../../assets/img/' . $h)) unlink('../../assets/img/' . $h);
            $galeri_lama = array_diff($galeri_lama, [$h]);
        }
    }
    if (!empty($_FILES['foto_lain']['name'][0])) {
        foreach ($_FILES['foto_lain']['tmp_name'] as $i => $tmp) {
            $ext = pathinfo($_FILES['foto_lain']['name'][$i], PATHINFO_EXTENSION);
            $filename = 'gallery_' . time() . '_' . rand(100, 999) . '.' . $ext;
            move_uploaded_file($tmp, '../../assets/img/' . $filename);
            $galeri_lama[] = $filename;
        }
    }
    $galeri_json = mysqli_real_escape_string($conn, json_encode(array_values($galeri_lama)));

    $query = "UPDATE produk SET
        umkm_id = $umkm_id, kategori_id = $kategori_id, nama_produk = '$nama',
        deskripsi_panjang = '$desc_panjang', deskripsi_singkat = '$desc_singkat',
        harga_asli = $harga_asli, margin_type = '$margin_type', margin_value = $margin_value,
        margin_admin = $margin_admin, harga_jual = $harga_jual,
        harga_reseller = " . ($harga_reseller !== null ? $harga_reseller : "NULL") . ",
        diskon_tipe = " . ($diskon_tipe ? "'$diskon_tipe'" : "NULL") . ",
        diskon_nilai = " . ($diskon_nilai > 0 ? $diskon_nilai : "NULL") . ",
        stok = $stok, bisa_reseller = $bisa_reseller,
        foto = " . ($foto ? "'$foto'" : "NULL") . ", foto_lain = '$galeri_json'
        WHERE id = $id";

    if (mysqli_query($conn, $query)) {
        $_SESSION['alert'] = ['type' => 'success', 'message' => 'Produk berhasil diperbarui'];
        header('Location: index.php');
        exit;
    }
}

// --- BAGIAN 2: DATA UNTUK FORM (GET) ---
include '../includes/header.php';
include '../includes/sidebar.php';

$umkmQuery = mysqli_query($conn, "SELECT id, nama_umkm FROM umkm ORDER BY nama_umkm ASC");
$katQuery  = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
?>


<div class="content">

  <div class="header-tambah-produk">
    <h2>Edit Produk</h2>
    <div class="box">
        <button class="btn-publish" form="product-form">
        Simpan Perubahan
        </button>
    </div>
  </div>
  
  <form method="post" enctype="multipart/form-data" class="product-form" id="product-form">
    
    <div class="container">
      
      <!-- LEFT -->
      <div class="left">
        <input type="text" name="nama_produk" placeholder="Nama Produk" value="<?= $p['nama_produk'] ?>" required>
        
        <textarea name="deskripsi_panjang" rows="8"
        placeholder="Deskripsi Produk"><?= $p['deskripsi_panjang'] ?></textarea>
        
        <textarea name="deskripsi_singkat" rows="4"
          placeholder="Deskripsi Singkat Produk"><?= $p['deskripsi_singkat'] ?></textarea>

        <label>Pilih UMKM</label>
        <select name="umkm_id" required>
        <option value="">-- Pilih UMKM --</option>
        <?php while($u = mysqli_fetch_assoc($umkmQuery)): ?>
            <option value="<?= $u['id'] ?>"
            <?= $u['id'] == $p['umkm_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($u['nama_umkm']) ?>
            </option>
        <?php endwhile ?>
        </select>

              <label>Kategori Produk</label>
                <div class="category-wrapper">
                    <div class="category-select-group">
                        <select name="kategori_id" id="kategori_id">
                            <option value="">Tanpa kategori</option>
                            <?php mysqli_data_seek($katQuery, 0); while ($k = mysqli_fetch_assoc($katQuery)): ?>
                                <option value="<?= $k['id'] ?>" <?= $k['id'] == $p['kategori_id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endwhile; ?>
                        </select>
                        <button type="button" class="btn-add-kat" onclick="toggleAddCategory()">+ Baru</button>
                    </div>
                    <div id="new-category-input" style="display:none; margin-top: 10px;">
                        <div class="margin-input">
                            <input type="text" id="new_kat_name" placeholder="Nama Kategori Baru">
                            <button type="button" class="btn-save-kat" onclick="saveNewCategory()">✔ Simpan</button>
                        </div>
                    </div>
                </div>

        <h4>Harga</h4>

        <div class="price-wrapper">
          <!-- Harga UMKM -->
          <div class="field">
            <label>Harga UMKM</label>
            <input type="number" id="harga_asli" name="harga_asli" value="<?= $p['harga_asli'] ?>" required>
          </div>

          <!-- Margin -->
          <div class="field margin-field">
              <label>Margin</label>
              <div class="margin-input">
                  <input type="number" name="margin_value" id="margin_value" min="0" value="<?= $p['margin_value'] ?>" required>
                  <select id="margin_type" name="margin_type">
                      <option value="nominal" <?= $p['margin_type'] == 'nominal' ? 'selected' : '' ?>>Rp</option>
                      <option value="persen" <?= $p['margin_type'] == 'persen' ? 'selected' : '' ?>>%</option>
                  </select>
              </div>
              <small id="error-margin" class="error-text"></small>
          </div>

          <!-- Harga Jual -->
          <div class="field">
            <label>Harga Jual</label>
            <input type="text" id="harga_jual" readonly>
          </div>
        </div>

        <p class="info-note">
          Harga jual dihitung otomatis dari harga UMKM + margin
        </p>


        <div class="info-note">
          Harga jual otomatis = Harga UMKM + Margin Admin
        </div>

          
          <h4>Diskon (Opsional)</h4>

          <div class="price-wrapper">
            
        <div class="field">
            <label>Diskon</label>
            <div class="margin-input">
                <input type="number" id="diskon_nilai" name="diskon_nilai" min="0" value="<?= $p['diskon_nilai'] ?>">
                <select id="diskon_tipe" name="diskon_tipe">
                    <option value="nominal" <?= $p['diskon_tipe'] == 'nominal' ? 'selected' : '' ?>>Rp</option>
                    <option value="persen" <?= $p['diskon_tipe'] == 'persen' ? 'selected' : '' ?>>%</option>
                </select>
            </div>
            <small id="error-diskon" class="error-text"></small>
        </div>
          
          <div class="field hasil-harga" id="diskonResult" style="display:none">
            <label>Harga Setelah Diskon</label>
            <input type="text" id="harga_diskon" readonly>
          </div>
          
        </div>
        
        <p class="info-note">
          Harga setelah diskon akan terlihat di halaman produk
        </p>
      </div>

        

    <!-- RIGHT -->
    <div class="right">
      
      <div class="box">
        <label>Gambar Produk</label>

        <div class="image-preview" id="mainPreview">
        <?php if($p['foto']): ?>
            <img src="../../assets/img/<?= $p['foto'] ?>">
        <?php else: ?>
            <span class="placeholder">Tidak Ada Gambar</span>
        <?php endif ?>
        </div>
        <input type="file" name="foto" id="fotoInput" accept="image/*">

        <input type="hidden" name="hapus_foto" id="hapusFoto" value="0">
        <button type="button" class="btn-remove" id="removeMainImage"
        <?= $p['foto'] ? '' : 'hidden' ?>>Hapus Gambar</button>
      </div>


        <div class="box">
        <label>Galeri Produk</label>

        <?php
        $gallery = json_decode($p['foto_lain'], true);
        ?>

        <div class="gallery-preview" id="galleryPreview">
            <?php if($gallery): foreach($gallery as $g): ?>
            <div class="img-box" data-file="<?= $g ?>">
            <img src="../../assets/img/<?= htmlspecialchars($g) ?>">
            <button type="button" class="remove">×</button>
            </div>
            <?php endforeach; endif ?>
            <input type="hidden" name="hapus_galeri" id="hapusGaleri">
        </div>

        <label class="btn-gallery">
            + Tambah Gambar Galeri Produk
            <input type="file" name="foto_lain[]" id="galleryInput" multiple hidden accept="image/*">
        </label>
        </div>


      
      <div class="box">
        <label class="box-label">Stok Produk</label>

        <div class="stok-input">
          <button type="button" onclick="ubahStok(-1)">−</button>
          <input type="number" name="stok" id="stok" min="0" value="<?= $p['stok'] ?>" required>
          <button type="button" onclick="ubahStok(1)">+</button>
        </div>
      </div>


      <div class="box toggle-box">
        <label>Bisa Reseller</label>

        <label class="switch">
          <input type="checkbox" name="bisa_reseller" value="1" <?= $p['bisa_reseller'] ? 'checked' : '' ?>>
          <span class="slider"></span>
        </label>

        <span class="toggle-label" id="resellerStatus">OFF</span>
      </div>

      <div class="box" id="boxHargaReseller" style="display:none;">
          <label>Harga Reseller</label>
          <input type="number" name="harga_reseller" id="harga_reseller" value="<?= $p['harga_reseller'] ?>">
          <small id="error-reseller" class="error-text"></small>
      </div>

  </div>

</div>
</form>
</div>

<style>

.header-tambah-produk{
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-bottom:20px;
}
.product-form{
  max-width:none;
}

.container{
  display:flex;
  gap:30px;
}

.left{
  width:75%;
  background:#fff;
  padding:15px;
  border-radius:10px;
  box-shadow:0 4px 10px rgba(0,0,0,.08);
}

.left input,
.left textarea,
.left select{
  width:100%;
  padding:12px;
  margin-bottom:15px;
  border-radius:8px;
  border:1px solid #ddd;
}

.price-wrapper{
  display:grid;
  grid-template-columns:1fr 1fr 1fr;
  gap:15px;
  margin-bottom:15px;
}

.field label{
  font-size:13px;
  margin-bottom:5px;
  display:block;
}

.margin-input{
  display:flex;
}

.margin-input input{
  flex:1;
  border-radius:8px 0 0 8px;
}

.margin-input select{
  width:70px;
  border-left:0;
  border-radius:0 8px 8px 0;
}

#harga_jual{
  background:#f0f0f0;
  font-weight:600;
}

#harga_diskon{
  background:#f0f0f0;
  font-weight:600;
}


.category-select-group { 
  display: flex; gap: 10px; 
}
.btn-add-kat { 
  background: #f0f0f0; 
  border: 1px solid #ddd; 
  border-radius: 8px; padding: 0 15px; 
  cursor: pointer; 
  height: 45px; 
}
.btn-save-kat { 
  background: #0a6b4e; 
  color: white; 
  border: none; 
  border-radius: 0 8px 8px 0; 
  padding: 0 15px; 
  cursor: pointer; 
  height: 45px; 
}
#new_kat_name { 
  margin-bottom: 0 !important; 
  border-radius: 8px 0 0 8px !important; 
}
.margin-input { 
  display: flex; 
}

.info-note{
  font-size:13px;
  color:#666;
  margin-bottom:20px;
}

.right{
  width:25%;
  display:flex;
  flex-direction:column;
  gap:15px;
}

.right .box{
  background:#fff;
  padding:15px;
  border-radius:10px;
  box-shadow:0 4px 10px rgba(0,0,0,.08);
}

.publish{
  position:sticky;
  top:90px;
}

.btn-publish{
  width:100%;
  background:#0a6b4e;
  color:#fff;
  padding:14px;
  border:none;
  border-radius:10px;
  font-weight:600;
  cursor:pointer;
}

.btn-publish:hover{
  background:#095c42;
}

.check{
  display:flex;
  gap:8px;
  align-items:center;
}

.image-preview{
  width:100%;
  height:180px;
  margin-top: 5px;
  border:2px dashed #ddd;
  border-radius:10px;
  display:flex;
  align-items:center;
  justify-content:center;
  overflow:hidden;
  margin-bottom:10px;
  background:#fafafa;
}

.image-preview img{
  width:100%;
  height:100%;
  object-fit:cover;
}

.image-preview .placeholder{
  color:#aaa;
  font-size:13px;
}

.btn-remove{
  margin-top: 5px;
  background:#d32f2f;
  color:#fff;
  border:none;
  padding:8px;
  border-radius:8px;
  cursor:pointer;
  width:100%;
  font-size:13px;
}

.btn-remove:hover{
  background:#b71c1c;
}


.gallery-preview{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:8px;
  margin-bottom:10px;
}

.gallery-preview .img-box{
  position:relative;
}

.gallery-preview img{
  width:100%;
  height:70px;
  object-fit:cover;
  border-radius:6px;
  border:1px solid #ddd;
}

.img-box .remove{
  position:absolute;
  top:4px;
  right:4px;
  background:#d32f2f;
  color:#fff;
  border:none;
  width:18px;
  height:18px;
  border-radius:50%;
  font-size:12px;
  cursor:pointer;
}

.btn-gallery{
  display:block;
  text-align:center;
  padding:10px;
  border:1px dashed #aaa;
  border-radius:8px;
  cursor:pointer;
  font-size:13px;
  color:#0a6b4e;
  transition:.2s;
}

.btn-gallery:hover{
  background:#f0f7f5;
}

.box-label{
  font-size:13px;
  font-weight:600;
  margin-bottom:8px;
  display:block;
}

.stok-input{
  display:flex;
  align-items:center;
  border:1px solid #ddd;
  border-radius:10px;
  overflow:hidden;
}

.stok-input input{
  width:100%;
  text-align:center;
  border:none;
  padding:12px;
  font-size:16px;
  outline:none;
}

.stok-input button{
  width:45px;
  height:45px;
  border:none;
  background:#f0f0f0;
  font-size:18px;
  cursor:pointer;
}

.stok-input button:hover{
  background:#e0e0e0;
}


.toggle-box{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:15px;
}

/* SWITCH */
.switch {
  position: relative;
  display: inline-block;
  width: 52px;
  height: 28px;
}

.switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.slider {
  position: absolute;
  cursor: pointer;
  inset: 0;
  background-color: #ccc;
  border-radius: 50px;
  transition: .3s;
}

.slider:before {
  position: absolute;
  content: "";
  height: 22px;
  width: 22px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  border-radius: 50%;
  transition: .3s;
}

/* ON */
.switch input:checked + .slider {
  background-color: #0a6b4e;
}

.switch input:checked + .slider:before {
  transform: translateX(24px);
}

/* TEXT ON / OFF */
.toggle-label{
  font-size:13px;
  font-weight:600;
  color:#999;
}

.switch input:checked ~ .toggle-label{
  color:#0a6b4e;
}

#boxHargaReseller input{
  width:100%;
  padding:12px;
  border-radius:8px;
  border:1px solid #ddd;
}

.error-text {
    color: #d32f2f;
    font-size: 11px;
    display: block;
    margin-top: 4px;
    font-weight: 500;
    min-height: 15px;
}
input.input-error {
    border-color: #d32f2f !important;
    background-color: #fff8f8;
}
input[readonly] {
    background-color: #f8f9fa;
    cursor: not-allowed;
}

</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Referensi Input
    const hargaAsliInput = document.getElementById('harga_asli');
    const marginValue    = document.getElementById('margin_value');
    const marginType     = document.getElementById('margin_type');
    const hargaJualInput = document.getElementById('harga_jual');
    const diskonNilai    = document.getElementById('diskon_nilai');
    const diskonTipe     = document.getElementById('diskon_tipe');
    const hargaDiskonView = document.getElementById('harga_diskon');
    const diskonResultBox = document.getElementById('diskonResult');
    const hargaResellerInput = document.getElementById('harga_reseller');
    const resellerToggle = document.querySelector('[name="bisa_reseller"]');
    const resellerBox    = document.getElementById('boxHargaReseller');

    // Element Pesan Error
    const errMargin   = document.getElementById('error-margin');
    const errDiskon   = document.getElementById('error-diskon');
    const errReseller = document.getElementById('error-reseller');

    // PENANDA MANUAL EDIT
    let isResellerEditedManually = false;

    // Jika Admin menyentuh/mengetik manual di kolom reseller, matikan auto-sync
    hargaResellerInput.addEventListener('input', () => {
        isResellerEditedManually = true;
    });

    function rupiah(num){
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    /* ===========================================
       VALIDASI REAL-TIME & KALKULASI HARGA
       =========================================== */
    function validasiRealTime() {
        const hargaAsli = parseFloat(hargaAsliInput.value) || 0;
        const mValue    = parseFloat(marginValue.value) || 0;
        const dValue    = parseFloat(diskonNilai.value) || 0;
        const hReseller = parseFloat(hargaResellerInput.value) || 0;

        // 1. Validasi Margin
        if (mValue < 0) {
            errMargin.textContent = "⚠️ Margin tidak boleh minus!";
            marginValue.classList.add('input-error');
        } else {
            errMargin.textContent = "";
            marginValue.classList.remove('input-error');
        }

        // 2. Hitung Harga Jual
        let marginNominal = (marginType.value === 'persen') ? (hargaAsli * Math.max(0, mValue) / 100) : Math.max(0, mValue);
        let hargaJualDasar = hargaAsli + marginNominal;
        hargaJualInput.value = hargaJualDasar > 0 ? rupiah(hargaJualDasar) : '';

        // 3. Hitung Diskon
        let potonganDiskon = (diskonTipe.value === 'persen') ? (hargaJualDasar * dValue / 100) : dValue;
        let hargaSetelahDiskon = hargaJualDasar - potonganDiskon;

        if (dValue > 0) {
            if (hargaSetelahDiskon < hargaAsli) {
                errDiskon.textContent = "⚠️ Diskon melebihi margin!";
                diskonNilai.classList.add('input-error');
            } else {
                errDiskon.textContent = "";
                diskonNilai.classList.remove('input-error');
            }
            hargaDiskonView.value = rupiah(hargaSetelahDiskon);
            diskonResultBox.style.display = 'block';
        } else {
            errDiskon.textContent = "";
            diskonNilai.classList.remove('input-error');
            diskonResultBox.style.display = 'none';
        }

        // 4. Validasi Harga Reseller
        if (resellerToggle.checked && hReseller > 0) {
            const hargaFinalSitus = (dValue > 0) ? hargaSetelahDiskon : hargaJualDasar;
            if (hReseller > hargaFinalSitus) {
                errReseller.textContent = "⚠️ Melebihi harga jual situs.";
                hargaResellerInput.classList.add('input-error');
            } else if (hReseller < hargaAsli) {
                errReseller.textContent = "⚠️ Di bawah modal UMKM!";
                hargaResellerInput.classList.add('input-error');
            } else {
                errReseller.textContent = "";
                hargaResellerInput.classList.remove('input-error');
            }
        } else {
            errReseller.textContent = "";
            hargaResellerInput.classList.remove('input-error');
        }
        
        return hargaSetelahDiskon;
    }

    /* ===========================================
       LOGIKA RESELLER (AUTO-FILL & SINKRONISASI)
       =========================================== */
    function handleResellerToggle() {
        if (resellerToggle.checked) {
            resellerBox.style.display = 'block';
            // Saat di-ON-kan, jika masih kosong/0, isi otomatis
            if (hargaResellerInput.value === "" || hargaResellerInput.value === "0") {
                hargaResellerInput.value = hargaAsliInput.value;
            }
        } else {
            resellerBox.style.display = 'none';
            hargaResellerInput.value = ''; 
            isResellerEditedManually = false; // Reset status manual saat dimatikan
        }
        validasiRealTime();
    }

    // Event Listener untuk Harga Asli (UMKM)
    hargaAsliInput.addEventListener('input', function() {
        validasiRealTime();
        // SINKRONISASI CERDAS:
        // Jika toggle ON dan Admin BELUM mengedit manual kolom reseller, ikut harga asli
        if (resellerToggle.checked && !isResellerEditedManually) {
            hargaResellerInput.value = this.value;
            validasiRealTime();
        }
    });

    resellerToggle.addEventListener('change', handleResellerToggle);

    // Jalankan kalkulasi & toggle status saat halaman dibuka pertama kali
    validasiRealTime();
    if (resellerToggle.checked) resellerBox.style.display = 'block';

    /* ======================
       VALIDASI SUBMIT FORM
    ====================== */
    document.getElementById('product-form').addEventListener('submit', function(e) {
        validasiRealTime();
        if (document.querySelectorAll('.input-error').length > 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Opps...',
                text: 'Periksa kembali input harga yang ditandai merah!',
                confirmButtonColor: '#0a6b4e'
            });
        }
    });

    // Jalankan kalkulasi saat halaman pertama dimuat
    validasiRealTime();
});
  /* ======================
     FOTO UTAMA
  ====================== */
  const fotoInput = document.getElementById('fotoInput');
  const previewBox = document.getElementById('mainPreview');
  const removeBtn  = document.getElementById('removeMainImage');

  fotoInput?.addEventListener('change', function(){
    const file = this.files[0];
    if(!file) return;

    const reader = new FileReader();
    reader.onload = e => {
      previewBox.innerHTML = `<img src="${e.target.result}">`;
      removeBtn.hidden = false;
    };
    reader.readAsDataURL(file);
  });

    removeBtn?.addEventListener('click', () => {
    fotoInput.value = '';
    previewBox.innerHTML = `<span class="placeholder">Tidak Ada Gambar</span>`;
    removeBtn.hidden = true;
    document.getElementById('hapusFoto').value = '1';
    });


  // Jika sudah ada gambar dari database, tampilkan tombol hapus
    if (previewBox.querySelector('img')) {
    removeBtn.hidden = false;
    }


  /* ======================
     GALERI
  ====================== */
  const galleryInput = document.getElementById('galleryInput');
  const galleryPreview = document.getElementById('galleryPreview');

  galleryInput?.addEventListener('change', function(){
    [...this.files].forEach(file => {
      const reader = new FileReader();
      reader.onload = e => {
        const div = document.createElement('div');
        div.className = 'img-box';
        div.innerHTML = `
          <img src="${e.target.result}">
          <button type="button" class="remove">×</button>
        `;
        div.querySelector('.remove').onclick = () => div.remove();
        galleryPreview.appendChild(div);
      };
      reader.readAsDataURL(file);
    });
  });

  // Aktifkan tombol remove untuk galeri lama
    let galeriHapus = [];

    document.querySelectorAll('#galleryPreview .remove').forEach(btn => {
    btn.addEventListener('click', () => {
        const box = btn.parentElement;
        const file = box.dataset.file;
        if(file) galeriHapus.push(file);
        document.getElementById('hapusGaleri').value = JSON.stringify(galeriHapus);
        box.remove();
    });
    });


  /* ======================
     RESELLER TOGGLE
  ====================== */
  /* ===========================================
   LOGIKA RESELLER (AUTO-FILL & TOGGLE)
   =========================================== */
const resellerToggle = document.querySelector('[name="bisa_reseller"]');
const resellerBox    = document.getElementById('boxHargaReseller'); // Pastikan ID sesuai di HTML
const hargaResellerInput = document.getElementById('harga_reseller');
const hargaAsliInput = document.getElementById('harga_asli');

function handleResellerToggle() {
    if (resellerToggle.checked) {
        resellerBox.style.display = 'block';

        // OTOMATIS: Jika harga reseller kosong/0 saat di-ON-kan, isi dengan Harga Asli
        if (hargaResellerInput.value === "" || hargaResellerInput.value === "0") {
            hargaResellerInput.value = hargaAsliInput.value;
        }
    } else {
        resellerBox.style.display = 'none';
        // Opsional: Kosongkan value jika dimatikan
        hargaResellerInput.value = ''; 
    }

    // PENTING: Panggil validasiRealTime agar pesan error (merah) langsung sinkron
    if (typeof validasiRealTime === "function") {
        validasiRealTime();
    }
}

// Jalankan saat ada perubahan pada Switch Toggle
resellerToggle.addEventListener('change', handleResellerToggle);

// Jalankan sekali saat halaman dimuat (untuk handle data dari database)
handleResellerToggle();

/* 🚨 VALIDASI HARGA (Update Versi Real-time) */
// Catatan: Anda tidak perlu lagi menggunakan Swal.fire di sini karena 
// pesan error sudah muncul secara real-time di bawah input (dari fungsi validasiRealTime sebelumnya)

hargaAsliInput.addEventListener('input', function() {
    if (resellerToggle.checked) {
        // Jika admin sedang mengetik harga asli, harga reseller ikut berubah otomatis
        hargaResellerInput.value = this.value;
        validasiRealTime(); // Re-validate
    }
});

  /* ======================
     SWEETALERT
  ====================== */

// INIT SAAT LOAD HALAMAN
hitungHargaJual();
hitungDiskon();



function toggleAddCategory() {
    const div = document.getElementById('new-category-input');
    div.style.display = div.style.display === 'none' ? 'block' : 'none';
}

function saveNewCategory() {
    const name = document.getElementById('new_kat_name').value;
    if (!name) return alert("Nama kategori kosong");
    const fd = new FormData(); fd.append('nama_kategori', name);
    fetch('tambah_kategori.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(d => {
        if (d.status === 'success') {
            const s = document.getElementById('kategori_id');
            s.add(new Option(d.name, d.id, true, true));
            toggleAddCategory();
        } else alert(d.message);
    });
}

/* ======================
   GLOBAL (HTML onclick)
====================== */
function ubahStok(val){
    const stok = document.getElementById('stok');
    stok.value = Math.max(0, (parseInt(stok.value) || 0) + val);
}
</script>
