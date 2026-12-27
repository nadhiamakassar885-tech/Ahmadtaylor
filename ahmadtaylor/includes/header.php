<?php
if (!isset($pageTitle)) {
    $pageTitle = app_config('name');
}
$flash = get_flash();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e(app_config('description')) ?>">
    <title><?= e($pageTitle) ?> - <?= e(app_config('name')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset_url('images/favicon.svg')) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(app_config('name')) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?> - <?= e(app_config('name')) ?>">
    <meta property="og:description" content="<?= e(app_config('description')) ?>">
    <meta property="og:image" content="<?= e(upload_url('sample-kebaya.svg')) ?>">
    <meta name="theme-color" content="#9B1E2F">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body>
<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-left">
            <span>📍 <?= e(app_config('address')) ?></span>
            <span class="topbar-sep">•</span>
            <span>🕒 <?= e(app_config('hours')) ?></span>
        </div>
        <a class="topbar-wa" href="<?= e(whatsapp_link('Halo ' . app_config('name') . ', saya ingin konsultasi mengenai jasa jahit.')) ?>" target="_blank" rel="noopener">WhatsApp: <?= e(app_config('phone')) ?></a>
    </div>
</div>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= e(base_url('index.php')) ?>">
            <span class="brand-mark">AT</span>
            <span class="brand-text">
                <strong><?= e(app_config('name')) ?></strong>
                <small>Jasa Jahit Profesional</small>
            </span>
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="Buka menu" aria-expanded="false" aria-controls="mainNav">
            <span></span><span></span><span></span>
        </button>
        <nav class="main-nav" id="mainNav">
            <a href="<?= e(base_url('index.php')) ?>" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Beranda</a>
            <a href="<?= e(base_url('katalog.php')) ?>" class="<?= $currentPage === 'katalog.php' ? 'active' : '' ?>">Katalog</a>
            <a href="<?= e(base_url('layanan.php')) ?>" class="<?= $currentPage === 'layanan.php' ? 'active' : '' ?>">Layanan</a>
            <a href="<?= e(base_url('cek-pesanan.php')) ?>" class="<?= $currentPage === 'cek-pesanan.php' ? 'active' : '' ?>">Cek Pesanan</a>
            <a href="<?= e(base_url('pesan.php')) ?>" class="btn btn-primary btn-sm <?= $currentPage === 'pesan.php' ? 'active-btn' : '' ?>">Pesan Jahitan</a>
        </nav>
    </div>
</header>

<?php if ($flash): ?>
<div class="container flash-wrap">
    <div class="alert alert-<?= e($flash['type']) ?>">
        <?= e($flash['message']) ?>
    </div>
</div>
<?php endif; ?>

<main>
