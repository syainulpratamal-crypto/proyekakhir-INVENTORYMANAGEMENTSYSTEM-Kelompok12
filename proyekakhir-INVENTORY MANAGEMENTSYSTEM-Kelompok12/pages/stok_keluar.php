<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';
$page_title = 'Stok Keluar';

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_barang = (int)$_POST['id_barang'];
    $jumlah = (int)$_POST['jumlah'];
    $tanggal = $_POST['tanggal'];
    $keterangan = trim($_POST['keterangan']);
    $id_user = $_SESSION['user_id'];

    if (!$id_barang || $jumlah <= 0 || !$tanggal) {
        $error = 'Barang, jumlah, dan tanggal wajib diisi.';
    } else {
        $cek = $conn->query("SELECT stok FROM barang WHERE id=$id_barang")->fetch_assoc();
        if ($cek['stok'] < $jumlah) {
            $error = 'Stok tidak mencukupi! Stok tersedia: ' . $cek['stok'];
        } else {
            $stmt = $conn->prepare("INSERT INTO stok_keluar (id_barang, jumlah, tanggal, keterangan, id_user) VALUES (?,?,?,?,?)");
            $stmt->bind_param('iissi', $id_barang, $jumlah, $tanggal, $keterangan, $id_user);
            if ($stmt->execute()) {
                $conn->query("UPDATE barang SET stok = stok - $jumlah WHERE id = $id_barang");
                $success = 'Stok keluar berhasil dicatat.';
            } else {
                $error = 'Gagal menyimpan data.';
            }
        }
    }
}

$barangs = $conn->query("SELECT id, kode_barang, nama_barang, stok, satuan FROM barang ORDER BY nama_barang");
$riwayat = $conn->query("SELECT sk.*, b.nama_barang, u.username FROM stok_keluar sk JOIN barang b ON sk.id_barang=b.id JOIN users u ON sk.id_user=u.id ORDER BY sk.created_at DESC LIMIT 10");
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-circle-exclamation me-2"></i><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><i class="fas fa-arrow-up me-2 text-danger"></i>Form Stok Keluar</div>
            <div class="card-body p-4">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Barang <span class="text-danger">*</span></label>
                        <select name="id_barang" class="form-select" required onchange="updateStok(this)">
                            <option value="">-- Pilih Barang --</option>
                            <?php while ($b = $barangs->fetch_assoc()): ?>
                            <option value="<?= $b['id'] ?>" data-stok="<?= $b['stok'] ?>" data-satuan="<?= $b['satuan'] ?>">
                                [<?= $b['kode_barang'] ?>] <?= htmlspecialchars($b['nama_barang']) ?> (Stok: <?= $b['stok'] ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                        <div id="stok-info" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jumlah <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" class="form-control" min="1" placeholder="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Tujuan penggunaan, nomor permintaan, dll."></textarea>
                    </div>
                    <button type="submit" class="btn btn-danger w-100">
                        <i class="fas fa-minus me-2"></i>Catat Stok Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card">
            <div class="card-header"><i class="fas fa-clock-rotate-left me-2 text-primary"></i>Riwayat Stok Keluar Terbaru</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th>Barang</th><th>Jumlah</th><th>Tanggal</th><th>Keterangan</th><th>User</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($riwayat->num_rows === 0): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                        <?php while ($r = $riwayat->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                            <td><span class="badge bg-danger">-<?= $r['jumlah'] ?></span></td>
                            <td><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                            <td><?= htmlspecialchars($r['keterangan'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($r['username']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function updateStok(sel) {
    const opt = sel.options[sel.selectedIndex];
    const info = document.getElementById('stok-info');
    if (opt.value) {
        const stok = parseInt(opt.dataset.stok);
        const color = stok <= 5 ? 'text-danger' : 'text-success';
        info.innerHTML = `<span class="${color}"><i class="fas fa-info-circle"></i> Stok saat ini: <strong>${stok} ${opt.dataset.satuan}</strong></span>`;
    } else {
        info.innerHTML = '';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
