<?php require_once __DIR__ . '/../includes/header.php'; ?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container .select2-selection--single {
        height: 34px;
        border: 1px solid #ced4da;
        border-radius: 4px;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 32px;
        font-size: 14px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 32px;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="font-weight-bold text-primary m-0"><i class="fas fa-file-signature mr-2"></i>Lập Phiếu Nhập / Xuất Kho</h3>
    <a href="<?= BASE_URL ?>/admin/index.php?controller=QuanLyKho" class="btn btn-secondary">
        <i class="fa fa-arrow-left mr-1"></i>Quay lại danh sách
    </a>
</div>

<form id="formLapPhieuKho" action="<?= BASE_URL ?>/admin/index.php?controller=QuanLyKho&action=lapPhieu" method="POST">
    <?= csrf_field() ?>
    <div class="row mb-4">
        <div class="col-md-4 form-group">
            <label class="font-weight-bold">Loại Phiếu <span class="text-danger">*</span></label>
            <select name="loaiPhieu" class="form-control font-weight-bold" required>
                <option value="NHAP">Phiếu Nhập Kho (Cộng tồn kho)</option>
                <option value="XUAT">Phiếu Xuất Kho (Trừ tồn kho)</option>
            </select>
        </div>
        <div class="col-md-8 form-group">
            <label class="font-weight-bold">Ghi Chú / Lý Do</label>
            <input type="text" name="ghiChu" class="form-control" placeholder="VD: Nhập hàng từ nhà cung cấp đợt 1, Xuất kiểm kê...">
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="font-weight-bold text-dark m-0">Danh Sách Sản Phẩm <small class="text-muted font-weight-normal">(gõ tên hoặc mã SP để lọc nhanh)</small></h5>
        <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" onclick="themDongSP()">
            <i class="fa fa-plus mr-1"></i>Thêm Dòng Sản Phẩm
        </button>
    </div>

    <div class="table-responsive mb-4">
        <table class="table table-bordered bg-white" id="tblKhoItems">
            <thead class="bg-light text-center">
                <tr>
                    <th style="width: 38%;">Sản Phẩm (Tồn hiện tại)</th>
                    <th style="width: 12%;">Số Lượng</th>
                    <th style="width: 20%;">Giá Bán Hiện Tại</th>
                    <th style="width: 22%;">Đơn Giá Nhập/Xuất (VNĐ)</th>
                    <th style="width: 8%;">Xóa</th>
                </tr>
            </thead>
            <tbody id="khoBody"></tbody>
        </table>
    </div>

    <div class="text-right">
        <button type="submit" class="btn btn-primary px-5 font-weight-bold">
            <i class="fa fa-save mr-1"></i>Xác Nhận & Cập Nhật Tồn Kho
        </button>
    </div>
</form>

<template id="khoRowTemplate">
    <tr>
        <td>
            <select name="productId[]" class="form-control form-control-sm select2-sp" required>
                <option value="">-- Gõ tên hoặc mã sản phẩm để tìm --</option>
                <?php foreach ($dsSanPham as $sp): ?>
                    <option value="<?= (int)$sp['ProductID'] ?>" data-gia="<?= (int)$sp['Gia'] ?>">
                        #<?= (int)$sp['ProductID'] ?> - <?= htmlspecialchars($sp['TenSanPham']) ?> (Tồn: <?= (int)$sp['SoLuongTon'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <input type="number" name="soLuong[]" class="form-control form-control-sm text-center" min="1" value="1" required>
        </td>
        <td>
            <input type="text" class="form-control form-control-sm text-right text-muted gia-ban-hien-tai" value="0 đ" disabled style="background-color: #e9ecef; cursor: not-allowed; opacity: 0.8;">
        </td>
        <td>
            <input type="number" name="donGia[]" class="form-control form-control-sm text-right" min="0" value="0" placeholder="Nhập đơn giá...">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="xoaDongSP(this)">
                <i class="fa fa-times"></i>
            </button>
        </td>
    </tr>
</template>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
function khoiTaoSelect2(row) {
    var $sel = $(row).find('.select2-sp');
    $sel.select2({
        width: '100%',
        placeholder: '-- Gõ tên hoặc mã sản phẩm để tìm --',
        allowClear: true,
        language: {
            noResults: function() { return 'Không tìm thấy sản phẩm phù hợp'; }
        }
    });
    $sel.on('change', function() {
        var opt = this.options[this.selectedIndex];
        var gia = opt ? parseInt(opt.getAttribute('data-gia') || '0', 10) : 0;
        var tr = this.closest('tr');
        var inputGiaBan = tr.querySelector('.gia-ban-hien-tai');
        var inputGia = tr.querySelector('input[name="donGia[]"]');
        if (inputGiaBan) inputGiaBan.value = gia > 0 ? gia.toLocaleString('vi-VN') + ' đ' : '0 đ';
        if (inputGia && gia > 0) inputGia.value = gia;
    });
}

function themDongSP() {
    var tpl = document.getElementById('khoRowTemplate');
    var clone = tpl.content.cloneNode(true);
    var tbody = document.getElementById('khoBody');
    tbody.appendChild(clone);
    var newRow = tbody.lastElementChild;
    khoiTaoSelect2(newRow);
}

function xoaDongSP(btn) {
    var tbody = document.getElementById('khoBody');
    if (tbody.rows.length > 1) {
        $(btn.closest('tr')).find('.select2-sp').select2('destroy');
        btn.closest('tr').remove();
    }
}

$(document).ready(function() {
    themDongSP();

    var confirmedLowPrice = false;
    $('#formLapPhieuKho').on('submit', function(e) {
        if (confirmedLowPrice) return true;

        var loai = $('select[name="loaiPhieu"]').val();
        if (loai !== 'XUAT') return true;

        var canhBao = [];
        $('#khoBody tr').each(function() {
            var sel = $(this).find('select[name="productId[]"]')[0];
            if (!sel || !sel.value) return;
            var opt = sel.options[sel.selectedIndex];
            var giaBan = parseFloat(opt.getAttribute('data-gia') || '0');
            var donGia = parseFloat($(this).find('input[name="donGia[]"]').val() || '0');
            if (giaBan > 0 && donGia < giaBan * 0.5) {
                canhBao.push(opt.text.split(' (Tồn:')[0] + ' (Xuất: ' + donGia.toLocaleString('vi-VN') + ' đ / Giá bán: ' + giaBan.toLocaleString('vi-VN') + ' đ)');
            }
        });

        if (canhBao.length > 0) {
            e.preventDefault();
            var form = this;
            Swal.fire({
                title: 'Cảnh báo đơn giá xuất thấp!',
                html: 'Các sản phẩm sau có đơn giá xuất <b>nhỏ hơn 50% giá bán hiện tại</b>:<br><br><div class="text-left small">' + canhBao.join('<br>') + '</div><br>Bạn có chắc chắn muốn tiếp tục lập phiếu xuất?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Vẫn lập phiếu',
                cancelButtonText: 'Quay lại kiểm tra'
            }).then(function(result) {
                if (result.isConfirmed) {
                    confirmedLowPrice = true;
                    form.submit();
                }
            });
        }
    });
});
</script>
