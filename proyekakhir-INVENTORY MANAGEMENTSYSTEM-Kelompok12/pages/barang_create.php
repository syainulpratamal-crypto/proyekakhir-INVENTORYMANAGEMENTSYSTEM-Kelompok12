<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';
requireAdmin();
$page_title = 'Tambah Barang';

// Generate kode barang otomatis yang unik
function generateKodeBarang($conn) {
    $result = $conn->query("SELECT kode_barang FROM barang ORDER BY id DESC LIMIT 1");
    $last   = $result->fetch_assoc();
    if ($last) {
        preg_match('/(\d+)$/', $last['kode_barang'], $m);
        $next_num = isset($m[1]) ? (int)$m[1] + 1 : 1;
    } else {
        $next_num = 1;
    }
    // Pastikan kode unik (loop jika kebetulan sudah ada)
    do {
        $kode = 'BRG-' . str_pad($next_num, 3, '0', STR_PAD_LEFT);
        $check = $conn->query("SELECT id FROM barang WHERE kode_barang='$kode'");
        if ($check->num_rows > 0) $next_num++;
        else break;
    } while (true);
    return $kode;
}

$kode_otomatis = generateKodeBarang($conn);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode        = $kode_otomatis; // Kode dari generate otomatis, bukan dari input user
    $nama        = trim($_POST['nama_barang']);
    $id_kategori = (int)$_POST['id_kategori'];
    $stok        = (int)$_POST['stok'];
    $stok_min    = (int)$_POST['stok_minimum'];
    $satuan      = trim($_POST['satuan']);
    $harga       = (int)str_replace(['.', ','], '', $_POST['harga']);
    $deskripsi   = trim($_POST['deskripsi']);

    // Validasi harga tidak boleh minus
    if ($harga < 0) {
        $error = 'Harga tidak boleh negatif (minus).';
    } elseif (empty($nama) || empty($satuan)) {
        $error = 'Nama barang dan satuan wajib diisi.';
    } else {
        $stmt = $conn->prepare("INSERT INTO barang (kode_barang, nama_barang, id_kategori, stok, stok_minimum, satuan, harga, deskripsi) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ssiiisis', $kode, $nama, $id_kategori, $stok, $stok_min, $satuan, $harga, $deskripsi);
        if ($stmt->execute()) {
            header('Location: ' . BASE_URL . '/pages/barang_list.php?success=tambah');
            exit;
        } else {
            $error = 'Kode barang sudah digunakan. Silakan coba lagi.';
        }
    }
}
$kategoris = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-xl-8">
<div class="card">
    <div class="card-header">
        <i class="fas fa-plus me-2 text-primary"></i>Tambah Barang Baru
    </div>
    <div class="card-body p-4">
        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= $error ?></div>
        <?php endif; ?>
        <form method="POST" id="barangForm" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Kode Barang</label>
                    <div class="input-group">
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($kode_otomatis) ?>" readonly>
                        <span class="input-group-text bg-light text-muted" title="Kode dibuat otomatis"><i class="fas fa-lock"></i></span>
                    </div>
                    <small class="text-muted"><i class="fas fa-info-circle me-1"></i>Kode dibuat otomatis &amp; unik</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nama Barang <span class="text-danger">*</span></label>
                    <input type="text" name="nama_barang" class="form-control" placeholder="Nama barang" value="<?= htmlspecialchars($_POST['nama_barang'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Kategori</label>
                    <select name="id_kategori" class="form-select" disabled>
                        <option value="">-- Pilih Kategori --</option>
                        <?php while ($k = $kategoris->fetch_assoc()): ?>
                        <option value="<?= $k['id'] ?>" <?= (($_POST['id_kategori'] ?? '') == $k['id']) ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kategori']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <small class="text-muted"><i class="fas fa-lock me-1"></i>Kategori tidak dapat diubah setelah disimpan</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Satuan <span class="text-danger">*</span></label>
                    <?php
                        $satuan_default = ['pcs','unit','kg','liter','box','rim'];
                        $satuan_val = $_POST['satuan_custom'] ?? ($_POST['satuan'] ?? '');
                        $is_custom  = $satuan_val && !in_array($satuan_val, $satuan_default);
                    ?>
                    <select name="satuan_pilih" id="satuanSelect" class="form-select mb-2" onchange="toggleSatuanCustom(this.value)">
                        <?php foreach ($satuan_default as $s): ?>
                        <option value="<?= $s ?>" <?= (!$is_custom && ($satuan_val === $s || (!$satuan_val && $s === 'pcs'))) ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                        <option value="__lainnya__" <?= $is_custom ? 'selected' : '' ?>>-- Lainnya (isi sendiri) --</option>
                    </select>
                    <div id="satuanCustomBox" style="display:<?= $is_custom ? 'block' : 'none' ?>">
                        <input type="text" name="satuan_custom" id="satuanCustom" class="form-control"
                               placeholder="Tulis satuan sendiri, contoh: lusin, set, pak..."
                               value="<?= htmlspecialchars($is_custom ? $satuan_val : '') ?>">
                        <small class="text-muted">Contoh: lusin, set, pak, karton, lembar</small>
                    </div>
                    <!-- Field final yang dikirim ke server -->
                    <input type="hidden" name="satuan" id="satuanFinal" value="<?= htmlspecialchars($satuan_val ?: 'pcs') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Stok Awal</label>
                    <input type="number" name="stok" class="form-control" value="<?= $_POST['stok'] ?? 0 ?>" min="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Stok Minimum</label>
                    <input type="number" name="stok_minimum" class="form-control" value="<?= $_POST['stok_minimum'] ?? 5 ?>" min="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Harga (Rp)</label>
                    <input type="number" name="harga" id="hargaInput" class="form-control" placeholder="0" value="<?= $_POST['harga'] ?? 0 ?>" min="0">
                    <div class="mt-1" id="hargaError" style="display:none">
                        <small class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i>Harga tidak boleh negatif.</small>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi barang (opsional)"><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Hidden fields untuk kategori (karena disabled tidak terkirim) -->
            <?php
            // Reset query untuk hidden field
            $kategoris2 = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
            ?>
            <select name="id_kategori" style="display:none">
                <option value=""></option>
                <?php while ($k2 = $kategoris2->fetch_assoc()): ?>
                <option value="<?= $k2['id'] ?>" <?= (($_POST['id_kategori'] ?? '') == $k2['id']) ? 'selected' : '' ?>><?= htmlspecialchars($k2['nama_kategori']) ?></option>
                <?php endwhile; ?>
            </select>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan</button>
                <a href="<?= BASE_URL ?>/pages/barang_list.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<script>
// Satuan: toggle input custom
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

// Validasi harga tidak boleh minus
document.getElementById('barangForm').addEventListener('submit', function(e) {
    // Update satuanFinal sebelum submit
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

    const harga = parseInt(document.getElementById('hargaInput').value) || 0;
    const errEl = document.getElementById('hargaError');
    if (harga < 0) {
        e.preventDefault();
        errEl.style.display = 'block';
        document.getElementById('hargaInput').classList.add('is-invalid');
    }
});
document.getElementById('hargaInput').addEventListener('input', function() {
    const errEl = document.getElementById('hargaError');
    if (parseInt(this.value) >= 0 || this.value === '') {
        errEl.style.display = 'none';
        this.classList.remove('is-invalid');
    } else {
        errEl.style.display = 'block';
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
