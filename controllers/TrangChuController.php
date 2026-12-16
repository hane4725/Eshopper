<?php
require_once __DIR__ . '/../models/SanPhamModel.php';
require_once __DIR__ . '/../models/DanhMucModel.php';
require_once __DIR__ . '/../models/GioHangModel.php';

class TrangChuController {
    public function index() {
        $sanPhamModel = new SanPhamModel();
        
        $spPhoBien = $sanPhamModel->lay8SanPhamTrangChu();
        $spMoiNhat = $sanPhamModel->lay8SanPhamMoiNhat();
        $showBanner = true;
        $pageTitle = "Trang Chủ";

        require_once __DIR__ . '/../views/trang-chu.php';
    }

    public function themGioNhanh() {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id > 0) {
            $sanPhamModel = new SanPhamModel();
            $sp = $sanPhamModel->layChiTietSanPham($id);

            if (!$sp) {
                setFlash('error', 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh!');
            } else {
                $daCoTrongGio = 0;
                if (isset($_SESSION['User'])) {
                    $gioHangModel = new GioHangModel();
                    $gioHienTai = $gioHangModel->layGioHang($_SESSION['User']);
                    foreach ($gioHienTai as $item) {
                        if ((int)$item['ProductID'] === $id) {
                            $daCoTrongGio = (int)$item['SoLuong'];
                            break;
                        }
                    }
                } else {
                    $daCoTrongGio = (int)($_SESSION['guest_cart'][$id] ?? 0);
                }

                if ((int)$sp['SoLuongTon'] <= 0 || ($daCoTrongGio + 1) > (int)$sp['SoLuongTon']) {
                    setFlash('warning', 'Rất tiếc, số lượng sản phẩm trong kho không đủ!');
                } else {
                    if (isset($_SESSION['User'])) {
                        $gioHangModel->themVaoGioHang($_SESSION['User'], $id, 1);
                    } else {
                        if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
                            $_SESSION['guest_cart'] = [];
                        }
                        $_SESSION['guest_cart'][$id] = $daCoTrongGio + 1;
                    }
                    setFlash('success', 'Đã thêm sản phẩm vào giỏ hàng thành công!');
                }
            }
        }

        // Quay lại đúng trang người dùng vừa bấm (nếu cùng domain)
        $backUrl = BASE_URL . '/index.php?controller=TrangChu';
        if (!empty($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], BASE_URL) === 0) {
            $backUrl = $_SERVER['HTTP_REFERER'];
        }
        redirect($backUrl);
    }
}
