<?php
require_once __DIR__ . '/../models/GioHangModel.php';
require_once __DIR__ . '/../models/SanPhamModel.php';

class GioHangController {
    private function layGioHangGuest() {
        $guestCart = $_SESSION['guest_cart'] ?? [];
        if (empty($guestCart) || !is_array($guestCart)) return [];
        $sanPhamModel = new SanPhamModel();
        $ds = [];
        foreach ($guestCart as $pid => $qty) {
            $sp = $sanPhamModel->layChiTietSanPham((int)$pid);
            if ($sp && (int)$qty > 0) {
                $ds[] = [
                    'ProductID' => (int)$sp['ProductID'],
                    'TenSanPham' => $sp['TenSanPham'],
                    'HinhAnh' => $sp['HinhAnh'],
                    'Gia' => (float)$sp['Gia'],
                    'SoLuong' => (int)$qty,
                    'SoLuongTon' => (int)$sp['SoLuongTon'],
                    'ThanhTien' => (float)$sp['Gia'] * (int)$qty
                ];
            }
        }
        return $ds;
    }

    public function index() {
        if (isset($_SESSION['User'])) {
            $gioHangModel = new GioHangModel();
            $dsGioHang = $gioHangModel->layGioHang($_SESSION['User']);
        } else {
            $dsGioHang = $this->layGioHangGuest();
        }

        $tongTien = 0;
        foreach ($dsGioHang as $item) {
            $tongTien += (float)$item['ThanhTien'];
        }

        $pageTitle = "Giỏ Hàng Của Bạn";
        require_once __DIR__ . '/../views/gio-hang.php';
    }

    private function laySoLuongTrongGio($gioHangModel, $username, $pid) {
        $dsGioHang = $gioHangModel->layGioHang($username);
        foreach ($dsGioHang as $item) {
            if ((int)$item['ProductID'] === $pid) {
                return (int)$item['SoLuong'];
            }
        }
        return 0;
    }

    public function tang() {
        $pid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $sanPhamModel = new SanPhamModel();
        $sp = $sanPhamModel->layChiTietSanPham($pid);

        if (isset($_SESSION['User'])) {
            $gioHangModel = new GioHangModel();
            $currentQty = $this->laySoLuongTrongGio($gioHangModel, $_SESSION['User'], $pid);
            if ($currentQty <= 0) redirect(BASE_URL . '/index.php?controller=GioHang');

            if (!$sp || ($currentQty + 1) > (int)$sp['SoLuongTon']) {
                setFlash('warning', 'Xin lỗi, số lượng sản phẩm trong kho không đủ!');
            } else {
                $gioHangModel->capNhatSoLuong($_SESSION['User'], $pid, $currentQty + 1);
            }
        } else {
            $currentQty = (int)($_SESSION['guest_cart'][$pid] ?? 0);
            if ($currentQty <= 0) redirect(BASE_URL . '/index.php?controller=GioHang');

            if (!$sp || ($currentQty + 1) > (int)$sp['SoLuongTon']) {
                setFlash('warning', 'Xin lỗi, số lượng sản phẩm trong kho không đủ!');
            } else {
                $_SESSION['guest_cart'][$pid] = $currentQty + 1;
            }
        }
        redirect(BASE_URL . '/index.php?controller=GioHang');
    }

    public function giam() {
        $pid = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if (isset($_SESSION['User'])) {
            $gioHangModel = new GioHangModel();
            $currentQty = $this->laySoLuongTrongGio($gioHangModel, $_SESSION['User'], $pid);
            if ($currentQty <= 0) redirect(BASE_URL . '/index.php?controller=GioHang');

            if ($currentQty - 1 > 0) {
                $gioHangModel->capNhatSoLuong($_SESSION['User'], $pid, $currentQty - 1);
            } else {
                $gioHangModel->xoaKhoiGioHang($_SESSION['User'], $pid);
                setFlash('success', 'Đã xóa sản phẩm khỏi giỏ hàng!');
            }
        } else {
            $currentQty = (int)($_SESSION['guest_cart'][$pid] ?? 0);
            if ($currentQty <= 0) redirect(BASE_URL . '/index.php?controller=GioHang');

            if ($currentQty - 1 > 0) {
                $_SESSION['guest_cart'][$pid] = $currentQty - 1;
            } else {
                unset($_SESSION['guest_cart'][$pid]);
                setFlash('success', 'Đã xóa sản phẩm khỏi giỏ hàng!');
            }
        }
        redirect(BASE_URL . '/index.php?controller=GioHang');
    }

    public function xoa() {
        $pid = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if (isset($_SESSION['User'])) {
            $gioHangModel = new GioHangModel();
            $gioHangModel->xoaKhoiGioHang($_SESSION['User'], $pid);
        } else {
            unset($_SESSION['guest_cart'][$pid]);
        }
        setFlash('success', 'Đã xóa sản phẩm khỏi giỏ hàng!');
        redirect(BASE_URL . '/index.php?controller=GioHang');
    }
}
