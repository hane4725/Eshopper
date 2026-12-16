<?php
require_once __DIR__ . '/../config/database.php';

class KhoModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    // Lấy danh sách phiếu nhập / xuất kho
    public function layTatCaPhieuKho($loai = 'all') {
        if (!$this->db) return [];
        if ($loai === 'NHAP' || $loai === 'XUAT') {
            $sql = "SELECT * FROM phieukho WHERE LoaiPhieu = :loai ORDER BY PhieuID DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':loai' => $loai]);
        } else {
            $sql = "SELECT * FROM phieukho ORDER BY PhieuID DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    public function layPhieuTheoId($phieuId) {
        if (!$this->db) return null;
        $sql = "SELECT * FROM phieukho WHERE PhieuID = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => (int)$phieuId]);
        return $stmt->fetch();
    }

    public function layChiTietPhieu($phieuId) {
        if (!$this->db) return [];
        $sql = "SELECT ct.*, sp.TenSanPham, sp.HinhAnh, sp.SoLuongTon,
                       (ct.SoLuong * ct.DonGia) AS ThanhTien
                FROM chitietphieukho ct
                INNER JOIN sanpham sp ON ct.ProductID = sp.ProductID
                WHERE ct.PhieuID = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => (int)$phieuId]);
        return $stmt->fetchAll();
    }

    // Báo cáo tồn kho sắp hết (<= nguong)
    public function laySanPhamSapHet($nguong = 5) {
        if (!$this->db) return [];
        $sql = "SELECT sp.ProductID, sp.TenSanPham, sp.SoLuongTon, sp.Gia, dm.TenDanhMuc
                FROM sanpham sp
                LEFT JOIN danhmuc dm ON sp.CategoryID = dm.CategoryID
                WHERE sp.TrangThai = 1 AND sp.SoLuongTon <= :nguong
                ORDER BY sp.SoLuongTon ASC, sp.ProductID ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':nguong', (int)$nguong, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Lập phiếu nhập / xuất kho (transaction + FOR UPDATE)
    public function lapPhieuKho($loaiPhieu, $nguoiLap, $ghiChu, $items) {
        if (!$this->db) return false;
        if (!in_array($loaiPhieu, ['NHAP', 'XUAT'], true)) {
            throw new Exception("Loại phiếu kho không hợp lệ!");
        }
        if (empty($items)) {
            throw new Exception("Vui lòng chọn ít nhất 1 sản phẩm!");
        }

        try {
            $this->db->beginTransaction();

            // Gộp các dòng trùng ProductID
            $merged = [];
            foreach ($items as $it) {
                $pid = (int)($it['productId'] ?? 0);
                $qty = (int)($it['soLuong'] ?? 0);
                $price = (int)($it['donGia'] ?? 0);
                if ($pid <= 0 || $qty <= 0) continue;
                if ($price < 0) $price = 0;

                if (isset($merged[$pid])) {
                    $merged[$pid]['soLuong'] += $qty;
                    if ($price > 0) $merged[$pid]['donGia'] = $price;
                } else {
                    $merged[$pid] = ['productId' => $pid, 'soLuong' => $qty, 'donGia' => $price];
                }
            }

            if (empty($merged)) {
                throw new Exception("Danh sách sản phẩm nhập/xuất không hợp lệ!");
            }

            $stmtLock = $this->db->prepare("SELECT ProductID, TenSanPham, SoLuongTon, Gia FROM sanpham WHERE ProductID = :pid FOR UPDATE");
            $tongSL = 0;
            $tongGT = 0;

            foreach ($merged as $pid => &$m) {
                $stmtLock->execute([':pid' => $pid]);
                $sp = $stmtLock->fetch();
                if (!$sp) {
                    throw new Exception("Không tìm thấy sản phẩm mã #$pid!");
                }
                if ($loaiPhieu === 'XUAT' && $m['soLuong'] > (int)$sp['SoLuongTon']) {
                    throw new Exception("Sản phẩm \"" . $sp['TenSanPham'] . "\" chỉ còn tồn " . (int)$sp['SoLuongTon'] . ", không đủ để xuất " . $m['soLuong'] . "!");
                }
                if ($m['donGia'] <= 0) {
                    $m['donGia'] = (int)$sp['Gia'];
                }
                $tongSL += $m['soLuong'];
                $tongGT += $m['soLuong'] * $m['donGia'];
            }
            unset($m);

            $stmtPhieu = $this->db->prepare(
                "INSERT INTO phieukho (LoaiPhieu, NguoiLap, GhiChu, NgayLap, TongSoLuong, TongGiaTri)
                 VALUES (:loai, :nguoilap, :ghichu, NOW(), :tongsl, :tonggt)"
            );
            $stmtPhieu->execute([
                ':loai' => $loaiPhieu,
                ':nguoilap' => $nguoiLap,
                ':ghichu' => $ghiChu,
                ':tongsl' => $tongSL,
                ':tonggt' => $tongGT
            ]);
            $phieuId = $this->db->lastInsertId();

            $stmtCT = $this->db->prepare(
                "INSERT INTO chitietphieukho (PhieuID, ProductID, SoLuong, DonGia)
                 VALUES (:phieuId, :pid, :sl, :dg)"
            );
            $sqlStock = ($loaiPhieu === 'NHAP')
                ? "UPDATE sanpham SET SoLuongTon = SoLuongTon + :sl WHERE ProductID = :pid"
                : "UPDATE sanpham SET SoLuongTon = SoLuongTon - :sl WHERE ProductID = :pid";
            $stmtStock = $this->db->prepare($sqlStock);

            foreach ($merged as $m) {
                $stmtCT->execute([
                    ':phieuId' => $phieuId,
                    ':pid' => $m['productId'],
                    ':sl' => $m['soLuong'],
                    ':dg' => $m['donGia']
                ]);
                $stmtStock->execute([
                    ':sl' => $m['soLuong'],
                    ':pid' => $m['productId']
                ]);
            }

            $this->db->commit();
            return $phieuId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
