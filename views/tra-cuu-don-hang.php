<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<!-- Page Header Start -->
<div class="container-fluid bg-secondary mb-5">
    <div class="d-flex flex-column align-items-center justify-content-center" style="min-height: 170px">
        <h1 class="font-weight-semi-bold text-uppercase mb-3">Tra Cứu Đơn Hàng</h1>
        <div class="d-inline-flex">
            <p class="m-0"><a href="<?= BASE_URL ?>/index.php">Trang Chủ</a></p>
            <p class="m-0 px-2">-</p>
            <p class="m-0">Tra Cứu Đơn Hàng</p>
        </div>
    </div>
</div>
<!-- Page Header End -->

<div class="container-fluid pb-5">
    <div class="row px-xl-5 justify-content-center">
        <div class="col-lg-8">
            <div class="card border-secondary shadow-sm mb-4">
                <div class="card-header bg-secondary border-0">
                    <h5 class="font-weight-semi-bold m-0"><i class="fas fa-search mr-2 text-primary"></i>Nhập thông tin đơn hàng</h5>
                </div>
                <div class="card-body">
                    <form action="<?= BASE_URL ?>/index.php" method="GET" class="form-row align-items-end">
                        <input type="hidden" name="controller" value="TraCuuDonHang">
                        <div class="form-group col-md-4 mb-2 mb-md-0">
                            <label class="font-weight-bold">Mã đơn hàng <span class="text-danger">*</span></label>
                            <input type="number" name="id" class="form-control" min="1" placeholder="VD: 12" value="<?= ($orderId > 0) ? (int)$orderId : '' ?>" required>
                        </div>
                        <div class="form-group col-md-5 mb-2 mb-md-0">
                            <label class="font-weight-bold">Số điện thoại nhận hàng <span class="text-danger">*</span></label>
                            <input type="tel" name="sdt" class="form-control" maxlength="10" pattern="0[0-9]{9}" placeholder="VD: 0912345678" value="<?= htmlspecialchars($sdt) ?>" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" required>
                        </div>
                        <div class="form-group col-md-3 mb-0">
                            <button type="submit" class="btn btn-primary btn-block font-weight-bold">
                                <i class="fa fa-search mr-1"></i>Tra Cứu
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($daTim && $donHang): ?>
                <?php
                $statusClass = 'badge-secondary';
                $statusText = 'Không xác định';
                switch ((int)$donHang['TrangThai']) {
                    case 0: $statusClass = 'badge-warning'; $statusText = 'Chờ xử lý'; break;
                    case 1: $statusClass = 'badge-primary'; $statusText = 'Đã xác nhận'; break;
                    case 2: $statusClass = 'badge-info'; $statusText = 'Đang giao hàng'; break;
                    case 3: $statusClass = 'badge-success'; $statusText = 'Đã hoàn thành'; break;
                    case 4: $statusClass = 'badge-danger'; $statusText = 'Đã hủy'; break;
                }
                ?>
                <div class="card border-secondary shadow-sm">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="m-0 text-white">Đơn Hàng #<?= (int)$donHang['OrderID'] ?></h5>
                        <span class="badge <?= $statusClass ?> p-2 font-weight-bold"><?= $statusText ?></span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Người nhận:</strong> <?= htmlspecialchars($donHang['HoTen']) ?></p>
                                <p class="mb-1"><strong>Số điện thoại:</strong> <?= htmlspecialchars($donHang['SoDienThoai']) ?></p>
                                <p class="mb-1"><strong>Địa chỉ giao hàng:</strong> <?= htmlspecialchars($donHang['DiaChi']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Ngày đặt:</strong> <?= date('d/m/Y H:i', strtotime($donHang['NgayDat'])) ?></p>
                                <p class="mb-1"><strong>Thanh toán:</strong> <?= ($donHang['PhuongThuc'] === 'COD') ? 'Thanh toán khi nhận hàng (COD)' : 'Chuyển khoản' ?></p>
                                <p class="mb-1"><strong>Tổng thanh toán:</strong> <span class="text-danger font-weight-bold"><?= number_format((float)$donHang['TongTien'], 0, ',', '.') ?> đ</span></p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered text-center mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Sản Phẩm</th>
                                        <th>Đơn Giá</th>
                                        <th>Số Lượng</th>
                                        <th>Thành Tiền</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($chiTiet as $ct): ?>
                                        <tr>
                                            <td class="text-left align-middle font-weight-bold">
                                                <img src="<?= BASE_URL . '/' . htmlspecialchars($ct['HinhAnh']) ?>" alt="" style="width: 45px; height: 45px; object-fit: contain;" class="mr-2">
                                                <?= htmlspecialchars($ct['TenSanPham']) ?>
                                            </td>
                                            <td class="align-middle"><?= number_format((float)$ct['DonGia'], 0, ',', '.') ?> đ</td>
                                            <td class="align-middle"><?= (int)$ct['SoLuong'] ?></td>
                                            <td class="align-middle text-danger font-weight-bold"><?= number_format((float)$ct['ThanhTien'], 0, ',', '.') ?> đ</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php elseif ($daTim): ?>
                <div class="alert alert-warning text-center shadow-sm">
                    <i class="fas fa-exclamation-triangle mr-1"></i>Không tìm thấy đơn hàng <strong>#<?= (int)$orderId ?></strong> khớp với số điện thoại <strong><?= htmlspecialchars($sdt) ?></strong>. Vui lòng kiểm tra lại!
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
