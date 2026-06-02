<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';
$page_title = 'Laporan';

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

// Summary
$total_masuk = $conn->query("SELECT SUM(jumlah) as c FROM stok_masuk WHERE MONTH(tanggal)=$bulan AND YEAR(tanggal)=$tahun")->fetch_assoc()['c'] ?? 0;
$total_keluar = $conn->query("SELECT SUM(jumlah) as c FROM stok_keluar WHERE MONTH(tanggal)=$bulan AND YEAR(tanggal)=$tahun")->fetch_assoc()['c'] ?? 0;
$total_barang = $conn->query("SELECT COUNT(*) as c FROM barang")->fetch_assoc()['c'];
$low_stock = $conn->query("SELECT COUNT(*) as c FROM barang WHERE stok <= stok_minimum")->fetch_assoc()['c'];

// Stok per barang
$stok_barang = $conn->query("SELECT b.kode_barang, b.nama_barang, k.nama_kategori, b.stok, b.stok_minimum, b.satuan, b.harga, (b.stok * b.harga) as nilai FROM barang b LEFT JOIN kategori k ON b.id_kategori=k.id ORDER BY b.nama_barang");

// Top transaksi masuk bulan ini
$top_masuk = $conn->query("SELECT b.nama_barang, SUM(sm.jumlah) as total FROM stok_masuk sm JOIN barang b ON sm.id_barang=b.id WHERE MONTH(sm.tanggal)=$bulan AND YEAR(sm.tanggal)=$tahun GROUP BY sm.id_barang ORDER BY total DESC LIMIT 5");

// Top transaksi keluar bulan ini
$top_keluar = $conn->query("SELECT b.nama_barang, SUM(sk.jumlah) as total FROM stok_keluar sk JOIN barang b ON sk.id_barang=b.id WHERE MONTH(sk.tanggal)=$bulan AND YEAR(sk.tanggal)=$tahun GROUP BY sk.id_barang ORDER BY total DESC LIMIT 5");

$nama_bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form class="d-flex align-items-center gap-3 flex-wrap">
            <label class="fw-semibold mb-0">Filter Periode:</label>
            <select name="bulan" class="form-select form-select-sm" style="width:150px">
                <?php for ($i=1; $i<=12; $i++): ?>
                <option value="<?= $i ?>" <?= $bulan==$i?'selected':'' ?>><?= $nama_bulan[$i] ?></option>
                <?php endfor; ?>
            </select>
            <select name="tahun" class="form-select form-select-sm" style="width:100px">
                <?php for ($y=date('Y'); $y>=date('Y')-3; $y--): ?>
                <option value="<?= $y ?>" <?= $tahun==$y?'selected':'' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <button class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i>Tampilkan</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print me-1"></i>Cetak</button>
        </form>
    </div>
</div>

<h6 class="fw-bold text-muted mb-3 text-uppercase" style="font-size:12px;letter-spacing:1px">Laporan <?= $nama_bulan[(int)$bulan] . ' ' . $tahun ?></h6>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card">
            <div class="stat-icon" style="background:#eff6ff"><i class="fas fa-box" style="color:#1a56db"></i></div>
            <div class="stat-value"><?= $total_barang ?></div>
            <div class="stat-label">Total Jenis Barang</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card">
            <div class="stat-icon" style="background:#f0fdf4"><i class="fas fa-arrow-down" style="color:#0e9f6e"></i></div>
            <div class="stat-value"><?= number_format($total_masuk) ?></div>
            <div class="stat-label">Total Masuk Bulan Ini</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card">
            <div class="stat-icon" style="background:#fef2f2"><i class="fas fa-arrow-up" style="color:#e02424"></i></div>
            <div class="stat-value"><?= number_format($total_keluar) ?></div>
            <div class="stat-label">Total Keluar Bulan Ini</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card">
            <div class="stat-icon" style="background:#fff7ed"><i class="fas fa-triangle-exclamation" style="color:#ff5a1f"></i></div>
            <div class="stat-value"><?= $low_stock ?></div>
            <div class="stat-label">Barang Stok Rendah</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header"><i class="fas fa-arrow-down me-2 text-success"></i>Top Stok Masuk Bulan Ini</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Barang</th><th>Total Masuk</th></tr></thead>
                    <tbody>
                        <?php if ($top_masuk->num_rows === 0): ?>
                        <tr><td colspan="2" class="text-center py-3 text-muted">Tidak ada data.</td></tr>
                        <?php endif; ?>
                        <?php while ($r = $top_masuk->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                            <td><span class="badge bg-success">+<?= $r['total'] ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header"><i class="fas fa-arrow-up me-2 text-danger"></i>Top Stok Keluar Bulan Ini</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Barang</th><th>Total Keluar</th></tr></thead>
                    <tbody>
                        <?php if ($top_keluar->num_rows === 0): ?>
                        <tr><td colspan="2" class="text-center py-3 text-muted">Tidak ada data.</td></tr>
                        <?php endif; ?>
                        <?php while ($r = $top_keluar->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                            <td><span class="badge bg-danger">-<?= $r['total'] ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Stok semua barang -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="fas fa-warehouse me-2 text-primary"></i>Rekap Stok Semua Barang</span>
        <small class="text-muted">Per hari ini: <?= date('d M Y') ?></small>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Stok</th><th>Min Stok</th><th>Satuan</th><th>Harga</th><th>Nilai Stok</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php while ($r = $stok_barang->fetch_assoc()): ?>
                <tr>
                    <td><code><?= $r['kode_barang'] ?></code></td>
                    <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                    <td><?= htmlspecialchars($r['nama_kategori'] ?? '-') ?></td>
                    <td><strong><?= $r['stok'] ?></strong></td>
                    <td><?= $r['stok_minimum'] ?></td>
                    <td><?= $r['satuan'] ?></td>
                    <td>Rp <?= number_format($r['harga'],0,',','.') ?></td>
                    <td>Rp <?= number_format($r['nilai'],0,',','.') ?></td>
                    <td>
                        <?php if ($r['stok'] <= $r['stok_minimum']): ?>
                        <span class="badge bg-danger">Stok Rendah</span>
                        <?php else: ?>
                        <span class="badge bg-success">Aman</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
@media print {
    .sidebar, .topbar, form, .btn { display: none !important; }
    .main-wrapper { margin-left: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #ddd !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
