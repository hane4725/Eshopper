<?php
require_once __DIR__ . '/../config/database.php';

class NguoiDungModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    // sp_LIST_MEMBER_N: Đăng nhập (so sánh chính xác chữ hoa/thường tên tài khoản bằng BINARY)
    public function kiemTraDangNhap($username, $matKhauMD5) {
        if (!$this->db) return null;
        $sql = "SELECT *, UserName AS Username FROM nguoidung WHERE BINARY UserName = :user AND Matkhau = :pass LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user' => $username,
            ':pass' => $matKhauMD5
        ]);
        return $stmt->fetch();
    }

    // sp_DKY_TAI_KHOAN: Đăng ký tài khoản mới
    public function dangKyTaiKhoan($username, $matKhauMD5, $hoTen, $sdt, $email, $diaChi) {
        if (!$this->db) return false;
        // Kiểm tra xem username đã tồn tại chưa
        $sqlCheck = "SELECT COUNT(*) FROM nguoidung WHERE UserName = :user";
        $stmtCheck = $this->db->prepare($sqlCheck);
        $stmtCheck->execute([':user' => $username]);
        if ($stmtCheck->fetchColumn() > 0) {
            throw new Exception("Tên đăng nhập này đã có người sử dụng.");
        }

        // Kiểm tra xem email đã tồn tại chưa
        $sqlCheckEmail = "SELECT COUNT(*) FROM nguoidung WHERE Email = :email";
        $stmtCheckEmail = $this->db->prepare($sqlCheckEmail);
        $stmtCheckEmail->execute([':email' => $email]);
        if ($stmtCheckEmail->fetchColumn() > 0) {
            throw new Exception("Email này đã được sử dụng cho tài khoản khác.");
        }

        $sql = "INSERT INTO nguoidung (Username, Matkhau, HoTen, SoDienThoai, Email, DiaChi, Quyen)
                VALUES (:user, :pass, :hoten, :sdt, :email, :diachi, 1)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user' => $username,
            ':pass' => $matKhauMD5,
            ':hoten' => $hoTen,
            ':sdt' => $sdt,
            ':email' => $email,
            ':diachi' => $diaChi
        ]);
    }

    // sp_LayThongTinUser: Lấy thông tin người dùng
    public function layThongTinUser($username) {
        if (!$this->db) return null;
        $sql = "SELECT *, UserName AS Username FROM nguoidung WHERE UserName = :user LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user' => $username]);
        return $stmt->fetch();
    }

    // sp_Admin_LayDanhSachUser: Danh sách người dùng (ẩn tài khoản hệ thống gốc Admin)
    public function layTatCaNguoiDung() {
        if (!$this->db) return [];
        $sql = "SELECT *, UserName AS Username FROM nguoidung WHERE LOWER(UserName) != 'admin' ORDER BY Quyen ASC, UserName ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // sp_Admin_CapNhatQuyen: Đổi quyền (0, 1, 2)
    public function capNhatQuyen($username, $quyenMoi) {
        if (!$this->db) return false;
        $sql = "UPDATE nguoidung SET Quyen = :quyen WHERE Username = :user";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':quyen' => $quyenMoi,
            ':user' => $username
        ]);
    }

    // Xóa mềm (khóa tài khoản - không xóa cứng để giữ lịch sử đơn hàng)
    public function xoaNguoiDung($username) {
        if (!$this->db) return false;
        $sql = "UPDATE nguoidung SET TrangThai = 0 WHERE Username = :user";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':user' => $username]);
    }

    // Mở khóa tài khoản
    public function moKhoaNguoiDung($username) {
        if (!$this->db) return false;
        $sql = "UPDATE nguoidung SET TrangThai = 1 WHERE Username = :user";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':user' => $username]);
    }

    // Cập nhật thông tin hồ sơ cá nhân
    public function capNhatHoSo($username, $hoTen, $sdt, $email, $diaChi) {
        if (!$this->db) return false;
        $sqlCheckEmail = "SELECT COUNT(*) FROM nguoidung WHERE Email = :email AND LOWER(UserName) != LOWER(:user)";
        $stmtCheck = $this->db->prepare($sqlCheckEmail);
        $stmtCheck->execute([':email' => $email, ':user' => $username]);
        if ($stmtCheck->fetchColumn() > 0) {
            throw new Exception("Email này đã được sử dụng cho tài khoản khác!");
        }

        $sql = "UPDATE nguoidung SET HoTen = :hoten, SoDienThoai = :sdt, Email = :email, DiaChi = :diachi WHERE UserName = :user";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':hoten' => $hoTen,
            ':sdt' => $sdt,
            ':email' => $email,
            ':diachi' => $diaChi,
            ':user' => $username
        ]);
    }

    // Đổi mật khẩu (kiểm tra mật khẩu cũ)
    public function doiMatKhau($username, $matKhauCuMD5, $matKhauMoiMD5) {
        if (!$this->db) return false;
        $sqlCheck = "SELECT COUNT(*) FROM nguoidung WHERE UserName = :user AND Matkhau = :oldPass";
        $stmtCheck = $this->db->prepare($sqlCheck);
        $stmtCheck->execute([':user' => $username, ':oldPass' => $matKhauCuMD5]);
        if ($stmtCheck->fetchColumn() == 0) {
            throw new Exception("Mật khẩu hiện tại không chính xác!");
        }

        $sql = "UPDATE nguoidung SET Matkhau = :newPass WHERE UserName = :user";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':newPass' => $matKhauMoiMD5,
            ':user' => $username
        ]);
    }
}
