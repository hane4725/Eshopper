<?php
require_once __DIR__ . '/../config/database.php';

class HangSanXuatModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    // sp_DS_HANG: Lấy danh sách hãng sản xuất (mặc định chỉ lấy hãng đang hiển thị)
    public function layTatCaHang($onlyActive = true) {
        if (!$this->db) return [];
        $sql = $onlyActive
            ? "SELECT * FROM hangsanxuat WHERE TrangThai = 1 ORDER BY BrandID ASC"
            : "SELECT * FROM hangsanxuat ORDER BY TrangThai DESC, BrandID ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // sp_CHITIET_HANG: Lấy chi tiết hãng
    public function layChiTietHang($id) {
        if (!$this->db) return null;
        $sql = "SELECT * FROM hangsanxuat WHERE BrandID = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    // sp_INSERT_HANG: Thêm hãng sản xuất
    public function themHang($tenHang) {
        if (!$this->db) return false;
        $sql = "INSERT INTO hangsanxuat (TenHang) VALUES (:tenHang)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':tenHang' => $tenHang]);
    }

    // sp_UPDATE_HANG: Cập nhật hãng sản xuất
    public function suaHang($id, $tenHang) {
        if (!$this->db) return false;
        $sql = "UPDATE hangsanxuat SET TenHang = :tenHang WHERE BrandID = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':tenHang' => $tenHang
        ]);
    }

    // Xóa mềm hãng sản xuất (ẩn khỏi bộ lọc khách hàng)
    public function xoaHang($id) {
        if (!$this->db) return false;
        $sql = "UPDATE hangsanxuat SET TrangThai = 0 WHERE BrandID = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    // Khôi phục hãng sản xuất đã ẩn
    public function khoiPhucHang($id) {
        if (!$this->db) return false;
        $sql = "UPDATE hangsanxuat SET TrangThai = 1 WHERE BrandID = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}
