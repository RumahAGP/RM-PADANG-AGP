<?php
require_once '../../config/rbac.php';
requirePermission('manage_ingredients');

// 1. SIMPAN / EDIT BAHAN BAKU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_bahan'])) {
    $id     = $_POST['id'] ?? '';
    $nama   = trim($_POST['nama_bahan']);
    $jumlah = max(0, (float)$_POST['jumlah']);
    $satuan = trim($_POST['satuan']);

    if ($id === '') {
        $stmt = mysqli_prepare($conn, "INSERT INTO ingredients (nama_bahan, jumlah, satuan) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sds", $nama, $jumlah, $satuan);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE ingredients SET nama_bahan=?, jumlah=?, satuan=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "sdsi", $nama, $jumlah, $satuan, $id);
    }
    mysqli_stmt_execute($stmt);
    header("Location: index.php?msg=saved");
    exit;
}

// 2. PENYESUAIAN CEPAT STOK (-1 / +1 SAAT MASAK ATAU BELANJA)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_stock'])) {
    $id    = (int)$_POST['bahan_id'];
    $delta = (float)$_POST['delta'];

    $stmt = mysqli_prepare($conn, "UPDATE ingredients SET jumlah = GREATEST(0, jumlah + ?) WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "di", $delta, $id);
    mysqli_stmt_execute($stmt);
    header("Location: index.php?msg=adjusted");
    exit;
}

// 3. HAPUS BAHAN BAKU
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM ingredients WHERE id = $id");
    header("Location: index.php?msg=deleted");
    exit;
}

// Urutkan stok yang habis/menipis di atas agar Admin langsung tahu bahan apa yang harus dibeli
$ingredientsQuery = mysqli_query($conn, "SELECT * FROM ingredients ORDER BY (jumlah <= 5) DESC, nama_bahan ASC");
$ingredientList   = [];
$countMenipis     = 0;

while ($row = mysqli_fetch_assoc($ingredientsQuery)) {
    $ingredientList[] = $row;
    if ((float)$row['jumlah'] <= 5) {
        $countMenipis++;
    }
}

require_once '../../layout/header.php';
?>

<style>
    .bahan-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 14px;
        transition: transform 0.12s ease, box-shadow 0.12s ease;
    }
    .bahan-card:hover {
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
    }
    .quick-adjust-box {
        display: inline-flex;
        align-items: center;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 50rem;
        padding: 3px;
        gap: 4px;
    }
    .quick-adjust-box button {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }
    .fab-add-bahan {
        position: fixed;
        bottom: 24px;
        right: 22px;
        height: 56px;
        padding: 0 22px;
        border-radius: 50rem;
        z-index: 1045;
        box-shadow: 0 10px 25px rgba(29, 78, 216, 0.45);
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-1">Stok Bahan Baku Dapur</h4>
        <p class="text-muted small mb-0">
            Pantau stok bahan mentah dapur, catat pemakaian harian, & daftar belanja pasar
        </p>
    </div>
    <?php if ($countMenipis > 0): ?>
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning rounded-pill px-3 py-2 text-nowrap">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= $countMenipis ?> Perlu Restock
        </span>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert alert-success rounded-3 border-0 shadow-sm small">
        <i class="bi bi-check-circle-fill me-1"></i> Data bahan baku berhasil disimpan!
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'adjusted'): ?>
    <div class="alert alert-primary rounded-3 border-0 shadow-sm small">
        <i class="bi bi-check-circle-fill me-1"></i> Jumlah stok bahan baku berhasil diperbarui!
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-warning rounded-3 border-0 shadow-sm small">
        <i class="bi bi-trash-fill me-1"></i> Bahan baku berhasil dihapus.
    </div>
<?php endif; ?>

<!-- Bar Pencarian & Filter Kondisi Stok -->
<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body p-2 p-md-3">
        <div class="row g-2 align-items-center">
            <div class="col-7 col-md-8">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="searchBahan" class="form-control border-start-0" placeholder="Cari daging, beras, cabai, santan..." onkeyup="filterBahan()">
                </div>
            </div>
            <div class="col-5 col-md-4">
                <select id="filterStockCondition" class="form-select form-select-sm rounded-pill fw-semibold text-primary border-primary" onchange="filterBahan()">
                    <option value="all">Semua Bahan (<?= count($ingredientList) ?>)</option>
                    <option value="low">Menipis / Habis (<?= $countMenipis ?>)</option>
                    <option value="safe">Stok Aman (&gt; 5)</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Pesan Jika Pencarian Kosong -->
