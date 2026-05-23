<?php
// Pengaturan Pagination
$limit = 10; // Jumlah data per halaman
$page = isset($_GET['pagi']) ? (int)$_GET['pagi'] : 1;
$offset = ($page - 1) * $limit;

// Filter Default
$filter_dari   = $_GET['dari'] ?? date('Y-m-d');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-d');
$filter_status = $_GET['status'] ?? 'all';

// Base Where Clause
$whereClause = "(t.kasir_id = '$user_id' OR t.kasir_id IS NULL)";

// Filter Tanggal
if (!empty($filter_dari) && !empty($filter_sampai)) {
    $whereClause .= " AND DATE(t.tanggal) BETWEEN '$filter_dari' AND '$filter_sampai'";
}

// Filter Status
if ($filter_status !== 'all') {
    if ($filter_status === 'draft') {
        $whereClause .= " AND (t.status = 'draft' OR t.status = '' OR t.status IS NULL)";
    } else {
        $whereClause .= " AND t.status = '$filter_status'";
    }
}

// HITUNG TOTAL DATA (Untuk Pagination)
$countTotal = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi t WHERE $whereClause");
$totalRows = mysqli_fetch_assoc($countTotal)['total'];
$totalPages = ceil($totalRows / $limit);

// Query Riwayat dengan LIMIT & OFFSET
$qRiwayat = mysqli_query($conn, "
    SELECT t.*, p.nama as nama_pelanggan, r.nama_lengkap as nama_reseller 
    FROM transaksi t 
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id 
    LEFT JOIN reseller r ON t.reseller_id = r.id 
    WHERE $whereClause 
    ORDER BY t.tanggal DESC
    LIMIT $limit OFFSET $offset
");

// Statistik (Hanya untuk transaksi 'paid')
$qStats = mysqli_query($conn, "
    SELECT 
        COUNT(t.id) as total_transaksi,
        COALESCE(SUM(CASE WHEN t.status = 'paid' THEN t.total_harga ELSE 0 END), 0) as total_penjualan
    FROM transaksi t 
    WHERE $whereClause
");
$totalData = mysqli_fetch_assoc($qStats);
?>

<style>
/* CSS Tambahan untuk Tombol Nota */
/* Style tambahan */
.pagination-container {
    margin-top: 25px;
    display: flex;
    justify-content: center;
    gap: 8px;
    padding: 10px;
}

.page-link {
    padding: 10px 16px;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    color: #64748b;
    text-decoration: none;
    font-weight: 700;
    font-size: 13px;
    transition: 0.2s;
}

.page-link:hover:not(.disabled) {
    background: #f1f5f9;
    border-color: #cbd5e1;
}

.page-link.active {
    background: #0a6b4e;
    color: white;
    border-color: #0a6b4e;
}

.page-link.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: #f8fafc;
}

.riwayat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.btn-filter-trigger {
    background: white;
    color: #1e293b;
    border: 1px solid #e2e8f0;
    padding: 12px 20px;
    border-radius: 12px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    transition: 0.2s;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.btn-filter-trigger:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}

.filter-option-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-bottom: 20px;
}

.btn-quick-filter {
    padding: 10px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #f8fafc;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    text-align: center;
}

.btn-quick-filter:hover {
    background: #eff6ff;
    border-color: #3b82f6;
    color: #2563eb;
}

.btn-download {
    background: #f8fafc;
    color: #0a6b4e;
    border: 1px solid #0a6b4e;
    padding: 8px 12px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
    transition: 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-download:hover {
    background: #0a6b4e;
    color: white;
}

/* Penyesuaian Filter Bar untuk 2 Tanggal */
.filter-bar {
    background: white;
    padding: 20px 25px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    margin-bottom: 24px;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    align-items: end;
}

.filter-bar {
    background: white;
    padding: 20px 25px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    margin-bottom: 24px;
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    align-items: center;
}

.filter-group {
    flex: 1;
    min-width: 200px;
}

.filter-group label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.filter-group input,
.filter-group select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    transition: 0.2s;
}

