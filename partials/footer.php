<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<footer class="main-footer">
    <div class="footer-container">

        <div class="footer-column branding">
            <h3>BETRO WONOSUNYO</h3>
            <p>Platform resmi pemberdayaan ekonomi kreatif Dusun Betro, Desa Wonosunyo. Kami menghadirkan produk lokal
                berkualitas langsung dari tangan pengrajin dan UMKM desa.</p>
            <div class="footer-social">
                <a href="https://www.instagram.com/username" target="_blank"><i class="fa-brands fa-instagram"></i></a>
                <a href="https://www.facebook.com/nama.halaman" target="_blank"><i
                        class="fa-brands fa-facebook"></i></a>
                <a href="https://wa.me/628123456789" target="_blank"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>

        <div class="footer-column links">
            <h4>Navigasi</h4>
            <ul>
                <li><a href="index.php">Beranda</a></li>
                <li><a href="tentang-kami.php">tentang kami</a></li>
                <li><a href="produk.php">Semua Produk</a></li>
                <li><a href="gabung-reseller.php">Gabung Reseller</a></li>
                <li><a href="hubungi-kami.php">Hubungi Kami</a></li>
            </ul>
        </div>

        <div class="footer-column contact">
            <h4>Hubungi Kami</h4>

            <p>
                <i class="fa-solid fa-location-dot"></i>
                <a href="https://www.google.com/maps/search/Desa+Wonosunyo+Gempol+Pasuruan" target="_blank">
                    Desa Wonosunyo, Kec. Gempol, Pasuruan, Jawa Timur
                </a>
            </p>

            <p>
                <i class="fa-solid fa-phone"></i>
                <a href="https://wa.me/628123456789" target="_blank">
                    +62 812-3456-7890
                </a>
            </p>

            <p>
                <i class="fa-solid fa-envelope"></i>
                <a href="mailto:umkm@wonosunyo.id">
                    umkm@wonosunyo.id
                </a>
            </p>
        </div>


    </div>

    <div class="footer-bottom">
        <p>&copy; <?=date('Y')?> <strong>UMKM Wonosunyo</strong>. Seluruh Hak Cipta Dilindungi.</p>
    </div>
</footer>

<script src="/assets/script.js"></script>
</body>

</html>

<style>
/* ===== FOOTER STYLING ===== */

.footer-column.contact a {
    color: #bbb;
    text-decoration: none;
    transition: 0.3s;
}

.footer-column.contact a:hover {
    color: #0a6b4e;
}

.main-footer {
    background: #1a1a1a;
    color: #e0e0e0;
    padding: 60px 0 20px;
    font-family: 'Inter', sans-serif;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 25px;
    display: grid;
    grid-template-columns: 2fr 1fr 1.5fr;
    /* Lebar kolom tidak sama */
    gap: 50px;
}

.footer-column h3 {
    color: #fff;
    font-size: 22px;
    margin-bottom: 20px;
    letter-spacing: 1px;
}

.footer-column h4 {
    color: #fff;
    font-size: 18px;
    margin-bottom: 20px;
    position: relative;
}

/* Garis kecil di bawah judul kolom */
.footer-column h4::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: -8px;
    width: 40px;
    height: 2px;
    background: #0a6b4e;
}

.footer-column p {
    line-height: 1.8;
    font-size: 14px;
    color: #bbb;
}

/* Styling Link Navigasi */
.footer-column ul {
    list-style: none;
    padding: 0;
}

.footer-column ul li {
    margin-bottom: 12px;
}

.footer-column ul li a {
    text-decoration: none;
    color: #bbb;
    font-size: 14px;
    transition: 0.3s;
}

.footer-column ul li a:hover {
    color: #0a6b4e;
    padding-left: 5px;
}

/* Sosial Media Icon */
.footer-social {
    margin-top: 25px;
    display: flex;
    gap: 15px;
}

.footer-social a {
    width: 38px;
    height: 38px;
    background: #333;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    text-decoration: none;
    transition: 0.3s;
}

.footer-social a:hover {
    background: #0a6b4e;
    transform: translateY(-3px);
}

/* Detail Kontak */
.footer-column.contact p {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 15px;
}

.footer-column.contact i {
    color: #0a6b4e;
    margin-top: 4px;
}

/* Footer Bottom */
.footer-bottom {
    margin-top: 50px;
    padding-top: 25px;
    border-top: 1px solid #333;
    text-align: center;
}

.footer-bottom p {
    font-size: 13px;
    color: #777;
}

/* RESPONSIVE */
@media (max-width: 900px) {
    .footer-container {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .footer-container {
        grid-template-columns: 1fr;
        gap: 40px;
    }

    .main-footer {
        padding: 40px 0 20px;
    }
}
</style>