<div id="emptyBahanAlert" class="alert alert-light border text-center text-muted py-4 rounded-4 d-none">
    <i class="bi bi-box-seam fs-3 d-block mb-1"></i>
    Bahan baku yang Anda cari tidak ditemukan.
</div>

<!-- Daftar Kartu Bahan Baku -->
<?php if (count($ingredientList) === 0): ?>
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body text-center text-muted py-5">
            <i class="bi bi-basket2 fs-1 d-block mb-2 opacity-50"></i>
            Belum ada data bahan baku dapur. Klik tombol <b>+ Tambah Bahan</b> di pojok kanan bawah.
        </div>
    </div>
<?php else: ?>
    <div class="row g-2 pb-5" id="bahanGridContainer">
        <?php foreach ($ingredientList as $b):
            $jml     = (float)$b['jumlah'];
            $isHabis = ($jml <= 0);
            $isLow   = ($jml > 0 && $jml <= 5);

            if ($isHabis) {
                $badgeClass = 'bg-danger';
                $statusText = 'Habis';
                $condTag    = 'low';
            } elseif ($isLow) {
                $badgeClass = 'bg-warning text-dark';
                $statusText = 'Menipis';
                $condTag    = 'low';
            } else {
                $badgeClass = 'bg-dark';
                $statusText = 'Aman';
                $condTag    = 'safe';
            }
        ?>
        <div class="col-12 col-md-6 bahan-item"
             data-name="<?= htmlspecialchars(strtolower($b['nama_bahan'])) ?>"
             data-cond="<?= $condTag ?>">
            <div class="bahan-card d-flex align-items-center justify-content-between gap-2 <?= $isHabis ? 'border-danger-subtle bg-light' : '' ?>">
                <!-- Bagian Kiri: Klik untuk Edit Detail / Hapus (Tanpa Ikon Dus & Tanpa .00) -->
                <div class="flex-grow-1 overflow-hidden"
                     style="cursor: pointer;"
                     onclick='bukaModalEditBahan(<?= json_encode($b) ?>)'>
                    <div class="fw-bold text-dark text-truncate" style="font-size: 0.95rem;">
                        <?= htmlspecialchars($b['nama_bahan']) ?>
                    </div>
                    <div class="d-flex align-items-center gap-2 my-1">
                        <span class="badge rounded-pill <?= $badgeClass ?>" style="font-size: 0.72rem;">
                            <?= $jml ?> <?= htmlspecialchars($b['satuan']) ?>
                        </span>
                        <?php if ($isHabis || $isLow): ?>
                            <span class="text-danger fw-bold" style="font-size: 0.7rem;">
                                • <?= $statusText ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="text-muted" style="font-size: 0.68rem;">
                        <i class="bi bi-clock me-1"></i>Update: <?= htmlspecialchars($b['updated_at']) ?>
                    </div>
                </div>

                <!-- Bagian Kanan: Kontrol Cepat -1 / +1 -->
                <div class="quick-adjust-box flex-shrink-0">
                    <form method="POST" class="m-0">
                        <input type="hidden" name="adjust_stock" value="1">
                        <input type="hidden" name="bahan_id" value="<?= $b['id'] ?>">
                        <input type="hidden" name="delta" value="-1">
                        <button type="submit" class="btn btn-outline-danger btn-sm" <?= $isHabis ? 'disabled' : '' ?> title="Kurangi 1 <?= htmlspecialchars($b['satuan']) ?>">
                            <i class="bi bi-dash-lg"></i>
                        </button>
                    </form>

                    <button type="button"
                            class="btn btn-light btn-sm text-primary border"
                            onclick='bukaModalEditBahan(<?= json_encode($b) ?>)'
                            title="Edit Jumlah / Detail">
                        <i class="bi bi-pencil-fill" style="font-size: 0.72rem;"></i>
                    </button>

                    <form method="POST" class="m-0">
                        <input type="hidden" name="adjust_stock" value="1">
                        <input type="hidden" name="bahan_id" value="<?= $b['id'] ?>">
                        <input type="hidden" name="delta" value="1">
                        <button type="submit" class="btn btn-primary btn-sm" title="Tambah 1 <?= htmlspecialchars($b['satuan']) ?>">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Tombol Melayang + Tambah Bahan di Pojok Kanan Bawah -->
