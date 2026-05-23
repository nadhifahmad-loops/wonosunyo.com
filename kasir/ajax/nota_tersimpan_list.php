<?php
include __DIR__ . '/../../config/database.php';

// Query dengan logika grup waktu (Hari Ini, Kemarin, dsb)
$query = mysqli_query($conn, "
    SELECT 
        t.id AS transaksi_id, 
        t.nama_nota, 
        p.nama AS nama_pelanggan, 
        SUM(td.qty) AS total_item, 
        t.total_harga,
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
    ORDER BY t.created_at DESC
");

if(mysqli_num_rows($query) == 0) {
    echo '<div class="empty-draft-state">
            <i class="fas fa-folder-open"></i>
            <p>Tidak ada nota tersimpan</p>
          </div>';
} else {
    $current_group = "";
    while($row = mysqli_fetch_assoc($query)) {
        // Tampilkan label grup jika berbeda
        if($current_group !== $row['grup_waktu']) {
            $current_group = $row['grup_waktu'];
            echo '<div class="draft-group-label">'.$current_group.'</div>';
        }

        $nama_display = $row['nama_pelanggan'] ?: ($row['nama_nota'] ?: 'Pelanggan Umum');
        ?>

<div class="item-draft" onclick="loadNota(<?= $row['transaksi_id'] ?>)">
    <div class="item-draft-icon">
        <i class="fa-solid fa-file-invoice"></i>
    </div>
    <div class="item-draft-details">
        <div class="item-draft-top">
            <strong class="item-draft-name"><?= htmlspecialchars($nama_display) ?></strong>
            <span class="item-draft-time"><?= $row['waktu'] ?></span>
        </div>
        <div class="item-draft-mid">
            <i class="fas fa-box" style="font-size: 10px;"></i> <?= (int)$row['total_item'] ?> Produk
        </div>
        <div class="item-draft-bot">
            <span class="item-draft-price">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></span>
            <i class="fa-solid fa-chevron-right" style="font-size: 10px; color: #ccc;"></i>
        </div>
    </div>
</div>

<?php
    }
}
?>