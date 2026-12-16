<?php
require_once __DIR__ . '/../../models/HangSanXuatModel.php';

class QuanLyHangController {
    public function index() {
        $hangModel = new HangSanXuatModel();
        $dsHangAll = $hangModel->layTatCaHang(false);

        $trangThaiFilter = $_GET['trang_thai'] ?? 'all';
        if (!in_array($trangThaiFilter, ['all', '1', '0'], true)) {
            $trangThaiFilter = 'all';
        }

        $countAll = count($dsHangAll);
        $countActive = 0;
        $countHidden = 0;
        foreach ($dsHangAll as $h) {
            if ((int)($h['TrangThai'] ?? 1) === 1) $countActive++;
            else $countHidden++;
        }

        if ($trangThaiFilter === '1') {
            $dsHang = array_values(array_filter($dsHangAll, function($h) {
                return (int)($h['TrangThai'] ?? 1) === 1;
            }));
        } elseif ($trangThaiFilter === '0') {
            $dsHang = array_values(array_filter($dsHangAll, function($h) {
                return (int)($h['TrangThai'] ?? 1) === 0;
            }));
        } else {
            $dsHang = $dsHangAll;
        }

        $pageTitle = "Quản Lý Hãng Sản Xuất";
        require_once __DIR__ . '/../views/danh-sach-hang.php';
    }

    public function them() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang&action=them');
            }
            $tenHang = trim($_POST['tenHang'] ?? '');
            if (empty($tenHang)) {
                setFlash('error', 'Tên hãng không được để trống!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang&action=them');
            }

            $hangModel = new HangSanXuatModel();
            $hangModel->themHang($tenHang);
            setFlash('success', 'Thêm hãng sản xuất thành công!');
            if ((int)$_SESSION['Quyen'] === 2) {
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang&action=them');
            }
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang');
        }

        $pageTitle = "Thêm Hãng Sản Xuất";
        require_once __DIR__ . '/../views/them-hang.php';
    }

    public function sua() {
        $id = isset($_GET['nId']) ? (int)$_GET['nId'] : 0;
        $hangModel = new HangSanXuatModel();
        $hang = $hangModel->layChiTietHang($id);

        if (!$hang) {
            setFlash('error', 'Không tìm thấy hãng!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang&action=sua&nId=' . $id);
            }
            $tenHang = trim($_POST['tenHang'] ?? '');
            if (empty($tenHang)) {
                setFlash('error', 'Tên hãng không được để trống!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang&action=sua&nId=' . $id);
            }

            $hangModel->suaHang($id, $tenHang);
            setFlash('success', 'Cập nhật hãng thành công!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang');
        }

        $pageTitle = "Sửa Hãng Sản Xuất #" . $id;
        require_once __DIR__ . '/../views/sua-hang.php';
    }

    public function xoa() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu không hợp lệ!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang');
        }

        $id = isset($_POST['nId']) ? (int)$_POST['nId'] : 0;
        $hangModel = new HangSanXuatModel();
        $hangModel->xoaHang($id);
        setFlash('success', 'Đã ẩn hãng sản xuất thành công!');
        redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang');
    }

    public function khoiPhuc() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu không hợp lệ!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang');
        }

        $id = isset($_POST['nId']) ? (int)$_POST['nId'] : 0;
        $hangModel = new HangSanXuatModel();
        $hangModel->khoiPhucHang($id);
        setFlash('success', 'Đã khôi phục hãng sản xuất thành công!');
        redirect(BASE_URL . '/admin/index.php?controller=QuanLyHang');
    }
}
