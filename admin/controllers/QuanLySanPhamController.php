<?php
require_once __DIR__ . '/../../models/SanPhamModel.php';
require_once __DIR__ . '/../../models/DanhMucModel.php';
require_once __DIR__ . '/../../models/HangSanXuatModel.php';

class QuanLySanPhamController {

    // Hàm chuyển tiếng Việt không dấu
    private function chuyenTiengVietKhongDau($str) {
        $str = preg_replace("/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/", "a", $str);
        $str = preg_replace("/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/", "e", $str);
        $str = preg_replace("/(ì|í|ị|ỉ|ĩ)/", "i", $str);
        $str = preg_replace("/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/", "o", $str);
        $str = preg_replace("/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/", "u", $str);
        $str = preg_replace("/(ỳ|ý|ỵ|ỷ|ỹ)/", "y", $str);
        $str = preg_replace("/(đ)/", "d", $str);
        $str = preg_replace("/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)/", "A", $str);
        $str = preg_replace("/(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)/", "E", $str);
        $str = preg_replace("/(Ì|Í|Ị|Ỉ|Ĩ)/", "I", $str);
        $str = preg_replace("/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/", "O", $str);
        $str = preg_replace("/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/", "U", $str);
        $str = preg_replace("/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/", "Y", $str);
        $str = preg_replace("/(Đ)/", "D", $str);
        $str = preg_replace('/[^a-zA-Z0-9]/', '', $str);
        return $str;
    }

    // Xác định thư mục lưu ảnh theo danh mục (đồng bộ theo Anh_dong/ trong webbanpc.sql)
    private function layThongTinThuMuc($catId, $tenDm = '') {
        switch ($catId) {
            case 1: return ['base' => 'Anh_dong/PC/PC_vanphong/', 'prefix' => 'pc_vanphong'];
            case 2: return ['base' => 'Anh_dong/PC/PC_gaming/', 'prefix' => 'pc_gaming'];
            case 3: return ['base' => 'Anh_dong/Banphim/', 'prefix' => 'banphim'];
            case 4: return ['base' => 'Anh_dong/Manhinh/', 'prefix' => 'manhinh'];
            case 5: return ['base' => 'Anh_dong/Chuot/', 'prefix' => 'chuot'];
            default:
                $clean = !empty($tenDm) ? $this->chuyenTiengVietKhongDau($tenDm) : 'Khac';
                return ['base' => 'Anh_dong/' . $clean . '/', 'prefix' => strtolower($clean)];
        }
    }

    // 1. Danh sách sản phẩm (NoiDung_HH.aspx)
    public function index() {
        $dmModel = new DanhMucModel();
        $spModel = new SanPhamModel();

        $dsDanhMuc = $dmModel->layTatCaDanhMuc(false);
        $selectedCatId = isset($_GET['id_dm']) ? (int)$_GET['id_dm'] : ($dsDanhMuc[0]['CategoryID'] ?? 1);
        $tuKhoa = trim($_GET['tuKhoa'] ?? '');
        $trangThaiFilter = $_GET['trang_thai'] ?? 'all';
        if (!in_array($trangThaiFilter, ['all', '1', '0'], true)) {
            $trangThaiFilter = 'all';
        }

        if (!empty($tuKhoa)) {
            $dsSanPhamAll = $spModel->timKiemTrongDanhMuc($tuKhoa, $selectedCatId);
        } else {
            $dsSanPhamAll = $spModel->laySanPhamTheoDanhMuc($selectedCatId, 100, 0, false);
        }

        $countAll = count($dsSanPhamAll);
        $countActive = 0;
        $countHidden = 0;
        foreach ($dsSanPhamAll as $item) {
            if ((int)($item['TrangThai'] ?? 1) === 1) $countActive++;
            else $countHidden++;
        }

        if ($trangThaiFilter === '1') {
            $dsSanPham = array_values(array_filter($dsSanPhamAll, function($item) {
                return (int)($item['TrangThai'] ?? 1) === 1;
            }));
        } elseif ($trangThaiFilter === '0') {
            $dsSanPham = array_values(array_filter($dsSanPhamAll, function($item) {
                return (int)($item['TrangThai'] ?? 1) === 0;
            }));
        } else {
            $dsSanPham = $dsSanPhamAll;
        }

        $pageTitle = "Quản Lý Hàng Hóa";
        require_once __DIR__ . '/../views/danh-sach-san-pham.php';
    }

