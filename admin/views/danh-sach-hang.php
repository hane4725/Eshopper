<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="font-weight-bold text-primary m-0"><i class="fas fa-copyright mr-2"></i>Quản Lý Hãng Sản Xuất</h3>
    <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyHang&action=them" class="btn btn-success font-weight-bold">
        <i class="fas fa-plus-circle mr-1"></i>Thêm Mới Hãng SX
    </a>
</div>

<!-- Tab lọc trạng thái -->
<?php
    $hTabBase = BASE_URL . '/admin/index.php?controller=QuanLyHang';
    $curHTab = $trangThaiFilter ?? 'all';
?>
<div style="max-width: 860px; margin: 0 auto;">
    <ul class="nav nav-tabs mb-3 font-weight-bold">
        <li class="nav-item">
            <a class="nav-link <?= ($curHTab === 'all') ? 'active text-primary' : 'text-secondary' ?>" href="<?= $hTabBase ?>&trang_thai=all">
                Tất cả <span class="badge badge-primary ml-1"><?= (int)($countAll ?? 0) ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($curHTab === '1') ? 'active text-success' : 'text-secondary' ?>" href="<?= $hTabBase ?>&trang_thai=1">
                Đang hiển thị <span class="badge badge-success ml-1"><?= (int)($countActive ?? 0) ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($curHTab === '0') ? 'active text-dark' : 'text-secondary' ?>" href="<?= $hTabBase ?>&trang_thai=0">
                Đã ẩn <span class="badge badge-secondary ml-1"><?= (int)($countHidden ?? 0) ?></span>
            </a>
        </li>
    </ul>

    <div class="table-responsive">
        <table class="table table-bordered table-hover text-center bg-white shadow-sm">
            <thead class="bg-primary text-white">
                <tr>
                    <th>Mã Hãng</th>
                    <th>Tên Hãng Sản Xuất</th>
                    <th>Trạng Thái</th>
                    <th>Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($dsHang)): ?>
                    <?php foreach ($dsHang as $h): ?>
                        <?php $isActiveH = ((int)($h['TrangThai'] ?? 1) === 1); ?>
                        <tr class="<?= $isActiveH ? '' : 'table-secondary' ?>">
                            <td class="align-middle font-weight-bold">#<?= $h['BrandID'] ?></td>
                            <td class="align-middle font-weight-bold text-left"><?= htmlspecialchars($h['TenHang']) ?></td>
                            <td class="align-middle">
                                <?php if ($isActiveH): ?>
                                    <span class="badge badge-success px-2 py-1">Hiển thị</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary px-2 py-1">Đã ẩn</span>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle">
                                <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyHang&action=sua&nId=<?= $h['BrandID'] ?>" class="btn btn-sm btn-info mr-1">
                                    <i class="fa fa-edit"></i> Sửa
                                </a>
                                <?php if ($isActiveH): ?>
                                    <form action="<?= BASE_URL ?>/admin/index.php?controller=QuanLyHang&action=xoa" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn hãng sản xuất này?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="nId" value="<?= $h['BrandID'] ?>">
                                        <button type="submit" class="btn btn-sm btn-warning">
                                            <i class="fa fa-eye-slash"></i> Ẩn
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form action="<?= BASE_URL ?>/admin/index.php?controller=QuanLyHang&action=khoiPhuc" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="nId" value="<?= $h['BrandID'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="fa fa-undo"></i> Khôi phục
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-muted py-4">Chưa có hãng sản xuất nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
