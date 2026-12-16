<?php
require_once __DIR__ . '/../../models/KhoModel.php';
require_once __DIR__ . '/../../models/SanPhamModel.php';

class QuanLyKhoController {
    public function index() {
        $khoModel = new KhoModel();
        $loaiFilter = $_GET['loai'] ?? 'all';
        if (!in_array($loaiFilter, ['all', 'NHAP', 'XUAT'], true)) {
            $loaiFilter = 'all';
        }

        $dsTatCa = $khoModel->layTatCaPhieuKho('all');
        $countAll = count($dsTatCa);
        $countNhap = 0;
        $countXuat = 0;
        foreach ($dsTatCa as $p) {
            if ($p['LoaiPhieu'] === 'NHAP') $countNhap++;
            else $countXuat++;
        }

        $dsPhieu = ($loaiFilter === 'all') ? $dsTatCa : $khoModel->layTatCaPhieuKho($loaiFilter);
        $spSapHet = $khoModel->laySanPhamSapHet(5);

        $pageTitle = "Quản Lý Kho Hàng";
        require_once __DIR__ . '/../views/quan-ly-kho.php';
    }

    public function lapPhieu() {
        $spModel = new SanPhamModel();
        $dsSanPham = $spModel->layTatCaSanPham(false);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyKho&action=lapPhieu');
            }

            $loaiPhieu = trim($_POST['loaiPhieu'] ?? 'NHAP');
            $ghiChu = trim($_POST['ghiChu'] ?? '');
            $pids = $_POST['productId'] ?? [];
            $qtys = $_POST['soLuong'] ?? [];
            $prices = $_POST['donGia'] ?? [];

            $items = [];
            if (is_array($pids)) {
                for ($i = 0; $i < count($pids); $i++) {
                    $pid = (int)($pids[$i] ?? 0);
                    $qty = (int)($qtys[$i] ?? 0);
                    $price = (int)($prices[$i] ?? 0);
                    if ($pid > 0 && $qty > 0) {
                        $items[] = ['productId' => $pid, 'soLuong' => $qty, 'donGia' => $price];
                    }
                }
            }

            try {
                $khoModel = new KhoModel();
                $phieuId = $khoModel->lapPhieuKho($loaiPhieu, $_SESSION['User'], $ghiChu, $items);
                $tenLoai = ($loaiPhieu === 'NHAP') ? 'Phiếu nhập kho' : 'Phiếu xuất kho';
                setFlash('success', "Đã lập $tenLoai #$phieuId và cập nhật tồn kho thành công!");
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyKho&action=chiTiet&id=' . $phieuId);
            } catch (Exception $e) {
                setFlash('error', $e->getMessage());
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyKho&action=lapPhieu');
            }
        }

        $pageTitle = "Lập Phiếu Nhập / Xuất Kho";
        require_once __DIR__ . '/../views/lap-phieu-kho.php';
    }

    public function chiTiet() {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $khoModel = new KhoModel();
        $phieu = $khoModel->layPhieuTheoId($id);
        if (!$phieu) {
            setFlash('error', 'Không tìm thấy phiếu kho!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyKho');
        }
        $chiTiet = $khoModel->layChiTietPhieu($id);
        $pageTitle = "Chi Tiết Phiếu Kho #" . $id;
        require_once __DIR__ . '/../views/chi-tiet-phieu-kho.php';
    }
}
