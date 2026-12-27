<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$adminPageTitle = 'Pengaturan Usaha';

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_settings') {
        $fields = [
            'name', 'tagline', 'description', 'address', 'maps_url', 'phone', 'whatsapp',
            'email', 'hours', 'instagram', 'about',
            'wa_gateway_provider', 'wa_gateway_url', 'wa_gateway_token',
        ];
        $data = [];
        foreach ($fields as $f) {
            $data[$f] = trim((string) ($_POST[$f] ?? ''));
        }
        $data['wa_auto_notify'] = isset($_POST['wa_auto_notify']) ? '1' : '0';

        if ($data['name'] === '') {
            set_flash('error', 'Nama usaha wajib diisi.');
            redirect(base_url('admin/pengaturan.php'));
        }
        if ($data['wa_gateway_provider'] === 'custom' && $data['wa_gateway_url'] === '') {
            set_flash('error', 'URL gateway custom wajib diisi.');
            redirect(base_url('admin/pengaturan.php'));
        }

        $stmt = db()->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($data as $k => $v) {
            $stmt->execute([$k, $v]);
        }
        set_flash('success', 'Pengaturan usaha berhasil disimpan.');
        redirect(base_url('admin/pengaturan.php'));
    }

    if ($action === 'change_password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = db()->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($current, (string) $hash)) {
            set_flash('error', 'Password saat ini salah.');
        } elseif (strlen($new) < 6) {
            set_flash('error', 'Password baru minimal 6 karakter.');
        } elseif ($new !== $confirm) {
            set_flash('error', 'Konfirmasi password baru tidak cocok.');
        } else {
            $stmt = db()->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
            set_flash('success', 'Password admin berhasil diganti.');
        }
        redirect(base_url('admin/pengaturan.php'));
    }
}

$cfg = app_config();

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-topbar">
    <div>
        <h1>Pengaturan Usaha</h1>
        <p>Ubah profil, alamat/lokasi Maps, nomor WhatsApp, notifikasi, dan password admin.</p>
    </div>
    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline btn-sm" target="_blank" rel="noopener">Lihat Website</a>
</div>

