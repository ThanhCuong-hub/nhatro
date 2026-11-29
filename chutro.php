<?php
require_once 'config/db.php';
require_once 'includes/header.php';
kiemTraVaiTro(1);

$maChuTro = $_SESSION['user']['MaND'];
$thongBao = '';
$loi = '';

// 1. Xử lý đổi trạng thái Còn trống / Đã cho thuê
if (isset($_GET['toggle_rent'])) {
    $id = (int)$_GET['toggle_rent'];
    $st = $pdo->prepare("UPDATE PHONGTRO SET TrangThaiThue = 1 - TrangThaiThue WHERE MaPhong = ? AND MaChuTro = ?");
    $st->execute([$id, $maChuTro]);
    $thongBao = "Đã cập nhật trạng thái cho thuê của phòng #$id!";
}

// 2. Xử lý Xóa từng ảnh phụ khi đang sửa phòng
if (isset($_GET['del_img']) && isset($_GET['edit'])) {
    $maHinh = (int)$_GET['del_img'];
    $stImg = $pdo->prepare("SELECT h.DuongDan FROM HINHANH_PHONG h JOIN PHONGTRO p ON h.MaPhong = p.MaPhong WHERE h.MaHinh = ? AND p.MaChuTro = ?");
    $stImg->execute([$maHinh, $maChuTro]);
    if ($imgRow = $stImg->fetch()) {
        xoaFileAnhVatLy($imgRow['DuongDan']);
        $pdo->prepare("DELETE FROM HINHANH_PHONG WHERE MaHinh = ?")->execute([$maHinh]);
        $thongBao = "Đã xóa ảnh chi tiết!";
    }
}

// 3. Xử lý Xóa tin đăng (kèm dọn toàn bộ file ảnh vật lý & kiểm tra CSRF)
if (isset($_GET['delete'])) {
    if (!kiemTraCsrf($_GET['token'] ?? '')) {
        $loi = "Yêu cầu không hợp lệ!";
    } else {
        $id = (int)$_GET['delete'];
        $stOld = $pdo->prepare("SELECT HinhAnh FROM PHONGTRO WHERE MaPhong = ? AND MaChuTro = ?");
        $stOld->execute([$id, $maChuTro]);
        if ($rowOld = $stOld->fetch()) {
            xoaFileAnhVatLy($rowOld['HinhAnh']);
            $stSub = $pdo->prepare("SELECT DuongDan FROM HINHANH_PHONG WHERE MaPhong = ?");
            $stSub->execute([$id]);
            foreach ($stSub->fetchAll(PDO::FETCH_COLUMN) as $subFile) {
                xoaFileAnhVatLy($subFile);
            }
            $pdo->prepare("DELETE FROM PHONGTRO WHERE MaPhong = ? AND MaChuTro = ?")->execute([$id, $maChuTro]);
            $thongBao = "Đã xóa tin đăng và toàn bộ hình ảnh phòng #$id!";
        }
    }
}

