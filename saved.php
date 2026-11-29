<?php
require_once 'config/db.php';
require_once 'includes/header.php';
kiemTraVaiTro(0); // Chỉ Người đi thuê (VaiTro = 0)

$maNguoiThue = $_SESSION['user']['MaND'];
$stmt = $pdo->prepare("SELECT p.*, l.NgayLuu 
                       FROM LUUTIN l 
                       JOIN PHONGTRO p ON l.MaPhong = p.MaPhong 
                       WHERE l.MaNguoiThue = ? 
                       ORDER BY l.NgayLuu DESC");
$stmt->execute([$maNguoiThue]);
$dsLuu = $stmt->fetchAll();
?>

<h4 class="fw-bold text-primary mb-4"><i class="bi bi-heart-fill text-danger me-2"></i>Danh Sách Phòng Trọ Đã Lưu (<?= count($dsLuu) ?>)</h4>

<?php if (empty($dsLuu)): ?>
    <div class="alert alert-info">Bạn chưa lưu phòng trọ nào. Hãy ra <a href="index.php" class="fw-bold">Trang chủ</a> để tìm kiếm nhé!</div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($dsLuu as $p): ?>
            <div class="col-md-4">
                <div class="card card-phong shadow-sm h-100">
                    <img src="<?= getAnhPhong($p['HinhAnh']) ?>" class="card-img-top" alt="Ảnh phòng">
                    <div class="card-body d-flex flex-column">
                        <h6 class="fw-bold"><?= htmlspecialchars($p['TieuDe']) ?></h6>
                        <p class="text-danger fw-bold mb-1"><?= formatTien($p['GiaChoThue']) ?></p>
                        <p class="text-muted small mb-2"><?= htmlspecialchars($p['DiaChi'] . ', ' . $p['PhuongXa']) ?></p>
                        <?php if ($p['TrangThaiThue'] == 1): ?>
                            <span class="badge bg-secondary mb-2">Phòng này đã được cho thuê</span>
                        <?php endif; ?>
                        <div class="mt-auto d-flex gap-2">
                            <a href="detail.php?id=<?= $p['MaPhong'] ?>" class="btn btn-primary btn-sm flex-grow-1">Xem phòng</a>
                            <a href="detail.php?id=<?= $p['MaPhong'] ?>&action=toggle_save&back=saved" class="btn btn-outline-danger btn-sm">Bỏ lưu</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>