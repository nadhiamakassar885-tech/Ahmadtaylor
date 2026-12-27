<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Pesan Jahitan';
$errors = [];
$successOrder = null;

try {
    $services = db()->query("SELECT id, name, price, unit FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
} catch (Throwable $e) {
    $services = [];
}

$serviceMap = [];
foreach ($services as $svc) {
    $serviceMap[(string) $svc['id']] = $svc;
}

$preselectedService = (string) ($_GET['layanan'] ?? '');

if (is_post()) {
    $customerName    = trim((string) ($_POST['customer_name'] ?? ''));
    $customerPhone   = trim((string) ($_POST['customer_phone'] ?? ''));
    $customerAddress = trim((string) ($_POST['customer_address'] ?? ''));
    $notes           = trim((string) ($_POST['notes'] ?? ''));
    $sizeDetails     = trim((string) ($_POST['size_details'] ?? ''));
    $preferredDate   = trim((string) ($_POST['preferred_date'] ?? ''));

    $sizes = [];
    foreach (['chest', 'waist', 'length', 'sleeve', 'shoulder', 'hips'] as $s) {
        $v = trim((string) ($_POST['size_' . $s] ?? ''));
        $sizes['size_' . $s] = ($v !== '' && is_numeric($v) && (float) $v > 0) ? $v : null;
    }

    if ($customerName === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if ($customerPhone === '') {
        $errors[] = 'Nomor WhatsApp wajib diisi.';
    } elseif (strlen(preg_replace('/[^0-9]/', '', $customerPhone)) < 9) {
        $errors[] = 'Nomor WhatsApp tidak valid.';
    }
    if ($notes === '') {
        $errors[] = 'Detail pesanan/model wajib diisi.';
    }

    // Validasi banyak item layanan
    $rawItems = $_POST['items'] ?? [];
    if (!is_array($rawItems) || empty($rawItems)) {
        $errors[] = 'Minimal satu layanan harus dipilih.';
        $rawItems = [];
    }

    $validItems = [];
    foreach ($rawItems as $row) {
        $sid = trim((string) ($row['service_id'] ?? ''));
        $qty = (int) ($row['quantity'] ?? 0);
        $itemNote = trim((string) ($row['item_notes'] ?? ''));
        if ($sid === '' && $itemNote === '' && $qty < 1) {
            continue; // baris kosong yang ditambahkan tapi tidak diisi
        }
        if (!isset($serviceMap[$sid])) {
            $errors[] = 'Ada layanan yang dipilih tidak valid.';
            continue;
        }
        if ($qty < 1) $qty = 1;
        if ($qty > 500) {
            $errors[] = 'Jumlah per layanan maksimal 500 pcs.';
            continue;
        }
        $svc = $serviceMap[$sid];
        $validItems[] = [
            'service_id' => (int) $svc['id'],
            'service_name' => (string) $svc['name'],
            'quantity' => $qty,
            'unit_price' => (float) $svc['price'],
            'item_notes' => $itemNote ?: null,
        ];
    }

    if (empty($validItems)) {
        $errors[] = 'Pilih minimal satu layanan jahit.';
    }

    $estimatedTotal = 0.0;
    foreach ($validItems as $it) {
        $estimatedTotal += $it['unit_price'] * $it['quantity'];
    }

    $preferredDateValue = null;
    if ($preferredDate !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $preferredDate);
        if ($d && $d->format('Y-m-d') === $preferredDate) {
            $preferredDateValue = $preferredDate;
        } else {
            $errors[] = 'Format tanggal selesai yang diinginkan tidak valid.';
        }
    }

    if (empty($errors)) {
        $orderCode = generate_order_code();
        $first = $validItems[0];

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO orders (
                order_code, customer_name, customer_phone, customer_address,
                service_id, service_name, quantity, notes,
                size_chest, size_waist, size_length, size_sleeve, size_shoulder, size_hips, size_details,
                estimated_total, dp_amount, payment_status, preferred_date, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'Belum Bayar', ?, 'Menunggu Konfirmasi')");
            $stmt->execute([
                $orderCode, $customerName, $customerPhone, $customerAddress ?: null,
                $first['service_id'], $first['service_name'], $first['quantity'], $notes,
                $sizes['size_chest'], $sizes['size_waist'], $sizes['size_length'],
                $sizes['size_sleeve'], $sizes['size_shoulder'], $sizes['size_hips'],
                $sizeDetails ?: null, $estimatedTotal, $preferredDateValue,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, service_id, service_name, quantity, unit_price, item_notes) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($validItems as $it) {
                $itemStmt->execute([
                    $orderId, $it['service_id'], $it['service_name'],
                    $it['quantity'], $it['unit_price'], $it['item_notes'],
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $waText = "Halo " . app_config('name') . ", saya ingin memesan jasa jahit.\n\n";
        $waText .= "Kode Pesanan: " . $orderCode . "\n";
        $waText .= "Nama: " . $customerName . "\n";
        $waText .= "No. WhatsApp: " . $customerPhone . "\n";
        $waText .= "Layanan:\n";
        foreach ($validItems as $it) {
            $waText .= "- " . $it['service_name'] . " x" . $it['quantity'] . " (" . format_rupiah($it['unit_price'] * $it['quantity']) . ")";
            if ($it['item_notes']) $waText .= " [catatan: " . $it['item_notes'] . "]";
            $waText .= "\n";
        }
        $waText .= "Estimasi Total: " . format_rupiah($estimatedTotal) . "\n";
        $sizeSummary = format_size_summary($sizes);
        if ($sizeSummary !== '') $waText .= "Ukuran: " . $sizeSummary . "\n";
        if ($sizeDetails !== '') $waText .= "Catatan Ukuran: " . $sizeDetails . "\n";
        $waText .= "Detail Pesanan: " . $notes . "\n";
        if ($preferredDateValue) $waText .= "Tanggal Diinginkan: " . $preferredDateValue . "\n";
        if ($customerAddress !== '') $waText .= "Alamat: " . $customerAddress . "\n";
        $waText .= "\nMohon konfirmasi ketersediaan dan estimasinya. Terima kasih.";

        // Notifikasi otomatis ke nomor admin bila gateway aktif
        send_whatsapp_notification($orderId, (string) app_config('whatsapp'), "Pesanan baru " . $orderCode . " dari " . $customerName . " (" . $customerPhone . "). Estimasi " . format_rupiah($estimatedTotal) . ". Silakan cek panel admin.");

        $successOrder = [
            'code' => $orderCode,
            'name' => $customerName,
            'total' => $estimatedTotal,
            'items' => $validItems,
            'wa_link' => whatsapp_link($waText),
        ];
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(base_url('index.php')) ?>">Beranda</a>
            <span class="sep">/</span>
            <span>Pesan Jahitan</span>
        </div>
        <span class="section-kicker">Form Pemesanan</span>
        <h1 class="section-title">Buat pesanan jahitan</h1>
        <p class="section-desc">Isi detail pesanan Anda. Bisa menambah beberapa layanan sekaligus, lalu konfirmasi lewat WhatsApp.</p>
    </div>
</section>

<section class="section" style="padding-top: 32px;">
    <div class="container">
        <?php if ($successOrder): ?>
            <div class="success-card">
                <div class="success-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </div>
                <h2>Pesanan berhasil dikirim!</h2>
                <p>Terima kasih, <strong><?= e($successOrder['name']) ?></strong>. Pesanan Anda sudah kami terima dan menunggu konfirmasi.</p>
                <div class="order-code-box">
                    <span class="label">Kode Pesanan</span>
                    <span class="code"><?= e($successOrder['code']) ?></span>
                </div>
                <div class="success-summary">
                    <?php foreach ($successOrder['items'] as $it): ?>
                        <div><?= e($it['service_name']) ?> &times; <?= e((string)$it['quantity']) ?> &mdash; <?= e(format_rupiah($it['unit_price'] * $it['quantity'])) ?></div>
                    <?php endforeach; ?>
                    <strong>Estimasi Total: <?= e(format_rupiah($successOrder['total'])) ?></strong>
                </div>
                <p style="font-size:14px; margin-bottom:24px;">Simpan kode pesanan ini untuk <a href="<?= e(base_url('cek-pesanan.php')) ?>">cek status pesanan</a>, atau langsung kirim detail ke WhatsApp agar lebih cepat dikonfirmasi.</p>
                <div class="success-actions">
                    <a href="<?= e($successOrder['wa_link']) ?>" class="btn btn-wa" target="_blank" rel="noopener">Kirim ke WhatsApp</a>
                    <a href="<?= e(base_url('cek-pesanan.php?kode=' . urlencode($successOrder['code']))) ?>" class="btn btn-outline">Cek Status Pesanan</a>
                </div>
            </div>
        <?php else: ?>

        <div class="form-layout">
            <div class="form-card">
                <h2>Detail Pesanan</h2>
                <p>Lengkapi data di bawah ini agar kami dapat memproses pesanan Anda dengan baik.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <strong>Periksa kembali data Anda:</strong>
                        <ul style="margin:8px 0 0; padding-left: 18px; list-style: disc;">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(base_url('pesan.php')) ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="customer_name">Nama Lengkap <span class="req">*</span></label>
                            <input type="text" id="customer_name" name="customer_name" class="form-control" placeholder="Nama Anda" required value="<?= e(old('customer_name')) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="customer_phone">Nomor WhatsApp <span class="req">*</span></label>
                            <input type="text" id="customer_phone" name="customer_phone" class="form-control" placeholder="Contoh: 082259871005" required value="<?= e(old('customer_phone')) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="customer_address">Alamat (opsional)</label>
                        <input type="text" id="customer_address" name="customer_address" class="form-control" placeholder="Alamat pengambilan/pengiriman (jika ada)" value="<?= e(old('customer_address')) ?>">
                    </div>

                    <!-- Multi-item layanan -->
                    <div class="form-subhead">
                        <div>
                            <h3>Layanan yang Dipesan <span class="req">*</span></h3>
                            <p>Bisa menambahkan lebih dari satu layanan dalam satu pesanan.</p>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" id="addItemBtn">+ Tambah Layanan</button>
                    </div>
                    <div id="itemsContainer"></div>
                    <div class="estimate-box" id="estimateBox">
                        <span class="est-label">Estimasi Harga Sementara</span>
                        <div class="est-value" id="estimateValue">Pilih layanan untuk melihat estimasi</div>
                        <span class="est-note">Estimasi dapat berubah sesuai model, bahan, dan detail tambahan. Pembayaran (DP/pelunasan) dikonfirmasi setelah pesanan diterima.</span>
                    </div>

                    <!-- Ukuran terstruktur -->
                    <div class="form-subhead">
                        <div>
                            <h3>Ukuran (cm) <span style="font-weight:400; color:#7b8794; font-size:13px;">opsional</span></h3>
                            <p>Isi ukuran yang Anda tahu agar hasil lebih pas. Bisa dibantu saat datang atau lewat WhatsApp.</p>
                        </div>
                    </div>
                    <div class="size-grid">
                        <div class="form-group"><label class="form-label" for="size_chest">Lingkar Dada</label><input type="number" step="0.5" min="1" id="size_chest" name="size_chest" class="form-control" placeholder="cm" value="<?= e(old('size_chest')) ?>"></div>
                        <div class="form-group"><label class="form-label" for="size_waist">Lingkar Pinggang</label><input type="number" step="0.5" min="1" id="size_waist" name="size_waist" class="form-control" placeholder="cm" value="<?= e(old('size_waist')) ?>"></div>
                        <div class="form-group"><label class="form-label" for="size_length">Panjang Baju</label><input type="number" step="0.5" min="1" id="size_length" name="size_length" class="form-control" placeholder="cm" value="<?= e(old('size_length')) ?>"></div>
                        <div class="form-group"><label class="form-label" for="size_sleeve">Panjang Lengan</label><input type="number" step="0.5" min="1" id="size_sleeve" name="size_sleeve" class="form-control" placeholder="cm" value="<?= e(old('size_sleeve')) ?>"></div>
                        <div class="form-group"><label class="form-label" for="size_shoulder">Lebar Bahu</label><input type="number" step="0.5" min="1" id="size_shoulder" name="size_shoulder" class="form-control" placeholder="cm" value="<?= e(old('size_shoulder')) ?>"></div>
                        <div class="form-group"><label class="form-label" for="size_hips">Lingkar Pinggul</label><input type="number" step="0.5" min="1" id="size_hips" name="size_hips" class="form-control" placeholder="cm" value="<?= e(old('size_hips')) ?>"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="size_details">Catatan Ukuran Tambahan (opsional)</label>
                        <textarea id="size_details" name="size_details" class="form-control" rows="2" placeholder="Contoh: ukuran longgar, model potongan lurus..."><?= e(old('size_details')) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="notes">Detail Model / Bahan <span class="req">*</span></label>
                        <textarea id="notes" name="notes" class="form-control" rows="4" placeholder="Jelaskan model, bahan (bawa sendiri atau titip beli), warna, atau permintaan khusus..." required><?= e(old('notes')) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="preferred_date">Tanggal Selesai yang Diinginkan (opsional)</label>
                        <input type="date" id="preferred_date" name="preferred_date" class="form-control" value="<?= e(old('preferred_date')) ?>">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Kirim Pesanan</button>
                        <span class="form-hint" style="margin:0;">* Wajib diisi</span>
                    </div>
                </form>
            </div>

            <div class="order-side">
                <div class="info-side-card">
                    <h3>Cara Pemesanan</h3>
                    <div class="step-list">
                        <div class="step-item"><span class="step-num">1</span><p>Isi data, pilih satu atau beberapa layanan, dan lengkapi ukuran.</p></div>
                        <div class="step-item"><span class="step-num">2</span><p>Setelah terkirim, simpan kode pesanan dan lihat estimasi harga.</p></div>
                        <div class="step-item"><span class="step-num">3</span><p>Konfirmasi via WhatsApp atau datang langsung ke lokasi untuk ukur badan.</p></div>
                        <div class="step-item"><span class="step-num">4</span><p>Pantau progres lewat menu <strong>Cek Pesanan</strong> kapan saja.</p></div>
                    </div>
                </div>

                <div class="info-side-card">
                    <h3>Butuh bantuan?</h3>
                    <p style="margin-bottom: 18px;">Jika belum yakin dengan ukuran atau model, Anda bisa konsultasi lewat WhatsApp atau datang langsung ke lokasi kami.</p>
                    <div class="contact-list">
                        <div class="contact-list-item">
                            <div class="contact-list-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.15 12.81 19.79 19.79 0 0 1 1.08 4.16 2 2 0 0 1 3.06 2h3a2 2 0 0 1 2 1.72c.13 1 .37 1.98.72 2.92a2 2 0 0 1-.45 2.11L7.09 10a16 16 0 0 0 6.91 6.91l1.27-1.27a2 2 0 0 1 2.11-.45c.94.35 1.92.59 2.92.72A2 2 0 0 1 22 17.92Z"/></svg></div>
                            <div><span class="cl-label">WhatsApp</span><span class="cl-value"><?= e(app_config('phone')) ?></span></div>
                        </div>
                        <div class="contact-list-item">
                            <div class="contact-list-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
                            <div><span class="cl-label">Jam Operasional</span><span class="cl-value"><?= e(app_config('hours')) ?></span></div>
                        </div>
                        <div class="contact-list-item">
                            <div class="contact-list-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></div>
                            <div><span class="cl-label">Alamat</span><span class="cl-value"><?= e(app_config('address')) ?></span><a href="<?= e(app_config('maps_url')) ?>" target="_blank" rel="noopener" style="display:inline-block; margin-top:4px; font-size:13px; font-weight:600;">Buka di Google Maps</a></div>
                        </div>
                    </div>
                    <div style="margin-top: 20px;">
                        <a href="<?= e(whatsapp_link('Halo ' . app_config('name') . ', saya ingin konsultasi sebelum memesan jasa jahit.')) ?>" class="btn btn-wa btn-block" target="_blank" rel="noopener">Chat WhatsApp</a>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>
</section>

<?php if (!$successOrder): ?>
<script>
(function () {
    var prices = <?= json_encode(array_column($services, 'price', 'id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    var services = <?= json_encode(array_map(function ($s) { return ['id' => (string)$s['id'], 'name' => $s['name'], 'price' => (float)$s['price'], 'unit' => $s['unit']]; }, $services), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    var preselected = <?= json_encode($preselectedService) ?>;
    var container = document.getElementById('itemsContainer');
    var addBtn = document.getElementById('addItemBtn');
    var out = document.getElementById('estimateValue');
    var oldItems = <?= json_encode(is_array(old('items', [])) ? array_values(old('items', [])) : [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

    function formatRp(n) { return 'Rp ' + n.toLocaleString('id-ID'); }

    function optionsHtml(selected) {
        var html = '<option value="">-- Pilih layanan --</option>';
        services.forEach(function (s) {
            html += '<option value="' + s.id + '"' + (String(selected) === s.id ? ' selected' : '') + '>' + s.name + ' (' + formatRp(s.price) + ')</option>';
        });
        return html;
    }

    function updateEstimate() {
        var total = 0, valid = 0;
        container.querySelectorAll('.item-row').forEach(function (row) {
            var sid = row.querySelector('select[name$="[service_id]"]').value;
            var qty = parseInt(row.querySelector('input[name$="[quantity]"]').value, 10);
            if (prices[sid] !== undefined) {
                valid++;
                total += prices[sid] * (isNaN(qty) || qty < 1 ? 1 : qty);
            }
        });
        out.textContent = valid ? formatRp(total) + ' (' + valid + ' layanan)' : 'Pilih layanan untuk melihat estimasi';
    }

    function addRow(data) {
        data = data || {};
        var idx = container.querySelectorAll('.item-row').length;
        var row = document.createElement('div');
        row.className = 'item-row';
        row.innerHTML =
            '<div class="item-row-grid">' +
              '<div class="form-group"><label class="form-label">Layanan <span class="req">*</span></label>' +
                '<select name="items[' + idx + '][service_id]" class="form-control item-service">' + optionsHtml(data.service_id || (idx === 0 ? preselected : '')) + '</select></div>' +
              '<div class="form-group"><label class="form-label">Jumlah <span class="req">*</span></label>' +
                '<input type="number" name="items[' + idx + '][quantity]" class="form-control item-qty" min="1" max="500" value="' + (data.quantity || 1) + '" required></div>' +
              '<div class="form-group"><label class="form-label">Catatan item (opsional)</label>' +
                '<input type="text" name="items[' + idx + '][item_notes]" class="form-control" placeholder="Contoh: model kerah..." value="' + (data.item_notes || '').replace(/"/g, '&quot;') + '"></div>' +
              '<div class="item-remove-cell"><button type="button" class="btn btn-danger btn-xs remove-item" title="Hapus baris">Hapus</button></div>' +
            '</div>';
        container.appendChild(row);
        row.querySelector('.remove-item').addEventListener('click', function () {
            if (container.querySelectorAll('.item-row').length > 1) {
                row.remove();
                reindex();
                updateEstimate();
            }
        });
        row.querySelector('.item-service').addEventListener('change', updateEstimate);
        row.querySelector('.item-qty').addEventListener('input', updateEstimate);
        updateEstimate();
    }

    function reindex() {
        container.querySelectorAll('.item-row').forEach(function (row, i) {
            row.querySelectorAll('select, input').forEach(function (el) {
                el.name = el.name.replace(/items\[\d+\]/, 'items[' + i + ']');
            });
        });
    }

    if (oldItems.length) {
        oldItems.forEach(addRow);
    } else {
        addRow();
    }
    addBtn.addEventListener('click', function () { addRow(); });
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
