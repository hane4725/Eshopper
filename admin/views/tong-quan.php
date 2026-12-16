<?php require_once __DIR__ . '/../includes/header.php'; ?>

<h3 class="font-weight-bold mb-4 text-primary"><i class="fas fa-chart-line mr-2"></i>Tổng Quan Hệ Thống</h3>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card bg-primary text-white p-3 shadow-sm" style="border-radius: 10px;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase m-0">Sản Phẩm</h6>
                    <h2 class="font-weight-bold m-0 mt-2"><?= $tongSP ?></h2>
                </div>
                <i class="fas fa-boxes fa-3x opacity-50"></i>
            </div>
            <?php if ($adminRole === 0): ?>
                <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLySanPham" class="text-white mt-3 d-block small">Quản lý sản phẩm <i class="fa fa-arrow-right ml-1"></i></a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLySanPham&action=them" class="text-white mt-3 d-block small">Thêm sản phẩm mới <i class="fa fa-plus ml-1"></i></a>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card bg-success text-white p-3 shadow-sm" style="border-radius: 10px;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase m-0">Đơn Hàng</h6>
                    <h2 class="font-weight-bold m-0 mt-2"><?= $tongDH ?></h2>
                </div>
                <i class="fas fa-file-invoice fa-3x opacity-50"></i>
            </div>
            <?php if (canAccessAdmin('QuanLyDonHang', 'index')): ?>
                <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDonHang" class="text-white mt-3 d-block small">
                    <?= ($adminRole === 0) ? 'Quản lý đơn hàng' : 'Xem danh sách đơn hàng' ?> <i class="fa fa-arrow-right ml-1"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card bg-warning text-white p-3 shadow-sm" style="border-radius: 10px;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase m-0">Người Dùng</h6>
                    <h2 class="font-weight-bold m-0 mt-2"><?= $tongUser ?></h2>
                </div>
                <i class="fas fa-users fa-3x opacity-50"></i>
            </div>
            <?php if ($adminRole === 0): ?>
                <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyNguoiDung" class="text-white mt-3 d-block small">Quản lý tài khoản <i class="fa fa-arrow-right ml-1"></i></a>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card bg-info text-white p-3 shadow-sm" style="border-radius: 10px;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase m-0">Danh Mục</h6>
                    <h2 class="font-weight-bold m-0 mt-2"><?= $tongDM ?></h2>
                </div>
                <i class="fas fa-tags fa-3x opacity-50"></i>
            </div>
            <?php if ($adminRole === 0): ?>
                <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDanhMuc" class="text-white mt-3 d-block small">Quản lý danh mục <i class="fa fa-arrow-right ml-1"></i></a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDanhMuc&action=them" class="text-white mt-3 d-block small">Thêm danh mục mới <i class="fa fa-plus ml-1"></i></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($adminRole === 0): ?>
<!-- Thống kê doanh thu & Sản phẩm bán chạy -->
<div class="row mt-2">
    <div class="col-md-4 mb-4">
        <div class="card border-left-success shadow-sm p-3 h-100" style="border-left: 4px solid #28a745; border-radius: 10px;">
            <div class="text-muted small font-weight-bold text-uppercase">Tổng Doanh Thu (Đơn hoàn thành)</div>
            <h3 class="font-weight-bold text-success mt-2 mb-1"><?= number_format((float)($thongKeDT['tongDoanhThu'] ?? 0), 0, ',', '.') ?> đ</h3>
            <div class="small text-muted">Tháng này: <strong class="text-dark"><?= number_format((float)($thongKeDT['doanhThuThangNay'] ?? 0), 0, ',', '.') ?> đ</strong></div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm p-3 h-100" style="border-left: 4px solid #ffc107; border-radius: 10px;">
            <div class="text-muted small font-weight-bold text-uppercase">Đơn Chờ Xử Lý</div>
            <h3 class="font-weight-bold text-warning mt-2 mb-1"><?= (int)($thongKeDT['donChoXuLy'] ?? 0) ?> đơn</h3>
            <div class="small text-muted">Hoàn thành: <strong class="text-success"><?= (int)($thongKeDT['donHoanThanh'] ?? 0) ?></strong> | Đã hủy: <strong class="text-danger"><?= (int)($thongKeDT['donDaHuy'] ?? 0) ?></strong></div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm p-3 h-100" style="border-left: 4px solid #007bff; border-radius: 10px;">
            <div class="text-muted small font-weight-bold text-uppercase">Tỷ Lệ Hoàn Thành</div>
            <?php
                $tyLe = ($tongDH > 0) ? round(((int)($thongKeDT['donHoanThanh'] ?? 0) / $tongDH) * 100, 1) : 0;
            ?>
            <h3 class="font-weight-bold text-primary mt-2 mb-1"><?= $tyLe ?>%</h3>
            <div class="small text-muted">Trên tổng số <strong><?= (int)$tongDH ?></strong> đơn hàng</div>
        </div>
    </div>
