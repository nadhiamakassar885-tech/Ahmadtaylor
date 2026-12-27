<?php $waMessage = 'Halo ' . app_config('name') . ', saya ingin berkonsultasi mengenai jasa jahit.'; ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col">
            <div class="footer-brand">
                <span class="brand-mark">AT</span>
                <div>
                    <strong><?= e(app_config('name')) ?></strong>
                    <p><?= e(app_config('tagline')) ?></p>
                </div>
            </div>
            <p class="footer-desc"><?= e(app_config('description')) ?></p>
        </div>
        <div class="footer-col">
            <h4>Menu</h4>
            <ul class="footer-links">
                <li><a href="<?= e(base_url('index.php')) ?>">Beranda</a></li>
                <li><a href="<?= e(base_url('katalog.php')) ?>">Katalog</a></li>
                <li><a href="<?= e(base_url('layanan.php')) ?>">Layanan & Harga</a></li>
                <li><a href="<?= e(base_url('pesan.php')) ?>">Form Pemesanan</a></li>
                <li><a href="<?= e(base_url('cek-pesanan.php')) ?>">Cek Status Pesanan</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Kontak</h4>
            <ul class="footer-contact">
                <li><span class="fc-label">Alamat</span><span><?= e(app_config('address')) ?></span><a href="<?= e(app_config('maps_url')) ?>" target="_blank" rel="noopener" style="font-size:13px; margin-top:4px; display:inline-block;">Buka di Google Maps</a></li>
                <li><span class="fc-label">WhatsApp</span><span><?= e(app_config('phone')) ?></span></li>
                <li><span class="fc-label">Jam Buka</span><span><?= e(app_config('hours')) ?></span></li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= e(app_config('name')) ?>. Semua hak cipta dilindungi.</p>
        <a class="footer-admin-link" href="<?= e(base_url('admin/login.php')) ?>">Admin</a>
    </div>
</footer>

<a class="wa-float" href="<?= e(whatsapp_link($waMessage)) ?>" target="_blank" rel="noopener" aria-label="Chat WhatsApp">
    <svg viewBox="0 0 32 32" width="28" height="28" fill="currentColor" aria-hidden="true">
        <path d="M16.02 5.32c-5.87 0-10.64 4.77-10.64 10.64 0 1.87.49 3.7 1.43 5.31L5.3 26.68l5.56-1.46a10.6 10.6 0 0 0 5.16 1.32h.01c5.86 0 10.63-4.77 10.63-10.64 0-2.84-1.1-5.52-3.12-7.53a10.56 10.56 0 0 0-7.52-3.05zm0 19.43h-.01a8.83 8.83 0 0 1-4.5-1.23l-.32-.19-3.3.86.88-3.22-.21-.33a8.82 8.82 0 0 1-1.35-4.68c0-4.87 3.96-8.83 8.84-8.83 2.36 0 4.58.92 6.25 2.59a8.78 8.78 0 0 1 2.58 6.25c0 4.87-3.96 8.82-8.86 8.82zm4.85-6.61c-.27-.13-1.58-.78-1.83-.87-.25-.09-.43-.13-.61.13-.18.27-.7.87-.86 1.05-.16.18-.32.2-.59.07-.27-.13-1.13-.42-2.15-1.33-.79-.71-1.33-1.58-1.49-1.85-.16-.27-.02-.41.12-.54.12-.12.27-.32.4-.47.13-.16.18-.27.27-.45.09-.18.04-.34-.02-.47-.07-.13-.61-1.47-.84-2.01-.22-.53-.45-.46-.61-.47h-.52c-.18 0-.47.07-.72.34-.25.27-.95.93-.95 2.26 0 1.33.97 2.62 1.11 2.8.13.18 1.91 2.92 4.63 4.09.65.28 1.15.45 1.54.57.65.21 1.24.18 1.71.11.52-.08 1.58-.65 1.8-1.27.22-.62.22-1.16.16-1.27-.07-.11-.25-.18-.52-.31z"/>
    </svg>
    <span>Chat WhatsApp</span>
</a>

<script src="<?= e(asset_url('js/app.js')) ?>"></script>
</body>
</html>
