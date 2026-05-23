<?php
include '../config/database.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota Penjualan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/nota.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Load html2pdf BEFORE nota.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>

<body>

    <div class="nota-container">
        <header class="nota-header">
            <div class="header-left">
                <button class="btn-circle-back" onclick="kembaliKeDashboard()" title="Kembali ke Dashboard">
                    <i class="fas fa-arrow-left"></i>
                </button>
                <div class="user-meta">
                    <span class="meta-label">Pelanggan Aktif</span>
                    <div class="meta-value-wrapper">
                        <i class="fas fa-user-circle"></i>
                        <strong id="namaPelangganHeader" class="meta-value">-</strong>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <button class="btn-draft-list" onclick="openPopupNota()">
                    <div class="btn-draft-badge">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="btn-draft-text">
                        <small>Draft Nota</small>
                        <span>Tersimpan</span>
                    </div>
                </button>
            </div>
        </header>

        <nav class="nota-actions">
            <button class="action-item" onclick="bukaPopup()">
                <div class="icon-box blue"><i class="fas fa-user-plus"></i></div>
                <span>Pelanggan</span>
            </button>
            <button class="action-item" onclick="simpanNota()">
                <div class="icon-box green"><i class="fas fa-save"></i></div>
                <span>Simpan</span>
            </button>
            <button class="action-item" onclick="cetakEnotaDraft()">
                <div class="icon-box purple"><i class="fas fa-print"></i></div>
                <span>Cetak</span>
            </button>
            <button class="action-item danger" id="btnHapusAction" onclick="hapusNota()">
                <div class="icon-box red"><i class="fas fa-trash-alt"></i></div>
                <span>Hapus</span>
            </button>
        </nav>

        <main class="nota-body">
            <div id="notaList">
            </div>
        </main>

        <footer class="nota-footer">
            <div class="summary-card">
                <div class="summary-row">
                    <span class="label">Total Item</span>
                    <span id="countItem" class="value">0</span>
                </div>
                <div class="summary-row total-main">
                    <span class="label">Total Bayar</span>
                    <strong id="notaTotal" class="value">Rp 0</strong>
                </div>
                <button class="btn-main-pay" onclick="openPopupBayar()">
                    <i class="fas fa-cash-register"></i> BAYAR SEKARANG
                </button>
            </div>
        </footer>
    </div>

    <!-- POPUP PELANGGAN -->
    <div class="popup-overlay" id="popupPelanggan">

        <div class="popup-box">

            <!-- HEADER -->
            <div class="popup-header">
                <button class="back-btn" onclick="tutupPopup()">←</button>
                <h3 id="popupTitle">Pelanggan</h3>
                <button class="btn-primary" id="btnBaru" onclick="showForm()">+ BARU</button>
            </div>

            <!-- CONTENT -->
            <div class="popup-content">

                <!-- LIST PELANGGAN -->
                <div id="listPelanggan">
                    <input type="text" class="search" placeholder="Cari pelanggan" onkeyup="loadPelanggan(this.value)">
                    <input type="hidden" id="pelanggan_id">

                    <div id="pelangganList"></div>
                </div>

                <!-- FORM TAMBAH -->
                <form id="formPelanggan" onsubmit="simpanPelanggan(event)">

                    <label>Nama Pelanggan *</label>
                    <input type="text" name="nama" required>

                    <label>Jenis Kelamin (Opsional)</label>
                    <div class="gender">
                        <button type="button" onclick="pilihGender('Laki-laki', this)">LAKI-LAKI</button>
                        <button type="button" onclick="pilihGender('Perempuan', this)">PEREMPUAN</button>
                    </div>
                    <input type="hidden" name="gender" id="genderInput">

                    <label>Email (Opsional)</label>
                    <input type="email" name="email">

                    <label>No Telp (Opsional)</label>
                    <input type="text" name="no_telp">

                    <label>Alamat (Opsional)</label>
                    <textarea name="alamat"></textarea>

                    <label>Catatan (Opsional)</label>
                    <textarea name="catatan"></textarea>

                    <button type="submit" class="btn-save" id="btnSimpanPelanggan">
                        SIMPAN
                    </button>

                </form>


            </div>
        </div>
    </div>

    <!-- POPUP SIMPAN NOTA -->
    <div class="popup-overlay" id="popupSimpan">
        <div class="popup-box simpan-nota-box" onclick="event.stopPropagation()">

            <h2 class="popup-title">Simpan Nota</h2>
            <p class="popup-desc">
                Simpan nota yang ada di keranjang, sehingga kamu bisa membuat nota baru
            </p>

            <label class="popup-label">Nama Pelanggan</label>
            <input type="text" id="namaNota" class="popup-input" placeholder="Nama pelanggan">

            <button class="popup-btn" onclick="submitSimpanNota()">
                SIMPAN
            </button>

        </div>
    </div>

    <!-- POPUP NOTA TERSIMPAN -->
    <div class="popup-overlay" id="popupNota">
        <div class="popup-box box-draft-nota">
            <div class="popup-header">
                <button class="back-btn" onclick="tutupPopup()">←</button>
                <h3>Draft Nota Tersimpan</h3>
                <div style="width: 24px;"></div>
            </div>

            <div class="popup-search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="inputCariDraft" placeholder="Cari nama pelanggan atau nominal..."
                    oninput="filterDaftarNota(this.value)">
            </div>

            <div class="popup-content list-draft-container">
                <div id="listDraftWrapper">
                    <?php 
                $q_list = mysqli_query($conn, "
                    SELECT 
                        t.id AS transaksi_id, t.nama_nota, p.nama AS nama_pelanggan, 
                        COUNT(td.id) AS total_item, t.total_harga,
                        TIME_FORMAT(t.created_at, '%H:%i') as waktu,
                        CASE 
                            WHEN DATE(t.created_at) = CURDATE() THEN 'Hari Ini'
                            WHEN DATE(t.created_at) = SUBDATE(CURDATE(),1) THEN 'Kemarin'
                            WHEN YEARWEEK(t.created_at, 1) = YEARWEEK(CURDATE(), 1) THEN 'Minggu Ini'
                            ELSE 'Lebih Lama'
                        END as grup_waktu
                    FROM transaksi t 
                    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id 
                    LEFT JOIN transaksi_detail td ON td.transaksi_id = t.id 
                    WHERE t.status = 'draft' 
                    GROUP BY t.id 
                    ORDER BY 
                        CASE 
                            WHEN grup_waktu = 'Hari Ini' THEN 1
                            WHEN grup_waktu = 'Kemarin' THEN 2
                            WHEN grup_waktu = 'Minggu Ini' THEN 3
                            ELSE 4
                        END, t.created_at DESC
                ");

                $grup_aktif = '';
                if (mysqli_num_rows($q_list) > 0):
                    while ($row = mysqli_fetch_assoc($q_list)):
                        if ($row['grup_waktu'] != $grup_aktif):
                            $grup_aktif = $row['grup_waktu'];
                            echo "<div class='draft-group-label'>{$grup_aktif}</div>";
                        endif;
                ?>
                    <div class="item-draft" data-id="<?php echo $row['transaksi_id']; ?>"
                        onclick="bukaNotaTersimpan(<?php echo $row['transaksi_id']; ?>)">
                        <div class="item-draft-icon">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div class="item-draft-details">
                            <div class="item-draft-top">
                                <strong
                                    class="item-draft-name"><?php echo htmlspecialchars($row['nama_pelanggan'] ?? $row['nama_nota'] ?? 'Umum'); ?></strong>
                                <span class="item-draft-time"><?php echo $row['waktu']; ?></span>
                            </div>
                            <div class="item-draft-mid">
                                <span><?php echo (int)$row['total_item']; ?> Produk</span>
                            </div>
                            <div class="item-draft-bot">
                                <span class="item-draft-price">Rp
                                    <?php echo number_format($row['total_harga'],0,',','.'); ?></span>
                                <i class="fa-solid fa-chevron-right"></i>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; 
                else: ?>
                    <div class="empty-draft-state">
                        <i class="fas fa-folder-open"></i>
                        <p>Tidak ada nota tersimpan</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <!-- POPUP BATAL NOTA -->
    <div class="popup-overlay" id="popupAlasanBatal" style="z-index: 99999;">
        <div class="popup-box modal-batal-box" onclick="event.stopPropagation()">
            <div class="popup-header">
                <button class="back-btn" onclick="closePopup('popupAlasanBatal')">←</button>
                <h3>Batalkan Nota</h3>
                <div style="width:24px"></div>
            </div>

            <div class="popup-content">
                <div class="alert-batal">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Pilih alasan pembatalan untuk menghapus draft ini secara permanen.</p>
                </div>

                <div class="list-alasan-batal">
                    <button type="button" class="btn-alasan" onclick="submitBatal('Pelanggan batal')">
                        <span>Pelanggan batal belanja</span>
                        <i class="fas fa-chevron-right"></i>
                    </button>
                    <button type="button" class="btn-alasan" onclick="submitBatal('Salah input')">
                        <span>Salah input produk/harga</span>
                        <i class="fas fa-chevron-right"></i>
                    </button>
                    <button type="button" class="btn-alasan" onclick="submitBatal('Stok habis')">
                        <span>Stok barang habis</span>
                        <i class="fas fa-chevron-right"></i>
                    </button>
                    <button type="button" class="btn-alasan" onclick="submitBatal('Lainnya')">
                        <span>Alasan lainnya</span>
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <button type="button" class="btn-cancel-flat" onclick="closePopup('popupAlasanBatal')">KEMBALI</button>
            </div>
        </div>
    </div>


    <!-- POPUP CETAK -->
    <div class="popup-overlay" id="popupCetak">
        <div class="popup-box" style="max-width: 450px;">
            <div class="popup-header">
                <button class="back-btn" onclick="handleKembaliCetak()">←</button>
                <h3>Cetak</h3>
                <span></span>
            </div>

            <div class="popup-content" style="padding: 20px;">

                <!-- E-NOTA -->
                <div class="enota-card">
                    <div class="enota-info">
                        <strong>E-Nota</strong>
                        <small>Hemat Kertas Pakai E-Nota.<br>Yuk Go Green!</small>
                    </div>
                    <div class="enota-actions">
                        <button class="enota-btn" onclick="handleSimpanEnota()">⬇️ Simpan<br>E-nota</button>
                        <button class="enota-btn" onclick="bagikanNota()">🔗 Bagikan<br>E-Nota</button>
                    </div>
                </div>

                <!-- PRINTER -->

                <div class="print-actions">
                    <button class="popup-btn popup-btn-primary" onclick="jalankanCetak()">
                        🖨️ Cetak Sekarang
                    </button>

                    <button class="popup-btn popup-btn-outline" onclick="previewStruk()">
                        👁 Preview Struk
                    </button>
                </div>


                <div id="previewStruk"></div>

            </div>
        </div>
    </div>



    <!-- POPUP BAYAR -->
    <div class="popup-overlay" id="popupBayar">
        <div class="popup-box bayar-box" onclick="event.stopPropagation()">
            <div class="popup-header bayar-header">
                <button class="back-btn" onclick="closePopupBayar()"><i class="fas fa-chevron-left"></i></button>
                <h3>Selesaikan Pembayaran</h3>
                <div style="width: 24px;"></div>
            </div>

            <div class="popup-content bayar-content">
                <div class="payment-summary-card">
                    <span class="label-muted">Total Tagihan</span>
                    <div class="total-bayar-display" id="totalBayarText">Rp 0</div>
                </div>

                <label class="popup-label-sm">METODE PEMBAYARAN</label>
                <div class="method-grid">
                    <div class="method-item active" onclick="selectMethod('cash', this)">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Tunai</span>
                    </div>
                    <div class="method-item" onclick="selectMethod('qris', this)">
                        <i class="fas fa-qrcode"></i>
                        <span>QRIS</span>
                    </div>
                    <div class="method-item" onclick="selectMethod('transfer', this)">
                        <i class="fas fa-university"></i>
                        <span>Transfer</span>
                    </div>
                </div>
                <input type="hidden" id="metodePembayaran" value="cash">

                <label class="popup-label-sm">NOMINAL UANG TERIMA</label>
                <div class="input-payment-group">
                    <span class="currency-prefix">Rp</span>
                    <input type="number" id="inputBayar" class="payment-input-field" placeholder="0"
                        inputmode="numeric">
                </div>

                <div class="auto-nominal-grid" id="autoNominal">
                </div>

                <button class="btn-confirm-pay" onclick="submitBayar(event)">
                    <i class="fas fa-check-circle"></i> KONFIRMASI PEMBAYARAN
                </button>
            </div>
        </div>
    </div>

    <div class="popup-overlay" id="popupKembalian">
        <div class="popup-box">

            <h1 id="judulKembalian" style="font-size:24px;color:#0a6b4e;margin-bottom:5px;"></h1>

            <p id="nilaiKembalian" style="font-size:32px;font-weight:800;margin-top:0;"></p>

            <button class="btn-primary" style="background:#0a6b4e;color:#fff;width:100%;
                   padding:15px;border-radius:10px;font-weight:bold;margin-bottom:10px;" onclick="cetakStrukPaid()">
                🖨️ CETAK STRUK
            </button>

            <button class="popup-btn popup-btn-outline" style="width:100%;padding:14px;border-radius:10px;"
                onclick="selesaiTanpaCetak()">
                ⬅️ KEMBALI KE DASHBOARD
            </button>

        </div>
    </div>

    <div id="qtyPopup" class="popup-overlay">
        <div class="popup-box" style="max-width: 320px;" onclick="event.stopPropagation()">
            <div class="popup-header">
                <h3 style="font-size: 16px; margin: 0; color: #1e293b;">Ubah Jumlah</h3>
                <button class="close-btn" onclick="closeQtyPopup()">&times;</button>
            </div>

            <div class="popup-content" style="padding: 24px 20px;">
                <p id="popupItemName"
                    style="text-align: center; font-weight: 600; color: #64748b; margin-bottom: 20px; font-size: 14px;">
                </p>

                <div class="qty-control-modern">
                    <button type="button" class="btn-qty-step" onclick="changePopupQty(-1)">
                        <i class="fas fa-minus"></i>
                    </button>
                    <input type="number" id="popupQty" min="1" readonly>
                    <button type="button" class="btn-qty-step" onclick="changePopupQty(1)">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>

                <div style="margin-top: 25px; display: flex; flex-direction: column; gap: 10px;">
                    <button class="btn-save" style="margin-top: 0;" onclick="saveQty()">
                        SIMPAN PERUBAHAN
                    </button>
                    <button class="btn-cancel-flat" style="margin-top: 0; padding: 10px;" onclick="closeQtyPopup()">
                        BATAL
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="area-cetak-html"></div>

    <!-- Load nota.js WITHOUT defer to ensure proper initialization -->
    <script src="../assets/js/nota.js"></script>
</body>

</html>