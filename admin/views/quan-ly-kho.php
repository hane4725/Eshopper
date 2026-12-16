<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="font-weight-bold text-primary m-0"><i class="fas fa-warehouse mr-2"></i>Quản Lý Kho Hàng & Chứng Từ</h3>
    <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyKho&action=lapPhieu" class="btn btn-success font-weight-bold">
        <i class="fas fa-plus-circle mr-1"></i>Lập Phiếu Nhập / Xuất Kho
    </a>
</div>

<?php if (!empty($spSapHet)): ?>
<div class="alert alert-warning border-warning shadow-sm mb-4">
    <h6 class="font-weight-bold mb-2"><i class="fas fa-exclamation-triangle mr-1"></i>Cảnh Báo Tồn Kho Sắp Hết (≤ 5 sản phẩm): <?= count($spSapHet) ?> mặt hàng</h6>
    <div class="d-flex flex-wrap" style="gap: 8px;">
        <?php foreach (array_slice($spSapHet, 0, 10) as $sp): ?>
            <span class="badge badge-light border text-dark p-2">
                <?= htmlspecialchars($sp['TenSanPham']) ?> —
                <strong class="<?= ((int)$sp['SoLuongTon'] === 0) ? 'text-danger' : 'text-warning' ?>">Còn <?= (int)$sp['SoLuongTon'] ?></strong>
            </span>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Tab lọc loại phiếu -->
<?php $curLoai = $loaiFilter ?? 'all'; ?>
<ul class="nav nav-tabs mb-3 font-weight-bold">
    <li class="nav-item">
        <a class="nav-link <?= ($curLoai === 'all') ? 'active text-primary' : 'text-secondary' ?>" href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyKho&loai=all">
            Tất cả <span class="badge badge-primary ml-1"><?= (int)$countAll ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($curLoai === 'NHAP') ? 'active text-success' : 'text-secondary' ?>" href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyKho&loai=NHAP">
            Phiếu Nhập Kho <span class="badge badge-success ml-1"><?= (int)$countNhap ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($curLoai === 'XUAT') ? 'active text-danger' : 'text-secondary' ?>" href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyKho&loai=XUAT">
            Phiếu Xuất Kho <span class="badge badge-danger ml-1"><?= (int)$countXuat ?></span>
        </a>
    </li>
</ul>

<div class="table-responsive">
    <table class="table table-bordered table-hover text-center bg-white shadow-sm">
        <thead class="bg-primary text-white">
            <tr>
                <th>Mã Phiếu</th>
                <th>Loại Phiếu</th>
                <th>Ngày Lập</th>
                <th>Người Lập</th>
                <th>Tổng Số Lượng</th>
                <th>Tổng Giá Trị</th>
                <th>Ghi Chú</th>
                <th>Chi Tiết</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($dsPhieu)): ?>
                <?php foreach ($dsPhieu as $p): ?>
                    <tr>
                        <td class="align-middle font-weight-bold text-primary">#<?= (int)$p['PhieuID'] ?></td>
                        <td class="align-middle">
                            <?php if ($p['LoaiPhieu'] === 'NHAP'): ?>
                                <span class="badge badge-success px-2 py-1"><i class="fas fa-arrow-down mr-1"></i>Nhập Kho</span>
                            <?php else: ?>
                                <span class="badge badge-danger px-2 py-1"><i class="fas fa-arrow-up mr-1"></i>Xuất Kho</span>
                            <?php endif; ?>
                        </td>
                        <td class="align-middle"><?= date('d/m/Y H:i', strtotime($p['NgayLap'])) ?></td>
                        <td class="align-middle font-weight-bold"><?= htmlspecialchars($p['NguoiLap']) ?></td>
                        <td class="align-middle font-weight-bold"><?= (int)$p['TongSoLuong'] ?></td>
                        <td class="align-middle text-danger font-weight-bold"><?= number_format((float)$p['TongGiaTri'], 0, ',', '.') ?> đ</td>
                        <td class="align-middle text-left"><?= htmlspecialchars($p['GhiChu'] ?? '') ?></td>
                        <td class="align-middle">
                            <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyKho&action=chiTiet&id=<?= (int)$p['PhieuID'] ?>" class="btn btn-sm btn-info">
                                <i class="fa fa-eye mr-1"></i>Xem
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-muted py-4">Chưa có chứng từ nhập/xuất kho nào.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
