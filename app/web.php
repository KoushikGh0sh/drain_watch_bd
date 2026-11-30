<?php
declare(strict_types=1);

require __DIR__ . '/database.php';
require __DIR__ . '/reports.php';

session_start(['use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function field(string $key, int $max, bool $required = true): string
{
    $value = post($key);
    $length = preg_match_all('/./us', $value);
    if ($length === false || ($required && $value === '') || $length > $max) {
        throw new DomainException("Check the $key field (maximum $max characters).");
    }
    return $value;
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function go(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function options(array $choices, string $selected = ''): void
{
    foreach ($choices as $key => $name) {
        echo '<option value="' . e($key) . '"' . ((string) $key === $selected ? ' selected' : '') . '>' . e($name) . '</option>';
    }
}

function uploaded_photos(?array $files): array
{
    if ($files === null) {
        return [];
    }
    if (!is_array($files['error'] ?? null)) {
        throw new DomainException('Select up to five photos per report.');
    }
    $photos = [];
    foreach ($files['error'] as $key => $error) {
        if ($error !== UPLOAD_ERR_NO_FILE) {
            $photos[] = [
                'error' => $error,
                'size' => $files['size'][$key] ?? null,
                'tmp_name' => $files['tmp_name'][$key] ?? null,
            ];
        }
    }
    if (count($photos) > 5) {
        throw new DomainException('Select up to five photos per report.');
    }
    return $photos;
}

function store_image(array $file): string
{
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_int($file['size'] ?? null)
        || $file['size'] > 2 * 1024 * 1024 || !is_string($file['tmp_name'] ?? null)
        || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Upload a JPEG or PNG image up to 2 MB.');
    }
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($extensions[$type]) || !getimagesize($file['tmp_name'])) {
        throw new DomainException('Upload a valid JPEG or PNG image.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$type];
    $directory = __DIR__ . '/../storage/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create upload directory.');
    }
    if (!move_uploaded_file($file['tmp_name'], "$directory/$name")) {
        throw new RuntimeException('Unable to store image.');
    }
    return $name;
}

function remove_report_files(array $images): void
{
    foreach ($images as $name) {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png)$/D', $name)) {
            continue;
        }
        $path = __DIR__ . '/../storage/uploads/' . $name;
        if (is_file($path) && !@unlink($path)) {
            error_log('Could not remove an unused report photo: ' . $name);
        }
    }
}

