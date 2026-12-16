<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="font-weight-bold text-primary m-0">
        <i class="fas fa-file-alt mr-2"></i>Chi Tiết <?= ($phieu['LoaiPhieu'] === 'NHAP') ? 'Phiếu Nhập Kho' : 'Phiếu Xuất Kho' ?> #<?= (int)$phieu['PhieuID'] ?>
    </h3>
    <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyKho" class="btn btn-secondary">
        <i class="fa fa-arrow-left mr-1"></i>Quay lại danh sách
    </a>
</div>

<div class="card border-primary mb-4 shadow-sm">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-1"><strong>Loại phiếu:</strong>
                    <?php if ($phieu['LoaiPhieu'] === 'NHAP'): ?>
                        <span class="badge badge-success px-2 py-1">Nhập Kho</span>
                    <?php else: ?>
                        <span class="badge badge-danger px-2 py-1">Xuất Kho</span>
                    <?php endif; ?>
                </p>
                <p class="mb-1"><strong>Người lập:</strong> <?= htmlspecialchars($phieu['NguoiLap']) ?></p>
                <p class="mb-0"><strong>Ghi chú:</strong> <?= htmlspecialchars($phieu['GhiChu'] ?: 'Không có') ?></p>
            </div>
            <div class="col-md-6">
                <p class="mb-1"><strong>Ngày lập:</strong> <?= date('d/m/Y H:i', strtotime($phieu['NgayLap'])) ?></p>
                <p class="mb-1"><strong>Tổng số lượng:</strong> <strong class="text-primary"><?= (int)$phieu['TongSoLuong'] ?></strong></p>
                <p class="mb-0"><strong>Tổng giá trị:</strong> <strong class="text-danger"><?= number_format((float)$phieu['TongGiaTri'], 0, ',', '.') ?> đ</strong></p>
            </div>
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-bordered text-center bg-white shadow-sm">
        <thead class="bg-primary text-white">
            <tr>
                <th>Mã SP</th>
                <th>Sản Phẩm</th>
                <th>Số Lượng</th>
                <th>Đơn Giá</th>
                <th>Thành Tiền</th>
                <th>Tồn Hiện Tại</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($chiTiet as $ct): ?>
                <tr>
                    <td class="align-middle font-weight-bold">#<?= (int)$ct['ProductID'] ?></td>
                    <td class="align-middle text-left font-weight-bold"><?= htmlspecialchars($ct['TenSanPham']) ?></td>
                    <td class="align-middle font-weight-bold"><?= (int)$ct['SoLuong'] ?></td>
                    <td class="align-middle"><?= number_format((float)$ct['DonGia'], 0, ',', '.') ?> đ</td>
                    <td class="align-middle text-danger font-weight-bold"><?= number_format((float)$ct['ThanhTien'], 0, ',', '.') ?> đ</td>
                    <td class="align-middle"><span class="badge badge-info p-2"><?= (int)$ct['SoLuongTon'] ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