// 4. Xử lý Thêm mới hoặc Cập nhật tin đăng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['luu_phong'])) {
    $maPhongSua = (int)($_POST['MaPhong'] ?? 0);
    $tieuDe = trim($_POST['TieuDe'] ?? '');
    $giaRaw = preg_replace('/[^0-9]/', '', $_POST['GiaChoThue'] ?? '');
    $gia = (float)$giaRaw;
    $dienTich = (float)($_POST['DienTich'] ?? 0);
    $diaChi = trim($_POST['DiaChi'] ?? '');
    $phuongXa = trim($_POST['PhuongXa'] ?? '');
    $tinhThanh = trim($_POST['TinhThanh'] ?? '');
    $moTa = trim($_POST['MoTa'] ?? '');
    $viDo = $_POST['ViDo'] !== '' ? (float)$_POST['ViDo'] : null;
    $kinhDo = $_POST['KinhDo'] !== '' ? (float)$_POST['KinhDo'] : null;

    if ($tieuDe === '' || $gia <= 0 || $dienTich <= 0 || $diaChi === '' || $phuongXa === '' || $tinhThanh === '') {
        $loi = "Vui lòng nhập đầy đủ Tiêu đề, Giá thuê, Diện tích và Địa chỉ (Tỉnh/Thành phố, Phường/Xã, Số nhà/Đường)!";
    } else {
        $tenAnhChinh = null;
        if (isset($_FILES['HinhAnh']) && $_FILES['HinhAnh']['error'] === UPLOAD_ERR_OK) {
            if ($_FILES['HinhAnh']['size'] > 5 * 1024 * 1024) {
                $loi = "Ảnh đại diện vượt quá dung lượng tối đa 5MB!";
            } else {
                $ext = strtolower(pathinfo($_FILES['HinhAnh']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $tenAnhChinh = 'main_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    move_uploaded_file($_FILES['HinhAnh']['tmp_name'], __DIR__ . '/uploads/' . $tenAnhChinh);
                }
            }
        }

        if ($loi === '') {
            if ($maPhongSua > 0) {
                if ($tenAnhChinh) {
                    $stCu = $pdo->prepare("SELECT HinhAnh FROM PHONGTRO WHERE MaPhong = ? AND MaChuTro = ?");
                    $stCu->execute([$maPhongSua, $maChuTro]);
                    if ($oldMain = $stCu->fetchColumn()) xoaFileAnhVatLy($oldMain);

                    $sql = "UPDATE PHONGTRO SET TieuDe=?, MoTa=?, GiaChoThue=?, DienTich=?, DiaChi=?, PhuongXa=?, TinhThanh=?, ViDo=?, KinhDo=?, HinhAnh=?, TrangThaiDuyet=0 WHERE MaPhong=? AND MaChuTro=?";
                    $pdo->prepare($sql)->execute([$tieuDe, $moTa, $gia, $dienTich, $diaChi, $phuongXa, $tinhThanh, $viDo, $kinhDo, $tenAnhChinh, $maPhongSua, $maChuTro]);
                } else {
                    $sql = "UPDATE PHONGTRO SET TieuDe=?, MoTa=?, GiaChoThue=?, DienTich=?, DiaChi=?, PhuongXa=?, TinhThanh=?, ViDo=?, KinhDo=?, TrangThaiDuyet=0 WHERE MaPhong=? AND MaChuTro=?";
                    $pdo->prepare($sql)->execute([$tieuDe, $moTa, $gia, $dienTich, $diaChi, $phuongXa, $tinhThanh, $viDo, $kinhDo, $maPhongSua, $maChuTro]);
                }
                $maPhongHienTai = $maPhongSua;
                $thongBao = "Đã cập nhật phòng trọ! Tin đang chờ kiểm duyệt lại.";
            } else {
                $anhMacDinh = $tenAnhChinh ?: 'default.jpg';
                $sql = "INSERT INTO PHONGTRO (TieuDe, MoTa, GiaChoThue, DienTich, DiaChi, PhuongXa, TinhThanh, ViDo, KinhDo, HinhAnh, TrangThaiDuyet, TrangThaiThue, MaChuTro) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?)";
                $pdo->prepare($sql)->execute([$tieuDe, $moTa, $gia, $dienTich, $diaChi, $phuongXa, $tinhThanh, $viDo, $kinhDo, $anhMacDinh, $maChuTro]);
                $maPhongHienTai = $pdo->lastInsertId();
                $thongBao = "Đăng tin thành công! Tin của bạn đang chờ Quản trị viên kiểm duyệt.";
            }

            if (!empty($_FILES['AnhChiTiet']['name'][0])) {
                foreach ($_FILES['AnhChiTiet']['tmp_name'] as $k => $tmpName) {
                    if ($_FILES['AnhChiTiet']['error'][$k] === UPLOAD_ERR_OK && $_FILES['AnhChiTiet']['size'][$k] <= 5 * 1024 * 1024) {
                        $ext = strtolower(pathinfo($_FILES['AnhChiTiet']['name'][$k], PATHINFO_EXTENSION));
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                            $tenAnhPhu = 'sub_' . time() . '_' . $k . '_' . rand(100, 999) . '.' . $ext;
                            if (move_uploaded_file($tmpName, __DIR__ . '/uploads/' . $tenAnhPhu)) {
                                $pdo->prepare("INSERT INTO HINHANH_PHONG (MaPhong, DuongDan) VALUES (?, ?)")->execute([$maPhongHienTai, $tenAnhPhu]);
                            }
                        }
                    }
                }
            }
        }
    }
}