<button type="button" class="btn btn-primary fab-add-bahan d-flex align-items-center gap-2 fw-bold" onclick="bukaModalTambahBahan()">
    <i class="bi bi-plus-lg fs-5"></i>
    <span>Tambah Bahan</span>
</button>

<!-- Modal Form Tambah / Edit Bahan Baku -->
<div class="modal fade" id="modalFormBahan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold" id="modalBahanTitle">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Bahan Baku
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" name="save_bahan" value="1">
                <input type="hidden" name="id" id="bahanId">

                <div class="mb-2">
                    <label class="form-label small fw-bold">Nama Bahan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_bahan" id="bahanNama" class="form-control" placeholder="Contoh: Daging Sapi Segar" required>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Jumlah Stok <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="jumlah" id="bahanJumlah" class="form-control" placeholder="10" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Satuan <span class="text-danger">*</span></label>
                        <input type="text" name="satuan" id="bahanSatuan" class="form-control" list="satuanSuggestions" placeholder="Kg / Liter / Ekor" required>
                        <datalist id="satuanSuggestions">
                            <option value="Kg">
                            <option value="Gram">
                            <option value="Liter">
                            <option value="Ekor">
                            <option value="Papan">
                            <option value="Ikat">
                            <option value="Bungkus">
                            <option value="Butir">
                        </datalist>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between bg-light">
                <a href="#" id="btnDeleteBahan" class="btn btn-outline-danger btn-sm d-none" onclick="return confirm('Yakin ingin menghapus bahan baku ini?')">
                    <i class="bi bi-trash me-1"></i> Hapus
                </a>
                <div class="d-flex gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">Simpan Bahan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function filterBahan() {
    const keyword = document.getElementById('searchBahan').value.toLowerCase().trim();
    const cond    = document.getElementById('filterStockCondition').value;
    let visible   = 0;

    document.querySelectorAll('.bahan-item').forEach(item => {
        const name     = item.getAttribute('data-name');
        const itemCond = item.getAttribute('data-cond');

        const matchName = name.includes(keyword);
        const matchCond = (cond === 'all' || itemCond === cond);

        if (matchName && matchCond) {
            item.style.display = '';
            visible++;
        } else {
            item.style.display = 'none';
        }
    });

    const emptyAlert = document.getElementById('emptyBahanAlert');
    if (emptyAlert) {
        emptyAlert.classList.toggle('d-none', visible > 0);
    }
}

function bukaModalTambahBahan() {
    document.getElementById('modalBahanTitle').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Tambah Bahan Baku Baru';
    document.getElementById('bahanId').value = '';
    document.getElementById('bahanNama').value = '';
    document.getElementById('bahanJumlah').value = '';
    document.getElementById('bahanSatuan').value = '';
    document.getElementById('btnDeleteBahan').classList.add('d-none');

    new bootstrap.Modal(document.getElementById('modalFormBahan')).show();
}

function bukaModalEditBahan(b) {
    document.getElementById('modalBahanTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Edit Bahan Baku';
    document.getElementById('bahanId').value = b.id;
    document.getElementById('bahanNama').value = b.nama_bahan;
    document.getElementById('bahanJumlah').value = parseFloat(b.jumlah);
    document.getElementById('bahanSatuan').value = b.satuan;

    const btnDel = document.getElementById('btnDeleteBahan');
    btnDel.href = '?delete=' + b.id;
    btnDel.classList.remove('d-none');

    new bootstrap.Modal(document.getElementById('modalFormBahan')).show();
}
</script>

<?php require_once '../../layout/footer.php'; ?>