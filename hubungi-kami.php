<?php 
session_start(); // Diperlukan untuk notifikasi
$body_class = 'header-light';
include 'partials/header.php'; 
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<section class="contact-section">
  <div class="contact-container">

    <div class="contact-info">
      <span class="sub-title">Contact Us</span>
      <h2>Hubungi Kami</h2>
      <p class="desc">Punya pertanyaan atau ingin bekerja sama? Jangan ragu untuk menghubungi kami melalui saluran di bawah ini.</p>

      <div class="info-list">
        <div class="info-item">
          <div class="icon-box"><i class="fa-solid fa-map-location-dot"></i></div>
          <div>
            <strong>Alamat</strong>
            <p>Desa Wonosunyo, Kec. Gempol, Pasuruan, Jawa Timur</p>
          </div>
        </div>

        <div class="info-item">
          <div class="icon-box"><i class="fa-solid fa-phone-volume"></i></div>
          <div>
            <strong>Telepon</strong>
            <p>+62 812-3456-7890</p>
          </div>
        </div>

        <div class="info-item">
          <div class="icon-box"><i class="fa-solid fa-envelope-open-text"></i></div>
          <div>
            <strong>Email</strong>
            <p>umkm@wonosunyo.id</p>
          </div>
        </div>
      </div>

      <div class="social-wrapper">
        <span>Ikuti Media Sosial Kami:</span>
        <div class="social-icon">
          <a href="https://www.instagram.com/username" target="_blank"><i class="fa-brands fa-instagram"></i></a>
          <a href="https://www.facebook.com/nama.halaman" target="_blank"><i class="fa-brands fa-facebook"></i></a>
          <a href="https://wa.me/628123456789" target="_blank"><i class="fa-brands fa-whatsapp"></i></a>
        </div>
      </div>
    </div>

    <div class="contact-form-card">
      <h3>Kirim Pesan</h3>
      <form action="send_email.php" method="POST">
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama" placeholder="Masukkan nama anda" required>
        </div>

        <div class="form-group">
          <label>Alamat Email</label>
          <input type="email" name="email" placeholder="contoh@mail.com" required>
        </div>

        <div class="form-group">
          <label>Isi Pesan</label>
          <textarea name="pesan" placeholder="Tuliskan pesan anda di sini..." required></textarea>
        </div>

        <button type="submit" class="btn-send">
          Kirim Sekarang <i class="fa-solid fa-paper-plane"></i>
        </button>
      </form>
    </div>

  </div>
</section>

<div class="map-wrapper">
  <iframe 
    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15816.924823521252!2d112.63931625!3d-7.658252!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd7df038030999b%3A0xc02e0df8d03c6237!2sWonosunyo%2C%20Gempol%2C%20Pasuruan%20Regency%2C%20East%20Java!5e0!3m2!1sen!2sid!4v1700000000000" 
    allowfullscreen="" loading="lazy">
  </iframe>
</div>

<?php if(isset($_SESSION['success'])): ?>
<script>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: '<?= $_SESSION['success'] ?>',
        timer: 3000
    });
</script>
<?php unset($_SESSION['success']); endif; ?>

<style>
/* CSS PERBAIKAN */
.contact-section { padding: 150px 20px 80px; background: #f9fbfc; }
.contact-container { max-width: 1100px; margin: auto; display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: center; }

.sub-title { color: #5fa537; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; font-size: 14px; }
.contact-info h2 { font-size: 42px; margin: 10px 0 20px; color: #222; }
.desc { color: #777; margin-bottom: 40px; line-height: 1.6; }

.info-list { display: flex; flex-direction: column; gap: 25px; }
.info-item { display: flex; gap: 15px; align-items: flex-start; }
.icon-box { width: 50px; height: 50px; background: #eef6eb; color: #5fa537; display: flex; align-items: center; justify-content: center; border-radius: 12px; font-size: 20px; flex-shrink: 0; }
.info-item strong { display: block; font-size: 18px; color: #333; }
.info-item p { color: #666; font-size: 15px; }

.social-wrapper { margin-top: 40px; padding-top: 30px; border-top: 1px solid #eee;}
.social-icon { display: flex; gap: 15px; margin-top: 15px; }
.social-icon a { width: 45px; height: 45px; background: #fff; border: 1px solid #ddd; color: #5fa537; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: 0.3s; text-decoration: none; }
.social-icon a:hover { background: #5fa537; color: #fff; border-color: #5fa537; transform: translateY(-3px); }

.contact-form-card { background: #fff; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
.contact-form-card h3 { margin-bottom: 30px; color: #222; font-size: 28px; }
.form-group { margin-bottom: 20px; }
.form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; }
.form-group input, .form-group textarea { width: 100%; padding: 12px 15px; border: 1px solid #eee; background: #fcfcfc; border-radius: 10px; transition: 0.3s; }
.form-group input:focus, .form-group textarea:focus { border-color: #5fa537; background: #fff; outline: none; box-shadow: 0 0 0 4px rgba(95, 165, 55, 0.1); }

.btn-send { width: 100%; padding: 15px; background: #5fa537; color: #fff; border: none; border-radius: 10px; font-weight: 700; font-size: 16px; cursor: pointer; transition: 0.3s; }
.btn-send:hover { background: #4d8a2b; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(95, 165, 55, 0.3); }

.map-wrapper iframe { width: 100%; height: 450px; border: 0; display: block; filter: grayscale(0.2); }

@media(max-width:768px) { .contact-container { grid-template-columns: 1fr; gap: 40px; } }
</style>

<?php include 'partials/footer.php'; ?>