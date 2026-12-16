<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="font-weight-bold text-primary m-0"><i class="fas fa-users mr-2"></i>Quản Lý Người Dùng & Phân Quyền</h3>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-hover text-center bg-white shadow-sm">
        <thead class="bg-primary text-white">
            <tr>
                <th>Tên Đăng Nhập</th>
                <th>Họ Và Tên</th>
                <th>Số Điện Thoại</th>
                <th>Email</th>
                <th>Địa Chỉ</th>
                <th style="min-width: 220px;">Cấp Quyền Hệ Thống</th>
                <th>Thao Tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($dsNguoiDung)): ?>
                <?php $isCurrentSuper = isSuperAdmin(); ?>
                <?php foreach ($dsNguoiDung as $u): ?>
                    <?php
                        $uName = $u['UserName'] ?? $u['Username'] ?? '';
                        $isTargetSuper = isSuperAdmin($uName);
                        $isSelf = strcasecmp($uName, $_SESSION['User'] ?? '') === 0;
                        $isTargetAdmin = ((int)$u['Quyen'] === ROLE_ADMIN);
                        $canManage = !$isTargetSuper && !$isSelf && ($isCurrentSuper || !$isTargetAdmin);
                    ?>
                    <tr>
                        <td class="align-middle font-weight-bold text-primary">
                            <?= htmlspecialchars($uName) ?>
                            <?php if ($isTargetSuper): ?>
                                <span class="badge badge-danger ml-1">Super Admin</span>
                            <?php endif; ?>
                        </td>
                        <td class="align-middle text-left"><?= htmlspecialchars($u['HoTen']) ?></td>
                        <td class="align-middle"><?= htmlspecialchars($u['SoDienThoai']) ?></td>
                        <td class="align-middle"><?= htmlspecialchars($u['Email']) ?></td>
                        <td class="align-middle text-left"><?= htmlspecialchars($u['DiaChi']) ?></td>
                        <td class="align-middle">
                            <?php if ($isTargetSuper): ?>
                                <span class="badge badge-danger px-2 py-1"><i class="fas fa-crown mr-1"></i>Super Admin (Gốc)</span>
                            <?php elseif ($canManage): ?>
                                <form action="<?= BASE_URL ?>/admin/index.php?controller=QuanLyNguoiDung&action=capNhatQuyen" method="POST" class="d-flex justify-content-center align-items-center">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="username" value="<?= htmlspecialchars($uName) ?>">
                                    <select name="quyen" class="form-control form-control-sm mr-2 font-weight-bold <?= ($u['Quyen'] == 0) ? 'text-danger' : (($u['Quyen'] == 2) ? 'text-primary' : 'text-dark') ?>" style="width: 165px;">
                                        <?php if ($isCurrentSuper): ?>
                                            <option value="0" <?= ($u['Quyen'] == 0) ? 'selected' : '' ?>>Quản Trị Viên (0)</option>
                                        <?php endif; ?>
                                        <option value="2" <?= ($u['Quyen'] == 2) ? 'selected' : '' ?>>Nhân Viên (2)</option>
                                        <option value="1" <?= ($u['Quyen'] == 1) ? 'selected' : '' ?>>Khách Hàng (1)</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary" title="Lưu phân quyền">
                                        <i class="fa fa-save"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="badge badge-warning text-dark px-2 py-1">Quản Trị Viên (0)</span>
                            <?php endif; ?>
                        </td>
                        <td class="align-middle">
                            <?php if ($isTargetSuper): ?>
                                <span class="badge badge-dark p-1"><i class="fas fa-shield-alt mr-1"></i>Tài khoản gốc</span>
                            <?php elseif ($isSelf): ?>
                                <span class="badge badge-secondary p-1">Đang đăng nhập</span>
                            <?php elseif ($canManage): ?>
                                <form action="<?= BASE_URL ?>/admin/index.php?controller=QuanLyNguoiDung&action=xoa" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa tài khoản này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user" value="<?= htmlspecialchars($uName) ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="fa fa-trash"></i> Xóa
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="badge badge-light text-muted border p-1">Không có quyền</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-muted py-4">Chưa có người dùng nào.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
