<?php include 'config/database.php'; ?>
<?php $body_class = 'header-light';
include 'partials/header.php'; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
.about-section {
  padding: 150px 0 0;
  background: #fff;
}

.about-container {
  max-width: 1200px;
  margin: auto;
  display: grid;
  grid-template-columns: 1fr 2fr;
  gap: 60px;
  align-items: start;
}

/* JUDUL KIRI */
.about-title h1 {
  font-size: 42px;
  font-weight: 500;
  margin: 0;
    font-family: 'Playfair Display', serif;
}

.about-title .line {
  width: 150px;
  height: 1.5px;
  background: #0a6b4e;
  display: block;
  margin-top: 15px;
}

/* KONTEN */
.about-content h2 {
  font-size: 28px;
  font-weight: 600;
  margin-bottom: 20px;
}

.about-content p {
  font-size: 15px;
  line-height: 1.8;
  color: #444;
  margin-bottom: 15px;
}

/* MEDIA */
.about-media {
  margin-top: 60px;
}

.video-wrapper {
  max-width: 1200px;
  margin: auto;
  position: relative;
  padding-top: 56.25%; /* 16:9 */
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 20px 50px rgba(0,0,0,0.15);
  aspect-ratio: 16 / 9;
}


.video-wrapper iframe {
  border: 0;
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
}

/* SEJARAH SECTION */
.sejarah-section {
  padding: 80px 0 0;
  background: #fff;
}

.container {
  width: 85%;
  max-width: 1200px;
  margin: auto;
}

/* TITLE */
.section-title {
  text-align: center;
  font-family: 'Playfair Display', serif;
  font-size: 42px;
  font-weight: 600;
  margin-bottom: 10px;
}

.sejarah-section .section-line {
  width: 150px;
  height: 2px;
  background: #0a6b4e;
  margin: 0 auto 50px;
}

/* GRID */
.sejarah-grid {
  display: grid;
  grid-template-columns: 1.1fr 1fr;
  gap: 60px;
  align-items: start;
}

/* TEXT */
.sejarah-text h3 {
  font-family: 'Playfair Display', serif;
  font-size: 30px;
}

.sejarah-text h4 {
  color: #7fbf4d;
  font-size: 25px;
  font-weight: 500;
  margin-bottom: 25px;
}

.sejarah-text p {
  font-size: 15px;
  line-height: 1.9;
  color: #444;
  margin-bottom: 18px;
}

/* DROPCAP */
.dropcap::first-letter {
  float: left;
  font-size: 56px;
  line-height: 1;
  font-weight: 700;
  margin-right: 10px;
  color: #2f6f4e;
  font-family: 'Playfair Display', serif;
}

/* IMAGE */
.sejarah-image {
    margin: 150px 0 0 ;
}
.sejarah-image img {
  width: 100%;
  border-radius: 4px;
  object-fit: cover;
}

.image-caption {
  display: block;
  text-align: center;
  font-size: 14px;
  margin-top: 10px;
  color: #444;
  font-weight: 500;
}

/* RESPONSIVE */
@media (max-width: 900px) {
  .sejarah-grid {
    grid-template-columns: 1fr;
  }

  .section-title {
    font-size: 34px;
  }
}

/* STRUKTUR SECTION */
.struktur-section {
  padding: 80px 0 0;
  background: #fff;
}

.struktur-section .section-title {
  text-align: center;
  font-family: 'Playfair Display', serif;
  font-size: 42px;
  font-weight: 600;

}

.struktur-image {
    text-align: center
}
.struktur-image img {
  width: 70%;
  border-radius: 4px;
  object-fit: cover;
}
.struktur-section .section-line {
  width: 150px;
  height: 1.5px;
  background: #0a6b4e;
    margin: 0 auto 50px;
}

/* VISI MISI SECTION */
.visi-misi-section {
  padding: 80px 0 0;
  background: #fff;
}

.visi-misi-section .container {
  max-width: 1100px;
  margin: 0 auto;
  padding: 0 20px;
}

/* ===== JUDUL ===== */
.section-title {
  text-align: center;
  font-size: 42px;
  font-weight: 500;
  margin-bottom: 10px;
}

.section-line {
  width: 80px;
  height: 3px;
  background: #5fa24e;
  margin: 0 auto 50px;
}

/* ===== VISI ===== */
.visi-box {
  text-align: center;
  max-width: 720px;
  margin: 0 auto 70px;
}

.visi-box h3 {
  font-size: 26px;
  margin-bottom: 15px;
  color: #1f2d1f;
}

.visi-box p {
  font-size: 16px;
  line-height: 1.8;
  color: #555;
}

/* ===== MISI ===== */
.misi-box {
  text-align: center;
  margin-bottom: 40px;
}

.misi-box h3 {
  font-size: 30px;
  color: #1f2d1f;
}

/* ===== GRID MISI ===== */
.misi-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 30px 40px;
}

