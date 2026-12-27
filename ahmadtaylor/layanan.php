<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Layanan & Harga';

try {
    $services = db()->query("SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
} catch (Throwable $e) {
    $services = [];
    $loadError = 'Gagal memuat layanan.';
}

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(base_url('index.php')) ?>">Beranda</a>
            <span class="sep">/</span>
            <span>Layanan & Harga</span>
        </div>
        <span class="section-kicker">Daftar Layanan</span>
        <h1 class="section-title">Layanan & harga jasa jahit</h1>
        <p class="section-desc">Berikut daftar layanan yang tersedia di <?= e(app_config('name')) ?>. Harga dapat menyesuaikan tingkat kesulitan, bahan, dan detail model.</p>
    </div>
</section>

<section class="section" style="padding-top: 32px;">
    <div class="container">
        <?php if (!empty($loadError)): ?>
            <div class="alert alert-error"><?= e($loadError) ?></div>
        <?php endif; ?>

        <?php if (empty($services)): ?>
            <div class="panel">
                <div class="empty-state">
                    <div class="empty-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    </div>
                    <h3>Belum ada layanan</h3>
                    <p>Daftar layanan belum tersedia saat ini. Silakan hubungi kami untuk informasi harga.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="price-table-wrap">
                <div class="table-wrap">
                    <table class="price-table">
                        <thead>
                            <tr>
                                <th style="width: 32%;">Layanan</th>
                                <th>Deskripsi</th>
                                <th style="width: 16%;">Estimasi</th>
                                <th style="width: 18%;">Harga Mulai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $svc): ?>
                                <tr>
                                    <td>
                                        <span class="svc-name"><?= e($svc['name']) ?></span>
                                    </td>
                                    <td>
                                        <span class="svc-desc"><?= e($svc['description'] ?: '-') ?></span>
                                    </td>
                                    <td><?= e($svc['estimated_days'] ?: '-') ?></td>
                                    <td>
                                        <span class="price"><?= e(format_rupiah($svc['price'])) ?></span>
                                        <div class="td-muted"><?= e($svc['unit'] ?: 'per pcs') ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="margin-top: 20px; padding: 18px 20px; background: #f7f9f8; border: 1px solid #edf0ee; border-radius: 12px;">
                <p style="font-size: 14px; color: #5f6b7a; line-height: 1.75; margin: 0;">
                    <strong style="color: #1f2937;">Catatan:</strong> Harga yang tertera adalah harga mulai dan dapat berubah sesuai tingkat kesulitan model, jenis bahan, serta detail tambahan. Untuk estimasi pasti, silakan konsultasi terlebih dahulu.
                </p>
            </div>
        <?php endif; ?>

        <div style="margin-top: 32px; display: flex; gap: 12px; flex-wrap: wrap;">
            <a href="<?= e(base_url('pesan.php')) ?>" class="btn btn-primary">Pesan Layanan</a>
            <a href="<?= e(whatsapp_link('Halo ' . app_config('name') . ', saya ingin tanya harga jasa jahit.')) ?>" class="btn btn-outline" target="_blank" rel="noopener">Tanya via WhatsApp</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
