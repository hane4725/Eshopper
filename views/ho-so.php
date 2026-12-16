<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<!-- Page Header Start -->
<div class="container-fluid bg-secondary mb-5">
    <div class="d-flex flex-column align-items-center justify-content-center" style="min-height: 180px">
        <h1 class="font-weight-semi-bold text-uppercase mb-3">Hồ Sơ Cá Nhân</h1>
        <div class="d-inline-flex">
            <p class="m-0"><a href="<?= BASE_URL ?>/index.php">Trang Chủ</a></p>
            <p class="m-0 px-2">-</p>
            <p class="m-0">Tài Khoản</p>
        </div>
    </div>
</div>
<!-- Page Header End -->

<div class="container-fluid pt-2 pb-5">
    <div class="row px-xl-5">
        <!-- Cột trái: Thông tin cá nhân -->
        <div class="col-lg-7 mb-4">
            <div class="card border-secondary shadow-sm">
                <div class="card-header bg-secondary border-0">
                    <h5 class="font-weight-semi-bold m-0"><i class="fas fa-user-edit mr-2 text-primary"></i>Thông Tin Tài Khoản</h5>
                </div>
                <div class="card-body">
                    <form action="<?= BASE_URL ?>/index.php?controller=HoSo&action=capNhat" method="POST">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="font-weight-bold text-muted">Tên đăng nhập <small class="font-weight-normal">(không thể thay đổi)</small></label>
                            <input type="text" class="form-control text-muted" value="<?= htmlspecialchars($userInfo['UserName'] ?? $userInfo['Username'] ?? '') ?>" disabled style="background-color: #e9ecef; cursor: not-allowed; opacity: 0.75;">
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" name="hoTen" class="form-control" value="<?= htmlspecialchars($userInfo['HoTen'] ?? '') ?>" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Số điện thoại <span class="text-danger">*</span></label>
                                <input type="tel" name="sdt" class="form-control" value="<?= htmlspecialchars($userInfo['SoDienThoai'] ?? '') ?>" maxlength="10" pattern="0[0-9]{9}" title="Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0" placeholder="VD: 0912345678" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($userInfo['Email'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold">Địa chỉ nhận hàng mặc định</label>
                            <input type="text" name="diaChi" class="form-control" value="<?= htmlspecialchars($userInfo['DiaChi'] ?? '') ?>">
                        </div>
                        <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                            <i class="fa fa-save mr-1"></i>Lưu Thay Đổi
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Cột phải: Đổi mật khẩu -->
        <div class="col-lg-5 mb-4">
            <div class="card border-secondary shadow-sm">
                <div class="card-header bg-secondary border-0">
                    <h5 class="font-weight-semi-bold m-0"><i class="fas fa-key mr-2 text-primary"></i>Đổi Mật Khẩu</h5>
                </div>
                <div class="card-body">
                    <form action="<?= BASE_URL ?>/index.php?controller=HoSo&action=doiMatKhau" method="POST">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="font-weight-bold">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                            <input type="password" name="matKhauCu" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold">Mật khẩu mới (tối thiểu 6 ký tự) <span class="text-danger">*</span></label>
                            <input type="password" name="matKhauMoi" class="form-control" minlength="6" required>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                            <input type="password" name="xacNhanMatKhau" class="form-control" minlength="6" required>
                        </div>
                        <button type="submit" class="btn btn-danger px-4 font-weight-bold">
                            <i class="fa fa-lock mr-1"></i>Cập Nhật Mật Khẩu
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
