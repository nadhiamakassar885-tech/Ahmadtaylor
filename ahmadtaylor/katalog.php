<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Katalog Jahitan';
$selectedCategory = trim((string) ($_GET['kategori'] ?? ''));

try {
    $categories = db()->query("SELECT DISTINCT category FROM catalog WHERE is_active = 1 AND category IS NOT NULL AND category != '' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

    if ($selectedCategory !== '') {
        $stmt = db()->prepare("SELECT * FROM catalog WHERE is_active = 1 AND category = ? ORDER BY created_at DESC, id DESC");
        $stmt->execute([$selectedCategory]);
        $items = $stmt->fetchAll();
    } else {
        $items = db()->query("SELECT * FROM catalog WHERE is_active = 1 ORDER BY created_at DESC, id DESC")->fetchAll();
    }
} catch (Throwable $e) {
    $categories = [];
    $items = [];
    $loadError = 'Gagal memuat katalog.';
}

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(base_url('index.php')) ?>">Beranda</a>
            <span class="sep">/</span>
            <span>Katalog</span>
        </div>
        <span class="section-kicker">Katalog Jahitan</span>
        <h1 class="section-title">Hasil pekerjaan kami</h1>
        <p class="section-desc">Lihat beberapa contoh hasil jahitan sebagai referensi model dan kualitas pengerjaan di <?= e(app_config('name')) ?>.</p>
    </div>
</section>

<section class="section" style="padding-top: 32px;">
    <div class="container">
        <?php if (!empty($categories)): ?>
            <div class="filter-bar">
                <a href="<?= e(base_url('katalog.php')) ?>" class="filter-pill <?= $selectedCategory === '' ? 'active' : '' ?>">Semua</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= e(base_url('katalog.php?kategori=' . urlencode($cat))) ?>" class="filter-pill <?= $selectedCategory === $cat ? 'active' : '' ?>"><?= e($cat) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($loadError)): ?>
            <div class="alert alert-error"><?= e($loadError) ?></div>
        <?php endif; ?>

        <?php if (empty($items)): ?>
            <div class="panel">
                <div class="empty-state">
                    <div class="empty-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                    </div>
                    <h3>Belum ada katalog</h3>
                    <p>Katalog hasil jahitan akan ditampilkan di sini. Silakan hubungi kami untuk melihat contoh pekerjaan terbaru.</p>
                    <div style="margin-top:18px;">
                        <a href="<?= e(whatsapp_link('Halo ' . app_config('name') . ', saya ingin melihat contoh hasil jahitan.')) ?>" class="btn btn-primary btn-sm" target="_blank" rel="noopener">Tanya via WhatsApp</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="catalog-grid">
                <?php foreach ($items as $item): ?>
                    <div class="catalog-card">
                        <div class="catalog-image">
                            <?php if (!empty($item['image']) && is_file(BASE_PATH . '/uploads/catalog/' . $item['image'])): ?>
                                <img src="<?= e(upload_url($item['image'])) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="catalog-placeholder">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                                    <span>Foto hasil jahitan</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="catalog-body">
                            <span class="catalog-category"><?= e($item['category'] ?: 'Umum') ?></span>
                            <h3><?= e($item['title']) ?></h3>
                            <p><?= e($item['description'] ?: 'Hasil jahitan rapi dan berkualitas.') ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="cta-banner">
    <div class="container">
        <div class="cta-card">
            <div class="cta-content">
                <h2>Tertarik dengan model tertentu?</h2>
                <p>Kirim foto referensi atau jelaskan model yang Anda inginkan. Kami akan bantu konsultasikan detailnya.</p>
            </div>
            <div class="cta-actions">
                <a href="<?= e(base_url('pesan.php')) ?>" class="btn btn-white">Buat Pesanan</a>
                <a href="<?= e(whatsapp_link('Halo ' . app_config('name') . ', saya ingin tanya tentang model jahitan.')) ?>" class="btn btn-outline-white" target="_blank" rel="noopener">Konsultasi WhatsApp</a>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
