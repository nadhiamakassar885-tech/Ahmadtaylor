<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Beranda';

// Ambil data untuk tampilan beranda
try {
    $featuredServices = db()->query("SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 3")->fetchAll();
    $allServicesCount = (int) db()->query("SELECT COUNT(*) FROM services WHERE is_active = 1")->fetchColumn();
    $catalogPreview = db()->query("SELECT * FROM catalog WHERE is_active = 1 ORDER BY created_at DESC, id DESC LIMIT 3")->fetchAll();
} catch (Throwable $e) {
    $featuredServices = [];
    $allServicesCount = 0;
    $catalogPreview = [];
}

include __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="hero hero-bold">
    <div class="hero-decor hero-decor-a"></div>
    <div class="hero-decor hero-decor-b"></div>
    <div class="container hero-grid">
        <div class="hero-content">
            <span class="hero-kicker">Jasa Jahit Terpercaya • Sulawesi</span>
            <h1 class="hero-title">Bikin Pakaian Lebih <span class="highlight">Pas</span> & Tampil Lebih Percaya Diri.</h1>
            <p class="hero-desc">
                <?= e(app_config('description')) ?> Dari jahit baru sampai permak, kami kerjakan dengan detail rapi, nyaman dipakai, dan sesuai keinginan Anda.
            </p>
            <div class="hero-points">
                <span class="hero-point">✓ Ukuran Pas</span>
                <span class="hero-point">✓ Jahitan Rapi</span>
                <span class="hero-point">✓ Bisa Konsultasi di Lokasi</span>
            </div>
            <div class="hero-actions">
                <a href="<?= e(base_url('pesan.php')) ?>" class="btn btn-primary">Pesan Jahitan Sekarang</a>
                <a href="<?= e(whatsapp_link('Halo ' . app_config('name') . ', saya ingin konsultasi mengenai jasa jahit.')) ?>" class="btn btn-outline" target="_blank" rel="noopener">Konsultasi via WhatsApp</a>
            </div>
            <div class="hero-trust">
                <div class="trust-item">
                    <div class="trust-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </div>
                    <div>
                        <strong>Jahitan Rapi</strong>
                        <span>Detail dikerjakan teliti</span>
                    </div>
                </div>
                <div class="trust-item">
                    <div class="trust-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
                    </div>
                    <div>
                        <strong>Tepat Waktu</strong>
                        <span>Sesuai kesepakatan</span>
                    </div>
                </div>
                <div class="trust-item">
                    <div class="trust-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 3 7v6c0 5.25 3.85 8.74 9 9 5.15-.26 9-3.75 9-9V7l-9-5Z"/><path d="m9 12 2 2 4-5"/></svg>
                    </div>
                    <div>
                        <strong>Harga Transparan</strong>
                        <span>Jelas sejak awal</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="hero-card">
                <div class="hero-card-top">
                    <div>
                        <p class="hero-card-label">Layanan Populer</p>
                        <h2 class="hero-card-title">Pilihan Jasa Jahit</h2>
                    </div>
                    <span class="hero-badge"><?= $allServicesCount ?> Layanan</span>
                </div>
                <div class="service-preview-list">
                    <?php if (!empty($featuredServices)): ?>
                        <?php foreach ($featuredServices as $svc): ?>
                            <div class="service-preview-item">
                                <div>
                                    <span class="spi-name"><?= e($svc['name']) ?></span>
                                    <span class="spi-meta"><?= e($svc['estimated_days'] ?: 'Estimasi sesuai pesanan') ?></span>
                                </div>
                                <span class="spi-price"><?= e(format_rupiah($svc['price'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="service-preview-item">
                            <div>
                                <span class="spi-name">Jahit Baju Baru</span>
                                <span class="spi-meta">5-7 hari</span>
                            </div>
                            <span class="spi-price">Rp 150.000</span>
                        </div>
                        <div class="service-preview-item">
                            <div>
                                <span class="spi-name">Permak / Alterasi</span>
                                <span class="spi-meta">1-3 hari</span>
                            </div>
                            <span class="spi-price">Rp 35.000</span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="hero-card-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
                    <p>Bisa konsultasi model dan ukuran terlebih dahulu lewat WhatsApp sebelum melakukan pemesanan.</p>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Keunggulan -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header center">
            <div>
                <span class="section-kicker">Kenapa Memilih Kami</span>
                <h2 class="section-title">Pelayanan jahit yang mengutamakan kualitas</h2>
                <p class="section-desc">Kami fokus pada hasil yang rapi, nyaman dipakai, dan sesuai dengan kebutuhan Anda.</p>
            </div>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </div>
                <h3>Jahitan Rapi & Presisi</h3>
                <p>Setiap detail dikerjakan dengan teliti agar hasil akhir terlihat bersih dan nyaman digunakan.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 3H5a2 2 0 0 0-2 2v14l4-4h9a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2Z"/><path d="m21 7-2 2v6l4 4V9a2 2 0 0 0-2-2Z"/></svg>
                </div>
                <h3>Konsultasi Model</h3>
                <p>Diskusikan model, bahan, dan ukuran sebelum proses jahit agar hasil sesuai harapan.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
                <h3>Harga Transparan</h3>
                <p>Daftar harga layanan jelas dan bisa dikonfirmasi sejak awal sebelum pengerjaan dimulai.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
                </div>
                <h3>Pengerjaan Tepat Waktu</h3>
                <p>Estimasi waktu pengerjaan disampaikan di awal agar Anda bisa merencanakan kebutuhan dengan nyaman.</p>
            </div>
        </div>
    </div>
</section>

<!-- Profil / Tentang -->
<section class="section">
    <div class="container about-grid">
        <div class="about-visual">
            <div class="about-visual-pattern"></div>
            <div class="about-quote">
                <span class="about-quote-mark">"</span>
                <p>Pakaian yang pas bukan hanya soal ukuran, tapi juga soal rasa percaya diri saat memakainya.</p>
                <span class="sig"><?= e(app_config('name')) ?></span>
            </div>
        </div>
        <div class="about-content">
            <span class="section-kicker">Profil Usaha</span>
            <h2 class="section-title">Mengenal <?= e(app_config('name')) ?></h2>
            <p class="section-desc"><?= e(app_config('about')) ?></p>
            <ul class="check-list">
                <?php foreach (app_config('about_points', []) as $point): ?>
                    <li>
                        <span class="check-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                        <span><?= e($point) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="about-info-cards">
                <div class="info-mini-card">
                    <span class="label">Alamat</span>
                    <span class="value"><?= e(app_config('address')) ?></span>
                </div>
                <div class="info-mini-card">
                    <span class="label">Jam Operasional</span>
                    <span class="value"><?= e(app_config('hours')) ?></span>
                </div>
            </div>
            <div style="margin-top: 18px;">
                <a href="<?= e(app_config('maps_url')) ?>" class="btn btn-outline btn-sm" target="_blank" rel="noopener">Lihat Lokasi di Google Maps</a>
            </div>
        </div>
    </div>
</section>
<!-- Layanan -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Layanan Kami</span>
                <h2 class="section-title">Jenis jasa jahit yang tersedia</h2>
                <p class="section-desc">Pilih layanan yang sesuai kebutuhan Anda, dari pembuatan baru hingga permak.</p>
            </div>
            <a href="<?= e(base_url('layanan.php')) ?>" class="btn btn-outline">Lihat Semua Layanan</a>
        </div>
        <div class="services-grid">
            <?php if (!empty($featuredServices)): ?>
                <?php foreach ($featuredServices as $svc): ?>
                    <div class="service-card">
                        <div class="service-card-top">
                            <div class="service-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                            </div>
                            <?php if (!empty($svc['estimated_days'])): ?>
                                <span class="service-est"><?= e($svc['estimated_days']) ?></span>
                            <?php endif; ?>
                        </div>
                        <h3><?= e($svc['name']) ?></h3>
                        <p><?= e($svc['description'] ?: 'Layanan jahit berkualitas dengan hasil rapi dan nyaman dipakai.') ?></p>
                        <div class="service-price-row">
                            <span class="service-price"><?= e(format_rupiah($svc['price'])) ?></span>
                            <span class="service-unit"><?= e($svc['unit'] ?: 'per pcs') ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="service-card">
                    <div class="service-card-top">
                        <div class="service-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg></div>
                        <span class="service-est">5-7 hari</span>
                    </div>
                    <h3>Jahit Baju Baru</h3>
                    <p>Pembuatan baju baru sesuai ukuran dan model yang diinginkan.</p>
                    <div class="service-price-row"><span class="service-price">Rp 150.000</span><span class="service-unit">per pcs</span></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Katalog Preview -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Katalog Jahitan</span>
                <h2 class="section-title">Hasil pekerjaan kami</h2>
                <p class="section-desc">Beberapa contoh hasil jahitan yang pernah kami kerjakan.</p>
            </div>
            <a href="<?= e(base_url('katalog.php')) ?>" class="btn btn-outline">Lihat Semua Katalog</a>
        </div>
        <div class="catalog-grid">
            <?php if (!empty($catalogPreview)): ?>
                <?php foreach ($catalogPreview as $item): ?>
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
            <?php else: ?>
                <div class="catalog-card">
                    <div class="catalog-image"><div class="catalog-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg><span>Foto hasil jahitan</span></div></div>
                    <div class="catalog-body"><span class="catalog-category">Kemeja</span><h3>Contoh Kemeja Formal</h3><p>Tambahkan katalog melalui halaman admin.</p></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Lokasi -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Lokasi Kami</span>
                <h2 class="section-title">Bisa konsultasi langsung di lokasi</h2>
                <p class="section-desc">Datang langsung ke tempat kami untuk konsultasi model, pilih bahan, atau pengukuran agar hasil jahitan lebih pas.</p>
            </div>
            <a href="<?= e(app_config('maps_url')) ?>" class="btn btn-outline" target="_blank" rel="noopener">Buka di Google Maps</a>
        </div>
        <div class="panel" style="overflow:hidden;">
            <div class="location-grid">
                <div style="padding:28px;">
                    <div class="contact-list">
                        <div class="contact-list-item">
                            <div class="contact-list-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            </div>
                            <div>
                                <span class="cl-label">Alamat</span>
                                <a class="cl-value" href="<?= e(app_config('maps_url')) ?>" target="_blank" rel="noopener" style="color:#1f2937; text-decoration:underline; text-underline-offset:3px;"><?= e(app_config('address')) ?></a>
                            </div>
                        </div>
                        <div class="contact-list-item">
                            <div class="contact-list-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
                            </div>
                            <div>
                                <span class="cl-label">Jam Operasional</span>
                                <span class="cl-value"><?= e(app_config('hours')) ?></span>
                            </div>
                        </div>
                        <div class="contact-list-item">
                            <div class="contact-list-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.15 12.81 19.79 19.79 0 0 1 1.08 4.16 2 2 0 0 1 3.06 2h3a2 2 0 0 1 2 1.72c.13 1 .37 1.98.72 2.92a2 2 0 0 1-.45 2.11L7.09 10a16 16 0 0 0 6.91 6.91l1.27-1.27a2 2 0 0 1 2.11-.45c.94.35 1.92.59 2.92.72A2 2 0 0 1 22 17.92Z"/></svg>
                            </div>
                            <div>
                                <span class="cl-label">WhatsApp</span>
                                <span class="cl-value"><?= e(app_config('phone')) ?></span>
                            </div>
                        </div>
                    </div>
                    <p style="margin-top:20px; font-size:14px; color:#5f6b7a; line-height:1.8;">Anda bisa langsung datang untuk konsultasi ukuran dan model. Disarankan hubungi kami terlebih dahulu via WhatsApp untuk memastikan ketersediaan.</p>
                </div>
                <a class="location-map-side" href="<?= e(app_config('maps_url')) ?>" target="_blank" rel="noopener" style="min-height:300px; background:#F7F0EF; border-left:1px solid #EAE3E2; display:flex; align-items:center; justify-content:center; padding:28px; text-decoration:none; color:inherit; cursor:pointer;">
                    <div style="text-align:center; max-width:320px;">
                        <div style="width:64px; height:64px; background:#fff; border:1px solid #EADDDD; border-radius:18px; display:flex; align-items:center; justify-content:center; margin:0 auto 14px; color:#9B1E2F;">
                            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        </div>
                        <h3 style="margin-bottom:8px; color:#1f2937;">Klik untuk Buka Lokasi</h3>
                        <p style="font-size:14px; color:#5f6b7a; line-height:1.7; margin-bottom:16px;"><?= e(app_config('address')) ?></p>
                        <span class="btn btn-primary btn-sm">Buka Google Maps</span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Pertanyaan Umum -->
<section class="section">
    <div class="container">
        <div class="section-header center">
            <div>
                <span class="section-kicker">Pertanyaan Umum</span>
                <h2 class="section-title">Yang sering ditanyakan pelanggan</h2>
                <p class="section-desc">Jawaban cepat agar Anda lebih yakin sebelum memesan.</p>
            </div>
        </div>
        <div class="faq-grid">
            <div class="faq-item">
                <h3>Bisa konsultasi langsung datang ke lokasi?</h3>
                <p>Bisa. Anda datang langsung ke <?= e(app_config('address')) ?> pada jam <?= e(app_config('hours')) ?> untuk konsultasi model, bahan, dan ukuran. Klik lokasi di halaman ini untuk membuka Google Maps.</p>
            </div>
            <div class="faq-item">
                <h3>Bagaimana cara pesan?</h3>
                <p>Isi form pemesanan, simpan kode pesanan, lalu konfirmasi lewat WhatsApp. Anda juga bisa langsung datang ke lokasi tanpa pesan dulu.</p>
            </div>
            <div class="faq-item">
                <h3>Bisa cek status pesanan?</h3>
                <p>Bisa. Buka menu <strong>Cek Pesanan</strong> dan masukkan kode pesanan Anda untuk melihat apakah pesanan menunggu konfirmasi, sedang diproses, atau sudah selesai.</p>
            </div>
            <div class="faq-item">
                <h3>Berapa lama pengerjaan?</h3>
                <p>Estimasi tiap layanan tertera di halaman Layanan & Harga. Waktu pastinya dikonfirmasi setelah detail model dan bahan disepakati.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="cta-banner">
    <div class="container">
        <div class="cta-card">
            <div class="cta-content">
                <h2>Butuh jahitan yang pas dan rapi?</h2>
                <p>Konsultasikan kebutuhan Anda atau langsung kirim detail pesanan. Kami siap membantu mewujudkan pakaian yang nyaman dipakai.</p>
            </div>
            <div class="cta-actions">
                <a href="<?= e(base_url('pesan.php')) ?>" class="btn btn-white">Buat Pesanan</a>
                <a href="<?= e(whatsapp_link('Halo ' . app_config('name') . ', saya ingin konsultasi mengenai jasa jahit.')) ?>" class="btn btn-outline-white" target="_blank" rel="noopener">Hubungi WhatsApp</a>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
