<?php
require_once __DIR__ . '/../models/SanPhamModel.php';
require_once __DIR__ . '/../models/GioHangModel.php';

class ChiTietSanPhamController {
    public function index() {
        $id = isset($_GET['nId']) ? (int)$_GET['nId'] : 0;
        if ($id <= 0) {
            redirect(BASE_URL . '/index.php?controller=TrangChu');
        }

        $sanPhamModel = new SanPhamModel();
        $sanPham = $sanPhamModel->layChiTietSanPham($id);

        if (!$sanPham) {
            setFlash('error', 'Sản phẩm không tồn tại!');
            redirect(BASE_URL . '/index.php?controller=TrangChu');
        }

        // Lấy các sản phẩm liên quan trong cùng danh mục (tối đa 12 để chạy vòng lặp ngang)
        $spLienQuan = $sanPhamModel->laySanPhamTheoDanhMuc($sanPham['CategoryID'], 12, 0);

        $pageTitle = $sanPham['TenSanPham'];
        require_once __DIR__ . '/../views/chi-tiet-san-pham.php';
    }

    public function themVaoGio() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $productId = isset($_POST['productId']) ? (int)$_POST['productId'] : 0;
            $soLuong = isset($_POST['soLuong']) ? (int)$_POST['soLuong'] : 1;

            if ($soLuong < 1) $soLuong = 1;

            $sanPhamModel = new SanPhamModel();
            $sp = $sanPhamModel->layChiTietSanPham($productId);

            if (!$sp) {
                setFlash('error', 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh!');
                redirect(BASE_URL . '/index.php?controller=TrangChu');
            }

            $daCoTrongGio = 0;
            if (isset($_SESSION['User'])) {
                $gioHangModel = new GioHangModel();
                $gioHienTai = $gioHangModel->layGioHang($_SESSION['User']);
                foreach ($gioHienTai as $item) {
                    if ((int)$item['ProductID'] === $productId) {
                        $daCoTrongGio = (int)$item['SoLuong'];
                        break;
                    }
                }
            } else {
                $daCoTrongGio = (int)($_SESSION['guest_cart'][$productId] ?? 0);
            }

            if (($daCoTrongGio + $soLuong) > (int)$sp['SoLuongTon']) {
                setFlash('error', 'Rất tiếc, số lượng sản phẩm trong kho không đủ!');
                redirect(BASE_URL . '/index.php?controller=ChiTietSanPham&nId=' . $productId);
            }

            if (isset($_SESSION['User'])) {
                $gioHangModel->themVaoGioHang($_SESSION['User'], $productId, $soLuong);
            } else {
                if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
                    $_SESSION['guest_cart'] = [];
                }
                $_SESSION['guest_cart'][$productId] = $daCoTrongGio + $soLuong;
            }
            setFlash('success', 'Đã thêm sản phẩm vào giỏ hàng thành công!');
            redirect(BASE_URL . '/index.php?controller=GioHang');
        }
    }
}
