<?php
require_once __DIR__ . '/../../models/DanhMucModel.php';

class QuanLyDanhMucController {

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
        $str = preg_replace("/(Ù|Ú|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/", "U", $str);
        $str = preg_replace("/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/", "Y", $str);
        $str = preg_replace("/(Đ)/", "D", $str);
        $str = preg_replace('/[^a-zA-Z0-9]/', '', $str);
        return $str;
    }

    public function index() {
        $dmModel = new DanhMucModel();
        $dsDanhMucAll = $dmModel->layTatCaDanhMuc(false);

        $trangThaiFilter = $_GET['trang_thai'] ?? 'all';
        if (!in_array($trangThaiFilter, ['all', '1', '0'], true)) {
            $trangThaiFilter = 'all';
        }

        $countAll = count($dsDanhMucAll);
        $countActive = 0;
        $countHidden = 0;
        foreach ($dsDanhMucAll as $item) {
            if ((int)($item['TrangThai'] ?? 1) === 1) $countActive++;
            else $countHidden++;
        }

        if ($trangThaiFilter === '1') {
            $dsDanhMuc = array_values(array_filter($dsDanhMucAll, function($item) {
                return (int)($item['TrangThai'] ?? 1) === 1;
            }));
        } elseif ($trangThaiFilter === '0') {
            $dsDanhMuc = array_values(array_filter($dsDanhMucAll, function($item) {
                return (int)($item['TrangThai'] ?? 1) === 0;
            }));
        } else {
            $dsDanhMuc = $dsDanhMucAll;
        }

        $pageTitle = "Quản Lý Danh Mục";
        require_once __DIR__ . '/../views/danh-sach-danh-muc.php';
    }

    public function them() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc&action=them');
            }
            $tenDm = trim($_POST['tenDanhMuc'] ?? '');
            if (empty($tenDm)) {
                setFlash('error', 'Tên danh mục không được để trống!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc&action=them');
            }

            // Tự động tạo thư mục rỗng cho danh mục mới trong Anh_dong/
            $folderName = $this->chuyenTiengVietKhongDau($tenDm);
            $productFolderPath = ROOT_PATH . '/Anh_dong/' . $folderName;
            if (!is_dir($productFolderPath)) {
                mkdir($productFolderPath, 0777, true);
            }

            // Upload banner vào Anh_tinh/Banner/
            $anhRelPath = '';
            if (isset($_FILES['anh']) && $_FILES['anh']['error'] === UPLOAD_ERR_OK) {
                $checkImg = validate_image_upload($_FILES['anh']);
                if (!$checkImg['ok']) {
                    setFlash('error', $checkImg['error']);
                    redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc&action=them');
                }
                $fileTmp = $_FILES['anh']['tmp_name'];
                $fileName = basename($_FILES['anh']['name']);
                $ext = $checkImg['ext'];

                $bannerDir = ROOT_PATH . '/Anh_tinh/Banner/';
                if (!is_dir($bannerDir)) mkdir($bannerDir, 0777, true);

                $strdt = date('dmYHis');
                $newFileName = pathinfo($fileName, PATHINFO_FILENAME) . '_' . $strdt . '.' . $ext;
                $destFile = $bannerDir . $newFileName;

                if (move_uploaded_file($fileTmp, $destFile)) {
                    $anhRelPath = 'Anh_tinh/Banner/' . $newFileName;
                }
            }

            $dmModel = new DanhMucModel();
            $dmModel->themDanhMuc($tenDm, $anhRelPath);
            setFlash('success', 'Thêm mới danh mục thành công!');
            if ((int)$_SESSION['Quyen'] === 2) {
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc&action=them');
            }
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc');
        }

        $pageTitle = "Thêm Danh Mục Mới";
        require_once __DIR__ . '/../views/them-danh-muc.php';
    }

    public function sua() {
        $id = isset($_GET['nId']) ? (int)$_GET['nId'] : 0;
        $dmModel = new DanhMucModel();
        $dm = $dmModel->layChiTietDanhMuc($id, false);

        if (!$dm) {
            setFlash('error', 'Không tìm thấy danh mục!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                setFlash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp)!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc&action=sua&nId=' . $id);
            }
            $tenDm = trim($_POST['tenDanhMuc'] ?? '');
            $anhRelPath = $dm['AnhDM'];

            if (empty($tenDm)) {
                setFlash('error', 'Tên danh mục không được để trống!');
                redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc&action=sua&nId=' . $id);
            }

            if (isset($_FILES['anh']) && $_FILES['anh']['error'] === UPLOAD_ERR_OK) {
                $checkImg = validate_image_upload($_FILES['anh']);
                if (!$checkImg['ok']) {
                    setFlash('error', $checkImg['error']);
                    redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc&action=sua&nId=' . $id);
                }
                $fileTmp = $_FILES['anh']['tmp_name'];
                $fileName = basename($_FILES['anh']['name']);
                $ext = $checkImg['ext'];

                $bannerDir = ROOT_PATH . '/Anh_tinh/Banner/';
                if (!is_dir($bannerDir)) mkdir($bannerDir, 0777, true);

                $strdt = date('dmYHis');
                $newFileName = pathinfo($fileName, PATHINFO_FILENAME) . '_' . $strdt . '.' . $ext;
                $destFile = $bannerDir . $newFileName;

                if (move_uploaded_file($fileTmp, $destFile)) {
                    // Xóa banner cũ
                    if (!empty($dm['AnhDM']) && file_exists(ROOT_PATH . '/' . $dm['AnhDM'])) {
                        unlink(ROOT_PATH . '/' . $dm['AnhDM']);
                    }
                    $anhRelPath = 'Anh_tinh/Banner/' . $newFileName;
                }
            }

            $dmModel->suaDanhMuc($id, $tenDm, $anhRelPath);
            setFlash('success', 'Cập nhật danh mục thành công!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc');
        }

        $pageTitle = "Chỉnh Sửa Danh Mục #" . $id;
        require_once __DIR__ . '/../views/sua-danh-muc.php';
    }

    public function xoa() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu không hợp lệ!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc');
        }

        $id = isset($_POST['nId']) ? (int)$_POST['nId'] : 0;
        $dmModel = new DanhMucModel();
        $dm = $dmModel->layChiTietDanhMuc($id, false);

        if ($dm) {
            $dmModel->xoaDanhMuc($id);
            setFlash('success', 'Đã ẩn danh mục thành công!');
        }
        redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc');
    }

    public function khoiPhuc() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            setFlash('error', 'Yêu cầu không hợp lệ!');
            redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc');
        }

        $id = isset($_POST['nId']) ? (int)$_POST['nId'] : 0;
        $dmModel = new DanhMucModel();
        $dm = $dmModel->layChiTietDanhMuc($id, false);

        if ($dm) {
            $dmModel->khoiPhucDanhMuc($id);
            setFlash('success', 'Đã khôi phục hiển thị danh mục thành công!');
        }
        redirect(BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc');
    }
}
