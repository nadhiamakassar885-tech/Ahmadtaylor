<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$adminPageTitle = 'Kelola Pesanan';
$allowedStatuses = ['Menunggu Konfirmasi', 'Diproses', 'Selesai', 'Sudah Diambil', 'Dibatalkan'];
$allowedPayments = ['Belum Bayar', 'DP Dibayar', 'Lunas'];

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_order') {
        $id = (int) ($_POST['id'] ?? 0);
        $status = trim((string) ($_POST['status'] ?? ''));
        $paymentStatus = trim((string) ($_POST['payment_status'] ?? ''));
        $promisedDate = trim((string) ($_POST['promised_date'] ?? ''));
        $estimatedTotal = trim((string) ($_POST['estimated_total'] ?? ''));
        $dpAmount = trim((string) ($_POST['dp_amount'] ?? '0'));
        $paymentNote = trim((string) ($_POST['payment_note'] ?? ''));
        $adminNote = trim((string) ($_POST['admin_note'] ?? ''));
        $notifyStatus = isset($_POST['notify_status']) ? 1 : 0;

        $stmt = db()->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$id]);
        $old = $stmt->fetch();

        if (!$old || !in_array($status, $allowedStatuses, true) || !in_array($paymentStatus, $allowedPayments, true)) {
            set_flash('error', 'Data tidak valid atau pesanan tidak ditemukan.');
            redirect(base_url('admin/pesanan.php'));
        }

        $promisedValue = null;
        if ($promisedDate !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $promisedDate);
            if ($d && $d->format('Y-m-d') === $promisedDate) $promisedValue = $promisedDate;
        }
        $totalValue = $estimatedTotal !== '' && is_numeric($estimatedTotal) ? (float) $estimatedTotal : null;
        $dpValue = is_numeric($dpAmount) ? max(0, (float) $dpAmount) : 0;

        $stmt = db()->prepare("UPDATE orders SET
            status = ?, payment_status = ?, promised_date = ?, estimated_total = ?, dp_amount = ?,
            payment_note = ?, admin_note = ? WHERE id = ?");
        $stmt->execute([
            $status, $paymentStatus, $promisedValue, $totalValue, $dpValue,
            $paymentNote ?: null, $adminNote ?: null, $id,
        ]);

        // Catat perubahan penting
        if ($old['status'] !== $status) log_order_change(db(), $id, 'Status', $old['status'], $status);
        if ($old['payment_status'] !== $paymentStatus) log_order_change(db(), $id, 'Pembayaran', $old['payment_status'], $paymentStatus);
        if ($old['dp_amount'] != $dpValue) log_order_change(db(), $id, 'DP Dibayar', $old['dp_amount'], $dpValue);
        if ($old['promised_date'] != $promisedValue) log_order_change(db(), $id, 'Estimasi Selesai', $old['promised_date'] ?: '-', $promisedValue ?: '-');

        // Kirim notifikasi otomatis bila gateway aktif dan status berubah
        if ($notifyStatus && $old['status'] !== $status) {
            $msg = build_status_wa_message($old, array_merge($old, [
                'status' => $status,
                'promised_date' => $promisedValue,
                'estimated_total' => $totalValue,
                'dp_amount' => $dpValue,
                'payment_status' => $paymentStatus,
            ]));
            if ($msg !== '') {
                send_whatsapp_notification($id, (string) $old['customer_phone'], $msg);
            }
        }

        set_flash('success', 'Pesanan berhasil diperbarui.');
        redirect(base_url('admin/pesanan.php?detail=' . $id));
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = db()->prepare("DELETE FROM orders WHERE id = ?");
            $stmt->execute([$id]);
            set_flash('success', 'Pesanan berhasil dihapus.');
        }
        redirect(base_url('admin/pesanan.php'));
    }
}

/**
 * Bangun pesan WhatsApp sesuai status terbaru
 */
function build_status_wa_message(array $old, array $order): string
{
    $name = $order['customer_name'];
    $code = $order['order_code'];
    $svc = $order['service_name'] ?: 'pesanan jahit';
    $promised = !empty($order['promised_date']) ? ' Estimasi selesai: ' . date('d M Y', strtotime($order['promised_date'])) . '.' : '';
    $sisa = payment_remaining($order);

    return match ($order['status']) {
        'Menunggu Konfirmasi' => "Halo $name, terima kasih sudah memesan di " . app_config('name') . ". Pesanan Anda ($code - $svc) sudah kami terima dan menunggu konfirmasi detail.$promised",
        'Diproses' => "Halo $name, pesanan Anda ($code - $svc) sedang dalam proses pengerjaan.$promised Kami akan kabari jika sudah selesai. Terima kasih.",
        'Selesai' => "Halo $name, pesanan Anda ($code - $svc) sudah selesai dijahit dan siap diambil." . ($sisa > 0 ? ' Sisa pembayaran: ' . format_rupiah($sisa) . '.' : '') . " Terima kasih.",
        'Sudah Diambil' => "Halo $name, pesanan Anda ($code - $svc) sudah diambil. Terima kasih sudah menggunakan jasa " . app_config('name') . ".",
        'Dibatalkan' => "Halo $name, pesanan Anda ($code - $svc) dibatalkan. Silakan hubungi kami bila ada pertanyaan.",
        default => '',
    };
}

