<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="font-weight-bold text-primary m-0"><i class="fas fa-boxes mr-2"></i>Quản Lý Hàng Hóa</h3>
    <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLySanPham&action=them" class="btn btn-success font-weight-bold">
        <i class="fas fa-plus-circle mr-1"></i>Thêm Mới Hàng Hóa
    </a>
</div>

<!-- Lọc theo danh mục & Tìm kiếm -->
<div class="bg-light p-3 rounded mb-4 border">
    <form action="<?= BASE_URL ?>/admin/index.php" method="GET" class="form-row align-items-center">
        <input type="hidden" name="controller" value="QuanLySanPham">
        <input type="hidden" name="trang_thai" value="<?= htmlspecialchars($trangThaiFilter ?? 'all') ?>">
        
        <div class="col-md-4 mb-2 mb-md-0">
            <label class="font-weight-bold mr-2">Chọn Danh Mục:</label>
            <select name="id_dm" class="form-control" onchange="this.form.submit()">
                <?php foreach ($dsDanhMuc as $dm): ?>
                    <option value="<?= $dm['CategoryID'] ?>" <?= ($dm['CategoryID'] == $selectedCatId) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dm['TenDanhMuc']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-5 mb-2 mb-md-0">
            <label class="font-weight-bold mr-2">Tìm kiếm trong danh mục:</label>
            <div class="input-group">
                <input type="text" name="tuKhoa" class="form-control" placeholder="Nhập tên sản phẩm..." value="<?= htmlspecialchars($tuKhoa ?? '') ?>">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Tìm</button>
                </div>
            </div>
        </div>

        <div class="col-md-3 text-right">
            <label class="d-block">&nbsp;</label>
            <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLySanPham&id_dm=<?= $selectedCatId ?>" class="btn btn-outline-secondary">
                <i class="fa fa-sync-alt mr-1"></i>Làm mới
            </a>
        </div>
    </form>
</div>

<!-- Tab lọc trạng thái -->
<?php
    $spTabBase = BASE_URL . '/admin/index.php?controller=QuanLySanPham&id_dm=' . (int)$selectedCatId . (!empty($tuKhoa) ? '&tuKhoa=' . urlencode($tuKhoa) : '');
    $curSpTab = $trangThaiFilter ?? 'all';
?>
<ul class="nav nav-tabs mb-3 font-weight-bold">
    <li class="nav-item">
        <a class="nav-link <?= ($curSpTab === 'all') ? 'active text-primary' : 'text-secondary' ?>" href="<?= $spTabBase ?>&trang_thai=all">
            Tất cả <span class="badge badge-primary ml-1"><?= (int)($countAll ?? 0) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($curSpTab === '1') ? 'active text-success' : 'text-secondary' ?>" href="<?= $spTabBase ?>&trang_thai=1">
            Đang bán <span class="badge badge-success ml-1"><?= (int)($countActive ?? 0) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($curSpTab === '0') ? 'active text-dark' : 'text-secondary' ?>" href="<?= $spTabBase ?>&trang_thai=0">
            Ngừng bán <span class="badge badge-secondary ml-1"><?= (int)($countHidden ?? 0) ?></span>
        </a>
    </li>
</ul>

<!-- Bảng hiển thị danh sách sản phẩm (thay cho GridView trong NoiDung_HH.aspx) -->
<?php
    $canEditSp = canAccessAdmin('QuanLySanPham', 'sua');
    $canDeleteSp = canAccessAdmin('QuanLySanPham', 'xoa');
    $showActionSp = $canEditSp || $canDeleteSp;
?>
<div class="table-responsive">
    <table class="table table-bordered table-hover text-center bg-white shadow-sm">
        <thead class="bg-primary text-white">
            <tr>
                <th>Mã</th>
                <th>Hình Ảnh</th>
                <th>Tên Sản Phẩm</th>
                <th>Đơn Giá</th>
                <th>Tồn Kho</th>
                <th>Hãng SX</th>
                <th>Trạng Thái</th>
                <?php if ($showActionSp): ?>
                    <th>Thao Tác</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($dsSanPham)): ?>
                <?php foreach ($dsSanPham as $sp): ?>
                    <?php $isActiveSp = ((int)($sp['TrangThai'] ?? 1) === 1); ?>
                    <tr class="<?= $isActiveSp ? '' : 'table-secondary' ?>">
                        <td class="align-middle font-weight-bold">#<?= $sp['ProductID'] ?></td>
                        <td class="align-middle">
                            <img src="<?= BASE_URL . '/' . htmlspecialchars($sp['HinhAnh']) ?>" alt="" style="width: 60px; height: 60px; object-fit: contain;">
                        </td>
                        <td class="align-middle text-left font-weight-bold">
                            <?= htmlspecialchars($sp['TenSanPham']) ?>
                        </td>
                        <td class="align-middle text-danger font-weight-bold">
                            <?= number_format($sp['Gia'], 0, ',', '.') ?> đ
                        </td>
                        <td class="align-middle">
                            <span class="badge <?= ($sp['SoLuongTon'] > 0) ? 'badge-success' : 'badge-danger' ?> p-2 font-weight-bold">
                                <?= $sp['SoLuongTon'] ?>
                            </span>
                        </td>
                        <td class="align-middle"><?= htmlspecialchars($sp['TenHang'] ?? 'PC (Không hãng)') ?></td>
                        <td class="align-middle">
                            <?php if ($isActiveSp): ?>
                                <span class="badge badge-success px-2 py-1">Đang bán</span>
                            <?php else: ?>
                                <span class="badge badge-secondary px-2 py-1">Ngừng bán</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($showActionSp): ?>
                            <td class="align-middle">
                                <?php if ($canEditSp): ?>
                                    <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLySanPham&action=sua&nId=<?= $sp['ProductID'] ?>" class="btn btn-sm btn-info mr-1">
                                        <i class="fa fa-edit"></i> Sửa
                                    </a>
                                <?php endif; ?>
                                <?php if ($canDeleteSp): ?>
                                    <?php if ($isActiveSp): ?>
                                        <form action="<?= BASE_URL ?>/admin/index.php?controller=QuanLySanPham&action=xoa" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn (ngừng bán) sản phẩm này?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="nId" value="<?= $sp['ProductID'] ?>">
                                            <input type="hidden" name="id_dm" value="<?= $selectedCatId ?>">
                                            <button type="submit" class="btn btn-sm btn-warning">
                                                <i class="fa fa-eye-slash"></i> Ẩn
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?= BASE_URL ?>/admin/index.php?controller=QuanLySanPham&action=khoiPhuc" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="nId" value="<?= $sp['ProductID'] ?>">
                                            <input type="hidden" name="id_dm" value="<?= $selectedCatId ?>">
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
                    <td colspan="<?= $showActionSp ? 8 : 7 ?>" class="text-muted py-4">Chưa có sản phẩm nào trong danh mục này hoặc không tìm thấy kết quả.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
