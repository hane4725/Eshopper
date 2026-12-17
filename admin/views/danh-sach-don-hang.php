<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="font-weight-bold text-primary m-0"><i class="fas fa-file-invoice mr-2"></i>Quản Lý Đơn Hàng</h3>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-hover text-center bg-white shadow-sm">
        <thead class="bg-primary text-white">
            <tr>
                <th>Mã Đơn</th>
                <th>Ngày Đặt</th>
                <th>Khách Hàng</th>
                <th>Số Điện Thoại</th>
                <th>Địa Chỉ</th>
                <th>Tổng Tiền</th>
                <th>Phương Thức</th>
                <th style="min-width: 220px;">Trạng Thái Đơn Hàng</th>
                <th>Chi Tiết</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($dsDonHang)): ?>
                <?php foreach ($dsDonHang as $dh): ?>
                    <tr>
                        <td class="align-middle font-weight-bold text-primary">#<?= $dh['OrderID'] ?></td>
                        <td class="align-middle"><?= date('d/m/Y H:i', strtotime($dh['NgayDat'])) ?></td>
                        <td class="align-middle"><?= htmlspecialchars($dh['HoTen']) ?></td>
                        <td class="align-middle"><?= htmlspecialchars($dh['SoDienThoai']) ?></td>
                        <td class="align-middle text-left"><?= htmlspecialchars($dh['DiaChi']) ?></td>
                        <td class="align-middle font-weight-bold text-danger"><?= number_format($dh['TongTien'], 0, ',', '.') ?> đ</td>
                        <td class="align-middle">
                            <span class="badge badge-light border"><?= ($dh['PhuongThuc'] === 'COD') ? 'COD' : 'Chuyển Khoản' ?></span>
                        </td>
                        <td class="align-middle">
                            <?php $isTerminalOrder = in_array((int)$dh['TrangThai'], [3, 4], true); ?>
                            <?php if (canAccessAdmin('QuanLyDonHang', 'capNhat') && !$isTerminalOrder): ?>
                                <form action="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDonHang&action=capNhat" method="POST" class="d-flex justify-content-center align-items-center">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="orderId" value="<?= $dh['OrderID'] ?>">
                                    <select name="trangThai" class="form-control form-control-sm mr-2 font-weight-bold <?= ($dh['TrangThai'] == 3) ? 'text-success' : (($dh['TrangThai'] == 4) ? 'text-danger' : (($dh['TrangThai'] == 1 || $dh['TrangThai'] == 2) ? 'text-info' : 'text-warning')) ?>" style="width: 150px;">
                                        <option value="0" <?= ($dh['TrangThai'] == 0) ? 'selected' : '' ?>>Chờ xử lý</option>
                                        <option value="1" <?= ($dh['TrangThai'] == 1) ? 'selected' : '' ?>>Đã xác nhận</option>
                                        <option value="2" <?= ($dh['TrangThai'] == 2) ? 'selected' : '' ?>>Đang giao hàng</option>
                                        <option value="3" <?= ($dh['TrangThai'] == 3) ? 'selected' : '' ?>>Đã hoàn thành</option>
                                        <option value="4" <?= ($dh['TrangThai'] == 4) ? 'selected' : '' ?>>Đã hủy</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary" title="Lưu trạng thái">
                                        <i class="fa fa-save"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <?php
                                    $statusLabels = [
                                        0 => ['Chờ xử lý', 'badge-warning text-dark'],
                                        1 => ['Đã xác nhận', 'badge-info'],
                                        2 => ['Đang giao hàng', 'badge-primary'],
                                        3 => ['Đã hoàn thành', 'badge-success'],
                                        4 => ['Đã hủy', 'badge-danger'],
                                    ];
                                    $st = $statusLabels[(int)$dh['TrangThai']] ?? ['Không rõ', 'badge-secondary'];
                                ?>
                                <span class="badge <?= $st[1] ?> px-2 py-1"><?= $st[0] ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="align-middle">
                            <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyDonHang&action=chiTiet&id=<?= $dh['OrderID'] ?>" class="btn btn-sm btn-info">
                                <i class="fa fa-eye mr-1"></i>Xem
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" class="text-muted py-4">Chưa có đơn hàng nào trong hệ thống.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