/* ITEM MISI */
.misi-item {
  display: flex;
  align-items: flex-start;
  gap: 18px;
  padding: 22px 24px;
  background: #f8faf8;
  border-radius: 14px;
  transition: all 0.3s ease;
}

.misi-item:hover {
  background: #eef5ee;
  transform: translateY(-4px);
}

/* ICON */
.misi-item .icon {
  width: 44px;
  height: 44px;
  min-width: 44px;
  border-radius: 50%;
  background: #5fa24e;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 18px;
}

/* TEXT */
.misi-item p {
  font-size: 15px;
  line-height: 1.7;
  color: #333;
  margin: 0;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
  .misi-grid,
  .misi-grid-2 {
    grid-template-columns: 1fr;
  }

  .section-title {
    font-size: 34px;
  }

  .visi-box h3,
  .misi-box h3 {
    font-size: 24px;
  }
}


/* GALERY SECTION */
.galery-section {
    padding: 80px 0 80px;
    background: #fff;
}   
.container-galery {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 40px;
}


.galery-section .section-line {
  width: 150px;
  height: 1.5px;
  background: #0a6b4e;
    margin: 0 auto 50px;
}

.container-galery {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
}

.container-galery img {
  width: 100%;
  height: 220px;            /* semua gambar tinggi sama */
  object-fit: cover;        /* crop otomatis, proporsional */
  border-radius: 12px;
  transition: transform 0.3s ease;
  aspect-ratio: 4 / 3;
}

/* efek hover */
.container-galery img:hover {
  transform: scale(1.05);
}

