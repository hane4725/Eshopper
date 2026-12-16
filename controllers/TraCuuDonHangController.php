<?php
require_once __DIR__ . '/../models/DonHangModel.php';

class TraCuuDonHangController {
    public function index() {
        $orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $sdt = trim($_GET['sdt'] ?? '');
        $donHang = null;
        $chiTiet = [];
        $daTim = false;

        if ($orderId > 0 && !empty($sdt)) {
            $daTim = true;
            $dhModel = new DonHangModel();
            $donHang = $dhModel->traCuuDonHang($orderId, $sdt);
            if ($donHang) {
                $chiTiet = $dhModel->layChiTietDonHang($orderId);
            }
        }

        $pageTitle = "Tra Cứu Đơn Hàng";
        require_once __DIR__ . '/../views/tra-cuu-don-hang.php';
    }
}
