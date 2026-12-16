<?php
/**
 * Cấu hình đường dẫn và hằng số toàn cục
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Định nghĩa đường dẫn thư mục gốc
define('ROOT_PATH', dirname(__DIR__));

// Tự động nhận diện Base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$scriptDir = isset($_SERVER['SCRIPT_NAME']) ? dirname($_SERVER['SCRIPT_NAME']) : '';
$baseUrl = rtrim($protocol . $host . str_replace('\\', '/', $scriptDir), '/');

if (substr($baseUrl, -6) === '/admin') {
    $baseUrl = substr($baseUrl, 0, -6);
}

define('BASE_URL', $baseUrl);

/**
 * Hàm hỗ trợ chuyển hướng
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Hàm hiển thị thông báo flash
 */
function setFlash($key, $message) {
    $_SESSION['flash_' . $key] = $message;
}

function getFlash($key) {
    if (isset($_SESSION['flash_' . $key])) {
        $msg = $_SESSION['flash_' . $key];
        unset($_SESSION['flash_' . $key]);
        return $msg;
    }
    return null;
}

/**
 * Bảo vệ CSRF (Cross-Site Request Forgery)
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Kiểm tra file ảnh tải lên (dung lượng, đuôi whitelist, nội dung ảnh thật)
 */
function validate_image_upload($file, $maxSizeMB = 5) {
    if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Tải file thất bại!'];
    }

    $maxBytes = $maxSizeMB * 1024 * 1024;
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Dung lượng ảnh không hợp lệ (tối đa ' . $maxSizeMB . 'MB)!'];
    }

    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo(basename($file['name']), PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Chỉ cho phép tải lên file ảnh (.jpg, .jpeg, .png, .gif, .webp)!'];
    }

    $imgInfo = @getimagesize($file['tmp_name']);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if ($imgInfo === false || !in_array($imgInfo['mime'] ?? '', $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'File tải lên không phải là hình ảnh hợp lệ!'];
    }

 return ['ok' => true, 'ext' => $ext];
}

/**
 * Hằng số vai trò & Hàm kiểm tra phân quyền tập trung (Single Source of Truth)
 */
define('ROLE_ADMIN', 0);
define('ROLE_CUSTOMER', 1);
define('ROLE_STAFF', 2);
define('SUPER_ADMIN_USER', 'Admin');

function isSuperAdmin($username = null) {
    $u = ($username === null) ? ($_SESSION['User'] ?? '') : $username;
    return is_string($u) && strcasecmp(trim($u), SUPER_ADMIN_USER) === 0;
}

function canAccessAdmin($controller, $action = 'index') {
    if (!isset($_SESSION['User']) || !isset($_SESSION['Quyen'])) {
        return false;
    }
    $role = (int)$_SESSION['Quyen'];
    if ($role === ROLE_ADMIN) {
        return true;
    }
    if ($role === ROLE_STAFF) {
        $staffPermissions = [
            'BangDieuKhien' => ['index'],
            'QuanLySanPham' => ['index', 'them'],
            'QuanLyDanhMuc' => ['index', 'them'],
            'QuanLyHang'    => ['them'],
            'QuanLyDonHang' => ['index', 'chiTiet'],
            'QuanLyKho'     => ['index', 'lapPhieu', 'chiTiet'],
        ];
        return in_array($action, $staffPermissions[$controller] ?? [], true);
    }
    return false;
}