</div>

<div class="row mt-1 mb-4">
    <div class="col-lg-7 mb-4 mb-lg-0">
        <div class="card shadow-sm p-3 h-100" style="border-radius: 10px;">
            <h5 class="font-weight-bold mb-3 text-primary"><i class="fas fa-chart-bar mr-1"></i>Biểu Đồ Doanh Thu Theo Tháng</h5>
            <?php if (!empty($doanhThuThang)): ?>
                <canvas id="revenueChart" height="140"></canvas>
            <?php else: ?>
                <p class="text-muted text-center my-5">Chưa có đơn hàng hoàn thành để vẽ biểu đồ doanh thu.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm p-3 h-100" style="border-radius: 10px;">
            <h5 class="font-weight-bold mb-3 text-primary"><i class="fas fa-fire mr-1 text-danger"></i>Top 5 Sản Phẩm Bán Chạy</h5>
            <?php if (!empty($topSanPham)): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Sản Phẩm</th>
                                <th class="text-center">Đã Bán</th>
                                <th class="text-right">Doanh Thu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topSanPham as $tp): ?>
                                <tr>
                                    <td class="align-middle small font-weight-bold"><?= htmlspecialchars($tp['TenSanPham']) ?></td>
                                    <td class="align-middle text-center"><span class="badge badge-success"><?= (int)$tp['TongBan'] ?></span></td>
                                    <td class="align-middle text-right text-danger small font-weight-bold"><?= number_format((float)$tp['DoanhThu'], 0, ',', '.') ?> đ</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center my-5">Chưa có dữ liệu sản phẩm bán chạy.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($doanhThuThang)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function() {
    var ctx = document.getElementById('revenueChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($doanhThuThang, 'Thang')) ?>,
            datasets: [{
                label: 'Doanh thu (VNĐ)',
                data: <?= json_encode(array_map('floatval', array_column($doanhThuThang, 'DoanhThu'))) ?>,
                backgroundColor: 'rgba(0, 120, 255, 0.75)',
                borderColor: 'rgba(0, 120, 255, 1)',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString('vi-VN') + ' đ';
                        }
                    }
                }
            }
        }
    });
})();
</script>
<?php endif; ?>

<div class="mt-4">
    <h5 class="font-weight-bold mb-3"><i class="fas fa-clock mr-1"></i>Đơn Hàng Gần Đây</h5>
    <div class="table-responsive">
        <table class="table table-bordered text-center mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Mã Đơn</th>
                    <th>Ngày Đặt</th>
                    <th>Khách Hàng</th>
                    <th>Số Điện Thoại</th>
                    <th>Tổng Tiền</th>
                    <th>Trạng Thái</th>
                    <th>Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($donHangMoi)): ?>
                    <?php foreach ($donHangMoi as $dh): ?>
                        <tr>
                            <td class="font-weight-bold text-primary">#<?= $dh['OrderID'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($dh['NgayDat'])) ?></td>
                            <td><?= htmlspecialchars($dh['HoTen']) ?></td>
                            <td><?= htmlspecialchars($dh['SoDienThoai']) ?></td>
                            <td class="text-danger font-weight-bold"><?= number_format($dh['TongTien'], 0, ',', '.') ?> đ</td>
                            <td>
                                <?php
                                switch ($dh['TrangThai']) {
                                    case 0: echo '<span class="badge badge-warning p-2">Chờ xử lý</span>'; break;
                                    case 1: echo '<span class="badge badge-primary p-2">Đã xác nhận</span>'; break;
                                    case 2: echo '<span class="badge badge-info p-2">Đang giao hàng</span>'; break;
                                    case 3: echo '<span class="badge badge-success p-2">Đã hoàn thành</span>'; break;
                                    case 4: echo '<span class="badge badge-danger p-2">Đã hủy</span>'; break;
                                }
                                ?>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDonHang&action=chiTiet&id=<?= $dh['OrderID'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fa fa-eye"></i> Xem
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-muted">Chưa có đơn hàng nào trong hệ thống.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
