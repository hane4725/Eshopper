<?php
require_once __DIR__ . '/../../models/NguoiDungModel.php';

class QuanLyNguoiDungController {
    public function index() {
        $userModel = new NguoiDungModel();
        $dsTatCa = $userModel->layTatCaNguoiDung();

        $trangThaiFilter = $_GET['trang_thai'] ?? 'all';
        if (!in_array($trangThaiFilter, ['all', '1', '0'], true)) {
            $trangThaiFilter = 'all';
        }

        $countAll = count($dsTatCa);
        $countActive = 0;
        $countLocked = 0;
        foreach ($dsTatCa as $u) {
            if ((int)($u['TrangThai'] ?? 1) === 1) $countActive++;
            else $countLocked++;
        }

        if ($trangThaiFilter === '1') {
            $dsNguoiDung = array_values(array_filter($dsTatCa, function($u) {
                return (int)($u['TrangThai'] ?? 1) === 1;
            }));
        } elseif ($trangThaiFilter === '0') {
            $dsNguoiDung = array_values(array_filter($dsTatCa, function($u) {
                return (int)($u['TrangThai'] ?? 1) === 0;
            }));
        } else {
            $dsNguoiDung = $dsTatCa;
        }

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
        setFlash('success', 'Đã khóa tài khoản ' . $username . ' thành công!');
        redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
    }

    public function khoiPhuc() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu mở khóa không hợp lệ!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
        }

        $username = trim($_POST['user'] ?? '');
        $userModel = new NguoiDungModel();
        $target = $userModel->layThongTinUser($username);
        if (!$target) {
            setFlash('error', 'Không tìm thấy tài khoản cần mở khóa!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
        }

        if (!isSuperAdmin() && (int)$target['Quyen'] === ROLE_ADMIN) {
            setFlash('error', 'Chỉ Super Admin (Admin) mới có quyền mở khóa Quản trị viên khác!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
        }

        $userModel->moKhoaNguoiDung($username);
        setFlash('success', 'Đã mở khóa tài khoản ' . $username . ' thành công!');
        redirect(BASE_URL . '/admin/index.php?controller=QuanLyNguoiDung');
    }
}