$phongDangSua = null;
$dsAnhCu = [];
if (isset($_GET['edit'])) {
    $stEdit = $pdo->prepare("SELECT * FROM PHONGTRO WHERE MaPhong = ? AND MaChuTro = ?");
    $stEdit->execute([(int)$_GET['edit'], $maChuTro]);
    $phongDangSua = $stEdit->fetch();

    if ($phongDangSua) {
        $stAnhCu = $pdo->prepare("SELECT MaHinh, DuongDan FROM HINHANH_PHONG WHERE MaPhong = ?");
        $stAnhCu->execute([$phongDangSua['MaPhong']]);
        $dsAnhCu = $stAnhCu->fetchAll();
    }
}

$stList = $pdo->prepare("SELECT * FROM PHONGTRO WHERE MaChuTro = ? ORDER BY NgayDang DESC");
$stList->execute([$maChuTro]);
$dsPhongCuaToi = $stList->fetchAll();

$giaHienThi = isset($phongDangSua['GiaChoThue']) ? number_format((float)$phongDangSua['GiaChoThue'], 0, ',', '.') : '';
?>

<?php if ($thongBao): ?><div class="alert alert-success"><?= htmlspecialchars($thongBao) ?></div><?php endif; ?>
<?php if ($loi): ?><div class="alert alert-danger"><?= htmlspecialchars($loi) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-primary text-white fw-bold">
                <i class="bi bi-pencil-square me-1"></i> <?= $phongDangSua ? "Cập Nhật Phòng #{$phongDangSua['MaPhong']}" : "Đăng Tin Cho Thuê Phòng Mới" ?>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="MaPhong" value="<?= $phongDangSua['MaPhong'] ?? 0 ?>">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Tiêu đề tin đăng *</label>
                        <input type="text" name="TieuDe" class="form-control" required value="<?= htmlspecialchars($phongDangSua['TieuDe'] ?? '') ?>" placeholder="Nhập tiêu đề mô tả phòng trọ...">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Giá thuê (VNĐ/tháng) *</label>
                            <div class="input-group">
                                <input type="text" name="GiaChoThue" id="giaInput" inputmode="numeric" class="form-control fw-bold text-danger" required value="<?= $giaHienThi ?>" placeholder="0">
                                <span class="input-group-text">đ</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Diện tích (m²) *</label>
                            <input type="number" step="0.5" name="DienTich" class="form-control" required value="<?= $phongDangSua['DienTich'] ?? '' ?>" placeholder="0">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tỉnh / Thành phố *</label>
                            <input type="text" name="TinhThanh" id="tinhInput" class="form-control" required value="<?= htmlspecialchars($phongDangSua['TinhThanh'] ?? '') ?>" placeholder="Nhập Tỉnh / Thành phố">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Phường / Xã *</label>
                            <input type="text" name="PhuongXa" id="phuongInput" class="form-control" required value="<?= htmlspecialchars($phongDangSua['PhuongXa'] ?? '') ?>" placeholder="Nhập Phường / Xã">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Số nhà, Tên đường *</label>
                        <input type="text" name="DiaChi" id="diaChiInput" class="form-control" required value="<?= htmlspecialchars($phongDangSua['DiaChi'] ?? '') ?>" placeholder="Nhập số nhà, tên đường">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Mô tả chi tiết tiện ích, điện nước</label>
                        <textarea name="MoTa" class="form-control" rows="3"><?= htmlspecialchars($phongDangSua['MoTa'] ?? '') ?></textarea>
                    </div>

                    <!-- Ảnh đại diện chính + Xem trước -->
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Ảnh đại diện chính (tối đa 5MB)</label>
                        <input type="file" name="HinhAnh" id="inputAnhChinh" class="form-control form-control-sm" accept="image/*">
                        <div id="previewAnhChinh" class="mt-2">
                            <?php if ($phongDangSua && !empty($phongDangSua['HinhAnh'])): ?>
                                <img src="<?= getAnhPhong($phongDangSua['HinhAnh']) ?>" class="rounded border" style="height: 85px; width: 120px; object-fit: cover;">
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Ảnh chi tiết nhiều góc phòng + Xem trước & Xóa ảnh cũ -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ảnh chi tiết các góc phòng (tối đa 5MB/ảnh)</label>
                        <input type="file" name="AnhChiTiet[]" id="inputAnhPhu" class="form-control form-control-sm" accept="image/*" multiple>
                        <div id="previewAnhPhu" class="d-flex flex-wrap gap-2 mt-2"></div>
                        <?php if (!empty($dsAnhCu)): ?>
                            <div class="small text-muted mt-2 mb-1">Ảnh chi tiết đã tải lên (bấm × để xóa):</div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($dsAnhCu as $ac): ?>
                                    <div class="position-relative">
                                        <img src="<?= getAnhPhong($ac['DuongDan']) ?>" class="rounded border" style="height: 65px; width: 85px; object-fit: cover;">
                                        <a href="chutro.php?edit=<?= $phongDangSua['MaPhong'] ?>&del_img=<?= $ac['MaHinh'] ?>"
                                           onclick="return confirm('Xóa ảnh này?')"
                                           class="btn btn-danger btn-sm position-absolute top-0 end-0 py-0 px-1" style="font-size: 11px;">×</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3 p-2 bg-light rounded border">
                        <label class="form-label small fw-semibold text-primary d-block mb-2">
                            <i class="bi bi-geo-alt-fill"></i> Vị trí phòng trọ trên bản đồ
                        </label>
                        <div class="d-flex gap-2 mb-2">
                            <button type="button" class="btn btn-outline-primary btn-sm flex-grow-1" onclick="timTheoDiaChiNhap()">
                                <i class="bi bi-search"></i> Định vị theo địa chỉ
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="tuDinhViGPS()">
                                <i class="bi bi-crosshair"></i> GPS của tôi
                            </button>
                        </div>
                        <div id="geoStatus" class="small text-muted mb-2">
                            Bấm "Định vị theo địa chỉ", "GPS của tôi" hoặc click/kéo ghim trên bản đồ.
                        </div>
                        <div id="mapPicker" style="height: 210px; border-radius: 8px;" class="border mb-2"></div>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="text" name="ViDo" id="viDoInput" class="form-control form-control-sm" placeholder="Vĩ độ" value="<?= $phongDangSua['ViDo'] ?? '' ?>">
                            </div>
                            <div class="col-6">
                                <input type="text" name="KinhDo" id="kinhDoInput" class="form-control form-control-sm" placeholder="Kinh độ" value="<?= $phongDangSua['KinhDo'] ?? '' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" name="luu_phong" class="btn btn-primary w-100 fw-bold">
                            <?= $phongDangSua ? "Lưu Cập Nhật" : "Đăng Tin Ngay" ?>
                        </button>
                        <?php if ($phongDangSua): ?>
                            <a href="chutro.php" class="btn btn-secondary">Hủy</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">
                Danh Sách Phòng Trọ Của Bạn (<?= count($dsPhongCuaToi) ?>)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Phòng</th>
                                <th>Giá / Diện tích</th>
                                <th>Trạng thái duyệt</th>
                                <th>Tình trạng</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dsPhongCuaToi)): ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">Bạn chưa đăng phòng trọ nào.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($dsPhongCuaToi as $p): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= getAnhPhong($p['HinhAnh']) ?>" class="rounded" style="width: 52px; height: 42px; object-fit: cover;">
                                            <div>
                                                <div class="fw-bold"><?= htmlspecialchars($p['TieuDe']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($p['PhuongXa'] . ', ' . $p['TinhThanh']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-danger fw-bold d-block"><?= formatTien($p['GiaChoThue']) ?></span>
                                        <small><?= $p['DienTich'] ?> m²</small>
                                    </td>
                                    <td>
                                        <?php if ($p['TrangThaiDuyet'] == 0): ?>
                                            <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                        <?php elseif ($p['TrangThaiDuyet'] == 1): ?>
                                            <span class="badge bg-success">Đã duyệt</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Từ chối</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="chutro.php?toggle_rent=<?= $p['MaPhong'] ?>" 
                                           class="btn btn-sm <?= $p['TrangThaiThue'] == 0 ? 'btn-outline-success' : 'btn-secondary' ?>">
                                            <?= $p['TrangThaiThue'] == 0 ? 'Còn trống' : 'Đã cho thuê' ?>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="chutro.php?edit=<?= $p['MaPhong'] ?>" class="btn btn-sm btn-outline-primary" title="Sửa"><i class="bi bi-pencil"></i></a>
                                        <a href="chutro.php?delete=<?= $p['MaPhong'] ?>&token=<?= csrfToken() ?>" onclick="return confirm('Xóa phòng trọ này?')" class="btn btn-sm btn-outline-danger" title="Xóa"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const giaInput = document.getElementById('giaInput');
giaInput.addEventListener('input', function () {
    const raw = this.value.replace(/\D/g, '');
    this.value = raw ? Number(raw).toLocaleString('vi-VN') : '';
});

document.getElementById('inputAnhChinh').addEventListener('change', function (e) {
    const box = document.getElementById('previewAnhChinh');
    box.innerHTML = '';
    const file = e.target.files[0];
    if (file && file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.className = 'rounded border shadow-sm';
        img.style.cssText = 'height: 90px; width: 130px; object-fit: cover;';
        box.appendChild(img);
    }
});

const inputAnhPhu = document.getElementById('inputAnhPhu');
const boxAnhPhu = document.getElementById('previewAnhPhu');
let gioAnhPhu = new DataTransfer();

inputAnhPhu.addEventListener('change', function (e) {
    Array.from(e.target.files).forEach(file => {
        if (file.type.startsWith('image/')) {
            gioAnhPhu.items.add(file);
        }
    });
    inputAnhPhu.files = gioAnhPhu.files;
    veLaiPreviewAnhPhu();
});

function veLaiPreviewAnhPhu() {
    boxAnhPhu.innerHTML = '';
    Array.from(gioAnhPhu.files).forEach((file, index) => {
        const wrap = document.createElement('div');
        wrap.className = 'position-relative';

        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.className = 'rounded border';
        img.style.cssText = 'height: 65px; width: 85px; object-fit: cover;';

        const btnDel = document.createElement('button');
        btnDel.type = 'button';
        btnDel.innerText = '×';
        btnDel.className = 'btn btn-danger btn-sm position-absolute top-0 end-0 py-0 px-1';
        btnDel.style.fontSize = '11px';
        btnDel.onclick = () => {
            const dtMoi = new DataTransfer();
            Array.from(gioAnhPhu.files).forEach((f, i) => {
                if (i !== index) dtMoi.items.add(f);
            });
            gioAnhPhu = dtMoi;
            inputAnhPhu.files = gioAnhPhu.files;
            veLaiPreviewAnhPhu();
        };

        wrap.appendChild(img);
        wrap.appendChild(btnDel);
        boxAnhPhu.appendChild(wrap);
    });
}

const initLat = parseFloat(document.getElementById('viDoInput').value) || 10.776900;
const initLng = parseFloat(document.getElementById('kinhDoInput').value) || 106.700900;
const mapPicker = L.map('mapPicker').setView([initLat, initLng], 14);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(mapPicker);
let marker = L.marker([initLat, initLng], { draggable: true }).addTo(mapPicker);

function capNhatGhim(lat, lng, zoom = 16) {
    document.getElementById('viDoInput').value = Number(lat).toFixed(6);
    document.getElementById('kinhDoInput').value = Number(lng).toFixed(6);
    marker.setLatLng([lat, lng]);
    mapPicker.setView([lat, lng], zoom);
}

mapPicker.on('click', function(e) {
    capNhatGhim(e.latlng.lat, e.latlng.lng, mapPicker.getZoom());
    document.getElementById('geoStatus').innerText = "Đã cập nhật tọa độ theo điểm click trên bản đồ.";
});

marker.on('dragend', function(e) {
    const pos = e.target.getLatLng();
    capNhatGhim(pos.lat, pos.lng, mapPicker.getZoom());
    document.getElementById('geoStatus').innerText = "Đã cập nhật tọa độ theo vị trí kéo ghim.";
});

async function timTheoDiaChiNhap() {
    const diaChi = document.getElementById('diaChiInput').value.trim();
    const phuong = document.getElementById('phuongInput').value.trim();
    const tinh = document.getElementById('tinhInput').value.trim();
    const status = document.getElementById('geoStatus');

    const fullAddress = [diaChi, phuong, tinh, 'Việt Nam'].filter(Boolean).join(', ');
    if (!diaChi && !phuong) {
        status.className = "small text-danger mb-2";
        status.innerText = "Vui lòng nhập ít nhất Phường/Xã hoặc Số nhà/Tên đường trước khi định vị.";
        return;
    }

    status.className = "small text-primary mb-2";
    status.innerText = "Đang tìm tọa độ cho: " + fullAddress + "...";

    try {
        let res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(fullAddress)}`);
        let data = await res.json();

        if ((!data || data.length === 0) && phuong) {
            const fallbackAddress = [phuong, tinh, 'Việt Nam'].filter(Boolean).join(', ');
            res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(fallbackAddress)}`);
            data = await res.json();
        }

        if (data && data.length > 0) {
            capNhatGhim(data[0].lat, data[0].lon, 16);
            status.className = "small text-success mb-2";
            status.innerText = "Đã tìm thấy vị trí. Bạn có thể kéo nhẹ ghim cho khớp vị trí thực tế.";
        } else {
            status.className = "small text-danger mb-2";
            status.innerText = "Không tìm thấy địa chỉ. Vui lòng click chọn trực tiếp trên bản đồ.";
        }
    } catch (err) {
        status.className = "small text-danger mb-2";
        status.innerText = "Lỗi kết nối bản đồ. Vui lòng click chọn trực tiếp trên bản đồ.";
    }
}

function tuDinhViGPS() {
    const status = document.getElementById('geoStatus');
    if (!navigator.geolocation) {
        status.className = "small text-danger mb-2";
        status.innerText = "Trình duyệt không hỗ trợ GPS.";
        return;
    }
    status.className = "small text-primary mb-2";
    status.innerText = "Đang lấy tọa độ GPS...";
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            capNhatGhim(pos.coords.latitude, pos.coords.longitude, 16);
            status.className = "small text-success mb-2";
            status.innerText = "Đã lấy tọa độ GPS thành công.";
        },
        () => {
            status.className = "small text-danger mb-2";
            status.innerText = "Không lấy được GPS. Vui lòng dùng nút 'Định vị theo địa chỉ'.";
        }
    );
}
</script>

<?php require_once 'includes/footer.php'; ?>