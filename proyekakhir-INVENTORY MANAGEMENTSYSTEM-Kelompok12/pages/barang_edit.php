<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';
requireAdmin();
$page_title = 'Edit Barang';

$id     = (int)($_GET['id'] ?? 0);
$barang = $conn->query("SELECT * FROM barang WHERE id=$id")->fetch_assoc();
if (!$barang) { header('Location: ' . BASE_URL . '/pages/barang_list.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kode barang, kategori, dan harga TIDAK diambil dari POST (read-only)
    $kode        = $barang['kode_barang'];   // tetap dari DB
    $id_kategori = $barang['id_kategori'];    // tetap dari DB
    $harga       = $barang['harga'];          // tetap dari DB

    $nama      = trim($_POST['nama_barang']);
    $stok      = (int)$_POST['stok'];
    $stok_min  = (int)$_POST['stok_minimum'];
    $satuan    = trim($_POST['satuan']);
    $deskripsi = trim($_POST['deskripsi']);

    $stmt = $conn->prepare("UPDATE barang SET nama_barang=?, stok=?, stok_minimum=?, satuan=?, deskripsi=? WHERE id=?");
    $stmt->bind_param('siissi', $nama, $stok, $stok_min, $satuan, $deskripsi, $id);
    if ($stmt->execute()) {
        header('Location: ' . BASE_URL . '/pages/barang_list.php?success=edit');
        exit;
    } else {
        $error = 'Gagal menyimpan perubahan.';
    }
}

// Ambil nama kategori untuk ditampilkan
$nama_kategori = '-';
if ($barang['id_kategori']) {
    $kat = $conn->query("SELECT nama_kategori FROM kategori WHERE id=" . (int)$barang['id_kategori'])->fetch_assoc();
    $nama_kategori = $kat ? htmlspecialchars($kat['nama_kategori']) : '-';
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-xl-8">
<div class="card">
    <div class="card-header"><i class="fas fa-pen me-2 text-primary"></i>Edit Barang</div>
    <div class="card-body p-4">
        <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="alert alert-info py-2 mb-4" style="font-size:13px">
            <i class="fas fa-lock me-2"></i><strong>Kode barang, kategori, dan harga</strong> tidak dapat diubah setelah barang disimpan.
        </div>

        <form method="POST">
            <div class="row g-3">
                <!-- KODE BARANG: readonly -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Kode Barang</label>
                    <div class="input-group">
                        <input type="text" class="form-control bg-light text-muted" value="<?= htmlspecialchars($barang['kode_barang']) ?>" readonly>
                        <span class="input-group-text bg-light text-muted"><i class="fas fa-lock"></i></span>
                    </div>
                </div>

                <!-- NAMA BARANG: bisa diedit -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nama Barang <span class="text-danger">*</span></label>
                    <input type="text" name="nama_barang" class="form-control" value="<?= htmlspecialchars($_POST['nama_barang'] ?? $barang['nama_barang']) ?>" required>
                </div>

                <!-- KATEGORI: readonly, tampil sebagai teks -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Kategori</label>
                    <div class="input-group">
                        <input type="text" class="form-control bg-light text-muted" value="<?= $nama_kategori ?>" readonly>
                        <span class="input-group-text bg-light text-muted"><i class="fas fa-lock"></i></span>
                    </div>
                    <small class="text-muted">Kategori tidak dapat diubah</small>
                </div>

                <!-- SATUAN: bisa diedit, termasuk opsi lainnya -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Satuan</label>
                    <?php
                        $satuan_default = ['pcs','unit','kg','liter','box','rim'];
                        $satuan_val = $_POST['satuan'] ?? $barang['satuan'];
                        $is_custom  = $satuan_val && !in_array($satuan_val, $satuan_default);
                    ?>
                    <select name="satuan_pilih" id="satuanSelect" class="form-select mb-2" onchange="toggleSatuanCustom(this.value)">
                        <?php foreach ($satuan_default as $s): ?>
                        <option value="<?= $s ?>" <?= (!$is_custom && $satuan_val === $s) ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                        <option value="__lainnya__" <?= $is_custom ? 'selected' : '' ?>>-- Lainnya (isi sendiri) --</option>
                    </select>
                    <div id="satuanCustomBox" style="display:<?= $is_custom ? 'block' : 'none' ?>">
                        <input type="text" name="satuan_custom" id="satuanCustom" class="form-control"
                               placeholder="Tulis satuan sendiri, contoh: lusin, set, pak..."
                               value="<?= htmlspecialchars($is_custom ? $satuan_val : '') ?>">
                        <small class="text-muted">Contoh: lusin, set, pak, karton, lembar</small>
                    </div>
                    <input type="hidden" name="satuan" id="satuanFinal" value="<?= htmlspecialchars($satuan_val) ?>">
                </div>

                <!-- STOK: bisa diedit -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Stok</label>
                    <input type="number" name="stok" class="form-control" value="<?= $_POST['stok'] ?? $barang['stok'] ?>" min="0">
                </div>

                <!-- STOK MINIMUM: bisa diedit -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Stok Minimum</label>
                    <input type="number" name="stok_minimum" class="form-control" value="<?= $_POST['stok_minimum'] ?? $barang['stok_minimum'] ?>" min="0">
                </div>

                <!-- HARGA: readonly -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Harga (Rp)</label>
                    <div class="input-group">
                        <input type="text" class="form-control bg-light text-muted" value="<?= number_format($barang['harga'], 0, ',', '.') ?>" readonly>
                        <span class="input-group-text bg-light text-muted"><i class="fas fa-lock"></i></span>
                    </div>
                    <small class="text-muted">Harga tidak dapat diubah</small>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3"><?= htmlspecialchars($_POST['deskripsi'] ?? $barang['deskripsi']) ?></textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary" id="submitBtn"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                <a href="<?= BASE_URL ?>/pages/barang_list.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<script>
function toggleSatuanCustom(val) {
    const box   = document.getElementById('satuanCustomBox');
    const input = document.getElementById('satuanCustom');
    const final = document.getElementById('satuanFinal');
    if (val === '__lainnya__') {
        box.style.display = 'block';
        input.focus();
        final.value = input.value.trim() || '';
    } else {
        box.style.display = 'none';
        final.value = val;
    }
}
document.getElementById('satuanCustom').addEventListener('input', function() {
    document.getElementById('satuanFinal').value = this.value.trim();
});
document.getElementById('submitBtn').closest('form').addEventListener('submit', function(e) {
    const sel = document.getElementById('satuanSelect');
    if (sel.value === '__lainnya__') {
        const custom = document.getElementById('satuanCustom').value.trim();
        if (!custom) {
            e.preventDefault();
            document.getElementById('satuanCustom').classList.add('is-invalid');
            document.getElementById('satuanCustom').focus();
            return;
        }
        document.getElementById('satuanFinal').value = custom;
    } else {
        document.getElementById('satuanFinal').value = sel.value;
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
