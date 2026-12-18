<?php
require_once 'config/db.php';

$maPhong = (int)($_GET['id'] ?? 0);
if ($maPhong <= 0) {
    header("Location: index.php");
    exit;
}

// Xử lý Bật/Tắt Lưu tin yêu thích
if (isset($_GET['action']) && $_GET['action'] === 'toggle_save') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['VaiTro'] != 0) {
        header("Location: login.php");
        exit;
    }
    $maNguoiThue = $_SESSION['user']['MaND'];
    $check = $pdo->prepare("SELECT * FROM LUUTIN WHERE MaNguoiThue = ? AND MaPhong = ?");
    $check->execute([$maNguoiThue, $maPhong]);
    if ($check->fetch()) {
        $pdo->prepare("DELETE FROM LUUTIN WHERE MaNguoiThue = ? AND MaPhong = ?")->execute([$maNguoiThue, $maPhong]);
    } else {
        $pdo->prepare("INSERT INTO LUUTIN (MaNguoiThue, MaPhong) VALUES (?, ?)")->execute([$maNguoiThue, $maPhong]);
    }
    if (isset($_GET['back']) && $_GET['back'] === 'index') {
        header("Location: index.php#phong-$maPhong");
    } elseif (isset($_GET['back']) && $_GET['back'] === 'saved') {
        header("Location: saved.php");
    } else {
        header("Location: detail.php?id=$maPhong");
    }
    exit;
}

// Xử lý gửi Đánh giá & Bình luận
$thongBao = '';
$loi = '';

if (isset($_GET['danhgia']) && $_GET['danhgia'] === 'ok') {
    $thongBao = "Cảm ơn bạn đã gửi đánh giá cho phòng trọ này!";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gui_danh_gia'])) {
    if (!isset($_SESSION['user']) || $_SESSION['user']['VaiTro'] != 0) {
        $loi = "Chỉ tài khoản Người đi thuê mới được phép đánh giá!";
    } else {
        $diemSao = (int)($_POST['DiemSao'] ?? 0);
        $binhLuan = trim($_POST['BinhLuan'] ?? '');
        if ($diemSao < 1 || $diemSao > 5) {
            $loi = "Điểm đánh giá bắt buộc từ 1 đến 5 sao!";
        } elseif ($binhLuan === '') {
            $loi = "Vui lòng nhập nội dung nhận xét thực tế!";
        } else {
            $ins = $pdo->prepare("INSERT INTO DANHGIA (MaPhong, MaNguoiThue, DiemSao, BinhLuan) VALUES (?, ?, ?, ?)");
            $ins->execute([$maPhong, $_SESSION['user']['MaND'], $diemSao, $binhLuan]);
            header("Location: detail.php?id=$maPhong&danhgia=ok");
            exit;
        }
    }
}

