<?php
/**
 * Điểm điều hướng trung tâm phía Quản trị (Admin Front Controller)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/NguoiDungModel.php';

// Kiểm tra đã đăng nhập chưa
if (!isset($_SESSION['User'])) {
    setFlash('warning', 'Vui lòng đăng nhập với tư cách Quản trị viên để truy cập trang này!');
    redirect(BASE_URL . '/index.php?controller=DangNhap');
}

// Đồng bộ quyền mới nhất từ CSDL theo thời gian thực (tránh giữ quyền cũ khi bị hạ quyền/xóa)
$authUserModel = new NguoiDungModel();
$freshAccount = $authUserModel->layThongTinUser($_SESSION['User']);
if (!$freshAccount || (int)($freshAccount['TrangThai'] ?? 1) !== 1) {
    unset($_SESSION['User'], $_SESSION['Quyen']);
    setFlash('error', 'Tài khoản của bạn không còn tồn tại hoặc đã bị khóa!');
    redirect(BASE_URL . '/index.php?controller=DangNhap');
}
$_SESSION['Quyen'] = (int)$freshAccount['Quyen'];

// Kiểm tra quyền truy cập khu vực Admin / Nhân viên
if ($_SESSION['Quyen'] !== ROLE_ADMIN && $_SESSION['Quyen'] !== ROLE_STAFF) {
    setFlash('error', 'Bạn không có quyền truy cập trang quản trị!');
    redirect(BASE_URL . '/index.php?controller=TrangChu');
}

$controllerName = isset($_GET['controller']) ? ucfirst(trim($_GET['controller'])) : 'BangDieuKhien';
$actionName = isset($_GET['action']) ? trim($_GET['action']) : 'index';

// Danh sách các Controller hợp lệ trong Admin
$allowedControllers = [
    'BangDieuKhien',
    'QuanLySanPham',
    'QuanLyDanhMuc',
    'QuanLyHang',
    'QuanLyDonHang',
    'QuanLyNguoiDung',
    'QuanLyKho'
];

if (!in_array($controllerName, $allowedControllers)) {
    $controllerName = 'BangDieuKhien';
}

// Kiểm tra phân quyền tập trung qua canAccessAdmin()
if (!canAccessAdmin($controllerName, $actionName)) {
    setFlash('error', 'Bạn không có quyền truy cập chức năng này!');
    redirect(BASE_URL . '/admin/index.php');
}

$controllerFile = __DIR__ . '/controllers/' . $controllerName . 'Controller.php';

if (file_exists($controllerFile)) {
    require_once $controllerFile;
    $className = $controllerName . 'Controller';
    if (class_exists($className)) {
        $controllerInstance = new $className();
        if (method_exists($controllerInstance, $actionName)) {
            $controllerInstance->$actionName();
        } else {
            $controllerInstance->index();
        }
    } else {
        die("Không tìm thấy class controller: " . htmlspecialchars($className));
    }
} else {
    die("Không tìm thấy file controller: " . htmlspecialchars($controllerFile));
}