    // 2. Thêm mới sản phẩm (Them.aspx)
    public function them() {
        $dmModel = new DanhMucModel();
        $hsxModel = new HangSanXuatModel();

        $dsDanhMuc = $dmModel->layTatCaDanhMuc();
        $dsHang = $hsxModel->layTatCaHang();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&action=them');
            }
            $ten = trim($_POST['tenSanPham'] ?? '');
            $dongia = (float)($_POST['donGia'] ?? 0);
            $slton = (int)($_POST['soLuongTon'] ?? 0);
            $iddm = (int)($_POST['idDanhMuc'] ?? 0);
            $idhangsx = (int)($_POST['idHang'] ?? 0);
            $mota = $_POST['moTa'] ?? '';
            $tskt = $_POST['thongSoKyThuat'] ?? '';

            if (empty($ten) || $iddm <= 0) {
                setFlash('error', 'Vui lòng nhập tên sản phẩm và chọn danh mục!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&action=them');
            }

            // Nếu là PC hoặc không chọn hãng -> lưu NULL (khớp khóa ngoại FK_SanPham_HangSanXuat)
            $idhangsx = ($idhangsx <= 0) ? null : $idhangsx;

            // Xử lý upload ảnh
            $anhRelPath = '';
            if (isset($_FILES['anh']) && $_FILES['anh']['error'] === UPLOAD_ERR_OK) {
                $checkImg = validate_image_upload($_FILES['anh']);
                if (!$checkImg['ok']) {
                    setFlash('error', $checkImg['error']);
                    redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&action=them');
                }
                $fileTmp = $_FILES['anh']['tmp_name'];
                $fileName = basename($_FILES['anh']['name']);
                $ext = $checkImg['ext'];

                $dmInfo = $dmModel->layChiTietDanhMuc($iddm);
                $infoFolder = $this->layThongTinThuMuc($iddm, $dmInfo['TenDanhMuc'] ?? '');

                $tempId = date('dmYHis');
                $subFolder = $infoFolder['prefix'] . '_new_' . $tempId . '/';
                $destDir = ROOT_PATH . '/' . $infoFolder['base'] . $subFolder;

                if (!is_dir($destDir)) {
                    mkdir($destDir, 0777, true);
                }

                $newFileName = pathinfo($fileName, PATHINFO_FILENAME) . '_new_' . $tempId . '.' . $ext;
                $destFile = $destDir . $newFileName;

                if (move_uploaded_file($fileTmp, $destFile)) {
                    $anhRelPath = $infoFolder['base'] . $subFolder . $newFileName;
                }
            }

            $spModel = new SanPhamModel();
            $spModel->themSanPham($ten, $dongia, $anhRelPath, $mota, $tskt, $slton, $idhangsx, $iddm);

