<?php
require_once 'config/db.php';
$loi = '';
$thanhCong = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoTen = trim($_POST['HoTen'] ?? '');
    $sdt = trim($_POST['SDT'] ?? '');
    $tenDangNhap = trim($_POST['TenDangNhap'] ?? '');
    $matKhau = $_POST['MatKhau'] ?? '';
    $vaiTro = (int)($_POST['VaiTro'] ?? 0);

    if ($hoTen === '' || $sdt === '' || $tenDangNhap === '' || $matKhau === '') {
        $loi = 'Vui lòng nhập đầy đủ tất cả thông tin bắt buộc!';
    } elseif (!preg_match('/^[0-9]{9,11}$/', $sdt)) {
        $loi = 'Số điện thoại không hợp lệ (chỉ gồm 9-11 chữ số)!';
    } elseif (!in_array($vaiTro, [0, 1])) {
        $loi = 'Vai trò đăng ký không hợp lệ!';
    } else {
        $stmt = $pdo->prepare("SELECT MaND FROM NGUOIDUNG WHERE TenDangNhap = ?");
        $stmt->execute([$tenDangNhap]);
        if ($stmt->fetch()) {
            $loi = 'Tên đăng nhập này đã tồn tại, vui lòng chọn tên khác!';
        } else {
            $hash = password_hash($matKhau, PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO NGUOIDUNG (HoTen, SDT, TenDangNhap, MatKhau, VaiTro, TrangThai) VALUES (?, ?, ?, ?, ?, 1)");
            $insert->execute([$hoTen, $sdt, $tenDangNhap, $hash, $vaiTro]);
            $thanhCong = 'Đăng ký tài khoản thành công! Bạn có thể đăng nhập ngay.';
        }
    }
}
require_once 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="text-center text-primary fw-bold mb-4">Đăng Ký Tài Khoản</h4>
                <?php if ($loi): ?><div class="alert alert-danger"><?= htmlspecialchars($loi) ?></div><?php endif; ?>
                <?php if ($thanhCong): ?><div class="alert alert-success"><?= $thanhCong ?> <a href="login.php" class="fw-bold">Đăng nhập</a></div><?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Bạn tham gia với vai trò gì?</label>
                        <select name="VaiTro" class="form-select">
                            <option value="0">Người đi thuê (Tìm phòng & Đánh giá)</option>
                            <option value="1">Chủ trọ (Đăng tin cho thuê phòng)</option>
                        </select>
                        <div class="form-text">Vai trò sẽ được cố định cho tài khoản này.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Họ và tên</label>
                        <input type="text" name="HoTen" class="form-control" placeholder="VD: Nguyễn Văn A" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số điện thoại liên hệ</label>
                        <input type="text" name="SDT" class="form-control" placeholder="VD: 0901234567" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên đăng nhập</label>
                        <input type="text" name="TenDangNhap" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mật khẩu</label>
                        <input type="password" name="MatKhau" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Tạo Tài Khoản</button>
                </form>
                <p class="text-center mt-3 mb-0">Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a></p>
            </div>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>