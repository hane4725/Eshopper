<?php
require_once __DIR__ . '/../config/database.php';

class DanhMucModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    // sp_DS_DM: Lấy danh mục (mặc định chỉ lấy danh mục đang hiển thị cho Client)
    public function layTatCaDanhMuc($onlyActive = true) {
        if (!$this->db) return [];
        $sql = $onlyActive
            ? "SELECT * FROM danhmuc WHERE TrangThai = 1 ORDER BY CategoryID ASC"
            : "SELECT * FROM danhmuc ORDER BY TrangThai DESC, CategoryID ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // sp_DS_DM_THEOID: Lấy chi tiết danh mục theo ID
    public function layChiTietDanhMuc($id, $onlyActive = true) {
        if (!$this->db) return null;
        $sql = $onlyActive
            ? "SELECT * FROM danhmuc WHERE CategoryID = :id AND TrangThai = 1 LIMIT 1"
            : "SELECT * FROM danhmuc WHERE CategoryID = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    // sp_INSERT_DM: Thêm danh mục mới
    public function themDanhMuc($tenDanhMuc, $anhDm) {
        if (!$this->db) return false;
        $sql = "INSERT INTO danhmuc (TenDanhMuc, AnhDM, TrangThai) VALUES (:ten, :anh, 1)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':ten' => $tenDanhMuc,
            ':anh' => $anhDm
        ]);
    }

    // sp_UPDATE_DM: Cập nhật danh mục
    public function suaDanhMuc($id, $tenDanhMuc, $anhDm) {
        if (!$this->db) return false;
        $sql = "UPDATE danhmuc SET TenDanhMuc = :ten, AnhDM = :anh WHERE CategoryID = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':ten' => $tenDanhMuc,
            ':anh' => $anhDm
        ]);
    }

    // Xóa mềm danh mục (ẩn khỏi website)
    public function xoaDanhMuc($id) {
        if (!$this->db) return false;
        $sql = "UPDATE danhmuc SET TrangThai = 0 WHERE CategoryID = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    // Khôi phục danh mục đã ẩn
    public function khoiPhucDanhMuc($id) {
        if (!$this->db) return false;
        $sql = "UPDATE danhmuc SET TrangThai = 1 WHERE CategoryID = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}