.filter-group input:focus,
.filter-group select:focus {
    outline: none;
    border-color: #0a6b4e;
}

.btn-filter {
    background: #0a6b4e;
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 10px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: 0.2s;
    margin-top: 24px;
}

.btn-filter:hover {
    background: #16a34a;
    transform: translateY(-2px);
}

.stats-mini {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.stat-mini {
    background: white;
    padding: 16px 20px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    gap: 12px;
}

.stat-mini-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.table-container {
    background: white;
    padding: 28px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.badge {
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    display: inline-block;
}

.badge-paid {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #d1fae5;
}

.badge-draft {
    background: #fef3c7;
    color: #d97706;
    border: 1px solid #fde68a;
}

.badge-cancel {
    background: #fee2e2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

.btn-detail {
    background: #eff6ff;
    color: #2563eb;
    border: none;
    padding: 8px 16px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
    transition: 0.2s;
}

.btn-detail:hover {
    background: #dbeafe;
}
</style>

<!-- Filter Bar -->
<div class="riwayat-header">
    <div>
        <h2 style="margin: 0; font-size: 24px; font-weight: 800; color: #1e293b;">Riwayat Transaksi</h2>
        <p style="margin: 5px 0 0 0; color: #64748b; font-size: 14px;">
            <i class="fas fa-calendar-alt"></i>
            <?= date('d M Y', strtotime($filter_dari)) ?> — <?= date('d M Y', strtotime($filter_sampai)) ?>
        </p>
    </div>
    <div style="display: flex; gap: 10px;">
        <button class="btn-filter-trigger" onclick="downloadExcel()" style="border-color: #16a34a; color: #16a34a;">
            <i class="fas fa-file-excel"></i>
            <span>Export Excel</span>
        </button>

        <button class="btn-filter-trigger" onclick="openModal('modalFilter')">
            <i class="fas fa-sliders-h"></i>
            <span>Filter Data</span>
        </button>
    </div>
</div>

<div class="modal-overlay" id="modalFilter">
    <div class="modal" style="max-width: 450px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; font-weight: 800;">Filter Transaksi</h3>
            <button onclick="closeModal('modalFilter')"
                style="background:none; border:none; cursor:pointer; color:#94a3b8;"><i
                    class="fas fa-times"></i></button>
        </div>

        <label style="font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Opsi Cepat</label>
        <div class="filter-option-grid" style="margin-top: 8px;">
            <button class="btn-quick-filter" onclick="setQuickDate('today')">Hari Ini</button>
            <button class="btn-quick-filter" onclick="setQuickDate('week')">7 Hari</button>
            <button class="btn-quick-filter" onclick="setQuickDate('month')">30 Hari</button>
        </div>

        <hr style="border: 0; border-top: 1px solid #f1f5f9; margin: 20px 0;">

        <div style="margin-bottom: 15px;">
            <label style="display:block; font-size: 12px; font-weight: 700; margin-bottom: 5px;">Status
                Pembayaran</label>
            <select id="popStatus"
                style="width:100%; padding:12px; border-radius:10px; border:2px solid #e2e8f0; font-weight:600;">
                <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="paid" <?= $filter_status == 'paid' ? 'selected' : '' ?>>Selesai (Paid)</option>
                <option value="draft" <?= $filter_status == 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="cancel" <?= $filter_status == 'cancel' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 25px;">
            <div>
                <label style="display:block; font-size: 12px; font-weight: 700; margin-bottom: 5px;">Dari</label>
                <input type="date" id="popDari" value="<?= $filter_dari ?>"
                    style="width:100%; padding:10px; border-radius:10px; border:2px solid #e2e8f0;">
            </div>
            <div>
                <label style="display:block; font-size: 12px; font-weight: 700; margin-bottom: 5px;">Sampai</label>
                <input type="date" id="popSampai" value="<?= $filter_sampai ?>"
                    style="width:100%; padding:10px; border-radius:10px; border:2px solid #e2e8f0;">
            </div>
        </div>

        <button onclick="applyPopFilter()"
            style="width:100%; padding:15px; background:#0a6b4e; color:white; border:none; border-radius:12px; font-weight:700; cursor:pointer;">
            Terapkan Filter
        </button>
    </div>
</div>

<div class="stats-mini">
    <div class="stat-mini">
        <div class="stat-mini-icon" style="background: #eff6ff; color: #2563eb;">
            <i class="fas fa-receipt"></i>
        </div>
        <div>
            <div style="font-size: 10px; color: #94a3b8; font-weight: 700; text-transform: uppercase;">Total Transaksi
            </div>
            <div style="font-size: 18px; font-weight: 800; color: #1e293b;"><?= $totalData['total_transaksi'] ?></div>
        </div>
    </div>
    <div class="stat-mini">
        <div class="stat-mini-icon" style="background: #ecfdf5; color: #059669;">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div>
            <div style="font-size: 10px; color: #94a3b8; font-weight: 700; text-transform: uppercase;">Penjualan (Paid)
            </div>
            <div style="font-size: 18px; font-weight: 800; color: #0a6b4e;">Rp
                <?= number_format($totalData['total_penjualan'], 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<div class="table-container">
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; border-bottom: 2px solid #f1f5f9;">
                    <th style="padding: 14px 12px; font-size: 11px; color: #94a3b8; text-transform: uppercase;">
                        Tanggal/Waktu</th>
                    <th style="padding: 14px 12px; font-size: 11px; color: #94a3b8; text-transform: uppercase;">No. Nota
                    </th>
                    <th style="padding: 14px 12px; font-size: 11px; color: #94a3b8; text-transform: uppercase;">
                        Pelanggan</th>
                    <th style="padding: 14px 12px; font-size: 11px; color: #94a3b8; text-transform: uppercase;">Total
                    </th>
                    <th
                        style="padding: 14px 12px; text-align: center; font-size: 11px; color: #94a3b8; text-transform: uppercase;">
                        Status</th>
                    <th
                        style="padding: 14px 12px; text-align: center; font-size: 11px; color: #94a3b8; text-transform: uppercase;">
                        Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($qRiwayat) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($qRiwayat)): ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 18px 12px; font-size: 13px; color: #64748b;">
                        <?= date('d/m/y H:i', strtotime($row['tanggal'])) ?>
                    </td>
                    <td style="padding: 18px 12px; font-size: 14px; font-weight: 700;">
                        <?= htmlspecialchars($row['no_nota']) ?>
                    </td>
                    <td style="padding: 18px 12px; font-size: 13px;">
                        <div style="font-weight: 600;">
                            <?= htmlspecialchars($row['nama_reseller'] ?? $row['nama_pelanggan'] ?? 'Umum') ?></div>
                        <span style="font-size: 10px; color: #94a3b8;"><?= strtoupper($row['tipe_pembeli']) ?></span>
                    </td>
                    <td style="padding: 18px 12px; font-size: 14px; font-weight: 800; color: #0a6b4e;">
                        Rp <?= number_format($row['total_harga'], 0, ',', '.') ?>
                    </td>
                    <td style="padding: 18px 12px; text-align: center;">
                        <?php
                            $currentStatus = $row['status'];
                            // Jika status kosong, anggap sebagai draft
                            if (empty($currentStatus)) $currentStatus = 'draft';
                            
                            $badgeClass = 'badge-' . $currentStatus;
                            $statusText = ($currentStatus == 'paid') ? 'SELESAI' : strtoupper($currentStatus);
                            ?>
                        <span class="badge <?= $badgeClass ?>"><?= $statusText ?></span>
                    </td>
                    <td
                        style="padding: 18px 12px; text-align: center; display: flex; gap: 5px; justify-content: center;">
                        <button onclick="showDetail(<?= $row['id'] ?>)" class="btn-detail">
                            <i class="fas fa-eye"></i>
                        </button>
                        <?php if($row['status'] == 'paid'): ?>
                        <a href="ajax/cetak_nota.php?id=<?= $row['id'] ?>" target="_blank" class="btn-download">
                            <i class="fas fa-print"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 50px; color: #94a3b8;">Tidak ada data.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php if ($totalPages > 1): ?>
        <div class="pagination-container">
            <?php 
            $queryString = "&dari=$filter_dari&sampai=$filter_sampai&status=$filter_status"; 
            ?>

            <a href="?page=riwayat&pagi=1<?= $queryString ?>" class="page-link <?= $page <= 1 ? 'disabled' : '' ?>"
                title="Halaman Awal">
                <i class="fas fa-angle-double-left"></i>
            </a>

            <a href="?page=riwayat&pagi=<?= max(1, $page - 1) . $queryString ?>"
                class="page-link <?= $page <= 1 ? 'disabled' : '' ?>">
                <i class="fas fa-chevron-left"></i>
            </a>

            <?php
            // Menampilkan angka halaman (maksimal 5 angka di sekitar halaman aktif)
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);

            for ($i = $start; $i <= $end; $i++):
            ?>
            <a href="?page=riwayat&pagi=<?= $i . $queryString ?>" class="page-link <?= $page == $i ? 'active' : '' ?>">
                <?= $i ?>
            </a>
            <?php endfor; ?>

            <a href="?page=riwayat&pagi=<?= min($totalPages, $page + 1) . $queryString ?>"
                class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>">
                <i class="fas fa-chevron-right"></i>
            </a>

            <a href="?page=riwayat&pagi=<?= $totalPages . $queryString ?>"
                class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>" title="Halaman Terakhir">
                <i class="fas fa-angle-double-right"></i>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Detail Transaksi -->
<div class="modal-overlay" id="modalDetail">
    <div class="modal" style="max-width: 700px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
            <h2 style="font-weight: 800; color: #1e293b; margin: 0;">Detail Transaksi</h2>
            <button onclick="closeModal('modalDetail')"
                style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #64748b;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="detailContent"></div>
    </div>
</div>
<script>
// 1. FUNGSI UNTUK MODAL (BUKA/TUTUP)
function downloadExcel() {
    // Ambil parameter filter saat ini dari URL
    const urlParams = new URLSearchParams(window.location.search);
    const dari = urlParams.get('dari') || '<?= $filter_dari ?>';
    const sampai = urlParams.get('sampai') || '<?= $filter_sampai ?>';
    const status = urlParams.get('status') || '<?= $filter_status ?>';

    // Arahkan browser ke file export_excel.php dengan parameter filter
    window.location.href = `ajax/export_excel.php?dari=${dari}&sampai=${sampai}&status=${status}`;
}

function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.add('show');
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.remove('show');
}

// 2. FUNGSI FILTER (OPSI CEPAT & TERAPKAN)
function setQuickDate(type) {
    const today = new Date().toISOString().split('T')[0];
    let dari = today;

    if (type === 'week') {
        const d = new Date();
        d.setDate(d.getDate() - 7);
        dari = d.toISOString().split('T')[0];
    } else if (type === 'month') {
        const d = new Date();
        d.setDate(d.getDate() - 30);
        dari = d.toISOString().split('T')[0];
    }

    document.getElementById('popDari').value = dari;
    document.getElementById('popSampai').value = today;
}

function applyPopFilter() {
    const dari = document.getElementById('popDari').value;
    const sampai = document.getElementById('popSampai').value;
    const status = document.getElementById('popStatus').value;

    if (!dari || !sampai) {
        Swal.fire('Error', 'Harap isi rentang tanggal!', 'warning');
        return;
    }

    if (new Date(sampai) < new Date(dari)) {
        Swal.fire('Error', 'Tanggal "Sampai" tidak boleh lebih kecil dari "Dari"', 'error');
        return;
    }

    window.location.href = `opening.php?page=riwayat&dari=${dari}&sampai=${sampai}&status=${status}`;
}

// 3. FUNGSI DETAIL TRANSAKSI (Satu fungsi utuh)
async function showDetail(id) {
    try {
        const response = await fetch(`ajax/get_transaksi_detail.php?id=${id}`);
        const data = await response.json();

        if (data.success) {
            const t = data.transaksi;
            const items = data.items;

            // Membangun baris tabel produk
            let itemsHtml = '';
            items.forEach(item => {
                itemsHtml += `
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px; font-size: 14px; color: #1e293b;">${item.nama_produk}</td>
                        <td style="padding: 12px; text-align: center; font-weight: 700; color: #64748b;">${item.qty}</td>
                        <td style="padding: 12px; text-align: right; font-size: 14px; color: #64748b;">Rp ${parseInt(item.harga).toLocaleString('id-ID')}</td>
                        <td style="padding: 12px; text-align: right; font-weight: 800; color: #0a6b4e;">Rp ${parseInt(item.subtotal).toLocaleString('id-ID')}</td>
                    </tr>
                `;
            });

            // Menyusun konten Modal Detail
            const html = `
                <div style="background: #f8fafc; padding: 16px; border-radius: 12px; margin-bottom: 20px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 13px;">
                        <div><strong style="color: #64748b;">No. Nota:</strong> ${t.no_nota}</div>
                        <div><strong style="color: #64748b;">Tanggal:</strong> ${new Date(t.tanggal).toLocaleString('id-ID')}</div>
                        <div><strong style="color: #64748b;">Pelanggan:</strong> ${t.nama_pelanggan || t.nama_reseller || 'Umum'}</div>
                        <div><strong style="color: #64748b;">Metode:</strong> ${t.metode_bayar.toUpperCase()}</div>
                        <div><strong style="color: #64748b;">Status:</strong> ${t.status.toUpperCase()}</div>
                    </div>
                </div>
                
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                            <th style="padding: 12px; text-align: left; font-size: 11px; color: #94a3b8; text-transform: uppercase;">Produk</th>
                            <th style="padding: 12px; text-align: center; font-size: 11px; color: #94a3b8; text-transform: uppercase;">Qty</th>
                            <th style="padding: 12px; text-align: right; font-size: 11px; color: #94a3b8; text-transform: uppercase;">Harga</th>
                            <th style="padding: 12px; text-align: right; font-size: 11px; color: #94a3b8; text-transform: uppercase;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                </table>
                
                <div style="background: #eff6ff; padding: 16px; border-radius: 12px; border: 2px solid #bfdbfe;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="font-weight: 700; color: #475569;">Total Harga:</span>
                        <span style="font-weight: 800; color: #1e293b; font-size: 18px;">Rp ${parseInt(t.total_harga).toLocaleString('id-ID')}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="color: #64748b;">Bayar:</span>
                        <span style="font-weight: 700; color: #0a6b4e;">Rp ${parseInt(t.bayar).toLocaleString('id-ID')}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748b;">Kembalian:</span>
                        <span style="font-weight: 700; color: #059669;">Rp ${parseInt(t.kembalian).toLocaleString('id-ID')}</span>
                    </div>
                </div>
                
                ${t.catatan ? `<div style="margin-top: 16px; padding: 12px; background: #fef3c7; border-radius: 8px; border: 1px solid #fde68a;">
                    <strong style="color: #d97706; font-size: 12px;">Catatan:</strong>
                    <p style="color: #92400e; margin: 4px 0 0 0; font-size: 13px;">${t.catatan}</p>
                </div>` : ''}

                ${t.alasan_cancel ? `<div style="margin-top: 10px; padding: 12px; background: #fee2e2; border-radius: 8px; border: 1px solid #fecaca;">
                    <strong style="color: #dc2626; font-size: 12px;">Alasan Pembatalan:</strong>
                    <p style="color: #991b1b; margin: 4px 0 0 0; font-size: 13px;">${t.alasan_cancel}</p>
                </div>` : ''}
            `;

            document.getElementById('detailContent').innerHTML = html;
            document.getElementById('modalDetail').classList.add('show');
        } else {
            Swal.fire('Error', data.message || 'Gagal memuat detail', 'error');
        }
    } catch (err) {
        console.error(err);
        Swal.fire('Error', 'Terjadi kesalahan saat memuat detail', 'error');
    }
}
</script>