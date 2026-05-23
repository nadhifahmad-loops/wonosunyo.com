<?php
include 'config/database.php';
$body_class = 'header-light';
include 'partials/header.php';

$id = (int)$_GET['id'];
$p = mysqli_fetch_assoc(
  mysqli_query($conn,"SELECT * FROM produk WHERE id=$id")
);

// ambil foto
$images = [];
$images[] = $p['foto']; // foto utama

if (!empty($p['foto_lain'])) {
  $extra = json_decode($p['foto_lain'], true);
  if (is_array($extra)) {
    $images = array_merge($images, $extra);
  }
}


/* HITUNG HARGA FINAL */
/* HITUNG HARGA FINAL */
// 1. Hitung harga normal (Harga asli + Margin) sebagai acuan harga sebelum diskon
$harga_normal = (int)$p['harga_asli'] + (int)$p['margin_admin'];

// 2. Ambil harga final dari database (sudah termasuk potongan diskon)
$harga_final = (int)$p['harga_jual'];

// 3. Cek apakah produk sedang diskon
$is_diskon = ($harga_final < $harga_normal);

$diskon_label = null;
if($is_diskon && !empty($p['diskon_nilai'])){
    if($p['diskon_tipe'] == 'persen'){
        $diskon_label = $p['diskon_nilai'] . '%';
    } else {
        $diskon_label = 'Rp ' . number_format($p['diskon_nilai'], 0, ',', '.');
    }
}
?>

<section class="detail-section">
  <div class="container">


    <div class="detail-grid">

      <!-- FOTO -->
    <div class="photo-box">
      <div class="main-image-container">
        <img src="assets/img/<?= $p['foto'] ?>" id="mainImg" class="main-display-img">
        
        <?php if($diskon_label): ?>
          <div class="sale-badge">Sale!</div>
        <?php endif; ?>
        
        <div class="zoom-icon">
          <i class="fas fa-search-plus"></i>
        </div>
      </div>

      <?php if(count($images) > 1): ?>
        <div class="thumbnail-grid">
          <?php foreach($images as $img): ?>
            <div class="thumb-item" onclick="changeImage('assets/img/<?= $img ?>', this)">
              <img src="assets/img/<?= $img ?>" alt="Thumbnail">
            </div>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>


      <!-- INFO -->
      <div class="detail-info">
        <h1><?= htmlspecialchars($p['nama_produk']) ?></h1>

        <?php if($is_diskon): ?>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">
                <span class="badge diskon">-<?= $diskon_label ?></span>
                <small class="coret">Rp <?= number_format($harga_normal, 0, ',', '.') ?></small>
            </div>
        <?php endif ?>

        <div class="harga">Rp <?= number_format($harga_final, 0, ',', '.') ?></div>

        <div class="desc">
            <?= nl2br(htmlspecialchars($p['deskripsi_singkat'])) ?>
        </div>
        <p class="stok">
          Stok: 
          <?php if($p['stok']==0): ?>
            <span class="habis">Habis</span>
          <?php else: ?>
            <?= $p['stok'] ?>
          <?php endif ?>
        </p>

        <?php if($p['stok'] > 0): ?>
        <div class="order-box">

            <label>Jumlah Pesanan</label>
            <input 
            type="number" 
            id="qty"
            value="1" 
            min="1" 
            max="<?= $p['stok'] ?>"
            >

            <p class="total">
            Total: <span id="totalHarga">
                Rp <?= number_format($harga_final) ?>
            </span>
            </p>

            <a 
            href="#"
            id="waLink"
            class="btn-wa"
            target="_blank"
            >
            Pesan via WhatsApp
            </a>

        </div>
        <?php else: ?>
        <p class="stok habis">Produk sedang habis</p>
        <?php endif ?>


      </div>

    </div>

    <!-- DESKRIPSI LENGKAP -->
    <?php if(!empty($p['deskripsi_panjang'])): ?>
    <section class="deskripsi-panjang">
    <h2>Deskripsi Produk</h2>

    <div class="deskripsi-content">
        <?= nl2br($p['deskripsi_panjang']) ?>
    </div>
    </section>
    <?php endif ?>


    <!-- RELATED -->
    <h3 class="related-title">Produk Lainnya</h3>
    <div class="related-grid">
      <?php
      $rel = mysqli_query($conn,"
        SELECT * FROM produk
        WHERE id!=$id
        ORDER BY RAND()
        LIMIT 4
      ");
      while($r=mysqli_fetch_assoc($rel)):
      ?>
      <a href="produk-detail.php?id=<?= $r['id'] ?>" class="related-card">
        <img src="assets/img/<?= $r['foto'] ?>">
        <h4><?= $r['nama_produk'] ?></h4>
        <p>Rp <?= number_format($r['harga_jual']) ?></p>
      </a>
      <?php endwhile ?>
    </div>

  </div>
</section>

<?php include 'partials/footer.php'; ?>

<style>
* {
  box-sizing: border-box;
  font-family: 'Segoe UI', sans-serif;
}

body {
  margin: 0;
  background: #f4f6f8;
  color: #333;
}

.detail-section{
  padding:120px 0;
}


.container{
  max-width:1200px;
  margin:auto;
  padding:0 20px;
}

.product-detail{
  padding:120px 0;
}

.detail-grid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:40px;
}

