<?php
require_once __DIR__ . '/../../models/NguoiDungModel.php';

class QuanLyNguoiDungController {
    public function index() {
        $userModel = new NguoiDungModel();
        $dsNguoiDung = $userModel->layTatCaNguoiDung();
        $pageTitle = "Quản Lý Người Dùng";
        require_once __DIR__ . '/../views/danh-sach-nguoi-dung.php';
    }

    public function capNhatQuyen() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
            }
            $username = trim($_POST['username'] ?? '');
            $quyenMoi = isset($_POST['quyen']) ? (int)$_POST['quyen'] : ROLE_CUSTOMER;

            if (!in_array($quyenMoi, [ROLE_ADMIN, ROLE_CUSTOMER, ROLE_STAFF], true)) {
                setFlash('error', 'Quyền được chọn không hợp lệ!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
            }

            if (isSuperAdmin($username)) {
                setFlash('error', 'Không thể thay đổi quyền của tài khoản Super Admin gốc!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
            }

            if (strcasecmp($username, $_SESSION['User'] ?? '') === 0) {
                setFlash('error', 'Không thể tự thay đổi quyền của chính mình!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
            }

            $userModel = new NguoiDungModel();
            $target = $userModel->layThongTinUser($username);
            if (!$target) {
                setFlash('error', 'Không tìm thấy tài khoản cần cập nhật!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
            }

            if (!isSuperAdmin()) {
                if ($quyenMoi === ROLE_ADMIN) {
                    setFlash('error', 'Chỉ Super Admin (Admin) mới có quyền cấp quyền Quản trị viên!');
                    redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
                }
                if ((int)$target['Quyen'] === ROLE_ADMIN) {
                    setFlash('error', 'Chỉ Super Admin (Admin) mới có quyền thay đổi quyền của Quản trị viên khác!');
                    redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
                }
            }

            $userModel->capNhatQuyen($username, $quyenMoi);
            setFlash('success', 'Cập nhật phân quyền cho tài khoản ' . $username . ' thành công!');
        }
        redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
    }

    public function xoa() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu xóa không hợp lệ!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
        }

        $username = trim($_POST['user'] ?? '');
        if (isSuperAdmin($username)) {
            setFlash('error', 'Không thể xóa tài khoản Super Admin gốc!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
        }

        if (strcasecmp($username, $_SESSION['User'] ?? '') === 0) {
            setFlash('error', 'Không thể tự xóa tài khoản của chính mình!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
        }

        $userModel = new NguoiDungModel();
        $target = $userModel->layThongTinUser($username);
        if (!$target) {
            setFlash('error', 'Không tìm thấy tài khoản cần xóa!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
        }

        if (!isSuperAdmin() && (int)$target['Quyen'] === ROLE_ADMIN) {
            setFlash('error', 'Chỉ Super Admin (Admin) mới có quyền xóa Quản trị viên khác!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
        }

        $userModel->xoaNguoiDung($username);
        setFlash('success', 'Đã xóa tài khoản ' . $username . ' thành công!');
        redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
    }
}
