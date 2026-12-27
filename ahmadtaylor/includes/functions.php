<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_PATH', dirname(__DIR__));

$appConfig = require BASE_PATH . '/config/app.php';

function app_config(string $key = null, $default = null)
{
    global $appConfig;
    static $dbSettings = null;

    if ($dbSettings === null) {
        $dbSettings = [];
        try {
            $rows = db()->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
            if (is_array($rows)) {
                $dbSettings = $rows;
            }
        } catch (Throwable $e) {
            $dbSettings = [];
        }
    }

    $config = array_merge($appConfig, $dbSettings);
    if ($key === null) {
        return $config;
    }
    return $config[$key] ?? $default;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require BASE_PATH . '/config/database.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['dbname'],
        $config['charset']
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $config['username'], $config['password'], $options);
    } catch (PDOException $e) {
        // Tampilkan pesan ramah saat koneksi gagal
        http_response_code(500);
        $message = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>Koneksi Database Gagal</title>';
        echo '<style>body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f6f7f9;color:#1f2937;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}.card{background:#fff;max-width:720px;width:100%;padding:32px;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,.06)}h1{margin:0 0 12px;font-size:1.5rem;color:#b91c1c}p{line-height:1.7;margin:0 0 12px}code{background:#f3f4f6;padding:2px 6px;border-radius:6px}pre{white-space:pre-wrap;background:#f9fafb;padding:12px;border-radius:8px;border:1px solid #e5e7eb}</style></head><body>';
        echo '<div class="card"><h1>Koneksi database gagal</h1>';
        echo '<p>Pastikan MySQL aktif dan database sudah di-import dari file <code>database.sql</code>.</p>';
        echo '<p>Periksa pengaturan di <code>config/database.php</code>.</p>';
        echo '<p><strong>Detail error:</strong></p><pre>' . $message . '</pre></div></body></html>';
        exit;
    }

    return $pdo;
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = str_replace('\\', '/', dirname($script));
    if (basename($dir) === 'admin') {
        $dir = dirname($dir);
    }
    $dir = rtrim($dir, '/');
    if ($dir === '.' || $dir === '/' || $dir === '\\') {
        $dir = '';
    }
    $path = '/' . ltrim($path, '/');
    return $dir . ($path === '/' ? '/' : $path);
}

function asset_url(string $path): string
{
    return base_url('assets/' . ltrim($path, '/'));
}

function upload_url(?string $filename): string
{
    if (!$filename) {
        return '';
    }
    return base_url('uploads/catalog/' . ltrim($filename, '/'));
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function old(string $key, $default = '')
{
    return $_POST[$key] ?? $default;
}

function format_rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function whatsapp_link(string $message = ''): string
{
    $number = preg_replace('/[^0-9]/', '', (string) app_config('whatsapp'));
    $url = 'https://wa.me/' . $number;
    if ($message !== '') {
        $url .= '?text=' . rawurlencode($message);
    }
    return $url;
}

function generate_order_code(): string
{
    return 'AT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_logged_in()) {
        redirect(base_url('admin/login.php'));
    }
}

function current_admin_name(): string
{
    return $_SESSION['admin_name'] ?? 'Admin';
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Menunggu Konfirmasi' => 'badge-warning',
        'Diproses' => 'badge-info',
        'Selesai' => 'badge-success',
        'Sudah Diambil' => 'badge-done',
        'Dibatalkan' => 'badge-danger',
        default => 'badge-muted',
    };
}

function payment_badge_class(string $status): string
{
    return match ($status) {
        'Lunas' => 'badge-success',
        'DP Dibayar' => 'badge-info',
        default => 'badge-warning',
    };
}

function order_status_steps(): array
{
    return ['Menunggu Konfirmasi', 'Diproses', 'Selesai', 'Sudah Diambil'];
}