/* Container Foto */
/* Container Foto */
.photo-box {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

/* --- FOTO UTAMA --- */
.main-display-img {
  width: 100%;
  height: 500px; /* Tinggi bisa disesuaikan */
  /* Ubah 'contain' menjadi 'cover' agar foto memenuhi seluruh area kotak */
  object-fit: cover; 
  display: block;
  transition: 0.3s ease;
}

/* Kotak pembungkus gambar utama */
.main-image-container {
  position: relative;
  width: 100%;
  border-radius: 12px;
  overflow: hidden;
  background: #fff;
  border: 1px solid #eee;
  /* Tambahkan efek shadow agar lebih elegan seperti di gambar */
  box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

/* --- DAFTAR FOTO (THUMBNAIL) --- */
.thumbnail-grid {
  display: flex; /* Gunakan flex untuk memudahkan pengetengahan */
  flex-wrap: wrap;
  justify-content: center; /* MENENGAHKAN DAFTAR FOTO */
  gap: 12px;
  margin-top: 10px;
}

.thumb-item {
  width: 80px; /* Ukuran tetap untuk konsistensi */
  height: 80px;
  border-radius: 8px;
  overflow: hidden;
  cursor: pointer;
  border: 2px solid #eee; /* Border default */
  transition: 0.3s;
  background: #fff;
}

.thumb-item img {
  width: 100%;
  height: 100%;
  object-fit: cover; /* Gambar kecil juga tampil penuh */
}

/* Penanda thumbnail aktif (Warna Hijau Brand Anda) */
.thumb-item.active {
  border-color: #0a6b4e;
  transform: translateY(-3px);
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.thumb-item:hover {
  border-color: #0a6b4e;
}

/* Badge Sale */
.sale-badge {
  position: absolute;
  top: 15px;
  left: 15px;
  background: #fff;
  color: #333;
  padding: 5px 15px;
  border-radius: 50px;
  font-size: 12px;
  font-weight: 600;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.zoom-icon {
  position: absolute;
  top: 15px;
  right: 15px;
  background: #fff;
  width: 35px;
  height: 35px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #666;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

/* Thumbnail Grid */
.thumbnail-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
  gap: 10px;
}

.thumb-item {
  aspect-ratio: 1/1;
  border-radius: 8px;
  overflow: hidden;
  cursor: pointer;
  border: 2px solid transparent;
  transition: 0.2s;
  background: #fff;
}

.thumb-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.thumb-item:hover {
  border-color: #0a6b4e;
}

.thumb-item.active {
  border-color: #0a6b4e;
  opacity: 0.7;
}

/* Penyesuaian Grid Utama */
@media (max-width: 768px) {
  .detail-grid {
    grid-template-columns: 1fr;
  }
  .main-display-img {
    height: 300px;
  }
}

.photo-box img{
  width:100%;
  border-radius:18px;
}

.single-img{
  object-fit:cover;
}

.slider{
  overflow:hidden;
  border-radius:18px;
}

.slide img{
  width:100%;
}

.info-box h1{
  font-size:26px;
  margin-bottom:10px;
}

.price{
  font-size:22px;
  color:#0a6b4e;
  font-weight:600;
  margin-bottom:10px;
}

.stok{
  font-size:14px;
  color:#777;
  margin-bottom:20px;
}

.desc{
  line-height:1.7;
  margin-bottom:25px;
}

.btn-wa{
  display:inline-block;
  background:#25d366;
  color:#fff;
  padding:14px 22px;
  border-radius:12px;
  text-decoration:none;
  font-weight:600;
}


/* GALERI */
.detail-gallery img{
  width:100%;
  border-radius:18px;
  box-shadow:0 8px 20px rgba(0,0,0,.08);
}

/* INFO */
.detail-info h1{
  font-size:28px;
  margin-bottom:10px;
}

.badge.diskon{
  background:#ff9800;
  color:#fff;
  padding:6px 12px;
  border-radius:20px;
  font-size:12px;
}

.coret{
  display:block;
  margin-top:10px;
  text-decoration:line-through;
  color:#888;
}

.harga{
  font-size:26px;
  font-weight:700;
  color:#0a6b4e;
  margin:10px 0;
}

.stok{
  font-size:14px;
  margin-bottom:20px;
}

.stok .habis{
  color:#c62828;
  font-weight:600;
}

.btn-wa{
  display:inline-block;
  background:#25D366;
  color:#fff;
  padding:14px 20px;
  border-radius:12px;
  text-decoration:none;
  font-weight:600;
  margin-bottom:20px;
}

.desc{
  margin-top:20px;
  line-height:1.7;
  color:#555;
}

.order-box{
  margin-top:25px;
}

.order-box label{
  display:block;
  margin-bottom:6px;
  font-weight:600;
}

.order-box input{
  width:120px;
  padding:10px;
  border-radius:10px;
  border:1px solid #ddd;
  margin-bottom:15px;
}

.total{
  font-size:16px;
  margin-bottom:20px;
}

.total span{
  font-weight:700;
  color:#0a6b4e;
}


/* DESKRIPSI PANJANG */
.deskripsi-panjang{
  margin-top:60px;
  background:#fff;
  padding:40px;
  border-radius:20px;
  box-shadow:0 8px 24px rgba(0,0,0,.06);
}

.deskripsi-panjang h2{
  font-size:24px;
  margin-bottom:20px;
  color:#0a6b4e;
}

.deskripsi-content{
  line-height:1.8;
  color:#444;
  font-size:15px;
}

.deskripsi-content ul{
  margin:15px 0 15px 20px;
}

.deskripsi-content li{
  margin-bottom:8px;
}



/* RELATED */
.related-title{
  margin-top:60px;
  margin-bottom:20px;
}

.related-grid{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(200px,1fr));
  gap:20px;
}

.related-card{
  background:#fff;
  border-radius:16px;
  overflow:hidden;
  box-shadow:0 6px 18px rgba(0,0,0,.08);
  text-decoration:none;
  color:#333;
}

.related-card img{
  width:100%;
  height:150px;
  object-fit:cover;
}

.related-card h4{
  padding:10px;
  font-size:16px;
}

.related-card p{
  padding:0 10px 12px;
  color:#0a6b4e;
  font-weight:600;
}

</style>


<script>
let index = 0;
const slides = document.querySelectorAll('.slide');

if(slides.length){
  setInterval(()=>{
    slides.forEach(s => s.style.display='none');
    slides[index].style.display='block';
    index = (index + 1) % slides.length;
  }, 3500);
}
</script>

<script>
// Ambil harga final dari PHP
const harga = <?= $harga_final ?>;
const stok = <?= $p['stok'] ?>;
const qtyInput = document.getElementById('qty');
const totalHarga = document.getElementById('totalHarga');
const waLink = document.getElementById('waLink');

function updateTotal(){
    let qty = parseInt(qtyInput.value) || 1;

    if(qty < 1) qty = 1;
    if(qty > stok) qty = stok;

    qtyInput.value = qty;

    let total = harga * qty;
    totalHarga.innerText = 'Rp ' + total.toLocaleString('id-ID');

    let pesan = `Halo Admin, saya ingin memesan produk berikut:

*<?= addslashes($p['nama_produk']) ?>*
Harga Satuan: Rp ${harga.toLocaleString('id-ID')}
Jumlah: ${qty}
Total: *Rp ${total.toLocaleString('id-ID')}*

Link Produk:
${window.location.href}

Terima kasih 🙏`;

    waLink.href = "https://wa.me/628975054804?text=" + encodeURIComponent(pesan);
}

if(qtyInput) {
    qtyInput.addEventListener('input', updateTotal);
    updateTotal();
}
</script>

<script>
// Fungsi untuk mengganti gambar utama
function changeImage(src, element) {
    // 1. Ganti source gambar utama
    const mainImg = document.getElementById('mainImg');
    mainImg.src = src;  

    // 2. Hapus class 'active' dari semua thumbnail
    document.querySelectorAll('.thumb-item').forEach(item => {
        item.classList.remove('active');
    });

    // 3. Tambah class 'active' ke thumbnail yang baru saja diklik
    element.classList.add('active');
}

// Set thumbnail pertama sebagai active saat halaman pertama dimuat
document.addEventListener('DOMContentLoaded', () => {
    const firstThumb = document.querySelector('.thumb-item');
    if(firstThumb) firstThumb.classList.add('active');
});
</script>