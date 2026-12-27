<?php
/**
 * Migrasi aman untuk database yang sudah ter-import dari versi sebelumnya.
 * Bisa dijalankan berkali-kali (idempotent), tidak menghapus data lama.
 * Akses: http://localhost/ahmadtaylor/migrate.php
 */
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/html; charset=utf-8');
$pdo = db();
$log = [];

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

$newOrderColumns = [
    'size_chest'      => "varchar(30) DEFAULT NULL AFTER `size_details`",
    'size_waist'      => "varchar(30) DEFAULT NULL AFTER `size_chest`",
    'size_length'     => "varchar(30) DEFAULT NULL AFTER `size_waist`",
    'size_sleeve'     => "varchar(30) DEFAULT NULL AFTER `size_length`",
    'size_shoulder'   => "varchar(30) DEFAULT NULL AFTER `size_sleeve`",
    'size_hips'       => "varchar(30) DEFAULT NULL AFTER `size_shoulder`",
    'estimated_total' => "decimal(12,2) DEFAULT NULL AFTER `size_hips`",
    'dp_amount'       => "decimal(12,2) NOT NULL DEFAULT 0 AFTER `estimated_total`",
    'payment_status'  => "enum('Belum Bayar','DP Dibayar','Lunas') NOT NULL DEFAULT 'Belum Bayar' AFTER `dp_amount`",
    'payment_note'    => "text AFTER `payment_status`",
    'promised_date'   => "date DEFAULT NULL AFTER `preferred_date`",
];

foreach ($newOrderColumns as $col => $definition) {
    if (!column_exists($pdo, 'orders', $col)) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `{$col}` {$definition}");
        $log[] = "Kolom orders.{$col} ditambahkan";
    }
}

// Pastikan enum status mendukung "Sudah Diambil"
$pdo->exec("ALTER TABLE `orders` MODIFY COLUMN `status` enum('Menunggu Konfirmasi','Diproses','Selesai','Sudah Diambil','Dibatalkan') NOT NULL DEFAULT 'Menunggu Konfirmasi'");
$log[] = 'Enum status orders diperbarui (Sudah Diambil)';

// Tabel baru
$newTables = [
    'settings' => "CREATE TABLE IF NOT EXISTS `settings` (`setting_key` varchar(60) NOT NULL, `setting_value` text, PRIMARY KEY (`setting_key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    'order_items' => "CREATE TABLE IF NOT EXISTS `order_items` (
        `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
        `order_id` int UNSIGNED NOT NULL,
        `service_id` int UNSIGNED DEFAULT NULL,
        `service_name` varchar(120) NOT NULL,
        `quantity` int NOT NULL DEFAULT 1,
        `unit_price` decimal(12,2) NOT NULL DEFAULT 0,
        `item_notes` text,
        PRIMARY KEY (`id`), KEY `order_id` (`order_id`), KEY `service_id` (`service_id`),
        CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_items_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    'order_logs' => "CREATE TABLE IF NOT EXISTS `order_logs` (
        `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
        `order_id` int UNSIGNED NOT NULL,
        `changed_by` varchar(100) NOT NULL DEFAULT 'Admin',
        `action` varchar(60) NOT NULL,
        `old_value` text, `new_value` text,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`), KEY `order_id` (`order_id`),
        CONSTRAINT `fk_logs_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    'wa_notifications' => "CREATE TABLE IF NOT EXISTS `wa_notifications` (
        `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
        `order_id` int UNSIGNED DEFAULT NULL,
        `phone` varchar(30) NOT NULL,
        `message` text,
        `status` enum('Terkirim','Gagal') NOT NULL DEFAULT 'Gagal',
        `response` text,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`), KEY `order_id` (`order_id`),
        CONSTRAINT `fk_wa_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($newTables as $name => $sql) {
    if (!table_exists($pdo, $name)) {
        $pdo->exec($sql);
        $log[] = "Tabel {$name} dibuat";
    }
}

// Isi pengaturan default jika belum ada (tidak menimpa pengaturan yang sudah diubah admin)
$defaultSettings = [
    'name' => 'Ahmad Taylor',
    'tagline' => 'Jahitan Rapi, Pas di Badan, Tepat Waktu',
    'description' => 'Ahmad Taylor melayani jasa jahit pakaian pria dan wanita dengan hasil rapi, ukuran pas, dan pengerjaan tepat waktu.',
    'address' => 'Jl. Contoh No. 123, Kota Anda',
    'maps_url' => 'https://www.google.com/maps/search/?api=1&query=Jl.+Contoh+No.+123+Kota+Anda',
    'phone' => '0822-5987-1005',
    'whatsapp' => '6282259871005',
    'email' => 'ahmadtaylor@example.com',
    'hours' => 'Senin - Sabtu, 08.00 - 17.00',
    'instagram' => '@ahmadtaylor',
    'about' => 'Ahmad Taylor adalah usaha jasa jahit yang berfokus pada kualitas jahitan, kerapian detail, dan kenyamanan pakaian. Kami melayani pembuatan pakaian baru maupun permak dengan konsultasi model dan ukuran agar hasil akhir sesuai kebutuhan Anda.',
    'wa_gateway_provider' => 'none',
    'wa_gateway_url' => '',
    'wa_gateway_token' => '',
    'wa_auto_notify' => '0',
];
$stmt = $pdo->prepare("INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?)");
foreach ($defaultSettings as $key => $value) {
    $stmt->execute([$key, $value]);
}
$log[] = 'Pengaturan default dipastikan ada';

// Isi contoh gambar katalog bila masih kosong
$samples = [
    'Kemeja Formal Pria' => 'sample-kemeja.svg',
    'Kebaya Modern' => 'sample-kebaya.svg',
    'Gamis Elegan' => 'sample-gamis.svg',
    'Celana Bahan Kantor' => 'sample-celana.svg',
    'Seragam Komunitas' => 'sample-seragam.svg',
    'Blouse Wanita' => 'sample-blouse.svg',
];
$update = $pdo->prepare("UPDATE `catalog` SET `image` = ? WHERE `title` = ? AND (`image` IS NULL OR `image` = '')");
foreach ($samples as $title => $img) {
    $update->execute([$img, $title]);
}
$log[] = 'Gambar contoh katalog dipastikan ada';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Migrasi Database - <?= e(app_config('name')) ?></title>
<link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body class="login-page">
<div class="login-card" style="width:min(620px,100%);">
    <div class="login-brand">
        <div class="brand-mark">AT</div>
        <h1>Migrasi Database Berhasil</h1>
        <p>Semua pembaruan struktur diterapkan tanpa menghapus data lama.</p>
    </div>
    <ul class="check-list" style="margin-bottom:24px;">
        <?php foreach ($log as $item): ?>
            <li><span class="check-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg></span><span><?= e($item) ?></span></li>
        <?php endforeach; ?>
    </ul>
    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-primary btn-block">Buka Website</a>
    <div class="login-footer"><a href="<?= e(base_url('admin/pengaturan.php')) ?>">Lanjut ke Pengaturan Usaha</a></div>
</div>
</body>
</html>
