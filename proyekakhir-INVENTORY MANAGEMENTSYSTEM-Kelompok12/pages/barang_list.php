<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';
$page_title = 'Data Barang';

// Delete
if (isset($_GET['delete']) && isAdmin()) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM barang WHERE id=$id");
    header('Location: ' . BASE_URL . '/pages/barang_list.php?success=hapus');
    exit;
}

// Search
$search = $_GET['search'] ?? '';
$where = $search ? "WHERE b.nama_barang LIKE '%$search%' OR b.kode_barang LIKE '%$search%'" : '';
$barang = $conn->query("SELECT b.*, k.nama_kategori FROM barang b LEFT JOIN kategori k ON b.id_kategori=k.id $where ORDER BY b.id DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i>
    <?= $_GET['success'] === 'hapus' ? 'Barang berhasil dihapus.' : 'Data berhasil disimpan.' ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="fas fa-box me-2 text-primary"></i>Data Barang</span>
        <div class="d-flex gap-2">
            <form class="d-flex">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari barang..." value="<?= htmlspecialchars($search) ?>" style="width:200px">
                <button class="btn btn-sm btn-outline-secondary ms-1"><i class="fas fa-search"></i></button>
            </form>
            <?php if (isAdmin()): ?>
            <a href="<?= BASE_URL ?>/pages/barang_create.php" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1"></i>Tambah Barang
            </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Satuan</th>
                    <th>Harga</th>
                    <?php if (isAdmin()): ?><th>Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($barang->num_rows === 0): ?>
                <tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada data barang.</td></tr>
                <?php endif; ?>
                <?php $no = 1; while ($row = $barang->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><code><?= htmlspecialchars($row['kode_barang']) ?></code></td>
                    <td><strong><?= htmlspecialchars($row['nama_barang']) ?></strong></td>
                    <td><span class="badge" style="background:#eff6ff;color:#1d4ed8"><?= htmlspecialchars($row['nama_kategori'] ?? '-') ?></span></td>
                    <td>
                        <?php if ($row['stok'] <= $row['stok_minimum']): ?>
                            <span class="stock-low"><i class="fas fa-triangle-exclamation me-1"></i><?= $row['stok'] ?></span>
                        <?php else: ?>
                            <span class="stock-ok"><?= $row['stok'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['satuan']) ?></td>
                    <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                    <?php if (isAdmin()): ?>
                    <td>
                        <a href="<?= BASE_URL ?>/pages/barang_edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-pen"></i></a>
                        <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus barang ini?')"><i class="fas fa-trash"></i></a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