// Lấy thông tin phòng + Chủ trọ
$stmt = $pdo->prepare("SELECT p.*, n.HoTen AS TenChuTro, n.SDT AS SDTChuTro 
                       FROM PHONGTRO p 
                       JOIN NGUOIDUNG n ON p.MaChuTro = n.MaND 
                       WHERE p.MaPhong = ?");
$stmt->execute([$maPhong]);
$phong = $stmt->fetch();

if (!$phong) {
    die("<div class='container mt-5 alert alert-danger'>Không tìm thấy phòng trọ! <a href='index.php'>Về trang chủ</a></div>");
}

// Lấy bộ sưu tập ảnh chi tiết từ HINHANH_PHONG và gộp chung với ảnh chính vào mảng $tatCaAnh
$stAnh = $pdo->prepare("SELECT DuongDan FROM HINHANH_PHONG WHERE MaPhong = ?");
$stAnh->execute([$maPhong]);
$dsAnhPhu = $stAnh->fetchAll(PDO::FETCH_COLUMN);

require_once 'includes/header.php';

$tatCaAnh = [getAnhPhong($phong['HinhAnh'])];
foreach ($dsAnhPhu as $ap) {
    $tatCaAnh[] = getAnhPhong($ap);
}

// Lấy danh sách đánh giá
$stDG = $pdo->prepare("SELECT d.*, n.HoTen FROM DANHGIA d JOIN NGUOIDUNG n ON d.MaNguoiThue = n.MaND WHERE d.MaPhong = ? ORDER BY d.NgayTao DESC");
$stDG->execute([$maPhong]);
$dsDanhGia = $stDG->fetchAll();

// Tính điểm trung bình
$tongSao = 0;
foreach ($dsDanhGia as $dg) $tongSao += $dg['DiemSao'];
$diemTB = count($dsDanhGia) > 0 ? round($tongSao / count($dsDanhGia), 1) : 0;

// Kiểm tra đã lưu chưa
$daLuu = false;
if (isset($_SESSION['user']) && $_SESSION['user']['VaiTro'] == 0) {
    $stCheckLuu = $pdo->prepare("SELECT 1 FROM LUUTIN WHERE MaNguoiThue = ? AND MaPhong = ?");
    $stCheckLuu->execute([$_SESSION['user']['MaND'], $maPhong]);
    $daLuu = (bool)$stCheckLuu->fetch();
}
?>

<a href="index.php" class="btn btn-outline-secondary btn-sm mb-3"><i class="bi bi-arrow-left"></i> Quay lại danh sách</a>

<?php if ($thongBao): ?><div class="alert alert-success"><?= htmlspecialchars($thongBao) ?></div><?php endif; ?>
<?php if ($loi): ?><div class="alert alert-danger"><?= htmlspecialchars($loi) ?></div><?php endif; ?>

<div class="row g-4">
    <!-- Cột trái: Slider ảnh, Mô tả, Bản đồ & Đánh giá -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4 overflow-hidden">
            <!-- CAROUSEL SLIDER HÌNH ẢNH -->
            <div id="phongCarousel" class="carousel slide bg-dark" data-bs-ride="false">
                <div class="carousel-inner">
                    <?php foreach ($tatCaAnh as $idx => $urlAnh): ?>
                        <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?> position-relative">
                            <img src="<?= $urlAnh ?>"
                                 class="d-block w-100"
                                 style="height: 420px; object-fit: cover; cursor: zoom-in;"
                                 alt="Ảnh phòng <?= $idx + 1 ?>"
                                 onclick="phongToAnh('<?= $urlAnh ?>')">
                            <span class="badge bg-dark bg-opacity-75 position-absolute bottom-0 end-0 m-3">
                                <i class="bi bi-zoom-in me-1"></i> Bấm để phóng to (<?= ($idx + 1) . '/' . count($tatCaAnh) ?>)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($tatCaAnh) > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#phongCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon bg-dark rounded-circle p-3"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#phongCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon bg-dark rounded-circle p-3"></span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- DẢI ẢNH THU NHỎ BÊN DƯỚI SLIDER -->
            <?php if (count($tatCaAnh) > 1): ?>
                <div class="bg-light px-3 py-2 d-flex gap-2 overflow-auto border-bottom">
                    <?php foreach ($tatCaAnh as $idx => $urlAnh): ?>
                        <img src="<?= $urlAnh ?>"
                             data-bs-target="#phongCarousel"
                             data-bs-slide-to="<?= $idx ?>"
                             class="rounded border"
                             style="height: 64px; width: 90px; object-fit: cover; cursor: pointer;">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <h3 class="fw-bold"><?= htmlspecialchars($phong['TieuDe']) ?></h3>
                    <?php if (!isset($_SESSION['user']) || $_SESSION['user']['VaiTro'] == 0): ?>
                        <a href="detail.php?id=<?= $maPhong ?>&action=toggle_save" class="btn <?= $daLuu ? 'btn-danger' : 'btn-outline-danger' ?>">
                            <i class="bi <?= $daLuu ? 'bi-heart-fill' : 'bi-heart' ?>"></i> <?= $daLuu ? 'Đã lưu' : 'Lưu tin' ?>
                        </a>
                    <?php endif; ?>
                </div>
                <p class="text-muted"><i class="bi bi-geo-alt-fill text-danger"></i> <?= htmlspecialchars($phong['DiaChi'] . ', ' . $phong['PhuongXa'] . ', ' . $phong['TinhThanh']) ?></p>
                
                <div class="row bg-light rounded p-3 mb-3 text-center">
                    <div class="col-4 border-end">
                        <small class="text-muted d-block">Giá thuê</small>
                        <strong class="text-danger fs-5"><?= formatTien($phong['GiaChoThue']) ?></strong>
                    </div>
                    <div class="col-4 border-end">
                        <small class="text-muted d-block">Diện tích</small>
                        <strong class="fs-5"><?= $phong['DienTich'] ?> m²</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Đánh giá</small>
                        <strong class="fs-5"><i class="bi bi-star-fill star-gold"></i> <?= $diemTB > 0 ? "$diemTB / 5" : "Chưa có" ?></strong>
                    </div>
                </div>

                <h5 class="fw-bold">Mô tả chi tiết</h5>
                <p style="white-space: pre-line;"><?= htmlspecialchars($phong['MoTa']) ?></p>

                <?php if ($phong['ViDo'] && $phong['KinhDo']): ?>
                    <h5 class="fw-bold mt-4"><i class="bi bi-map text-primary"></i> Vị trí trên bản đồ</h5>
                    <div id="mapDetail" style="height: 280px; border-radius: 10px;" class="border"></div>
                    <script>
                        const map = L.map('mapDetail').setView([<?= $phong['ViDo'] ?>, <?= $phong['KinhDo'] ?>], 16);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '© OpenStreetMap'
                        }).addTo(map);
                        L.marker([<?= $phong['ViDo'] ?>, <?= $phong['KinhDo'] ?>]).addTo(map)
                            .bindPopup("<b><?= htmlspecialchars($phong['TieuDe']) ?></b>").openPopup();
                    </script>
                <?php endif; ?>
            </div>
        </div>

        <!-- KHU VỰC ĐÁNH GIÁ & BÌNH LUẬN -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Đánh giá thực tế từ người thuê (<?= count($dsDanhGia) ?>)</h5>
                
                <?php if (isset($_SESSION['user']) && $_SESSION['user']['VaiTro'] == 0): ?>
                    <form method="POST" class="bg-light p-3 rounded mb-4">
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Chấm điểm phòng trọ (1 - 5 sao):</label>
                            <select name="DiemSao" class="form-select w-auto d-inline-block ms-2">
                                <option value="5">⭐⭐⭐⭐⭐ (5 sao - Tuyệt vời)</option>
                                <option value="4">⭐⭐⭐⭐ (4 sao - Tốt)</option>
                                <option value="3">⭐⭐⭐ (3 sao - Bình thường)</option>
                                <option value="2">⭐⭐ (2 sao - Kém)</option>
                                <option value="1">⭐ (1 sao - Tệ)</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <textarea name="BinhLuan" class="form-control" rows="2" placeholder="Chia sẻ trải nghiệm thực tế về phòng trọ, chủ nhà, an ninh..." required></textarea>
                        </div>
                        <button type="submit" name="gui_danh_gia" class="btn btn-primary btn-sm fw-bold">Gửi đánh giá</button>
                    </form>
                <?php elseif (!isset($_SESSION['user'])): ?>
                    <div class="alert alert-info py-2">Vui lòng <a href="login.php" class="fw-bold">đăng nhập</a> bằng tài khoản Người đi thuê để viết đánh giá và lưu tin.</div>
                <?php endif; ?>

                <?php if (empty($dsDanhGia)): ?>
                    <p class="text-muted">Chưa có đánh giá nào cho phòng trọ này.</p>
                <?php else: ?>
                    <?php foreach ($dsDanhGia as $dg): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between">
                                <strong><?= htmlspecialchars($dg['HoTen']) ?></strong>
                                <small class="text-muted"><?= date('d/m/Y H:i', strtotime($dg['NgayTao'])) ?></small>
                            </div>
                            <div class="text-warning mb-1">
                                <?= str_repeat('★', $dg['DiemSao']) . str_repeat('☆', 5 - $dg['DiemSao']) ?>
                            </div>
                            <p class="mb-0"><?= htmlspecialchars($dg['BinhLuan']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Cột phải: Thông tin Chủ trọ & Chỉ đường Google Maps -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
            <div class="card-body p-4 text-center">
                <i class="bi bi-person-badge display-4 text-primary"></i>
                <h5 class="fw-bold mt-2 mb-1"><?= htmlspecialchars($phong['TenChuTro']) ?></h5>
                <span class="badge bg-success mb-3">Chủ trọ đã xác thực</span>
                <a href="tel:<?= htmlspecialchars($phong['SDTChuTro']) ?>" class="btn btn-success w-100 fw-bold fs-5 mb-2">
                    <i class="bi bi-telephone-fill me-2"></i><?= htmlspecialchars($phong['SDTChuTro']) ?>
                </a>
                <?php if ($phong['ViDo'] && $phong['KinhDo']): ?>
                    <a href="https://www.google.com/maps/dir/?api=1&destination=<?= $phong['ViDo'] ?>,<?= $phong['KinhDo'] ?>"
                       target="_blank"
                       class="btn btn-outline-primary w-100 fw-semibold mb-2">
                        <i class="bi bi-sign-turn-right-fill me-1"></i> Chỉ đường qua Google Maps
                    </a>
                <?php endif; ?>
                <small class="text-muted d-block">Liên hệ trực tiếp chủ trọ để hẹn xem phòng. Không chuyển cọc online khi chưa xem thực tế.</small>
            </div>
        </div>
    </div>
</div>

<!-- MODAL LIGHTBOX PHÓNG TO ẢNH -->
<div class="modal fade" id="modalLightbox" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-body text-center p-0 position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 bg-dark p-2 rounded-circle" data-bs-dismiss="modal"></button>
                <img id="imgLightbox" src="" class="img-fluid rounded shadow-lg" style="max-height: 88vh;">
            </div>
        </div>
    </div>
</div>

<script>
function phongToAnh(url) {
    document.getElementById('imgLightbox').src = url;
    new bootstrap.Modal(document.getElementById('modalLightbox')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>