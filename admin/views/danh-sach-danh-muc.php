<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="font-weight-bold text-primary m-0"><i class="fas fa-tags mr-2"></i>Quản Lý Danh Mục</h3>
    <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDanhMuc&action=them" class="btn btn-success font-weight-bold">
        <i class="fas fa-plus-circle mr-1"></i>Thêm Mới Danh Mục
    </a>
</div>

<!-- Tab lọc trạng thái -->
<?php
    $dmTabBase = BASE_URL . '/admin/index.php?controller=QuanLyDanhMuc';
    $curDmTab = $trangThaiFilter ?? 'all';
?>
<ul class="nav nav-tabs mb-3 font-weight-bold">
    <li class="nav-item">
        <a class="nav-link <?= ($curDmTab === 'all') ? 'active text-primary' : 'text-secondary' ?>" href="<?= $dmTabBase ?>&trang_thai=all">
            Tất cả <span class="badge badge-primary ml-1"><?= (int)($countAll ?? 0) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($curDmTab === '1') ? 'active text-success' : 'text-secondary' ?>" href="<?= $dmTabBase ?>&trang_thai=1">
            Đang hiển thị <span class="badge badge-success ml-1"><?= (int)($countActive ?? 0) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($curDmTab === '0') ? 'active text-dark' : 'text-secondary' ?>" href="<?= $dmTabBase ?>&trang_thai=0">
            Đã ẩn <span class="badge badge-secondary ml-1"><?= (int)($countHidden ?? 0) ?></span>
        </a>
    </li>
</ul>

<?php
    $canEditDm = canAccessAdmin('QuanLyDanhMuc', 'sua');
    $canDeleteDm = canAccessAdmin('QuanLyDanhMuc', 'xoa');
    $showActionDm = $canEditDm || $canDeleteDm;
?>
<div class="table-responsive">
    <table class="table table-bordered table-hover text-center bg-white shadow-sm">
        <thead class="bg-primary text-white">
            <tr>
                <th>Mã Danh Mục</th>
                <th>Hình Ảnh Banner</th>
                <th>Tên Danh Mục</th>
                <th>Trạng Thái</th>
                <?php if ($showActionDm): ?>
                    <th>Thao Tác</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($dsDanhMuc)): ?>
                <?php foreach ($dsDanhMuc as $dm): ?>
                    <?php $isActiveDm = ((int)($dm['TrangThai'] ?? 1) === 1); ?>
                    <tr class="<?= $isActiveDm ? '' : 'table-secondary' ?>">
                        <td class="align-middle font-weight-bold">#<?= $dm['CategoryID'] ?></td>
                        <td class="align-middle">
                            <?php if (!empty($dm['AnhDM'])): ?>
                                <img src="<?= BASE_URL . '/' . htmlspecialchars($dm['AnhDM']) ?>" alt="" style="width: 100px; height: 50px; object-fit: cover; border-radius: 4px;">
                            <?php else: ?>
                                <span class="text-muted">Không có ảnh</span>
                            <?php endif; ?>
                        </td>
                        <td class="align-middle font-weight-bold text-left"><?= htmlspecialchars($dm['TenDanhMuc']) ?></td>
                        <td class="align-middle">
                            <?php if ($isActiveDm): ?>
                                <span class="badge badge-success px-2 py-1">Hiển thị</span>
                            <?php else: ?>
                                <span class="badge badge-secondary px-2 py-1">Đã ẩn</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($showActionDm): ?>
                            <td class="align-middle">
                                <?php if ($canEditDm): ?>
                                    <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDanhMuc&action=sua&nId=<?= $dm['CategoryID'] ?>" class="btn btn-sm btn-info mr-1">
                                        <i class="fa fa-edit"></i> Sửa
                                    </a>
                                <?php endif; ?>
                                <?php if ($canDeleteDm): ?>
                                    <?php if ($isActiveDm): ?>
                                        <form action="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDanhMuc&action=xoa" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn danh mục này khỏi website?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="nId" value="<?= $dm['CategoryID'] ?>">
                                            <button type="submit" class="btn btn-sm btn-warning">
                                                <i class="fa fa-eye-slash"></i> Ẩn
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDanhMuc&action=khoiPhuc" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="nId" value="<?= $dm['CategoryID'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="fa fa-undo"></i> Khôi phục
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?= $showActionDm ? 5 : 4 ?>" class="text-muted py-4">Chưa có danh mục nào.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
