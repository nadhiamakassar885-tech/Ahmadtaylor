<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$adminPageTitle = 'Kelola Layanan';

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = (float) ($_POST['price'] ?? 0);
        $unit = trim((string) ($_POST['unit'] ?? 'per pcs'));
        $estimatedDays = trim((string) ($_POST['estimated_days'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '') {
            set_flash('error', 'Nama layanan wajib diisi.');
            redirect(base_url('admin/layanan.php' . ($action === 'update' ? '?edit=' . $id : '')));
        }
        if ($price < 0) $price = 0;
        if ($unit === '') $unit = 'per pcs';

        if ($action === 'create') {
            $stmt = db()->prepare("INSERT INTO services (name, description, price, unit, estimated_days, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description ?: null, $price, $unit, $estimatedDays ?: null, $isActive, $sortOrder]);
            set_flash('success', 'Layanan berhasil ditambahkan.');
        } else {
            $stmt = db()->prepare("UPDATE services SET name=?, description=?, price=?, unit=?, estimated_days=?, is_active=?, sort_order=? WHERE id=?");
            $stmt->execute([$name, $description ?: null, $price, $unit, $estimatedDays ?: null, $isActive, $sortOrder, $id]);
            set_flash('success', 'Layanan berhasil diperbarui.');
        }
        redirect(base_url('admin/layanan.php'));
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = db()->prepare("DELETE FROM services WHERE id = ?");
            $stmt->execute([$id]);
            set_flash('success', 'Layanan berhasil dihapus.');
        }
        redirect(base_url('admin/layanan.php'));
    }
}

$editItem = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editItem = $stmt->fetch() ?: null;
}

$services = db()->query("SELECT * FROM services ORDER BY sort_order ASC, id ASC")->fetchAll();

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-topbar">
    <div>
        <h1>Kelola Layanan</h1>
        <p>Atur jenis layanan jahit dan harga yang tampil di website.</p>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h2><?= $editItem ? 'Edit Layanan' : 'Tambah Layanan Baru' ?></h2>
            <p><?= $editItem ? 'Perbarui informasi layanan.' : 'Tambahkan jenis jasa jahit beserta harganya.' ?></p>
        </div>
        <?php if ($editItem): ?>
            <a href="<?= e(base_url('admin/layanan.php')) ?>" class="btn btn-ghost btn-sm">Batal Edit</a>
        <?php endif; ?>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(base_url('admin/layanan.php')) ?>">
            <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
            <?php if ($editItem): ?>
                <input type="hidden" name="id" value="<?= e((string)$editItem['id']) ?>">
            <?php endif; ?>

            <div class="admin-form-grid">
                <div class="form-group">
                    <label class="form-label" for="name">Nama Layanan <span class="req">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" required value="<?= e($editItem['name'] ?? '') ?>" placeholder="Contoh: Jahit Baju Baru">
                </div>
                <div class="form-group">
                    <label class="form-label" for="price">Harga (Rp) <span class="req">*</span></label>
                    <input type="number" id="price" name="price" class="form-control" min="0" step="1000" required value="<?= e((string)($editItem['price'] ?? '0')) ?>" placeholder="150000">
                </div>
                <div class="form-group">
                    <label class="form-label" for="unit">Satuan</label>
                    <input type="text" id="unit" name="unit" class="form-control" value="<?= e($editItem['unit'] ?? 'per pcs') ?>" placeholder="per pcs">
                </div>
                <div class="form-group">
                    <label class="form-label" for="estimated_days">Estimasi Pengerjaan</label>
                    <input type="text" id="estimated_days" name="estimated_days" class="form-control" value="<?= e($editItem['estimated_days'] ?? '') ?>" placeholder="Contoh: 3-5 hari">
                </div>
                <div class="form-group">
                    <label class="form-label" for="sort_order">Urutan Tampil</label>
                    <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?= e((string)($editItem['sort_order'] ?? '0')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <label style="display:flex; align-items:center; gap:10px; padding: 12px 0; font-size:14px; color:#374151;">
                        <input type="checkbox" name="is_active" value="1" <?= (!$editItem || !empty($editItem['is_active'])) ? 'checked' : '' ?> style="width:18px; height:18px; accent-color:#9B1E2F;">
                        <span>Layanan aktif (tampil di website)</span>
                    </label>
                </div>
                <div class="form-group full">
                    <label class="form-label" for="description">Deskripsi</label>
                    <textarea id="description" name="description" class="form-control" rows="3" placeholder="Deskripsi singkat layanan..."><?= e($editItem['description'] ?? '') ?></textarea>
                </div>
            </div>

            <div style="margin-top:8px;">
                <button type="submit" class="btn btn-primary"><?= $editItem ? 'Simpan Perubahan' : 'Tambah Layanan' ?></button>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h2>Daftar Layanan</h2>
            <p>Total: <?= count($services) ?> layanan</p>
        </div>
    </div>
    <div class="panel-body no-padding">
        <?php if (empty($services)): ?>
            <div class="empty-state">
                <h3>Belum ada layanan</h3>
                <p>Tambahkan layanan jahit menggunakan form di atas.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Urutan</th>
                            <th>Nama Layanan</th>
                            <th>Harga</th>
                            <th>Estimasi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $svc): ?>
                            <tr>
                                <td class="td-muted"><?= e((string)$svc['sort_order']) ?></td>
                                <td>
                                    <div class="td-primary"><?= e($svc['name']) ?></div>
                                    <?php if (!empty($svc['description'])): ?>
                                        <div class="td-muted"><?= e(mb_strimwidth($svc['description'], 0, 70, '...')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="td-primary"><?= e(format_rupiah($svc['price'])) ?></span>
                                    <div class="td-muted"><?= e($svc['unit']) ?></div>
                                </td>
                                <td><?= e($svc['estimated_days'] ?: '-') ?></td>
                                <td>
                                    <?php if (!empty($svc['is_active'])): ?>
                                        <span class="badge badge-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-muted">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(base_url('admin/layanan.php?edit=' . $svc['id'])) ?>" class="btn btn-ghost btn-xs">Edit</a>
                                        <form method="post" action="<?= e(base_url('admin/layanan.php')) ?>" style="display:inline;" onsubmit="return confirm('Hapus layanan ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= e((string)$svc['id']) ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
