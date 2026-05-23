<?php include 'config/database.php'; ?>
<?php $body_class = 'header-dark'; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<?php
$q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='banner_image' LIMIT 1");
$banner = mysqli_fetch_assoc($q);

// fallback kalau kosong
$bg_banner = $banner ? $banner['nilai'] : 'assets/img/default-bg.jpg';
?>

<section class="hero" style="background-image: url('<?= $bg_banner ?>');">

    <?php include 'partials/header.php'; ?>

    <div class="hero-overlay"></div>

    <div class="hero-inner">
        <p class="subtitle">SELAMAT DATANG DI UMKM WONOSUNYO</p>
        <h1>Temukan <span class="span-subtitle"> Produk<br>UMKM </span> Terbaik Kami</h1>
        <a class="btn cta" href="produk.php">Beli Sekarang</a>
    </div>
</section>


<section class="new-arrival">
    <div class="arrival-container">

        <div class="top-arrival">
            <h3 class="section-title">PRODUK TERBARU</h3>
            <a href="produk.php" class="see-all-btn">Lihat Semua Produk →</a>
        </div>

        <div class="produk">
            <?php
      // Mengambil 8 produk terbaru
      $q = mysqli_query($conn, "
          SELECT * 
          FROM produk 
          WHERE is_aktif = 1
          AND stok >= 0
          ORDER BY created_at DESC
          LIMIT 8
      ");


      while($p = mysqli_fetch_assoc($q)){
          // Hitung harga normal (Harga UMKM + Margin)
          $harga_normal = $p['harga_asli'] + $p['margin_admin'];
          
          // Cek apakah produk sedang diskon
          $is_diskon = ($p['harga_jual'] < $harga_normal);

          // Hitung label teks diskon
          $label_diskon = "";
          if($is_diskon) {
              if($p['diskon_tipe'] == 'persen') {
                  $label_diskon = "-" . $p['diskon_nilai'] . "%";
              } else {
                  $label_diskon = "-Rp" . number_format($p['diskon_nilai'], 0, ',', '.');
              }
          }
      ?>
            <a href="produk-detail.php?id=<?= $p['id'] ?>" class="product-card">
                <div class="card-img">
                    <img src="assets/img/<?= $p['foto'] ?>" alt="<?= $p['nama_produk'] ?>">

                    <?php if($is_diskon): ?>
                    <div class="badge-diskon"><?= $label_diskon ?></div>
                    <?php endif; ?>
                </div>

                <div class="card-body">
                    <h4><?= htmlspecialchars($p['nama_produk']) ?></h4>

                    <p class="price">
                        <?php if($is_diskon): ?>
                        <span class="old">Rp<?= number_format($harga_normal, 0, ',', '.') ?></span>
                        <?php endif; ?>

                        <span class="new">Rp<?= number_format($p['harga_jual'], 0, ',', '.') ?></span>
                    </p>
                </div>
            </a>
            <?php } ?>
        </div>

    </div>
</section>

<style>
/* --- HERO SECTION --- */
.hero {
    position: relative;
    height: 100vh;
    background-size: cover;
    background-position: center;
    color: #fff;
    display: flex;
    align-items: center;
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1;
}

.hero-inner {
    position: relative;
    z-index: 2;
    max-width: 850px;
    margin-left: 80px;
}

.hero .subtitle {
    font-size: 13px;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    margin-bottom: 18px;
    opacity: 0.9;
}

.hero h1 {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    font-size: clamp(36px, 6vw, 72px);
    line-height: 1.05;
}

.span-subtitle {
    color: #fbef76;
}

.hero .btn.cta {
    display: inline-block;
    margin-top: 32px;
    background: #fff;
    color: #111;
    padding: 14px 36px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    transition: .3s;
}

.hero .btn.cta:hover {
    background: #0a6b4e;
    color: #fff;
}

/* Tablet Hero */
@media (max-width: 1024px) {
    .hero {
        height: 90vh;
        min-height: 500px;
    }

    .hero-inner {
        margin-left: 40px;
        max-width: 700px;
    }

    .hero h1 {
        font-size: clamp(42px, 6vw, 60px);
    }

    .hero .subtitle {
        font-size: 12px;
        letter-spacing: 2px;
    }

    .hero .btn.cta {
        padding: 12px 30px;
        font-size: 15px;
    }
}

/* Mobile Hero */
@media (max-width: 768px) {
    .hero {
        height: 60vh;
        min-height: 450px;
        align-items: center;
        justify-content: center;
        text-align: center;
    }

    .hero-inner {
        margin-left: 0;
        padding: 0 25px;
        max-width: 100%;
    }

    .hero h1 {
        font-size: clamp(36px, 10vw, 56px);
        line-height: 1.15;
    }

    .hero .subtitle {
        font-size: 11px;
        letter-spacing: 1.5px;
        margin-bottom: 15px;
    }

    .hero .btn.cta {
        margin-top: 25px;
        padding: 12px 28px;
        font-size: 14px;
    }
}

@media (max-width: 480px) {
    .hero {
        height: 50vh;
        min-height: 50vh;
    }

    .hero-inner {
        padding: 0 20px;
        margin: 0;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .hero h1 {
        font-size: clamp(32px, 11vw, 48px);
    }
}

/* NEW ARRIVAL */
.new-arrival {
    background: #fff;
    padding: 60px 0;
}

.arrival-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.top-arrival {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 40px;
}

.section-title {
    font-family: 'Inter', sans-serif;
    font-size: 28px;
    font-weight: 700;
    margin: 0;
    letter-spacing: 1px;
}

.see-all-btn {
    background: #0a6b4e;
    color: #fff;
    padding: 10px 18px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: 0.25s ease;
    white-space: nowrap;
}

.see-all-btn:hover {
    background: #08805c;
}

/* Tablet New Arrival */
@media (max-width: 1024px) {
    .new-arrival {
        padding: 50px 0;
    }

    .arrival-container {
        padding: 0 25px;
    }

    .section-title {
        font-size: 24px;
    }

    .see-all-btn {
        font-size: 13px;
        padding: 9px 16px;
    }
}

/* Mobile New Arrival */
@media (max-width: 768px) {
    .new-arrival {
        padding: 40px 0;
    }

    .top-arrival {
        margin-bottom: 30px;
    }

    .section-title {
        font-size: 22px;
    }
}

@media (max-width: 600px) {
    .top-arrival {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .section-title {
        font-size: 20px;
    }

    .see-all-btn {
        font-size: 13px;
        padding: 8px 14px;
    }
}

/* GRID PRODUK */
.produk {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    justify-content: center;
    max-width: 1200px;
    margin: auto;
    column-gap: 16px;
    row-gap: 40px;
}

/* PRODUCT CARD */
.product-card {
    text-decoration: none;
    color: #111;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transition: 0.3s;
}

.product-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    transform: translateY(-2px);
}

.card-img {
    position: relative;
    overflow: hidden;
    border-radius: 10px 10px 0 0;
}

.badge-diskon {
    position: absolute;
    top: 12px;
    right: 12px;
    background: #d32f2f;
    color: #fff;
    padding: 5px 10px;
    font-size: 12px;
    font-weight: 800;
    border-radius: 4px;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
    z-index: 2;
    font-family: 'Inter', sans-serif;
}

.card-img img {
    width: 100%;
    height: 280px;
    object-fit: cover;
    display: block;
}

.card-body {
    text-align: center;
    padding: 12px 10px 16px;
}

.card-body h4 {
    font-family: 'Inter', sans-serif;
    font-size: 15px;
    font-weight: 400;
    line-height: 1.4;
    margin-bottom: 10px;
    min-height: 42px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.price {
    font-family: 'Inter', sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    flex-wrap: wrap;
}

.price .old {
    color: #a0a0a0;
    font-size: 0.85em;
    text-decoration: line-through;
}

.price .new {
    color: #0a6b4e;
    font-size: 1.1em;
    font-weight: 700;
}

/* Tablet Produk Grid */
@media (max-width: 1024px) {
    .produk {
        grid-template-columns: repeat(3, 1fr);
        column-gap: 14px;
        row-gap: 35px;
    }

    .card-img img {
        height: 240px;
    }

    .card-body h4 {
        font-size: 14px;
        min-height: 40px;
    }

    .price .new {
        font-size: 1em;
    }
}

/* Mobile Produk Grid */
@media (max-width: 768px) {
    .produk {
        grid-template-columns: repeat(2, 1fr);
        column-gap: 12px;
        row-gap: 30px;
    }

    .card-img img {
        height: 230px;
    }

    .badge-diskon {
        top: 8px;
        right: 8px;
        padding: 4px 8px;
        font-size: 11px;
    }
}

@media (max-width: 600px) {
    .produk {
        grid-template-columns: repeat(2, 1fr);
        column-gap: 20px;
        row-gap: 25px;
    }

    .card-img img {
        height: 180px;
    }

    .card-body {
        padding: 10px 8px 12px;
    }

    .card-body h4 {
        font-size: 13px;
        min-height: 36px;
    }

    .price .new {
        font-size: 0.95em;
    }

    .price .old {
        font-size: 0.8em;
    }
}

/* WHY US SECTION */
.why-us {
    padding: 80px 60px;
    background: #fff;
}

.why-container {
    max-width: 1200px;
    margin: auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: center;
}

.why-badge {
    display: inline-block;
    border: 1px solid #0a6b4e;
    padding: 6px 14px;
    font-size: 13px;
    margin-bottom: 15px;
}

.why-left h2 {
    font-size: 35px;
    font-weight: 800;
    margin-bottom: 20px;
    line-height: 1.2;
}

.why-left p {
    color: #555;
    line-height: 1.7;
    margin-bottom: 30px;
    max-width: 420px;
}

.btn-shop {
    display: inline-block;
    background: #0a6b4e;
    color: #fff;
    padding: 12px 24px;
    text-decoration: none;
    font-weight: 600;
    border-radius: 6px;
    transition: 0.3s;
}

.btn-shop:hover {
    background: #08805c;
    transform: translateY(-2px);
}

.why-item {
    margin-bottom: 25px;
}

.why-item:last-child {
    margin-bottom: 0;
}

.feature-item {
    display: flex;
    align-items: flex-start;
    gap: 20px;
}

.feature-item .icon {
    font-size: 35px;
    color: #0a6b4e;
    line-height: 1;
    flex-shrink: 0;
}

.feature-text h4 {
    margin: 0 0 6px;
    font-size: 20px;
    font-weight: 700;
    line-height: 1.3;
}

.feature-text p {
    margin: 0;
    color: #666;
    line-height: 1.6;
    font-size: 15px;
}

/* Tablet Why Us */
@media (max-width: 1024px) {
    .why-us {
        padding: 60px 40px;
    }

    .why-container {
        gap: 50px;
    }

    .why-left h2 {
        font-size: 30px;
    }

    .feature-item .icon {
        font-size: 32px;
    }

    .feature-text h4 {
        font-size: 18px;
    }

    .feature-text p {
        font-size: 14px;
    }
}

/* Mobile Why Us */
@media (max-width: 900px) {
    .why-us {
        padding: 50px 25px;
    }

    .why-container {
        grid-template-columns: 1fr;
        gap: 40px;
    }

    .why-left {
        text-align: center;
    }

    .why-left h2 {
        font-size: 28px;
    }

    .why-left p {
        max-width: 100%;
        margin-left: auto;
        margin-right: auto;
    }

    .why-item {
        margin-bottom: 20px;
    }

    .feature-item {
        gap: 15px;
        text-align: left;
    }

    .feature-item .icon {
        font-size: 28px;
        margin-top: 2px;
    }

    .feature-text h4 {
        font-size: 17px;
    }
}

@media (max-width: 600px) {
    .why-us {
        padding: 40px 20px;
    }

    .why-container {
        gap: 30px;
    }

    .why-left h2 {
        font-size: 24px;
    }

    .why-badge {
        font-size: 12px;
        padding: 5px 12px;
    }

    .btn-shop {
        padding: 10px 20px;
        font-size: 14px;
    }

    .feature-item .icon {
        font-size: 26px;
    }

    .feature-text h4 {
        font-size: 16px;
    }

    .feature-text p {
        font-size: 13px;
    }
}


/* RESELLER HERO */
.reseller-hero {
    position: relative;
    height: 420px;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
}

.reseller-hero .overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.55);
}

.reseller-content {
    position: relative;
    z-index: 2;
    max-width: 800px;
    padding: 20px;
    color: #fff;
}

.reseller-content h1 {
    font-family: 'Playfair Display', serif;
    font-size: 42px;
    font-weight: 500;
    margin-bottom: 15px;
    line-height: 1.2;
}

.reseller-content p {
    font-size: 16px;
    line-height: 1.6;
    margin-bottom: 30px;
}

.btn-reseller {
    display: inline-block;
    background: #fff;
    color: #000;
    padding: 14px 28px;
    font-weight: 600;
    text-decoration: none;
    border-radius: 6px;
    transition: 0.3s;
}

.btn-reseller:hover {
    background: #0a6b4e;
    color: #fff;
    transform: translateY(-2px);
}

/* Tablet Reseller */
@media (max-width: 1024px) {
    .reseller-hero {
        height: 380px;
    }

    .reseller-content h1 {
        font-size: 36px;
    }

    .reseller-content p {
        font-size: 15px;
        margin-bottom: 25px;
    }

    .btn-reseller {
        padding: 12px 24px;
        font-size: 15px;
    }
}

/* Mobile Reseller */
@media (max-width: 768px) {
    .reseller-hero {
        height: auto;
        min-height: 350px;
        padding: 60px 20px;
    }

    .reseller-content {
        padding: 20px;
    }

    .reseller-content h1 {
        font-size: 30px;
        margin-bottom: 12px;
    }

    .reseller-content p {
        font-size: 14px;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    .btn-reseller {
        padding: 12px 22px;
        font-size: 14px;
    }
}

@media (max-width: 480px) {
    .reseller-hero {
        min-height: 320px;
        padding: 50px 15px;
    }

    .reseller-content h1 {
        font-size: 26px;
    }

    .reseller-content p {
        font-size: 13px;
    }

    .btn-reseller {
        padding: 10px 20px;
        font-size: 13px;
    }
}

/* Utility Classes */
.badge {
    background: green;
    color: #fff;
    padding: 4px 8px;
    font-size: 12px;
    border-radius: 5px;
}

.btn {
    background: #0a6b4e;
    color: #fff;
    padding: 10px 16px;
    text-decoration: none;
    border-radius: 6px;
    transition: 0.3s;
}

.btn:hover {
    background: #08805c;
}
</style>

<section class="why-us">
    <div class="why-container">

        <!-- LEFT CONTENT -->
        <div class="why-left">
            <span class="why-badge">Mengapa Memilih Kami</span>
            <h2>KENAPA BETRO WONOSUNYO?</h2>
            <p>
                Betro Wonosunyo menghadirkan produk UMKM lokal berkualitas,
                dibuat dengan bahan pilihan dan proses yang higienis.
            </p>

            <a href="produk.php" class="btn-shop">BELANJA SEKARANG</a>
        </div>

        <!-- RIGHT CONTENT -->
        <div class="why-right">

            <div class="why-item">
                <div class="feature-item">
                    <div class="icon">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                    <div class="feature-text">
                        <h4>PRODUK ASLI DESA</h4>
                        <p>Produk UMKM Betro dibuat langsung oleh warga desa secara autentik.</p>
                    </div>
                </div>
            </div>

            <div class="why-item">
                <div class="feature-item">
                    <div class="icon">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                    <div class="feature-text">
                        <h4>HARGA TERJANGKAU</h4>
                        <p>Harga ramah di kantong tanpa mengurangi kualitas produk.</p>
                    </div>
                </div>
            </div>

            <div class="why-item">
                <div class="feature-item">
                    <div class="icon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div class=" feature-text">
                        <h4>KUALITAS TERJAGA</h4>
                        <p>Setiap produk diperiksa sebelum dipasarkan ke konsumen.</p>
                    </div>

                </div>
            </div>

            <div class="why-item">
                <div class="feature-item">
                    <div class="icon">
                        <i class="fa-solid fa-hand-holding-heart"></i>
                    </div>
                    <div class="feature-text">
                        <h4>DUKUNG UMKM LOKAL</h4>
                        <p>Setiap pembelian membantu pertumbuhan ekonomi desa Betro.</p>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>

<?php
$q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='reseller_bg_image' LIMIT 1");
$reseller = mysqli_fetch_assoc($q);

// fallback kalau kosong
$bg_reseller = $reseller ? $reseller['nilai'] : 'assets/img/default-bg.jpg';
?>


<section class="reseller-hero" style="background-image: url('<?= $bg_reseller ?>');">

    <div class="overlay"></div>

    <div class="reseller-content">
        <h1>Produk UMKM Terpercaya</h1>
        <p>
            Jadilah reseller produk asli dari UMKM Dusun Betro yang telah dipercaya
            oleh masyarakat sekitar.
        </p>

        <a href="gabung-reseller.php" class="btn-reseller">
            Daftar Reseller Sekarang
        </a>
    </div>
</section>


<?php include 'partials/footer.php'; ?>