<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$adminPageTitle = 'Kelola Katalog';

// Handle actions
if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Umum'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $errors = [];
        if ($title === '') $errors[] = 'Judul katalog wajib diisi.';
        if ($category === '') $category = 'Umum';

        $imageName = null;
        $existingImage = null;

        if ($action === 'update') {
            $stmt = db()->prepare("SELECT * FROM catalog WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch();
            if (!$existing) {
                set_flash('error', 'Data katalog tidak ditemukan.');
                redirect(base_url('admin/katalog.php'));
            }
            $existingImage = $existing['image'] ?? null;
        }

        if (empty($errors)) {
            $upload = upload_catalog_image($_FILES['image'] ?? []);
            if (!$upload['ok']) {
                $errors[] = $upload['error'];
            } else {
                $imageName = $upload['filename'];
            }
        }

        if (!empty($errors)) {
            set_flash('error', implode(' ', $errors));
            redirect(base_url('admin/katalog.php' . ($action === 'update' ? '?edit=' . $id : '')));
        }

        if ($action === 'create') {
            $stmt = db()->prepare("INSERT INTO catalog (title, category, description, image, is_active) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $category, $description ?: null, $imageName, $isActive]);
            set_flash('success', 'Katalog berhasil ditambahkan.');
        } else {
            // If new image uploaded, delete old
            $finalImage = $existingImage;
            if ($imageName) {
                delete_catalog_image($existingImage);
                $finalImage = $imageName;
            }
            // If user checked "hapus gambar"
            if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
                delete_catalog_image($finalImage);
                $finalImage = null;
            }
            // If a new image was uploaded after remove_image checked, keep new one
            if ($imageName) {
                $finalImage = $imageName;
            }

            $stmt = db()->prepare("UPDATE catalog SET title = ?, category = ?, description = ?, image = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$title, $category, $description ?: null, $finalImage, $isActive, $id]);
            set_flash('success', 'Katalog berhasil diperbarui.');
        }

        redirect(base_url('admin/katalog.php'));
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = db()->prepare("SELECT image FROM catalog WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                delete_catalog_image($row['image'] ?? null);
                $stmt = db()->prepare("DELETE FROM catalog WHERE id = ?");
                $stmt->execute([$id]);
                set_flash('success', 'Katalog berhasil dihapus.');
            }
        }
        redirect(base_url('admin/katalog.php'));
    }
}

$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = db()->prepare("SELECT * FROM catalog WHERE id = ?");
    $stmt->execute([$editId]);
    $editItem = $stmt->fetch() ?: null;
}