$detailId = isset($_GET['detail']) ? (int) $_GET['detail'] : 0;
$detailOrder = null;
$detailItems = [];
$detailLogs = [];
$detailWaLogs = [];
if ($detailId > 0) {
    $stmt = db()->prepare("SELECT o.*, s.name AS svc_name FROM orders o LEFT JOIN services s ON s.id = o.service_id WHERE o.id = ?");
    $stmt->execute([$detailId]);
    $detailOrder = $stmt->fetch();
    if ($detailOrder) {
        $adminPageTitle = 'Detail ' . $detailOrder['order_code'];
        $detailItems = get_order_items(db(), $detailId);
        $stmt = db()->prepare("SELECT * FROM order_logs WHERE order_id = ? ORDER BY created_at DESC, id DESC");
        $stmt->execute([$detailId]);
        $detailLogs = $stmt->fetchAll();
        $stmt = db()->prepare("SELECT * FROM wa_notifications WHERE order_id = ? ORDER BY created_at DESC, id DESC");
        $stmt->execute([$detailId]);
        $detailWaLogs = $stmt->fetchAll();
    }
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));
$conditions = [];
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $conditions[] = 'o.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $conditions[] = '(o.order_code LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)';
    $term = '%' . $search . '%';
    $params[] = $term; $params[] = $term; $params[] = $term;
}
$where = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';
$stmt = db()->prepare("SELECT o.*, s.name AS svc_name FROM orders o LEFT JOIN services s ON s.id = o.service_id $where ORDER BY o.created_at DESC, o.id DESC");
$stmt->execute($params);
$orders = $stmt->fetchAll();

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-topbar">
    <div>
        <h1>Kelola Pesanan</h1>
        <p>Lihat detail, atur estimasi & pembayaran, perbarui status, dan hubungi pelanggan.</p>
    </div>
</div>

