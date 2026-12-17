<?php
require_once __DIR__ . '/../config/database.php';

class DonHangModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    // Thanh toán đơn hàng
    public function thanhToanDonHang($username, $hoten, $sdt, $diachi, $tongtien, $phuongthuc) {
        if (!$this->db) return false;
        try {
            $this->db->beginTransaction();

            // 1. Cập nhật thông tin mới nhất của User
            $sqlUpdateUser = "UPDATE NguoiDung SET HoTen = :hoten, SoDienThoai = :sdt, DiaChi = :diachi WHERE UserName = :user";
            $stmtUser = $this->db->prepare($sqlUpdateUser);
            $stmtUser->execute([
                ':hoten' => $hoten,
                ':sdt' => $sdt,
                ':diachi' => $diachi,
                ':user' => $username
            ]);

            // 2. Tạo đơn hàng mới trong bảng DonHang
            $sqlOrder = "INSERT INTO DonHang (UserName, HoTenNguoiNhan, SdtNguoiNhan, NgayDat, TongTien, TrangThai, DiaChiGiaoHang, PhuongThucThanhToan)
                         VALUES (:user, :hoten, :sdt, NOW(), :tongtien, 0, :diachi, :phuongthuc)";
            $stmtOrder = $this->db->prepare($sqlOrder);
            $stmtOrder->execute([
                ':user' => $username,
                ':hoten' => $hoten,
                ':sdt' => $sdt,
                ':tongtien' => $tongtien,
                ':diachi' => $diachi,
                ':phuongthuc' => $phuongthuc
            ]);
            $orderId = $this->db->lastInsertId();

            // 3. Lấy sản phẩm từ giỏ hàng (ChiTietGioHang) và kiểm tra tồn kho / trạng thái kinh doanh
            $sqlCart = "SELECT ct.ProductID, ct.SoLuong, sp.TenSanPham, sp.Gia, sp.SoLuongTon, sp.TrangThai AS SpTrangThai, COALESCE(dm.TrangThai, 1) AS DmTrangThai
                        FROM GioHang gh 
                        INNER JOIN ChiTietGioHang ct ON gh.CartID = ct.CartID 
                        INNER JOIN SanPham sp ON ct.ProductID = sp.ProductID 
                        LEFT JOIN DanhMuc dm ON sp.CategoryID = dm.CategoryID
                        WHERE gh.UserName = :user
                        FOR UPDATE";
            $stmtCart = $this->db->prepare($sqlCart);
            $stmtCart->execute([':user' => $username]);
            $cartItems = $stmtCart->fetchAll();

            if (empty($cartItems)) {
                throw new Exception("Giỏ hàng của bạn đang trống!");
            }

            foreach ($cartItems as $item) {
                if ((int)$item['SpTrangThai'] !== 1 || (int)$item['DmTrangThai'] !== 1) {
                    throw new Exception("Sản phẩm \"" . $item['TenSanPham'] . "\" đã ngừng kinh doanh, vui lòng xóa khỏi giỏ hàng!");
                }
                if ((int)$item['SoLuong'] > (int)$item['SoLuongTon']) {
                    throw new Exception("Sản phẩm \"" . $item['TenSanPham'] . "\" chỉ còn " . (int)$item['SoLuongTon'] . " cái trong kho!");
                }
            }

            $sqlDetail = "INSERT INTO ChiTietDonHang (OrderID, ProductID, SoLuong, GiaTaiThoiDiemMua)
                          VALUES (:orderId, :pid, :qty, :gia)";
            $stmtDetail = $this->db->prepare($sqlDetail);

            $sqlDeductStock = "UPDATE SanPham SET SoLuongTon = SoLuongTon - :qty WHERE ProductID = :pid";
            $stmtDeductStock = $this->db->prepare($sqlDeductStock);

            foreach ($cartItems as $item) {
                $stmtDetail->execute([
                    ':orderId' => $orderId,
                    ':pid' => $item['ProductID'],
                    ':qty' => $item['SoLuong'],
                    ':gia' => $item['Gia']
                ]);
                $stmtDeductStock->execute([
                    ':qty' => $item['SoLuong'],
                    ':pid' => $item['ProductID']
                ]);
            }

            // 4. Xóa sạch giỏ hàng của user
            $sqlEmpty = "DELETE ct FROM ChiTietGioHang ct 
                         INNER JOIN GioHang gh ON ct.CartID = gh.CartID 
                         WHERE gh.UserName = :user";
            $stmtEmpty = $this->db->prepare($sqlEmpty);
            $stmtEmpty->execute([':user' => $username]);

            $this->db->commit();
            return $orderId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Thanh toán đơn hàng cho Khách vãng lai (không cần tài khoản, UserName = NULL)
    public function thanhToanDonHangKhachVangLai($guestCart, $hoten, $sdt, $diachi, $phuongthuc) {
        if (!$this->db) return false;
        if (empty($guestCart) || !is_array($guestCart)) {
            throw new Exception("Giỏ hàng của bạn đang trống!");
        }
        try {
            $this->db->beginTransaction();

            $validatedItems = [];
            $tongTienHang = 0;

            $sqlLock = "SELECT sp.ProductID, sp.TenSanPham, sp.Gia, sp.SoLuongTon, sp.TrangThai AS SpTrangThai, COALESCE(dm.TrangThai, 1) AS DmTrangThai
                        FROM SanPham sp
                        LEFT JOIN DanhMuc dm ON sp.CategoryID = dm.CategoryID
                        WHERE sp.ProductID = :pid
                        FOR UPDATE";
            $stmtLock = $this->db->prepare($sqlLock);

            foreach ($guestCart as $pid => $qty) {
                $pid = (int)$pid;
                $qty = (int)$qty;
                if ($pid <= 0 || $qty <= 0) continue;

                $stmtLock->execute([':pid' => $pid]);
                $sp = $stmtLock->fetch();
                if (!$sp || (int)$sp['SpTrangThai'] !== 1 || (int)$sp['DmTrangThai'] !== 1) {
                    throw new Exception("Có sản phẩm trong giỏ đã ngừng kinh doanh, vui lòng kiểm tra lại giỏ hàng!");
                }
                if ($qty > (int)$sp['SoLuongTon']) {
                    throw new Exception("Sản phẩm \"" . $sp['TenSanPham'] . "\" chỉ còn " . (int)$sp['SoLuongTon'] . " cái trong kho!");
                }

                $tongTienHang += (float)$sp['Gia'] * $qty;
                $validatedItems[] = [
                    'ProductID' => $pid,
                    'SoLuong' => $qty,
                    'Gia' => (float)$sp['Gia']
                ];
            }

            if (empty($validatedItems)) {
                throw new Exception("Giỏ hàng của bạn đang trống!");
            }

            $tongThanhToan = $tongTienHang + 30000;

            $sqlOrder = "INSERT INTO DonHang (UserName, HoTenNguoiNhan, SdtNguoiNhan, NgayDat, TongTien, TrangThai, DiaChiGiaoHang, PhuongThucThanhToan)
                         VALUES (NULL, :hoten, :sdt, NOW(), :tongtien, 0, :diachi, :phuongthuc)";
            $stmtOrder = $this->db->prepare($sqlOrder);
            $stmtOrder->execute([
                ':hoten' => $hoten,
                ':sdt' => $sdt,
                ':tongtien' => $tongThanhToan,
                ':diachi' => $diachi,
                ':phuongthuc' => $phuongthuc
            ]);
            $orderId = $this->db->lastInsertId();

            $sqlDetail = "INSERT INTO ChiTietDonHang (OrderID, ProductID, SoLuong, GiaTaiThoiDiemMua)
                          VALUES (:orderId, :pid, :qty, :gia)";
            $stmtDetail = $this->db->prepare($sqlDetail);

            $sqlDeductStock = "UPDATE SanPham SET SoLuongTon = SoLuongTon - :qty WHERE ProductID = :pid";
            $stmtDeductStock = $this->db->prepare($sqlDeductStock);

            foreach ($validatedItems as $item) {
                $stmtDetail->execute([
                    ':orderId' => $orderId,
                    ':pid' => $item['ProductID'],
                    ':qty' => $item['SoLuong'],
                    ':gia' => $item['Gia']
                ]);
                $stmtDeductStock->execute([
                    ':qty' => $item['SoLuong'],
                    ':pid' => $item['ProductID']
                ]);
            }

            $this->db->commit();
            return $orderId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Lịch sử đơn hàng của 1 khách hàng
    public function layLichSuDonHang($username) {
        if (!$this->db) return [];
        $sql = "SELECT dh.*, dh.DiaChiGiaoHang AS DiaChi, dh.PhuongThucThanhToan AS PhuongThuc,
                       COALESCE(dh.HoTenNguoiNhan, nd.HoTen) AS HoTen,
                       COALESCE(dh.SdtNguoiNhan, nd.SoDienThoai) AS SoDienThoai
                FROM DonHang dh
                LEFT JOIN NguoiDung nd ON dh.UserName = nd.UserName
                WHERE dh.UserName = :user 
                ORDER BY dh.OrderID DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user' => $username]);
        return $stmt->fetchAll();
    }

    // Lấy tất cả đơn hàng cho Admin
    public function layTatCaDonHang() {
        if (!$this->db) return [];
        $sql = "SELECT dh.*, dh.DiaChiGiaoHang AS DiaChi, dh.PhuongThucThanhToan AS PhuongThuc,
                       COALESCE(dh.HoTenNguoiNhan, nd.HoTen, 'Khách vãng lai') AS HoTen,
                       COALESCE(dh.SdtNguoiNhan, nd.SoDienThoai, '') AS SoDienThoai
                FROM DonHang dh
                LEFT JOIN NguoiDung nd ON dh.UserName = nd.UserName
                ORDER BY dh.OrderID DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Tra cứu đơn hàng bằng Mã đơn + SĐT nhận hàng (cho Khách vãng lai & Khách hàng)
    public function traCuuDonHang($orderId, $sdt) {
        if (!$this->db) return null;
        $sql = "SELECT dh.*, dh.DiaChiGiaoHang AS DiaChi, dh.PhuongThucThanhToan AS PhuongThuc,
                       COALESCE(dh.HoTenNguoiNhan, nd.HoTen, 'Khách vãng lai') AS HoTen,
                       COALESCE(dh.SdtNguoiNhan, nd.SoDienThoai, '') AS SoDienThoai
                FROM DonHang dh
                LEFT JOIN NguoiDung nd ON dh.UserName = nd.UserName
                WHERE dh.OrderID = :id AND COALESCE(dh.SdtNguoiNhan, nd.SoDienThoai) = :sdt
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => (int)$orderId, ':sdt' => $sdt]);
        return $stmt->fetch();
    }

    // Cập nhật trạng thái đơn (0: Chờ xử lý, 1: Đã xác nhận, 2: Đang giao, 3: Đã hoàn thành, 4: Đã hủy)
    // Giữ toàn vẹn tồn kho 2 chiều:
    // - Chưa hủy -> Đã hủy (4): cộng trả tồn kho
    // - Đã hủy (4) -> Mở lại (0,1,2,3): kiểm tra đủ tồn kho rồi trừ lại tồn kho
    public function capNhatTrangThai($orderId, $trangThaiMoi) {
        if (!$this->db) return false;
        $trangThaiMoi = (int)$trangThaiMoi;
        if (!in_array($trangThaiMoi, [0, 1, 2, 3, 4], true)) {
            throw new Exception("Trạng thái đơn hàng không hợp lệ!");
        }
        try {
            $this->db->beginTransaction();

            $stmtOld = $this->db->prepare("SELECT TrangThai FROM DonHang WHERE OrderID = :id FOR UPDATE");
            $stmtOld->execute([':id' => $orderId]);
            $oldRow = $stmtOld->fetch();
            if (!$oldRow) {
                throw new Exception("Không tìm thấy đơn hàng #$orderId!");
            }
            $trangThaiCu = (int)$oldRow['TrangThai'];

            if ($trangThaiCu === $trangThaiMoi) {
                $this->db->commit();
                return true;
            }

            // Chiều 1: Chưa hủy -> Đã hủy (4): cộng trả tồn kho
            if ($trangThaiCu !== 4 && $trangThaiMoi === 4) {
                $stmtItems = $this->db->prepare("SELECT ProductID, SoLuong FROM ChiTietDonHang WHERE OrderID = :id");
                $stmtItems->execute([':id' => $orderId]);
                $items = $stmtItems->fetchAll();

                $stmtRestore = $this->db->prepare("UPDATE SanPham SET SoLuongTon = SoLuongTon + :qty WHERE ProductID = :pid");
                foreach ($items as $item) {
                    $stmtRestore->execute([
                        ':qty' => (int)$item['SoLuong'],
                        ':pid' => (int)$item['ProductID']
                    ]);
                }
            }
            // Chiều 2: Đã hủy (4) -> Mở lại (0, 1, 2, 3): kiểm tra tồn kho và trừ lại
            elseif ($trangThaiCu === 4 && $trangThaiMoi !== 4) {
                $stmtItems = $this->db->prepare(
                    "SELECT ct.ProductID, ct.SoLuong, sp.TenSanPham, sp.SoLuongTon
                     FROM ChiTietDonHang ct
                     INNER JOIN SanPham sp ON ct.ProductID = sp.ProductID
                     WHERE ct.OrderID = :id
                     FOR UPDATE"
                );
                $stmtItems->execute([':id' => $orderId]);
                $items = $stmtItems->fetchAll();

                foreach ($items as $item) {
                    if ((int)$item['SoLuong'] > (int)$item['SoLuongTon']) {
                        throw new Exception("Không thể mở lại đơn hàng! Sản phẩm \"" . $item['TenSanPham'] . "\" chỉ còn " . (int)$item['SoLuongTon'] . " cái trong kho.");
                    }
                }

                $stmtDeduct = $this->db->prepare("UPDATE SanPham SET SoLuongTon = SoLuongTon - :qty WHERE ProductID = :pid");
                foreach ($items as $item) {
                    $stmtDeduct->execute([
                        ':qty' => (int)$item['SoLuong'],
                        ':pid' => (int)$item['ProductID']
                    ]);
                }
            }

            $sql = "UPDATE DonHang SET TrangThai = :trangthai WHERE OrderID = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':trangthai' => $trangThaiMoi,
                ':id' => $orderId
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Khách hàng tự hủy đơn khi còn ở trạng thái Chờ xử lý (0) + hoàn tồn kho
    public function huyDonHangKhach($orderId, $username) {
        if (!$this->db) return false;
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("SELECT UserName, TrangThai FROM DonHang WHERE OrderID = :id FOR UPDATE");
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();

            if (!$order || strcasecmp($order['UserName'], $username) !== 0) {
                throw new Exception("Không tìm thấy đơn hàng của bạn!");
            }
            if ((int)$order['TrangThai'] !== 0) {
                throw new Exception("Chỉ có thể hủy đơn hàng đang ở trạng thái Chờ xử lý!");
            }

            // Hoàn trả số lượng tồn kho
            $stmtItems = $this->db->prepare("SELECT ProductID, SoLuong FROM ChiTietDonHang WHERE OrderID = :id");
            $stmtItems->execute([':id' => $orderId]);
            $items = $stmtItems->fetchAll();

            $stmtRestore = $this->db->prepare("UPDATE SanPham SET SoLuongTon = SoLuongTon + :qty WHERE ProductID = :pid");
            foreach ($items as $item) {
                $stmtRestore->execute([
                    ':qty' => (int)$item['SoLuong'],
                    ':pid' => (int)$item['ProductID']
                ]);
            }

            $stmtUp = $this->db->prepare("UPDATE DonHang SET TrangThai = 4 WHERE OrderID = :id");
            $stmtUp->execute([':id' => $orderId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Thống kê tổng quan doanh thu (chỉ tính đơn Đã hoàn thành = 3)
    public function layThongKeDoanhThu() {
        if (!$this->db) {
            return ['tongDoanhThu' => 0, 'doanhThuThangNay' => 0, 'donHoanThanh' => 0, 'donChoXuLy' => 0, 'donDaHuy' => 0];
        }
        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN TrangThai = 3 THEN TongTien ELSE 0 END), 0) AS tongDoanhThu,
                    COALESCE(SUM(CASE WHEN TrangThai = 3 AND YEAR(NgayDat) = YEAR(CURDATE()) AND MONTH(NgayDat) = MONTH(CURDATE()) THEN TongTien ELSE 0 END), 0) AS doanhThuThangNay,
                    SUM(CASE WHEN TrangThai = 3 THEN 1 ELSE 0 END) AS donHoanThanh,
                    SUM(CASE WHEN TrangThai = 0 THEN 1 ELSE 0 END) AS donChoXuLy,
                    SUM(CASE WHEN TrangThai = 4 THEN 1 ELSE 0 END) AS donDaHuy
                FROM DonHang";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetch() ?: ['tongDoanhThu' => 0, 'doanhThuThangNay' => 0, 'donHoanThanh' => 0, 'donChoXuLy' => 0, 'donDaHuy' => 0];
    }

    // Doanh thu 6 tháng gần nhất liên tiếp (tính đến tháng hiện tại, kể cả tháng = 0)
    public function layDoanhThuTheoThang($limit = 6) {
        if (!$this->db) return [];
        $limit = max(1, (int)$limit);
        $startDate = date('Y-m-01 00:00:00', strtotime('-' . ($limit - 1) . ' months'));

        $sql = "SELECT DATE_FORMAT(NgayDat, '%Y-%m') AS KyThang,
                       COALESCE(SUM(TongTien), 0) AS DoanhThu,
                       COUNT(*) AS SoDon
                FROM DonHang
                WHERE TrangThai = 3 AND NgayDat >= :startDate
                GROUP BY KyThang";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':startDate' => $startDate]);
        $rows = $stmt->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['KyThang']] = [
                'DoanhThu' => (float)$r['DoanhThu'],
                'SoDon' => (int)$r['SoDon']
            ];
        }

        $result = [];
        for ($i = $limit - 1; $i >= 0; $i--) {
            $ts = strtotime("-$i months");
            $ky = date('Y-m', $ts);
            $result[] = [
                'KyThang' => $ky,
                'Thang' => date('m/Y', $ts),
                'DoanhThu' => $map[$ky]['DoanhThu'] ?? 0,
                'SoDon' => $map[$ky]['SoDon'] ?? 0
            ];
        }
        return $result;
    }

    // Top sản phẩm bán chạy (tính trên đơn Đã hoàn thành = 3)
    public function layTopSanPhamBanChay($limit = 5) {
        if (!$this->db) return [];
        $sql = "SELECT sp.ProductID, sp.TenSanPham, sp.HinhAnh, sp.SoLuongTon,
                       SUM(ct.SoLuong) AS TongBan,
                       SUM(ct.SoLuong * ct.GiaTaiThoiDiemMua) AS DoanhThu
                FROM ChiTietDonHang ct
                INNER JOIN DonHang dh ON ct.OrderID = dh.OrderID
                INNER JOIN SanPham sp ON ct.ProductID = sp.ProductID
                WHERE dh.TrangThai = 3
                GROUP BY sp.ProductID, sp.TenSanPham, sp.HinhAnh, sp.SoLuongTon
                ORDER BY TongBan DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Lấy chi tiết đơn hàng
    public function layChiTietDonHang($orderId) {
        if (!$this->db) return [];
        $sql = "SELECT ct.*, ct.GiaTaiThoiDiemMua AS DonGia, 
                       (ct.SoLuong * ct.GiaTaiThoiDiemMua) AS ThanhTien,
                       sp.TenSanPham, sp.HinhAnh 
                FROM ChiTietDonHang ct
                INNER JOIN SanPham sp ON ct.ProductID = sp.ProductID
                WHERE ct.OrderID = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $orderId]);
        return $stmt->fetchAll();
    }

    public function layDonHangTheoId($orderId) {
        if (!$this->db) return null;
        $sql = "SELECT dh.*, dh.DiaChiGiaoHang AS DiaChi, dh.PhuongThucThanhToan AS PhuongThuc,
                       COALESCE(dh.HoTenNguoiNhan, nd.HoTen, 'Khách vãng lai') AS HoTen,
                       COALESCE(dh.SdtNguoiNhan, nd.SoDienThoai, '') AS SoDienThoai
                FROM DonHang dh
                LEFT JOIN NguoiDung nd ON dh.UserName = nd.UserName
                WHERE dh.OrderID = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $orderId]);
        return $stmt->fetch();
    }
}