$items = db()->query("SELECT * FROM catalog ORDER BY created_at DESC, id DESC")->fetchAll();

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-topbar">
    <div>
        <h1>Kelola Katalog</h1>
        <p>Tambah, edit, dan hapus hasil jahitan yang ditampilkan di website.</p>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h2><?= $editItem ? 'Edit Katalog' : 'Tambah Katalog Baru' ?></h2>
            <p><?= $editItem ? 'Perbarui informasi katalog yang dipilih.' : 'Isi data hasil jahitan untuk ditampilkan pada halaman katalog.' ?></p>
        </div>
        <?php if ($editItem): ?>
            <a href="<?= e(base_url('admin/katalog.php')) ?>" class="btn btn-ghost btn-sm">Batal Edit</a>
        <?php endif; ?>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(base_url('admin/katalog.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
            <?php if ($editItem): ?>
                <input type="hidden" name="id" value="<?= e((string)$editItem['id']) ?>">
            <?php endif; ?>

            <div class="admin-form-grid">
                <div class="form-group">
                    <label class="form-label" for="title">Judul / Nama Pakaian <span class="req">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" required value="<?= e($editItem['title'] ?? '') ?>" placeholder="Contoh: Kebaya Modern">
                </div>
                <div class="form-group">
                    <label class="form-label" for="category">Kategori</label>
                    <input type="text" id="category" name="category" class="form-control" value="<?= e($editItem['category'] ?? 'Umum') ?>" placeholder="Contoh: Kebaya, Kemeja, Gamis">
                </div>
                <div class="form-group full">
                    <label class="form-label" for="description">Deskripsi</label>
                    <textarea id="description" name="description" class="form-control" rows="3" placeholder="Deskripsi singkat hasil jahitan..."><?= e($editItem['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="image">Foto Katalog <?= $editItem ? '(opsional, ganti foto)' : '(opsional)' ?></label>
                    <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <span class="form-hint">Format: JPG, PNG, WebP. Maks. 2MB.</span>
                </div>
                <div class="form-group">
                    <label class="form-label">Status Tampil</label>
                    <label style="display:flex; align-items:center; gap:10px; padding: 12px 0; font-size:14px; color:#374151;">
                        <input type="checkbox" name="is_active" value="1" <?= (!$editItem || !empty($editItem['is_active'])) ? 'checked' : '' ?> style="width:18px; height:18px; accent-color:#9B1E2F;">
                        <span>Tampilkan di website</span>
                    </label>
                </div>

                <?php if ($editItem && !empty($editItem['image'])): ?>
                    <div class="form-group full">
                        <label class="form-label">Foto Saat Ini</label>
                        <div style="display:flex; align-items:flex-start; gap:16px; flex-wrap:wrap;">
                            <?php if (is_file(BASE_PATH . '/uploads/catalog/' . $editItem['image'])): ?>
                                <img src="<?= e(upload_url($editItem['image'])) ?>" alt="Foto katalog" style="width:160px; height:120px; object-fit:cover; border-radius:10px; border:1px solid #e5e7eb;">
                            <?php else: ?>
                                <span class="td-muted">File gambar tidak ditemukan.</span>
                            <?php endif; ?>
                            <label style="display:flex; align-items:center; gap:8px; font-size:14px; color:#6b7280;">
                                <input type="checkbox" name="remove_image" value="1" style="width:16px; height:16px;">
                                <span>Hapus foto ini</span>
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div style="margin-top:8px;">
                <button type="submit" class="btn btn-primary"><?= $editItem ? 'Simpan Perubahan' : 'Tambah Katalog' ?></button>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h2>Daftar Katalog</h2>
            <p>Total: <?= count($items) ?> item</p>
        </div>
    </div>
    <div class="panel-body no-padding">
        <?php if (empty($items)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                </div>
                <h3>Belum ada katalog</h3>
                <p>Tambahkan hasil jahitan pertama Anda menggunakan form di atas.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($item['image']) && is_file(BASE_PATH . '/uploads/catalog/' . $item['image'])): ?>
                                        <img src="<?= e(upload_url($item['image'])) ?>" alt="<?= e($item['title']) ?>" style="width:64px; height:48px; object-fit:cover; border-radius:8px; border:1px solid #eaeaea;">
                                    <?php else: ?>
                                        <div style="width:64px; height:48px; border-radius:8px; background:#f3f5f4; border:1px solid #eaeaea; display:flex; align-items:center; justify-content:center; color:#9aa5a1; font-size:11px;">No img</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="td-primary"><?= e($item['title']) ?></div>
                                    <?php if (!empty($item['description'])): ?>
                                        <div class="td-muted"><?= e(mb_strimwidth($item['description'], 0, 60, '...')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($item['category'] ?: 'Umum') ?></td>
                                <td>
                                    <?php if (!empty($item['is_active'])): ?>
                                        <span class="badge badge-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-muted">Tersembunyi</span>
                                    <?php endif; ?>
                                </td>
                                <td class="td-muted"><?= e(date('d M Y', strtotime($item['created_at']))) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(base_url('admin/katalog.php?edit=' . $item['id'])) ?>" class="btn btn-ghost btn-xs">Edit</a>
                                        <form method="post" action="<?= e(base_url('admin/katalog.php')) ?>" style="display:inline;" onsubmit="return confirm('Hapus katalog ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= e((string)$item['id']) ?>">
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