@media (max-width: 768px) {
  .container-galery {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 480px) {
  .container-galery {
    grid-template-columns: 1fr;
  }
}


</style>



<section class="about-section">
  <div class="about-container">

    <!-- KIRI -->
    <div class="about-title">
      <h1>Tentang Kami</h1>
      <span class="line"></span>
    </div>

    <!-- KANAN -->
    <div class="about-content">
      <h2>Kami Hadir untuk Memperkenalkan Rasa & Potensi<br>Dusun Betro Wonosunyo</h2>

      <p>
        Betro Wonosunyo adalah sebuah dusun kecil di Desa Wonosunyo,
        Kecamatan Gempol, Kabupaten Pasuruan. Dusun ini dikenal dengan
        suasana pedesaan yang asri serta masyarakatnya yang masih
        menjaga tradisi kuliner dan kerajinan lokal.
      </p>

      <p>
        Melalui website ini, kami ingin menghadirkan berbagai produk
        UMKM Betro yang dibuat langsung oleh warga, mulai dari jajanan
        tradisional hingga produk kreatif yang menjadi ciri khas desa kami.
      </p>
    </div>

  </div>

<?php
$q = mysqli_query($conn,"
  SELECT nilai FROM settings 
  WHERE nama_setting='about_video' 
  LIMIT 1
");

$data = mysqli_fetch_assoc($q);
$currentVideo = trim($data['nilai'] ?? '');

$embed = '';

if($currentVideo){
  $host = parse_url($currentVideo, PHP_URL_HOST);
  $path = parse_url($currentVideo, PHP_URL_PATH);

  // youtube.com/watch?v=ID
  if(strpos($host, 'youtube.com') !== false){
    parse_str(parse_url($currentVideo, PHP_URL_QUERY), $params);
    if(isset($params['v'])){
      $embed = 'https://www.youtube.com/embed/' . $params['v'];
    }
  }

  // youtu.be/ID
  if(strpos($host, 'youtu.be') !== false){
    $videoId = trim($path, '/');
    $embed = 'https://www.youtube.com/embed/' . $videoId;
  }

  // youtube.com/embed/ID
  if(strpos($path, '/embed/') !== false){
    $videoId = str_replace('/embed/', '', $path);
    $embed = 'https://www.youtube.com/embed/' . $videoId;
  }

  // youtube.com/shorts/ID
  if(strpos($path, '/shorts/') !== false){
    $videoId = str_replace('/shorts/', '', $path);
    $embed = 'https://www.youtube.com/embed/' . $videoId;
  }
}
?>

  <?php if($embed): ?>
  <div class="about-media">
    <div class="video-wrapper">
      <iframe 
        src="<?= htmlspecialchars($embed) ?>"
        frameborder="0"
        allowfullscreen>
      </iframe>
    </div>
  </div>
  <?php else: ?>
  <p style="text-align:center;color:#777">
    Video profil UMKM belum tersedia.
  </p>
  <?php endif; ?>



</section>

<section class="sejarah-section">
  <div class="container">

    <h2 class="section-title">Sejarah Kami</h2>
    <div class="section-line"></div>

    <div class="sejarah-grid">

      <!-- TEXT -->
      <div class="sejarah-text">
        <h3>Akar Budaya & Jejak Sejarah</h3>
        <h4>Lebih dari Sekedar Desa, ini adalah Tanah Warisan</h4>

        <p class="dropcap">
          Dusun Betro merupakan salah satu dusun yang berada di Desa
          Wonosunyo, Kecamatan Gempol, Kabupaten Pasuruan, Jawa Timur.
          Wilayah ini terletak di kawasan lereng pegunungan dan perbukitan
          dengan kondisi alam yang sejuk dan subur.
        </p>

        <p>
          Sejak lama, masyarakat Betro menggantungkan hidup pada sektor
          pertanian, perkebunan, serta berbagai usaha kerajinan dan olahan
          rumahan yang diwariskan secara turun-temurun sebagai bagian dari
          kearifan lokal desa.
        </p>

        <p>
          Desa Wonosunyo dikenal memiliki kekayaan warisan budaya dan sejarah,
          salah satunya dengan keberadaan <strong>Candi Belahan (Petirtaan Sumber Tetek)</strong>
          yang menjadi bukti kuat tradisi spiritual masyarakat Jawa kuno.
        </p>

        <p>
          Hingga saat ini, masyarakat Betro tetap menjaga nilai-nilai budaya
          lokal melalui tradisi, kegiatan sosial, dan semangat gotong royong.
          Nilai kebersamaan inilah yang terus menjadi fondasi kehidupan
          masyarakat serta mendorong tumbuhnya UMKM desa.
        </p>
      </div>

      <!-- IMAGE -->
      <div class="sejarah-image">
        <img src="assets/img/candi-belahan.jpg" alt="Candi Belahan">
        <span class="image-caption">
          Candi Belahan (Petirtaan Sumber Tetek)
        </span>
      </div>

    </div>
  </div>
</section>

<?php
$q = mysqli_query($conn,"
  SELECT nilai FROM settings
  WHERE nama_setting='struktur_image'
  LIMIT 1
");
$data = mysqli_fetch_assoc($q);
$strukturImg = $data['nilai'] ?? 'assets/img/tentang/struktur-organisasi.jpg';
?>

<section class="struktur-section">
  <div class="container">

    <h2 class="section-title">Struktur Organisasi</h2>
    <div class="section-line"></div>

    <div class="struktur-image">
      <img src="<?= htmlspecialchars($strukturImg) ?>" alt="Struktur Organisasi UMKM Wonosunyo">
      <span class="image-caption">
        Struktur Organisasi UMKM Wonosunyo
      </span>
    </div>

  </div>
</section>


<section class="visi-misi-section">
  <div class="container">

    <h2 class="section-title">Visi & Misi</h2>
    <div class="section-line"></div>  

    <div class="visi-box">
      <h3>Visi Kami</h3>
      <p>
        Menjadi wadah digital UMKM Desa Betro yang berdaya saing,
        berakar pada budaya lokal, dan tumbuh bersama masyarakat.
      </p>
    </div>

    <div class="misi-box">
      <h3>Misi Kami</h3>
    </div>

    <div class="misi-grid">
      <div class="misi-item">
        <span class="icon"><i class="fas fa-leaf"></i></span>
        <p>Memperkenalkan produk UMKM Betro ke pasar yang lebih luas</p>
      </div>

      <div class="misi-item">
        <span class="icon"><i class="fas fa-laptop"></i></span>
        <p>Mendorong pertumbuhan ekonomi desa melalui digitalisasi</p>
      </div>

      <div class="misi-item">
        <span class="icon"><i class="fas fa-shopping-cart"></i></span>
        <p>Memudahkan masyarakat menemukan dan memesan produk khas Betro</p>
      </div>

    <div class="misi-item">
        <span class="icon"><i class="fas fa-chart-line"></i></span>
        <p>Meningkatkan kualitas dan daya saing produk UMKM melalui edukasi dan kolaborasi</p>
    </div>
    <div class="misi-item">
        <span class="icon"><i class="fas fa-handshake"></i></span>
        <p>Membuka peluang kemitraan dan reseller yang berkelanjutan</p>
    </div>
    
    <div class="misi-item">
        <span class="icon"><i class="fas fa-utensils"></i></span>
        <p>Menjaga nilai budaya lokal melalui produk dan cerita desa</p>
    </div>
</div>



  </div>
</section>

<section class="galery-section">
  <div class="container">

    <h2 class="section-title">Galeri Kami</h2>
    <div class="section-line"></div>

    <div class="container-galery">
      <?php
      $q = mysqli_query($conn, "
        SELECT nilai 
        FROM settings 
        WHERE nama_setting LIKE 'gallery_%'
        ORDER BY nama_setting ASC
      ");

      while($g = mysqli_fetch_assoc($q)):
        if(!$g['nilai']) continue;
      ?>
        <img 
          src="<?= htmlspecialchars($g['nilai']) ?>" 
          alt="Galeri UMKM Wonosunyo"
          loading="lazy"
        >
      <?php endwhile; ?>
    </div>

  </div>
</section>



<?php include 'partials/footer.php'; ?>
