<?php
// Helper functions

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    start_session();
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(419);
        exit('Invalid CSRF token.');
    }
}

function flash_set(string $type, string $message): void
{
    start_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    start_session();
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function upload_image(array $file): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed with error code ' . $file['error']);
    }

    $maxSize = 2 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        throw new RuntimeException('Image must be 2MB or smaller.');
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        throw new RuntimeException('File is not a valid image.');
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $ext = $allowed[$info['mime']] ?? null;
    if ($ext === null) {
        throw new RuntimeException('Only JPG, PNG, GIF, and WebP images are allowed.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }

    $name = uniqid('proj_', true) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Failed to save the uploaded image.');
    }

    return $name;
}

function remove_image(?string $filename): void
{
    if ($filename && is_file(UPLOAD_DIR . '/' . basename($filename))) {
        unlink(UPLOAD_DIR . '/' . basename($filename));
    }
}

function get_setting(string $key): ?string
{
    $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? null : (string) $value;
}

function set_setting(string $key, ?string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         AS new ON DUPLICATE KEY UPDATE setting_value = new.setting_value'
    );
    $stmt->execute([$key, $value]);
}

function upload_cv(array $file): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed with error code ' . $file['error']);
    }

    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        throw new RuntimeException('PDF must be 5MB or smaller.');
    }

    if (!is_readable($file['tmp_name'])) {
        throw new RuntimeException('Could not read the uploaded file.');
    }
    $handle = fopen($file['tmp_name'], 'rb');
    $head = $handle ? (string) fread($handle, 5) : '';
    if ($handle) {
        fclose($handle);
    }
    if ($head !== '%PDF-') {
        throw new RuntimeException('Only PDF files are allowed.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    $name = uniqid('cv_', true) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Failed to save the PDF.');
    }
    return $name;
}

function record_pageview(): void
{
    if (function_exists('is_logged_in') && is_logged_in()) {
        return;
    }
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('/(bot|crawler|spider|curl|wget|python|headless|java\/|facebookexternalhit|twitterbot|slurp|bingpreview|whatsapp)/i', $ua)) {
        return;
    }
    $path = strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?');
    if ($path === false || $path === '') {
        $path = '/';
    }
    $stmt = db()->prepare(
        'INSERT INTO page_views (view_date, path, views) VALUES (CURDATE(), ?, 1)
         ON DUPLICATE KEY UPDATE views = views + 1'
    );
    $stmt->execute([$path]);
}
