<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$maND = $_SESSION['user']['MaND'];
$thongBao = '';
$loi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!kiemTraCsrf($_POST['csrf_token'] ?? '')) {
        $loi = "Phiên làm việc không hợp lệ, vui lòng thử lại!";
    } elseif (isset($_POST['cap_nhat_hoso'])) {
        $hoTen = trim($_POST['HoTen'] ?? '');
        $sdt = trim($_POST['SDT'] ?? '');

        if ($hoTen === '' || !preg_match('/^[0-9]{9,11}$/', $sdt)) {
            $loi = "Vui lòng nhập đầy đủ Họ tên và Số điện thoại hợp lệ (9-11 chữ số)!";
        } else {
            $pdo->prepare("UPDATE NGUOIDUNG SET HoTen = ?, SDT = ? WHERE MaND = ?")->execute([$hoTen, $sdt, $maND]);
            $_SESSION['user']['HoTen'] = $hoTen;
            $_SESSION['user']['SDT'] = $sdt;
            $thongBao = "Đã cập nhật thông tin cá nhân thành công!";
        }
    } elseif (isset($_POST['doi_mat_khau'])) {
        $mkCu = $_POST['MatKhauCu'] ?? '';
        $mkMoi = $_POST['MatKhauMoi'] ?? '';
        $mkXacNhan = $_POST['MatKhauXacNhan'] ?? '';

        $st = $pdo->prepare("SELECT MatKhau FROM NGUOIDUNG WHERE MaND = ?");
        $st->execute([$maND]);
        $hashHienTai = $st->fetchColumn();

        if (!password_verify($mkCu, $hashHienTai)) {
            $loi = "Mật khẩu hiện tại không chính xác!";
        } elseif (strlen($mkMoi) < 6) {
            $loi = "Mật khẩu mới phải có ít nhất 6 ký tự!";
        } elseif ($mkMoi !== $mkXacNhan) {
            $loi = "Xác nhận mật khẩu mới không khớp!";
        } else {
            $hashMoi = password_hash($mkMoi, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE NGUOIDUNG SET MatKhau = ? WHERE MaND = ?")->execute([$hashMoi, $maND]);
            $thongBao = "Đổi mật khẩu thành công!";
        }
    }
}

$stUser = $pdo->prepare("SELECT * FROM NGUOIDUNG WHERE MaND = ?");
$stUser->execute([$maND]);
$userInfo = $stUser->fetch();
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <h4 class="fw-bold text-primary mb-3"><i class="bi bi-person-gear me-2"></i>Quản Lý Tài Khoản Cá Nhân</h4>
        <?php if ($thongBao): ?><div class="alert alert-success"><?= htmlspecialchars($thongBao) ?></div><?php endif; ?>
        <?php if ($loi): ?><div class="alert alert-danger"><?= htmlspecialchars($loi) ?></div><?php endif; ?>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="bi bi-person-vcard text-primary me-1"></i> Thông Tin Liên Hệ
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Tên đăng nhập</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($userInfo['TenDangNhap']) ?>" disabled>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Họ và tên *</label>
                                <input type="text" name="HoTen" class="form-control" required value="<?= htmlspecialchars($userInfo['HoTen']) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Số điện thoại liên hệ *</label>
                                <input type="text" name="SDT" class="form-control" required value="<?= htmlspecialchars($userInfo['SDT']) ?>">
                            </div>
                            <button type="submit" name="cap_nhat_hoso" class="btn btn-primary w-100 fw-bold">Lưu Thay Đổi</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="bi bi-key text-primary me-1"></i> Đổi Mật Khẩu
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Mật khẩu hiện tại *</label>
                                <input type="password" name="MatKhauCu" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Mật khẩu mới (tối thiểu 6 ký tự) *</label>
                                <input type="password" name="MatKhauMoi" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nhập lại mật khẩu mới *</label>
                                <input type="password" name="MatKhauXacNhan" class="form-control" required>
                            </div>
                            <button type="submit" name="doi_mat_khau" class="btn btn-outline-primary w-100 fw-bold">Cập Nhật Mật Khẩu</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>