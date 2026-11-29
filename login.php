<?php
require_once 'config/db.php';
$loi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenDangNhap = trim($_POST['TenDangNhap'] ?? '');
    $matKhau = $_POST['MatKhau'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM NGUOIDUNG WHERE TenDangNhap = ?");
    $stmt->execute([$tenDangNhap]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($matKhau, $user['MatKhau'])) {
        $loi = 'Sai tên đăng nhập hoặc mật khẩu!';
    } elseif ($user['TrangThai'] == 0) {
        $loi = 'Tài khoản của bạn đã bị khóa do vi phạm quy định!';
    } else {
        $_SESSION['user'] = [
            'MaND' => $user['MaND'],
            'HoTen' => $user['HoTen'],
            'SDT' => $user['SDT'],
            'VaiTro' => $user['VaiTro']
        ];
        if ($user['VaiTro'] == 2) header("Location: admin.php");
        elseif ($user['VaiTro'] == 1) header("Location: chutro.php");
        else header("Location: index.php");
        exit;
    }
}
require_once 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="text-center text-primary fw-bold mb-4">Đăng Nhập</h4>
                <?php if ($loi): ?><div class="alert alert-danger"><?= htmlspecialchars($loi) ?></div><?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên đăng nhập</label>
                        <input type="text" name="TenDangNhap" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mật khẩu</label>
                        <input type="password" name="MatKhau" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Đăng Nhập</button>
                </form>
                <p class="text-center mt-3 mb-0">Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a></p>
            </div>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>