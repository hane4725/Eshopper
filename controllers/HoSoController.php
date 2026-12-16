<?php
require_once __DIR__ . '/../models/NguoiDungModel.php';

class HoSoController {
    public function index() {
        if (!isset($_SESSION['User'])) {
            setFlash('warning', 'Vui lòng đăng nhập để xem hồ sơ cá nhân!');
            redirect(BASE_URL . '/index.php?controller=DangNhap');
        }

        $userModel = new NguoiDungModel();
        $userInfo = $userModel->layThongTinUser($_SESSION['User']);
        if (!$userInfo) {
            setFlash('error', 'Không tìm thấy thông tin tài khoản!');
            redirect(BASE_URL . '/index.php');
        }

        $pageTitle = "Hồ Sơ Cá Nhân";
        require_once __DIR__ . '/../views/ho-so.php';
    }

    public function capNhat() {
        if (!isset($_SESSION['User'])) redirect(BASE_URL . '/index.php?controller=DangNhap');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
            redirect(BASE_URL . '/index.php?controller=HoSo');
        }

        $hoTen = trim($_POST['hoTen'] ?? '');
        $sdt = trim($_POST['sdt'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $diaChi = trim($_POST['diaChi'] ?? '');

        if (empty($hoTen) || empty($sdt) || empty($email)) {
            setFlash('error', 'Họ tên, Số điện thoại và Email không được để trống!');
            redirect(BASE_URL . '/index.php?controller=HoSo');
        }
        if (!preg_match('/^0[0-9]{9}$/', $sdt)) {
            setFlash('error', 'Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0!');
            redirect(BASE_URL . '/index.php?controller=HoSo');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Định dạng Email không hợp lệ!');
            redirect(BASE_URL . '/index.php?controller=HoSo');
        }

        $userModel = new NguoiDungModel();
        try {
            $userModel->capNhatHoSo($_SESSION['User'], $hoTen, $sdt, $email, $diaChi);
            setFlash('success', 'Cập nhật thông tin cá nhân thành công!');
        } catch (Exception $e) {
            setFlash('error', $e->getMessage());
        }
        redirect(BASE_URL . '/index.php?controller=HoSo');
    }

    public function doiMatKhau() {
        if (!isset($_SESSION['User'])) redirect(BASE_URL . '/index.php?controller=DangNhap');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
            redirect(BASE_URL . '/index.php?controller=HoSo');
        }

        $matKhauCu = $_POST['matKhauCu'] ?? '';
        $matKhauMoi = $_POST['matKhauMoi'] ?? '';
        $xacNhan = $_POST['xacNhanMatKhau'] ?? '';

        if (empty($matKhauCu) || empty($matKhauMoi) || empty($xacNhan)) {
            setFlash('error', 'Vui lòng nhập đầy đủ các trường mật khẩu!');
            redirect(BASE_URL . '/index.php?controller=HoSo');
        }
        if (strlen($matKhauMoi) < 6) {
            setFlash('error', 'Mật khẩu mới phải có ít nhất 6 ký tự!');
            redirect(BASE_URL . '/index.php?controller=HoSo');
        }
        if ($matKhauMoi !== $xacNhan) {
            setFlash('error', 'Mật khẩu xác nhận không khớp!');
            redirect(BASE_URL . '/index.php?controller=HoSo');
        }

        $userModel = new NguoiDungModel();
        try {
            $userModel->doiMatKhau($_SESSION['User'], strtoupper(md5($matKhauCu)), strtoupper(md5($matKhauMoi)));
            setFlash('success', 'Đổi mật khẩu thành công!');
        } catch (Exception $e) {
            setFlash('error', $e->getMessage());
        }
        redirect(BASE_URL . '/index.php?controller=HoSo');
    }
}