            setFlash('success', 'Thêm mới sản phẩm thành công!');
            if ((int)$_SESSION['Quyen'] === 2) {
                redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&action=them');
            }
            redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&id_dm=' . $iddm);
        }

        $pageTitle = "Thêm Hàng Hóa Mới";
        require_once __DIR__ . '/../views/them-san-pham.php';
    }

    // 3. Chỉnh sửa sản phẩm (Sua.aspx)
    public function sua() {
        $id = isset($_GET['nId']) ? (int)$_GET['nId'] : 0;
        $spModel = new SanPhamModel();
        $dmModel = new DanhMucModel();
        $hsxModel = new HangSanXuatModel();

        $sp = $spModel->layChiTietSanPham($id, false);
        if (!$sp) {
            setFlash('error', 'Không tìm thấy sản phẩm!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham');
        }

        $dsDanhMuc = $dmModel->layTatCaDanhMuc(false);
        $dsHang = $hsxModel->layTatCaHang(false);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&action=sua&nId=' . $id);
            }
            $ten = trim($_POST['tenSanPham'] ?? '');
            $dongia = (float)($_POST['donGia'] ?? 0);
            $slton = (int)($_POST['soLuongTon'] ?? 0);
            $idhangsx = (int)($_POST['idHang'] ?? 0);
            $mota = $_POST['moTa'] ?? '';
            $tskt = $_POST['thongSoKyThuat'] ?? '';

            $idhangsx = ($idhangsx <= 0) ? null : $idhangsx;

            // Giữ nguyên danh mục của sản phẩm (không cho phép đổi danh mục)
            $catId = (int)$sp['CategoryID'];
            $oldDbPath = $sp['HinhAnh'];
            $anhToSave = $oldDbPath;

            $infoFolder = $this->layThongTinThuMuc($catId, $sp['TenDanhMuc'] ?? '');

            // Nếu người dùng tải ảnh MỚI
            if (isset($_FILES['anh']) && $_FILES['anh']['error'] === UPLOAD_ERR_OK) {
                $checkImg = validate_image_upload($_FILES['anh']);
                if (!$checkImg['ok']) {
                    setFlash('error', $checkImg['error']);
                    redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&action=sua&nId=' . $id);
                }

                // Xóa ảnh và folder cũ nếu có
                if (!empty($oldDbPath) && file_exists(ROOT_PATH . '/' . $oldDbPath)) {
                    unlink(ROOT_PATH . '/' . $oldDbPath);
                    $oldDir = dirname(ROOT_PATH . '/' . $oldDbPath);
                    if (is_dir($oldDir) && count(scandir($oldDir)) == 2) rmdir($oldDir);
                }

                $fileTmp = $_FILES['anh']['tmp_name'];
                $fileName = basename($_FILES['anh']['name']);
                $ext = $checkImg['ext'];

                $subFolder = $infoFolder['prefix'] . '_' . $id . '/';
                $physicalDir = ROOT_PATH . '/' . $infoFolder['base'] . $subFolder;
                if (!is_dir($physicalDir)) mkdir($physicalDir, 0777, true);

                $strdt = date('dmYHis');
                $newFileName = $infoFolder['prefix'] . '_' . $id . '_' . $strdt . '.' . $ext;
                $destFile = $physicalDir . $newFileName;

                if (move_uploaded_file($fileTmp, $destFile)) {
                    $anhToSave = $infoFolder['base'] . $subFolder . $newFileName;
                }
            }

            $spModel->suaSanPham($id, $ten, $dongia, $anhToSave, $mota, $tskt, $slton, $idhangsx, $catId);
            setFlash('success', 'Cập nhật thông tin sản phẩm thành công!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&id_dm=' . $catId);
        }

        $pageTitle = "Chỉnh Sửa Hàng Hóa #" . $id;
        require_once __DIR__ . '/../views/sua-san-pham.php';
    }

    // 4. Xóa mềm (ẩn / ngừng bán) sản phẩm - giữ nguyên dữ liệu & ảnh cho lịch sử đơn hàng
    public function xoa() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu không hợp lệ!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham');
        }

        $id = isset($_POST['nId']) ? (int)$_POST['nId'] : 0;
        $idDm = isset($_POST['id_dm']) ? (int)$_POST['id_dm'] : 1;

        $spModel = new SanPhamModel();
        $sp = $spModel->layChiTietSanPham($id, false);

        if ($sp) {
            $spModel->xoaSanPham($id);
            setFlash('success', 'Đã ẩn (ngừng bán) sản phẩm thành công!');
        }
        redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&id_dm=' . $idDm);
    }

    // 5. Khôi phục (mở bán lại) sản phẩm đã ẩn
    public function khoiPhuc() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu không hợp lệ!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham');
        }

        $id = isset($_POST['nId']) ? (int)$_POST['nId'] : 0;
        $idDm = isset($_POST['id_dm']) ? (int)$_POST['id_dm'] : 1;

        $spModel = new SanPhamModel();
        $sp = $spModel->layChiTietSanPham($id, false);

        if ($sp) {
            $spModel->khoiPhucSanPham($id);
            setFlash('success', 'Đã khôi phục (mở bán lại) sản phẩm thành công!');
        }
        redirect(BASE_URL . '/admin/index.php?controller=QuanLySanPham&id_dm=' . $idDm);
    }
}