<?php if ($detailOrder): ?>
<div class="panel">
    <div class="panel-header">
        <div>
            <h2>Detail Pesanan: <?= e($detailOrder['order_code']) ?></h2>
            <p>Dibuat <?= e(date('d M Y, H:i', strtotime($detailOrder['created_at']))) ?> &bull; <span class="badge <?= e(status_badge_class($detailOrder['status'])) ?>"><?= e($detailOrder['status']) ?></span></p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php $waText = "Halo " . $detailOrder['customer_name'] . ", kami dari " . app_config('name') . " mengenai pesanan " . $detailOrder['order_code'] . "."; ?>
            <a href="<?= e(whatsapp_link($waText)) ?>" class="btn btn-wa btn-sm" target="_blank" rel="noopener">Hubungi Pelanggan</a>
            <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-ghost btn-sm">Kembali</a>
        </div>
    </div>
    <div class="panel-body">
        <h3 class="subhead-title">Rincian Layanan</h3>
        <div class="table-wrap">
            <table class="table compact-table">
                <thead><tr><th>Layanan</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
                <tbody>
                    <?php foreach ($detailItems as $it): ?>
                        <tr>
                            <td>
                                <span class="td-primary"><?= e($it['service_name']) ?></span>
                                <?php if (!empty($it['item_notes'])): ?><div class="td-muted"><?= e($it['item_notes']) ?></div><?php endif; ?>
                            </td>
                            <td><?= e((string)$it['quantity']) ?></td>
                            <td><?= e(format_rupiah($it['unit_price'])) ?></td>
                            <td class="td-primary"><?= e(format_rupiah((float)$it['unit_price'] * (int)$it['quantity'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="detail-grid" style="margin-top:22px;">
            <div class="detail-item"><span class="detail-label">Nama Pelanggan</span><span class="detail-value"><?= e($detailOrder['customer_name']) ?></span></div>
            <div class="detail-item"><span class="detail-label">No. WhatsApp</span><span class="detail-value"><?= e($detailOrder['customer_phone']) ?></span></div>
            <div class="detail-item"><span class="detail-label">Tanggal Diinginkan Pelanggan</span><span class="detail-value"><?= e($detailOrder['preferred_date'] ? date('d M Y', strtotime($detailOrder['preferred_date'])) : '-') ?></span></div>
            <div class="detail-item"><span class="detail-label">Estimasi Selesai (Janji Admin)</span><span class="detail-value"><?= e($detailOrder['promised_date'] ? date('d M Y', strtotime($detailOrder['promised_date'])) : 'Belum ditetapkan') ?></span></div>
            <div class="detail-item"><span class="detail-label">Alamat</span><span class="detail-value"><?= e($detailOrder['customer_address'] ?: '-') ?></span></div>
            <div class="detail-item"><span class="detail-label">Status Pembayaran</span><span class="detail-value"><span class="badge <?= e(payment_badge_class($detailOrder['payment_status'])) ?>"><?= e($detailOrder['payment_status']) ?></span></span></div>
            <?php $sizeSummary = format_size_summary($detailOrder); ?>
            <div class="detail-item full"><span class="detail-label">Ukuran Terstruktur</span><span class="detail-value"><?= e($sizeSummary ?: 'Belum diisi') ?><?= !empty($detailOrder['size_details']) ? ' • ' . e($detailOrder['size_details']) : '' ?></span></div>
            <div class="detail-item full"><span class="detail-label">Detail Model / Bahan</span><span class="detail-value"><?= e($detailOrder['notes'] ?: '-') ?></span></div>
        </div>

        <hr style="border:none; border-top:1px solid #eee5e5; margin:24px 0;">

        <h3 class="subhead-title">Perbarui Status, Estimasi & Pembayaran</h3>
        <form method="post" action="<?= e(base_url('admin/pesanan.php')) ?>">
            <input type="hidden" name="action" value="update_order">
            <input type="hidden" name="id" value="<?= e((string)$detailOrder['id']) ?>">
            <div class="admin-form-grid">
                <div class="form-group">
                    <label class="form-label" for="status">Status Pesanan</label>
                    <select name="status" id="status" class="form-control">
                        <?php foreach ($allowedStatuses as $st): ?>
                            <option value="<?= e($st) ?>" <?= $detailOrder['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="promised_date">Estimasi Selesai (Janji ke Pelanggan)</label>
                    <input type="date" name="promised_date" id="promised_date" class="form-control" value="<?= e($detailOrder['promised_date'] ?: '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="estimated_total">Total Harga Disepakati (Rp)</label>
                    <input type="number" name="estimated_total" id="estimated_total" class="form-control" min="0" step="1000" value="<?= e((string)($detailOrder['estimated_total'] ?? '')) ?>" placeholder="Contoh: 300000">
                </div>
                <div class="form-group">
                    <label class="form-label" for="dp_amount">DP / Sudah Dibayar (Rp)</label>
                    <input type="number" name="dp_amount" id="dp_amount" class="form-control" min="0" step="1000" value="<?= e((string)$detailOrder['dp_amount']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="payment_status">Status Pembayaran</label>
                    <select name="payment_status" id="payment_status" class="form-control">
                        <?php foreach ($allowedPayments as $ps): ?>
                            <option value="<?= e($ps) ?>" <?= $detailOrder['payment_status'] === $ps ? 'selected' : '' ?>><?= e($ps) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Sisa Pembayaran</label>
                    <div class="payment-remaining-box" id="remainingBox"><?= e(format_rupiah(payment_remaining($detailOrder))) ?></div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="payment_note">Catatan Pembayaran</label>
                    <input type="text" name="payment_note" id="payment_note" class="form-control" value="<?= e($detailOrder['payment_note'] ?? '') ?>" placeholder="Contoh: DP transfer BCA, pelunasan saat ambil">
                </div>
                <div class="form-group">
                    <label class="form-label" for="admin_note">Catatan Internal Admin</label>
                    <input type="text" name="admin_note" id="admin_note" class="form-control" value="<?= e($detailOrder['admin_note'] ?? '') ?>" placeholder="Catatan internal...">
                </div>
            </div>
            <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#5f6b7a; margin-bottom:16px;">
                <input type="checkbox" name="notify_status" value="1" <?= app_config('wa_auto_notify') === '1' ? 'checked' : '' ?> style="width:16px; height:16px; accent-color:#9B1E2F;">
                <span>Kirim notifikasi otomatis via WhatsApp gateway jika status berubah (aktifkan gateway di Pengaturan)</span>
            </label>
            <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
        </form>

        <div style="margin-top:24px; padding-top:20px; border-top:1px solid #eee5e5;">
            <h3 class="subhead-title">Kirim Update Cepat via WhatsApp (Manual)</h3>
            <p class="td-muted" style="margin-bottom:12px;">Klik untuk membuka WhatsApp dengan pesan siap kirim. Tidak perlu gateway.</p>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <?php foreach ($allowedStatuses as $st): ?>
                    <?php $msg = build_status_wa_message($detailOrder, array_merge($detailOrder, ['status' => $st])); ?>
                    <?php if ($msg === '') continue; ?>
                    <a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="<?= e(whatsapp_link($msg)) ?>"><?= e($st) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($detailLogs)): ?>
        <div style="margin-top:24px; padding-top:20px; border-top:1px solid #eee5e5;">
            <h3 class="subhead-title">Riwayat Perubahan</h3>
            <ul class="timeline">
                <?php foreach ($detailLogs as $l): ?>
                    <li><strong><?= e($l['action']) ?></strong>: <?= e($l['old_value'] ?: '-') ?> &rarr; <?= e($l['new_value'] ?: '-') ?><span><?= e(date('d M Y, H:i', strtotime($l['created_at']))) ?> &bull; <?= e($l['changed_by']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if (!empty($detailWaLogs)): ?>
        <div style="margin-top:24px; padding-top:20px; border-top:1px solid #eee5e5;">
            <h3 class="subhead-title">Log Notifikasi WhatsApp Gateway</h3>
            <ul class="timeline">
                <?php foreach ($detailWaLogs as $w): ?>
                    <li><span class="badge <?= $w['status'] === 'Terkirim' ? 'badge-success' : 'badge-danger' ?>"><?= e($w['status']) ?></span> ke <?= e($w['phone']) ?><span><?= e(date('d M Y, H:i', strtotime($w['created_at']))) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form method="post" action="<?= e(base_url('admin/pesanan.php')) ?>" style="margin-top:20px;" onsubmit="return confirm('Yakin ingin menghapus pesanan ini?');">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= e((string)$detailOrder['id']) ?>">
            <button type="submit" class="btn btn-danger btn-sm">Hapus Pesanan</button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-header">
        <div>
            <h2>Daftar Pesanan</h2>
            <p>Total: <?= count($orders) ?> pesanan<?= $statusFilter ? ' (status: ' . e($statusFilter) . ')' : '' ?><?= $search ? ' (cari: "' . e($search) . '")' : '' ?></p>
        </div>
        <form method="get" action="<?= e(base_url('admin/pesanan.php')) ?>" class="inline-form" style="flex-wrap:wrap;">
            <input type="text" name="q" class="form-control" placeholder="Cari kode/nama/no HP" value="<?= e($search) ?>" style="min-width:220px;">
            <select name="status" class="form-control">
                <option value="">Semua Status</option>
                <?php foreach ($allowedStatuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-ghost btn-sm">Cari</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-ghost btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="panel-body no-padding">
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <h3>Tidak ada pesanan</h3>
                <p>Belum ada pesanan yang masuk untuk filter ini.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Kode</th><th>Pelanggan</th><th>Layanan</th><th>Estimasi</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td class="td-primary"><?= e($order['order_code']) ?></td>
                                <td><div class="td-primary"><?= e($order['customer_name']) ?></div><div class="td-muted"><?= e($order['customer_phone']) ?></div></td>
                                <td><?= e($order['service_name'] ?: ($order['svc_name'] ?: '-')) ?><?php if ($order['quantity'] > 1): ?> &times;<?= e((string)$order['quantity']) ?><?php endif; ?></td>
                                <td class="td-primary"><?= e(format_rupiah($order['estimated_total'] ?? 0)) ?></td>
                                <td><span class="badge <?= e(payment_badge_class($order['payment_status'])) ?>"><?= e($order['payment_status']) ?></span></td>
                                <td><span class="badge <?= e(status_badge_class($order['status'])) ?>"><?= e($order['status']) ?></span></td>
                                <td><a href="<?= e(base_url('admin/pesanan.php?detail=' . $order['id'])) ?>" class="btn btn-ghost btn-xs">Detail</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
<script>
(function () {
    var total = document.getElementById('estimated_total');
    var dp = document.getElementById('dp_amount');
    var status = document.getElementById('payment_status');
    var box = document.getElementById('remainingBox');
    if (!total || !dp || !status || !box) return;
    function fmt(n) { return 'Rp ' + n.toLocaleString('id-ID'); }
    function upd() {
        var t = parseFloat(total.value) || 0;
        var d = parseFloat(dp.value) || 0;
        box.textContent = status.value === 'Lunas' ? 'Rp 0 (Lunas)' : fmt(Math.max(0, t - d));
    }
    [total, dp, status].forEach(function (el) { el.addEventListener('input', upd); el.addEventListener('change', upd); });
})();
</script>
