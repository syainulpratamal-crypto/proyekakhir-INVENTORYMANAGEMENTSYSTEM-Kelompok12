<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';
requireAdmin();
$page_title = 'Kategori';

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_kategori']);
    $deskripsi = trim($_POST['deskripsi']);
    $edit_id = (int)($_POST['edit_id'] ?? 0);

    if (empty($nama)) {
        $error = 'Nama kategori wajib diisi.';
    } elseif ($edit_id) {
        $stmt = $conn->prepare("UPDATE kategori SET nama_kategori=?, deskripsi=? WHERE id=?");
        $stmt->bind_param('ssi', $nama, $deskripsi, $edit_id);
        $stmt->execute();
        $success = 'Kategori berhasil diperbarui.';
    } else {
        $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?,?)");
        $stmt->bind_param('ss', $nama, $deskripsi);
        $stmt->execute();
        $success = 'Kategori berhasil ditambahkan.';
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM kategori WHERE id=$id");
    $success = 'Kategori berhasil dihapus.';
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = $conn->query("SELECT * FROM kategori WHERE id=" . (int)$_GET['edit'])->fetch_assoc();
}

$kategoris = $conn->query("SELECT k.*, COUNT(b.id) as total_barang FROM kategori k LEFT JOIN barang b ON k.id=b.id_kategori GROUP BY k.id ORDER BY k.nama_kategori");
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-circle-exclamation me-2"></i><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header"><i class="fas fa-tags me-2 text-primary"></i><?= $edit_data ? 'Edit' : 'Tambah' ?> Kategori</div>
            <div class="card-body p-4">
                <form method="POST">
                    <?php if ($edit_data): ?>
                    <input type="hidden" name="edit_id" value="<?= $edit_data['id'] ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kategori" class="form-control" placeholder="Nama kategori" value="<?= htmlspecialchars($edit_data['nama_kategori'] ?? '') ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi (opsional)"><?= htmlspecialchars($edit_data['deskripsi'] ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan</button>
                        <?php if ($edit_data): ?>
                        <a href="kategori.php" class="btn btn-outline-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card">
            <div class="card-header"><i class="fas fa-list me-2 text-primary"></i>Daftar Kategori</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th>#</th><th>Nama Kategori</th><th>Deskripsi</th><th>Total Barang</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($kategoris->num_rows === 0): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada kategori.</td></tr>
                        <?php endif; ?>
                        <?php $no=1; while ($k = $kategoris->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($k['nama_kategori']) ?></strong></td>
                            <td><?= htmlspecialchars($k['deskripsi'] ?: '-') ?></td>
                            <td><span class="badge" style="background:#eff6ff;color:#1d4ed8"><?= $k['total_barang'] ?> barang</span></td>
                            <td>
                                <a href="?edit=<?= $k['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-pen"></i></a>
                                <a href="?delete=<?= $k['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus kategori ini?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
