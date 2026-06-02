<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';
$page_title = 'Dashboard';

// Stats
$total_barang = $conn->query("SELECT COUNT(*) as c FROM barang")->fetch_assoc()['c'];
$total_stok = $conn->query("SELECT SUM(stok) as c FROM barang")->fetch_assoc()['c'] ?? 0;
$stok_masuk_bulan = $conn->query("SELECT SUM(jumlah) as c FROM stok_masuk WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())")->fetch_assoc()['c'] ?? 0;
$stok_keluar_bulan = $conn->query("SELECT SUM(jumlah) as c FROM stok_keluar WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())")->fetch_assoc()['c'] ?? 0;
$low_stock = $conn->query("SELECT COUNT(*) as c FROM barang WHERE stok <= stok_minimum")->fetch_assoc()['c'];

// Recent transactions
$recent = $conn->query("
    SELECT 'masuk' as type, sm.jumlah, sm.tanggal, b.nama_barang, u.username
    FROM stok_masuk sm JOIN barang b ON sm.id_barang=b.id JOIN users u ON sm.id_user=u.id
    UNION ALL
    SELECT 'keluar' as type, sk.jumlah, sk.tanggal, b.nama_barang, u.username
    FROM stok_keluar sk JOIN barang b ON sk.id_barang=b.id JOIN users u ON sk.id_user=u.id
    ORDER BY tanggal DESC LIMIT 8
");

// Low stock items
$low_items = $conn->query("SELECT nama_barang, stok, stok_minimum, satuan FROM barang WHERE stok <= stok_minimum ORDER BY stok ASC LIMIT 5");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card">
            <div class="stat-icon" style="background:#eff6ff">
                <i class="fas fa-box" style="color:#1a56db"></i>
            </div>
            <div class="stat-value"><?= number_format($total_barang) ?></div>
            <div class="stat-label">Total Jenis Barang</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card">
            <div class="stat-icon" style="background:#f0fdf4">
                <i class="fas fa-cubes" style="color:#0e9f6e"></i>
            </div>
            <div class="stat-value"><?= number_format($total_stok) ?></div>
            <div class="stat-label">Total Stok Semua Barang</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card">
            <div class="stat-icon" style="background:#fff7ed">
                <i class="fas fa-arrow-down" style="color:#ff5a1f"></i>
            </div>
            <div class="stat-value"><?= number_format($stok_masuk_bulan) ?></div>
            <div class="stat-label">Stok Masuk Bulan Ini</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card">
            <div class="stat-icon" style="background:#fef2f2">
                <i class="fas fa-arrow-up" style="color:#e02424"></i>
            </div>
            <div class="stat-value"><?= number_format($stok_keluar_bulan) ?></div>
            <div class="stat-label">Stok Keluar Bulan Ini</div>
        </div>
    </div>
</div>

<?php if ($low_stock > 0): ?>
<div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
    <i class="fas fa-triangle-exclamation me-2 fs-5"></i>
    <div>Ada <strong><?= $low_stock ?> barang</strong> dengan stok di bawah minimum!</div>
    <a href="<?= BASE_URL ?>/pages/barang_list.php" class="btn btn-sm btn-warning ms-auto">Lihat</a>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Recent Transactions -->
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="fas fa-clock-rotate-left me-2 text-primary"></i>Transaksi Terbaru</span>
                <a href="<?= BASE_URL ?>/pages/stok_list.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Tipe</th>
                            <th>Jumlah</th>
                            <th>Tanggal</th>
                            <th>User</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $recent->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                            <td>
                                <?php if ($row['type'] === 'masuk'): ?>
                                    <span class="badge" style="background:#f0fdf4;color:#0e9f6e"><i class="fas fa-arrow-down me-1"></i>Masuk</span>
                                <?php else: ?>
                                    <span class="badge" style="background:#fef2f2;color:#e02424"><i class="fas fa-arrow-up me-1"></i>Keluar</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= $row['jumlah'] ?></strong></td>
                            <td><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock -->
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-triangle-exclamation me-2 text-warning"></i>Stok Hampir Habis
            </div>
            <div class="card-body p-0">
                <?php if ($low_items->num_rows === 0): ?>
                    <div class="text-center py-4 text-muted"><i class="fas fa-check-circle fa-2x mb-2 d-block text-success"></i>Semua stok aman</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php while ($item = $low_items->fetch_assoc()): ?>
                        <li class="list-group-item d-flex align-items-center justify-content-between px-4 py-3">
                            <div>
                                <div style="font-size:14px;font-weight:600;color:#0f172a"><?= htmlspecialchars($item['nama_barang']) ?></div>
                                <div style="font-size:12px;color:#94a3b8">Min: <?= $item['stok_minimum'] ?> <?= $item['satuan'] ?></div>
                            </div>
                            <span class="badge bg-danger rounded-pill"><?= $item['stok'] ?> <?= $item['satuan'] ?></span>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
