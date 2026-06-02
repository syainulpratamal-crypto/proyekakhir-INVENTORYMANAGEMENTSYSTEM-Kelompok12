<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';
$page_title = 'Riwayat Stok';

$filter_type = $_GET['type'] ?? 'semua';
$filter_barang = $_GET['id_barang'] ?? '';

$where = [];
if ($filter_barang) $where[] = "id_barang = " . (int)$filter_barang;

$masuk_where = $where ? "WHERE " . implode(' AND ', $where) : '';
$keluar_where = $where ? "WHERE " . implode(' AND ', $where) : '';

$query = "
    SELECT 'masuk' as type, sm.id, sm.jumlah, sm.tanggal, sm.keterangan, b.nama_barang, b.satuan, u.username, sm.created_at
    FROM stok_masuk sm JOIN barang b ON sm.id_barang=b.id JOIN users u ON sm.id_user=u.id
    $masuk_where
    UNION ALL
    SELECT 'keluar' as type, sk.id, sk.jumlah, sk.tanggal, sk.keterangan, b.nama_barang, b.satuan, u.username, sk.created_at
    FROM stok_keluar sk JOIN barang b ON sk.id_barang=b.id JOIN users u ON sk.id_user=u.id
    $keluar_where
    ORDER BY tanggal DESC, created_at DESC
";

if ($filter_type === 'masuk') {
    $query = "SELECT 'masuk' as type, sm.id, sm.jumlah, sm.tanggal, sm.keterangan, b.nama_barang, b.satuan, u.username, sm.created_at
    FROM stok_masuk sm JOIN barang b ON sm.id_barang=b.id JOIN users u ON sm.id_user=u.id
    $masuk_where ORDER BY sm.tanggal DESC";
} elseif ($filter_type === 'keluar') {
    $query = "SELECT 'keluar' as type, sk.id, sk.jumlah, sk.tanggal, sk.keterangan, b.nama_barang, b.satuan, u.username, sk.created_at
    FROM stok_keluar sk JOIN barang b ON sk.id_barang=b.id JOIN users u ON sk.id_user=u.id
    $keluar_where ORDER BY sk.tanggal DESC";
}

$riwayat = $conn->query($query);
$barangs = $conn->query("SELECT id, nama_barang FROM barang ORDER BY nama_barang");
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="fas fa-list-check me-2 text-primary"></i>Riwayat Transaksi Stok</span>
        <form class="d-flex gap-2 flex-wrap">
            <select name="type" class="form-select form-select-sm" style="width:140px">
                <option value="semua" <?= $filter_type==='semua'?'selected':'' ?>>Semua</option>
                <option value="masuk" <?= $filter_type==='masuk'?'selected':'' ?>>Stok Masuk</option>
                <option value="keluar" <?= $filter_type==='keluar'?'selected':'' ?>>Stok Keluar</option>
            </select>
            <select name="id_barang" class="form-select form-select-sm" style="width:180px">
                <option value="">Semua Barang</option>
                <?php while ($b = $barangs->fetch_assoc()): ?>
                <option value="<?= $b['id'] ?>" <?= $filter_barang==$b['id']?'selected':'' ?>><?= htmlspecialchars($b['nama_barang']) ?></option>
                <?php endwhile; ?>
            </select>
            <button class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i>Filter</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tipe</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th>Dicatat oleh</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($riwayat->num_rows === 0): ?>
                <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data.</td></tr>
                <?php endif; ?>
                <?php $no = 1; while ($r = $riwayat->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <?php if ($r['type'] === 'masuk'): ?>
                            <span class="badge" style="background:#f0fdf4;color:#0e9f6e"><i class="fas fa-arrow-down me-1"></i>Masuk</span>
                        <?php else: ?>
                            <span class="badge" style="background:#fef2f2;color:#e02424"><i class="fas fa-arrow-up me-1"></i>Keluar</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                    <td>
                        <?php if ($r['type'] === 'masuk'): ?>
                            <span class="text-success fw-bold">+<?= $r['jumlah'] ?> <?= $r['satuan'] ?></span>
                        <?php else: ?>
                            <span class="text-danger fw-bold">-<?= $r['jumlah'] ?> <?= $r['satuan'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                    <td><?= htmlspecialchars($r['keterangan'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($r['username']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
