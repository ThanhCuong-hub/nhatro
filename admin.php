<?php
require_once 'config/db.php';
require_once 'includes/header.php';
kiemTraVaiTro(2);

$thongBao = '';
$loi = '';

// 1. Xử lý Duyệt hoặc Từ chối tin đăng
if (isset($_GET['duyet']) && isset($_GET['status'])) {
    if (!kiemTraCsrf($_GET['token'] ?? '')) {
        $loi = "Yêu cầu không hợp lệ!";
    } else {
        $id = (int)$_GET['duyet'];
        $status = (int)$_GET['status'];
        if (in_array($status, [1, 2])) {
            $pdo->prepare("UPDATE PHONGTRO SET TrangThaiDuyet = ? WHERE MaPhong = ?")->execute([$status, $id]);
            $thongBao = $status == 1 ? "Đã duyệt hiển thị phòng #$id!" : "Đã từ chối phòng #$id!";
        }
    }
}

// 2. Xử lý Khóa / Mở khóa tài khoản
if (isset($_GET['toggle_user'])) {
    if (!kiemTraCsrf($_GET['token'] ?? '')) {
        $loi = "Yêu cầu không hợp lệ!";
    } else {
        $uid = (int)$_GET['toggle_user'];
        if ($uid != $_SESSION['user']['MaND']) {
            $pdo->prepare("UPDATE NGUOIDUNG SET TrangThai = 1 - TrangThai WHERE MaND = ?")->execute([$uid]);
            $thongBao = "Đã thay đổi trạng thái khóa của tài khoản #$uid!";
        }
    }
}

// Lấy danh sách tin đăng (ưu tiên tin chờ duyệt lên đầu)
$dsTinDuyet = $pdo->query("SELECT p.*, n.HoTen AS TenChuTro, n.SDT 
                           FROM PHONGTRO p 
                           JOIN NGUOIDUNG n ON p.MaChuTro = n.MaND 
                           ORDER BY (p.TrangThaiDuyet = 0) DESC, p.NgayDang DESC")->fetchAll();

// Lọc danh sách người dùng
$timUser = trim($_GET['u'] ?? '');
if ($timUser !== '') {
    $stUser = $pdo->prepare("SELECT * FROM NGUOIDUNG WHERE HoTen LIKE ? OR SDT LIKE ? OR TenDangNhap LIKE ? ORDER BY MaND DESC");
    $stUser->execute(["%$timUser%", "%$timUser%", "%$timUser%"]);
    $dsUser = $stUser->fetchAll();
} else {
    $dsUser = $pdo->query("SELECT * FROM NGUOIDUNG ORDER BY MaND DESC")->fetchAll();
}
?>

<h3 class="fw-bold text-primary mb-4"><i class="bi bi-shield-lock-fill me-2"></i>Bảng Điều Khiển Quản Trị Viên</h3>

<?php if ($thongBao): ?><div class="alert alert-success"><?= htmlspecialchars($thongBao) ?></div><?php endif; ?>
<?php if ($loi): ?><div class="alert alert-danger"><?= htmlspecialchars($loi) ?></div><?php endif; ?>

<!-- PHẦN 1: KIỂM DUYỆT TIN ĐĂNG PHÒNG TRỌ -->
<div class="card border-0 shadow-sm mb-5">
    <div class="card-header bg-dark text-white fw-bold">
        1. Kiểm Duyệt Tin Đăng Phòng Trọ
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tiêu đề & Địa chỉ</th>
                        <th>Chủ trọ / SĐT</th>
                        <th>Giá thuê</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dsTinDuyet as $t): ?>
                        <tr class="<?= $t['TrangThaiDuyet'] == 0 ? 'table-warning' : '' ?>">
                            <td>#<?= $t['MaPhong'] ?></td>
                            <td>
                                <a href="detail.php?id=<?= $t['MaPhong'] ?>" target="_blank" class="fw-bold text-decoration-none">
                                    <?= htmlspecialchars($t['TieuDe']) ?>
                                </a>
                                <div class="small text-muted"><?= htmlspecialchars($t['DiaChi'] . ', ' . $t['PhuongXa'] . ', ' . $t['TinhThanh']) ?></div>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($t['TenChuTro']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($t['SDT']) ?></small>
                            </td>
                            <td class="text-danger fw-bold"><?= formatTien($t['GiaChoThue']) ?></td>
                            <td>
                                <?php if ($t['TrangThaiDuyet'] == 0): ?>
                                    <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                <?php elseif ($t['TrangThaiDuyet'] == 1): ?>
                                    <span class="badge bg-success">Đã duyệt</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Từ chối</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="admin.php?duyet=<?= $t['MaPhong'] ?>&status=1&token=<?= csrfToken() ?>" class="btn btn-success btn-sm">Duyệt</a>
                                <a href="admin.php?duyet=<?= $t['MaPhong'] ?>&status=2&token=<?= csrfToken() ?>" class="btn btn-outline-danger btn-sm">Từ chối</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- PHẦN 2: QUẢN LÝ TÀI KHOẢN NGƯỜI DÙNG -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <span class="fw-bold">2. Quản Lý Tài Khoản Người Dùng</span>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="u" class="form-control form-control-sm" placeholder="Tìm theo tên hoặc SĐT..." value="<?= htmlspecialchars($timUser) ?>">
            <button type="submit" class="btn btn-light btn-sm fw-bold">Lọc</button>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>MaND</th>
                        <th>Họ tên</th>
                        <th>Số điện thoại</th>
                        <th>Tên đăng nhập</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dsUser as $u): ?>
                        <tr>
                            <td>#<?= $u['MaND'] ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($u['HoTen']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($u['SDT']) ?></span></td>
                            <td><?= htmlspecialchars($u['TenDangNhap']) ?></td>
                            <td>
                                <?php if ($u['VaiTro'] == 2): ?>
                                    <span class="badge bg-danger">Quản trị viên</span>
                                <?php elseif ($u['VaiTro'] == 1): ?>
                                    <span class="badge bg-info text-dark">Chủ trọ</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Người đi thuê</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $u['TrangThai'] == 1 ? '<span class="text-success fw-bold">Hoạt động</span>' : '<span class="text-danger fw-bold">Đã khóa</span>' ?>
                            </td>
                            <td>
                                <?php if ($u['VaiTro'] != 2): ?>
                                    <a href="admin.php?toggle_user=<?= $u['MaND'] ?>&token=<?= csrfToken() ?>" 
                                       class="btn btn-sm <?= $u['TrangThai'] == 1 ? 'btn-outline-danger' : 'btn-success' ?>">
                                        <?= $u['TrangThai'] == 1 ? 'Khóa tài khoản' : 'Mở khóa' ?>
                                    </a>
                                <?php else: ?>
                                    <small class="text-muted">Mặc định</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>