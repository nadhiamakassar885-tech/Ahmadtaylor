<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Cek Status Pesanan';
$kode = trim((string) ($_GET['kode'] ?? ''));
$order = null;
$items = [];
$notFound = false;

if ($kode !== '') {
    $stmt = db()->prepare("SELECT o.*, s.name AS svc_name FROM orders o LEFT JOIN services s ON s.id = o.service_id WHERE o.order_code = ? LIMIT 1");
    $stmt->execute([$kode]);
    $order = $stmt->fetch();
    if ($order) {
        $items = get_order_items(db(), (int) $order['id']);
    } else {
        $notFound = true;
    }
}

$statusSteps = order_status_steps();

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(base_url('index.php')) ?>">Beranda</a>
            <span class="sep">/</span>
            <span>Cek Pesanan</span>
        </div>
        <span class="section-kicker">Cek Status Pesanan</span>
        <h1 class="section-title">Lacak pesanan jahitan Anda</h1>
        <p class="section-desc">Masukkan kode pesanan yang Anda dapatkan setelah memesan untuk melihat progres dan ringkasan pembayaran.</p>
    </div>
</section>

<section class="section" style="padding-top: 32px;">
    <div class="container">
        <div class="form-layout">
            <div class="form-card">
                <h2>Cari Pesanan</h2>
                <p>Contoh kode: <strong>AT-20261227-XXXXX</strong></p>
                <form method="get" action="<?= e(base_url('cek-pesanan.php')) ?>">
                    <div class="form-group">
                        <label class="form-label" for="kode">Kode Pesanan</label>
                        <input type="text" id="kode" name="kode" class="form-control" placeholder="Masukkan kode pesanan Anda" value="<?= e($kode) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Cek Status</button>
                </form>

                <?php if ($notFound): ?>
                    <div class="alert alert-error" style="margin-top:20px; margin-bottom:0;">
                        Pesanan dengan kode <strong><?= e($kode) ?></strong> tidak ditemukan. Pastikan kode yang dimasukkan benar.
                    </div>
                <?php endif; ?>
            </div>

            <div class="info-side-card">
                <h3>Butuh bantuan?</h3>
                <p style="margin-bottom:18px;">Jika kode pesanan hilang atau ada kendala, hubungi kami lewat WhatsApp dengan menyebutkan nama dan nomor HP saat memesan.</p>
                <a href="<?= e(whatsapp_link('Halo ' . app_config('name') . ', saya ingin menanyakan status pesanan saya.')) ?>" class="btn btn-wa btn-block" target="_blank" rel="noopener">Hubungi via WhatsApp</a>
            </div>
        </div>

        <?php if ($order): ?>
            <div class="panel" style="margin-top: 28px;">
                <div class="panel-header">
                    <div>
                        <h2>Pesanan: <?= e($order['order_code']) ?></h2>
                        <p>Dibuat pada <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></p>
                    </div>
                    <span class="badge <?= e(status_badge_class($order['status'])) ?>" style="font-size:12px; padding:8px 14px;"><?= e($order['status']) ?></span>
                </div>
                <div class="panel-body">
                    <?php if ($order['status'] !== 'Dibatalkan'): ?>
                        <div class="status-track status-track-4">
                            <?php
                                $currentIndex = array_search($order['status'], $statusSteps, true);
                                foreach ($statusSteps as $i => $step):
                                    $isDone = ($currentIndex !== false && $i <= $currentIndex);
                            ?>
                                <div class="status-step <?= $isDone ? 'is-done' : '' ?>">
                                    <div class="status-dot"><?= $isDone ? '✓' : ($i + 1) ?></div>
                                    <div class="status-label"><?= e($step) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-error" style="margin-bottom:20px;">Pesanan ini dibatalkan. Silakan hubungi kami untuk informasi lebih lanjut.</div>
                    <?php endif; ?>

                    <h3 class="subhead-title">Rincian Layanan</h3>
                    <div class="table-wrap">
                        <table class="table compact-table">
                            <thead><tr><th>Layanan</th><th>Jumlah</th><th>Harga</th></tr></thead>
                            <tbody>
                                <?php foreach ($items as $it): ?>
                                    <tr>
                                        <td>
                                            <span class="td-primary"><?= e($it['service_name']) ?></span>
                                            <?php if (!empty($it['item_notes'])): ?><div class="td-muted"><?= e($it['item_notes']) ?></div><?php endif; ?>
                                        </td>
                                        <td><?= e((string)$it['quantity']) ?></td>
                                        <td class="td-primary"><?= e(format_rupiah((float)$it['unit_price'] * (int)$it['quantity'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="detail-grid" style="margin-top:20px;">
                        <div class="detail-item"><span class="detail-label">Nama</span><span class="detail-value"><?= e($order['customer_name']) ?></span></div>
                        <div class="detail-item"><span class="detail-label">Tanggal Diinginkan Pelanggan</span><span class="detail-value"><?= e($order['preferred_date'] ? date('d M Y', strtotime($order['preferred_date'])) : '-') ?></span></div>
                        <div class="detail-item"><span class="detail-label">Estimasi Selesai dari Kami</span><span class="detail-value"><?= e($order['promised_date'] ? date('d M Y', strtotime($order['promised_date'])) : 'Akan dikonfirmasi') ?></span></div>
                        <div class="detail-item"><span class="detail-label">Status Pembayaran</span><span class="detail-value"><span class="badge <?= e(payment_badge_class($order['payment_status'])) ?>"><?= e($order['payment_status']) ?></span></span></div>
                        <?php $sizeSummary = format_size_summary($order); ?>
                        <?php if ($sizeSummary !== '' || !empty($order['size_details'])): ?>
                            <div class="detail-item full"><span class="detail-label">Ukuran</span><span class="detail-value"><?= e($sizeSummary) ?><?= $sizeSummary !== '' && !empty($order['size_details']) ? ' • ' : '' ?><?= e($order['size_details'] ?: '') ?></span></div>
                        <?php endif; ?>
                        <div class="detail-item full"><span class="detail-label">Detail Pesanan</span><span class="detail-value"><?= e($order['notes'] ?: '-') ?></span></div>
                    </div>

                    <div class="payment-summary">
                        <div><span>Estimasi Total</span><strong><?= e(format_rupiah($order['estimated_total'] ?? 0)) ?></strong></div>
                        <div><span>DP / Sudah Dibayar</span><strong><?= e(format_rupiah($order['dp_amount'] ?? 0)) ?></strong></div>
                        <div><span>Sisa Pembayaran</span><strong class="text-primary"><?= e(format_rupiah(payment_remaining($order))) ?></strong></div>
                    </div>

                    <div style="margin-top: 24px; display:flex; gap:12px; flex-wrap:wrap;">
                        <?php
                            $waText = "Halo " . app_config('name') . ", saya ingin menanyakan status pesanan dengan kode " . $order['order_code'] . " atas nama " . $order['customer_name'] . ".";
                        ?>
                        <a href="<?= e(whatsapp_link($waText)) ?>" class="btn btn-wa" target="_blank" rel="noopener">Tanya via WhatsApp</a>
                        <a href="<?= e(base_url('pesan.php')) ?>" class="btn btn-outline">Buat Pesanan Baru</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
