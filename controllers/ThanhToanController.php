<?php
require_once __DIR__ . '/../models/DonHangModel.php';
require_once __DIR__ . '/../models/GioHangModel.php';
require_once __DIR__ . '/../models/NguoiDungModel.php';
require_once __DIR__ . '/../models/SanPhamModel.php';

class ThanhToanController {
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
                    'ThanhTien' => (float)$sp['Gia'] * (int)$qty
                ];
            }
        }
        return $ds;
    }

    public function index() {
        $userInfo = ['HoTen' => '', 'SoDienThoai' => '', 'DiaChi' => '', 'Email' => ''];

        if (isset($_SESSION['User'])) {
            $username = $_SESSION['User'];
            $gioHangModel = new GioHangModel();
            $dsGioHang = $gioHangModel->layGioHang($username);

            $nguoiDungModel = new NguoiDungModel();
            $userInfo = $nguoiDungModel->layThongTinUser($username) ?: $userInfo;
        } else {
            $dsGioHang = $this->layGioHangGuest();
        }

        if (empty($dsGioHang)) {
            setFlash('warning', 'Giỏ hàng của bạn đang trống!');
            redirect(BASE_URL . '/index.php?controller=TrangChu');
        }

        $tongTienHang = 0;
        foreach ($dsGioHang as $item) {
            $tongTienHang += (float)$item['ThanhTien'];
        }
        $phiShip = 30000;
        $tongThanhToan = $tongTienHang + $phiShip;

        $pageTitle = "Thanh Toán Đơn Hàng";
        require_once __DIR__ . '/../views/thanh-toan.php';
    }

    public function datHang() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                setFlash('error', 'Phiên thanh toán không hợp lệ, vui lòng thử lại!');
                redirect(BASE_URL . '/index.php?controller=ThanhToan');
            }
            $hoTen = trim($_POST['hoTen'] ?? '');
            $sdt = trim($_POST['soDienThoai'] ?? '');
            $diaChi = trim($_POST['diaChi'] ?? '');
            $phuongThuc = trim($_POST['phuongThuc'] ?? 'COD');

            if (empty($hoTen) || empty($sdt) || empty($diaChi)) {
                setFlash('error', 'Vui lòng điền đầy đủ họ tên, số điện thoại và địa chỉ nhận hàng!');
                redirect(BASE_URL . '/index.php?controller=ThanhToan');
            }
            if (!preg_match('/^0[0-9]{9}$/', $sdt)) {
                setFlash('error', 'Số điện thoại nhận hàng phải gồm đúng 10 chữ số và bắt đầu bằng số 0!');
                redirect(BASE_URL . '/index.php?controller=ThanhToan');
            }

            try {
                $donHangModel = new DonHangModel();
                if (isset($_SESSION['User'])) {
                    $username = $_SESSION['User'];
                    $gioHangModel = new GioHangModel();
                    $dsGioHang = $gioHangModel->layGioHang($username);
                    if (empty($dsGioHang)) {
                        setFlash('warning', 'Giỏ hàng của bạn đang trống!');
                        redirect(BASE_URL . '/index.php?controller=TrangChu');
                    }
                    $tongTienHang = 0;
                    foreach ($dsGioHang as $item) {
                        $tongTienHang += (float)$item['ThanhTien'];
                    }
                    $tongThanhToan = $tongTienHang + 30000;

                    $orderId = $donHangModel->thanhToanDonHang($username, $hoTen, $sdt, $diaChi, $tongThanhToan, $phuongThuc);
                    setFlash('success', 'Đặt hàng thành công! Mã đơn của bạn là #' . $orderId);
                    redirect(BASE_URL . '/index.php?controller=LichSuDonHang');
                } else {
                    $guestCart = $_SESSION['guest_cart'] ?? [];
                    $orderId = $donHangModel->thanhToanDonHangKhachVangLai($guestCart, $hoTen, $sdt, $diaChi, $phuongThuc);
                    unset($_SESSION['guest_cart']);
                    setFlash('success', 'Đặt hàng thành công! Mã đơn của bạn là #' . $orderId . ' (hãy lưu lại mã đơn và SĐT để tra cứu).');
                    redirect(BASE_URL . '/index.php?controller=TraCuuDonHang&id=' . $orderId . '&sdt=' . urlencode($sdt));
                }
            } catch (Exception $e) {
                setFlash('error', 'Lỗi thanh toán: ' . $e->getMessage());
                redirect(BASE_URL . '/index.php?controller=ThanhToan');
            }
        }
    }
}
