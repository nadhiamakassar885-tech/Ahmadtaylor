<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$adminPageTitle = 'Dashboard';

$db = db();
$totalOrders   = (int) $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders = (int) $db->query("SELECT COUNT(*) FROM orders WHERE status = 'Menunggu Konfirmasi'")->fetchColumn();
$processOrders = (int) $db->query("SELECT COUNT(*) FROM orders WHERE status = 'Diproses'")->fetchColumn();
$readyOrders   = (int) $db->query("SELECT COUNT(*) FROM orders WHERE status = 'Selesai'")->fetchColumn();
$takenOrders   = (int) $db->query("SELECT COUNT(*) FROM orders WHERE status = 'Sudah Diambil'")->fetchColumn();
$unpaidOrders  = (int) $db->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'Belum Bayar' AND status != 'Dibatalkan'")->fetchColumn();
$totalCatalog  = (int) $db->query("SELECT COUNT(*) FROM catalog")->fetchColumn();
$totalServices = (int) $db->query("SELECT COUNT(*) FROM services WHERE is_active = 1")->fetchColumn();

$recentOrders = $db->query("SELECT o.*, s.name AS svc_name FROM orders o LEFT JOIN services s ON s.id = o.service_id ORDER BY o.created_at DESC, o.id DESC LIMIT 8")->fetchAll();

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-topbar">
    <div>
        <h1>Dashboard</h1>
        <p>Ringkasan pesanan, pembayaran, dan data usaha.</p>
    </div>
    <div class="admin-topbar-actions">
        <a href="<?= e(base_url('admin/katalog.php')) ?>" class="btn btn-outline btn-sm">Kelola Katalog</a>
        <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-primary btn-sm">Lihat Pesanan</a>
    </div>
</div>

<div class="stats-grid stats-grid-5">
    <div class="stat-card">
        <span class="stat-label">Total Pesanan</span>
        <div class="stat-value"><?= $totalOrders ?></div>
        <span class="stat-meta">Semua pesanan masuk</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Menunggu Konfirmasi</span>
        <div class="stat-value"><?= $pendingOrders ?></div>
        <span class="stat-meta">Perlu ditindaklanjuti</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Sedang Diproses</span>
        <div class="stat-value"><?= $processOrders ?></div>
        <span class="stat-meta">Dalam pengerjaan</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Siap Diambil</span>
        <div class="stat-value"><?= $readyOrders ?></div>
        <span class="stat-meta">Selesai, belum diambil</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Sudah Diambil</span>
        <div class="stat-value"><?= $takenOrders ?></div>
        <span class="stat-meta">Pesanan selesai serah terima</span>
    </div>
</div>

<div class="alert alert-warning" style="margin-bottom:24px;">
    <strong>Perlu perhatian:</strong> <?= $pendingOrders ?> pesanan menunggu konfirmasi &bull; <?= $unpaidOrders ?> pesanan belum ada pembayaran &bull; <?= $readyOrders ?> pesanan siap diambil.
    <a href="<?= e(base_url('admin/pesanan.php')) ?>" style="margin-left:8px; font-weight:700;">Buka Daftar Pesanan &rarr;</a>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h2>Pesanan Terbaru</h2>
            <p><?= $totalCatalog ?> item katalog &bull; <?= $totalServices ?> layanan aktif</p>
        </div>
        <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-ghost btn-sm">Lihat Semua</a>
    </div>
    <div class="panel-body no-padding">
        <?php if (empty($recentOrders)): ?>
            <div class="empty-state">
                <h3>Belum ada pesanan</h3>
                <p>Pesanan dari pelanggan akan muncul di sini.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Kode</th><th>Pelanggan</th><th>Layanan</th><th>Estimasi</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td class="td-primary"><?= e($order['order_code']) ?></td>
                                <td><div class="td-primary"><?= e($order['customer_name']) ?></div><div class="td-muted"><?= e($order['customer_phone']) ?></div></td>
                                <td><?= e($order['service_name'] ?: ($order['svc_name'] ?: '-')) ?></td>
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