<div class="panel">
    <div class="panel-header">
        <div><h2>Profil & Kontak Usaha</h2><p>Perubahan langsung tampil di seluruh halaman website.</p></div>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(base_url('admin/pengaturan.php')) ?>">
            <input type="hidden" name="action" value="save_settings">
            <div class="admin-form-grid">
                <div class="form-group"><label class="form-label" for="name">Nama Usaha <span class="req">*</span></label><input type="text" id="name" name="name" class="form-control" required value="<?= e($cfg['name'] ?? '') ?>"></div>
                <div class="form-group"><label class="form-label" for="tagline">Tagline</label><input type="text" id="tagline" name="tagline" class="form-control" value="<?= e($cfg['tagline'] ?? '') ?>"></div>
                <div class="form-group full"><label class="form-label" for="description">Deskripsi Singkat</label><textarea id="description" name="description" class="form-control" rows="2"><?= e($cfg['description'] ?? '') ?></textarea></div>
                <div class="form-group"><label class="form-label" for="address">Alamat Lengkap</label><input type="text" id="address" name="address" class="form-control" value="<?= e($cfg['address'] ?? '') ?>" placeholder="Contoh: Jl. Somba Opu No. 12, Makassar"></div>
                <div class="form-group"><label class="form-label" for="maps_url">Link Google Maps</label><input type="text" id="maps_url" name="maps_url" class="form-control" value="<?= e($cfg['maps_url'] ?? '') ?>" placeholder="https://www.google.com/maps/place/..."><span class="form-hint">Ambil dari tombol Bagikan di Google Maps. Pelanggan tinggal klik lokasi di website.</span></div>
                <div class="form-group"><label class="form-label" for="phone">Nomor WhatsApp (Tampilan)</label><input type="text" id="phone" name="phone" class="form-control" value="<?= e($cfg['phone'] ?? '') ?>" placeholder="0822-5987-1005"></div>
                <div class="form-group"><label class="form-label" for="whatsapp">Nomor WhatsApp (Link wa.me)</label><input type="text" id="whatsapp" name="whatsapp" class="form-control" value="<?= e($cfg['whatsapp'] ?? '') ?>" placeholder="6282259871005"><span class="form-hint">Format internasional tanpa +</span></div>
                <div class="form-group"><label class="form-label" for="hours">Jam Operasional</label><input type="text" id="hours" name="hours" class="form-control" value="<?= e($cfg['hours'] ?? '') ?>"></div>
                <div class="form-group"><label class="form-label" for="email">Email</label><input type="text" id="email" name="email" class="form-control" value="<?= e($cfg['email'] ?? '') ?>"></div>
                <div class="form-group full"><label class="form-label" for="about">Tentang Usaha</label><textarea id="about" name="about" class="form-control" rows="3"><?= e($cfg['about'] ?? '') ?></textarea></div>
            </div>

            <hr style="border:none; border-top:1px solid #eee5e5; margin:22px 0;">

            <h3 style="font-size:1rem; margin-bottom:6px; color:#1f2937;">Notifikasi WhatsApp Otomatis (Opsional)</h3>
            <p class="td-muted" style="margin-bottom:16px;">Tanpa gateway pun sistem tetap berfungsi lewat tombol WhatsApp manual. Isi di bawah hanya jika ingin pesanan baru & perubahan status terkirim otomatis.</p>
            <div class="admin-form-grid">
                <div class="form-group">
                    <label class="form-label" for="wa_gateway_provider">Provider Gateway</label>
                    <select id="wa_gateway_provider" name="wa_gateway_provider" class="form-control">
                        <option value="none" <?= ($cfg['wa_gateway_provider'] ?? 'none') === 'none' ? 'selected' : '' ?>>Nonaktif (manual saja)</option>
                        <option value="fonnte" <?= ($cfg['wa_gateway_provider'] ?? '') === 'fonnte' ? 'selected' : '' ?>>Fonnte (api.fonnte.com)</option>
                        <option value="custom" <?= ($cfg['wa_gateway_provider'] ?? '') === 'custom' ? 'selected' : '' ?>>Webhook Custom (JSON)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="wa_gateway_token">Token / API Key</label>
                    <input type="text" id="wa_gateway_token" name="wa_gateway_token" class="form-control" value="<?= e($cfg['wa_gateway_token'] ?? '') ?>" placeholder="Isi token Fonnte/webhook">
                </div>
                <div class="form-group full">
                    <label class="form-label" for="wa_gateway_url">URL Webhook Custom</label>
                    <input type="text" id="wa_gateway_url" name="wa_gateway_url" class="form-control" value="<?= e($cfg['wa_gateway_url'] ?? '') ?>" placeholder="https://domain-anda/kirim-wa">
                </div>
                <div class="form-group full">
                    <label style="display:flex; align-items:center; gap:10px; font-size:14px; color:#374151;">
                        <input type="checkbox" name="wa_auto_notify" value="1" <?= ($cfg['wa_auto_notify'] ?? '0') === '1' ? 'checked' : '' ?> style="width:18px; height:18px; accent-color:#9B1E2F;">
                        <span>Aktifkan pengiriman otomatis saat ada pesanan baru / perubahan status</span>
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div><h2>Ganti Password Admin</h2><p>Segera ganti password default setelah mulai digunakan.</p></div>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(base_url('admin/pengaturan.php')) ?>">
            <input type="hidden" name="action" value="change_password">
            <div class="admin-form-grid">
                <div class="form-group"><label class="form-label" for="current_password">Password Saat Ini</label><input type="password" id="current_password" name="current_password" class="form-control" required></div>
                <div class="form-group"><label class="form-label" for="new_password">Password Baru (min. 6 karakter)</label><input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required></div>
                <div class="form-group"><label class="form-label" for="confirm_password">Konfirmasi Password Baru</label><input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required></div>
            </div>
            <button type="submit" class="btn btn-primary">Ganti Password</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