function get_order_items(PDO $pdo, int $orderId): array
{
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
    $stmt->execute([$orderId]);
    $items = $stmt->fetchAll();
    if (!empty($items)) {
        return $items;
    }
    // Fallback untuk pesanan lama sebelum fitur multi-item
    $stmt = $pdo->prepare("SELECT service_id, service_name, quantity, estimated_total FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $legacy = $stmt->fetch();
    if (!$legacy) return [];
    return [[
        'service_id' => $legacy['service_id'],
        'service_name' => $legacy['service_name'] ?: '-',
        'quantity' => $legacy['quantity'],
        'unit_price' => $legacy['estimated_total'] ? ((float)$legacy['estimated_total'] / max(1, (int)$legacy['quantity'])) : 0,
        'item_notes' => null,
    ]];
}

function format_size_summary(array $order): string
{
    $labels = [
        'size_chest' => 'Dada',
        'size_waist' => 'Pinggang',
        'size_length' => 'Panjang',
        'size_sleeve' => 'Lengan',
        'size_shoulder' => 'Bahu',
        'size_hips' => 'Pinggul',
    ];
    $parts = [];
    foreach ($labels as $col => $label) {
        if (!empty($order[$col])) {
            $parts[] = $label . ' ' . $order[$col] . ' cm';
        }
    }
    return implode(' • ', $parts);
}

function payment_remaining(array $order): float
{
    $total = (float) ($order['estimated_total'] ?? 0);
    if (($order['payment_status'] ?? '') === 'Lunas') {
        return 0.0;
    }
    $paid = (float) ($order['dp_amount'] ?? 0);
    return max(0, $total - $paid);
}

function log_order_change(PDO $pdo, int $orderId, string $action, $oldValue = null, $newValue = null): void
{
    $stmt = $pdo->prepare("INSERT INTO order_logs (order_id, changed_by, action, old_value, new_value) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $orderId,
        current_admin_name(),
        $action,
        $oldValue === null ? null : (string) $oldValue,
        $newValue === null ? null : (string) $newValue,
    ]);
}

function send_whatsapp_notification(?int $orderId, string $phone, string $message): array
{
    $provider = (string) app_config('wa_gateway_provider', 'none');
    $auto = (string) app_config('wa_auto_notify', '0');
    if ($provider === 'none' || $auto !== '1') {
        return ['sent' => false, 'reason' => 'Notifikasi otomatis belum aktif'];
    }

    $target = preg_replace('/[^0-9]/', '', $phone);
    if ($target === '') {
        return ['sent' => false, 'reason' => 'Nomor tujuan tidak valid'];
    }
    if (strpos($target, '0') === 0) {
        $target = '62' . substr($target, 1);
    }

    $responseBody = '';
    $httpCode = 0;
    $error = '';

    if ($provider === 'fonnte') {
        $token = (string) app_config('wa_gateway_token', '');
        if ($token === '') {
            return ['sent' => false, 'reason' => 'Token Fonnte belum diisi'];
        }
        $ch = curl_init('https://api.fonnte.com/send');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Authorization: ' . $token],
            CURLOPT_POSTFIELDS => http_build_query(['target' => $target, 'message' => $message]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
        ]);
        $responseBody = (string) curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        // Custom webhook: menerima JSON {phone, message, token}
        $url = (string) app_config('wa_gateway_url', '');
        if ($url === '') {
            return ['sent' => false, 'reason' => 'URL gateway belum diisi'];
        }
        $ch = curl_init($url);
        $payload = json_encode([
            'phone' => $target,
            'message' => $message,
            'token' => (string) app_config('wa_gateway_token', ''),
        ], JSON_UNESCAPED_UNICODE);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
        ]);
        $responseBody = (string) curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    }

    $ok = ($error === '' && $httpCode >= 200 && $httpCode < 300 && stripos($responseBody, '"error":true') === false);

    try {
        $stmt = db()->prepare("INSERT INTO wa_notifications (order_id, phone, message, status, response) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$orderId, $target, $message, $ok ? 'Terkirim' : 'Gagal', mb_substr($responseBody ?: $error, 0, 1000)]);
    } catch (Throwable $e) {
        // Abaikan bila log gagal
    }

    return ['sent' => $ok, 'reason' => $ok ? 'Terkirim via gateway' : ($error ?: 'Respons gateway: ' . mb_substr($responseBody, 0, 200))];
}

function sanitize_filename(string $name): string
{
    $name = preg_replace('/[^A-Za-z0-9_\-.]/', '_', $name);
    return trim((string) $name, '_');
}

function upload_catalog_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah gambar.'];
    }

    $maxSize = 2 * 1024 * 1024; // 2MB
    if (($file['size'] ?? 0) > $maxSize) {
        return ['ok' => false, 'error' => 'Ukuran gambar maksimal 2MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Format gambar harus JPG, PNG, atau WebP.'];
    }

    $filename = 'catalog_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destDir = BASE_PATH . '/uploads/catalog';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0777, true);
    }
    $dest = $destDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan gambar.'];
    }

    return ['ok' => true, 'filename' => $filename];
}

function delete_catalog_image(?string $filename): void
{
    if (!$filename) return;
    $path = BASE_PATH . '/uploads/catalog/' . basename($filename);
    if (is_file($path)) {
        @unlink($path);
    }
}
