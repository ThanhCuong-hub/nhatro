<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Lấy danh sách Tỉnh/Thành và ánh xạ Tỉnh -> Phường/Xã có phòng trọ đang trống
$rowsDiaChinh = $pdo->query("SELECT DISTINCT TinhThanh, PhuongXa FROM PHONGTRO WHERE TrangThaiDuyet = 1 AND TrangThaiThue = 0 ORDER BY TinhThanh, PhuongXa")->fetchAll();
$mapTinhPhuong = [];
$tatCaPhuong = [];
foreach ($rowsDiaChinh as $r) {
    $mapTinhPhuong[$r['TinhThanh']][] = $r['PhuongXa'];
    if (!in_array($r['PhuongXa'], $tatCaPhuong)) {
        $tatCaPhuong[] = $r['PhuongXa'];
    }
}
sort($tatCaPhuong);
$dsTinh = array_keys($mapTinhPhuong);

// Nhận tham số lọc từ URL (GET)
$tuKhoa = trim($_GET['q'] ?? '');
$tinh = trim($_GET['tinh'] ?? '');
$phuong = trim($_GET['phuong'] ?? '');
$giaMax = (float)($_GET['gia_max'] ?? 0);
$dienTichMin = (float)($_GET['dt_min'] ?? 0);
$sapXep = $_GET['sort'] ?? 'moi_nhat';

// Danh sách Phường/Xã hiển thị ban đầu theo Tỉnh đang chọn
$dsPhuongHienTai = ($tinh !== '' && isset($mapTinhPhuong[$tinh])) ? $mapTinhPhuong[$tinh] : $tatCaPhuong;

// Tham số tìm kiếm theo bán kính
$lat = isset($_GET['lat']) && $_GET['lat'] !== '' ? (float)$_GET['lat'] : null;
$lng = isset($_GET['lng']) && $_GET['lng'] !== '' ? (float)$_GET['lng'] : null;
$banKinh = isset($_GET['radius']) && $_GET['radius'] !== '' ? (float)$_GET['radius'] : 0;
$coBanKinh = ($lat !== null && $lng !== null && $banKinh > 0);

// Xây dựng câu điều kiện WHERE động
$where = ["p.TrangThaiDuyet = 1", "p.TrangThaiThue = 0"];
$whereParams = [];

if ($tuKhoa !== '') {
    $where[] = "(p.TieuDe LIKE ? OR p.DiaChi LIKE ? OR p.MoTa LIKE ?)";
    $whereParams[] = "%$tuKhoa%";
    $whereParams[] = "%$tuKhoa%";
    $whereParams[] = "%$tuKhoa%";
}
if ($tinh !== '') {
    $where[] = "p.TinhThanh = ?";
    $whereParams[] = $tinh;
}
if ($phuong !== '') {
    $where[] = "p.PhuongXa = ?";
    $whereParams[] = $phuong;
}
if ($giaMax > 0) {
    $where[] = "p.GiaChoThue <= ?";
    $whereParams[] = $giaMax;
}
if ($dienTichMin > 0) {
    $where[] = "p.DienTich >= ?";
    $whereParams[] = $dienTichMin;
}

$selectKhoangCach = "NULL AS KhoangCach";
$selectParams = [];
$havingSql = "";
$havingParams = [];

if ($coBanKinh) {
    $where[] = "p.ViDo IS NOT NULL AND p.KinhDo IS NOT NULL";
    // Khoanh vùng Bounding Box tận dụng INDEX trước khi tính Haversine
    $deltaLat = $banKinh / 111.0;
    $deltaLng = $banKinh / (111.0 * cos(deg2rad($lat)));
    $where[] = "p.ViDo BETWEEN ? AND ?";
    $where[] = "p.KinhDo BETWEEN ? AND ?";
    $whereParams[] = $lat - $deltaLat;
    $whereParams[] = $lat + $deltaLat;
    $whereParams[] = $lng - $deltaLng;
    $whereParams[] = $lng + $deltaLng;

    // Công thức Haversine tính khoảng cách chính xác (km)
    $selectKhoangCach = "(6371 * acos(
        LEAST(1.0, cos(radians(?)) * cos(radians(p.ViDo)) * cos(radians(p.KinhDo) - radians(?)) +
        sin(radians(?)) * sin(radians(p.ViDo)))
    )) AS KhoangCach";
    $selectParams = [$lat, $lng, $lat];

    $havingSql = "HAVING KhoangCach <= ?";
    $havingParams = [$banKinh];
}

$whereSql = implode(" AND ", $where);
$allParams = array_merge($selectParams, $whereParams, $havingParams);

// Sắp xếp kết quả
$orderBy = "p.NgayDang DESC";
if ($coBanKinh && $sapXep === 'moi_nhat') {
    $orderBy = "KhoangCach ASC";
} elseif ($sapXep === 'gia_tang') {
    $orderBy = "p.GiaChoThue ASC";
} elseif ($sapXep === 'gia_giam') {
    $orderBy = "p.GiaChoThue DESC";
} elseif ($sapXep === 'sao_cao') {
    $orderBy = "DiemTB DESC, p.NgayDang DESC";
}

// Phân trang (Mỗi trang 9 phòng)
$limit = 9;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Đếm tổng số phòng thỏa điều kiện
$sqlCount = "SELECT COUNT(*) FROM (
    SELECT p.MaPhong, $selectKhoangCach
    FROM PHONGTRO p
    WHERE $whereSql
    $havingSql
) AS temp";
$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($allParams);
$tongPhong = (int)$stmtCount->fetchColumn();
$tongTrang = max(1, ceil($tongPhong / $limit));

// Truy vấn danh sách phòng trang hiện tại
$sql = "SELECT p.*, 
               COALESCE(ROUND(AVG(d.DiemSao), 1), 0) AS DiemTB,
               COUNT(d.MaDanhGia) AS SoDanhGia,
               $selectKhoangCach
        FROM PHONGTRO p
        LEFT JOIN DANHGIA d ON p.MaPhong = d.MaPhong
        WHERE $whereSql
        GROUP BY p.MaPhong
        $havingSql
        ORDER BY $orderBy
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($allParams);
$danhSachPhong = $stmt->fetchAll();

// Chuẩn bị dữ liệu JSON các phòng có tọa độ để vẽ ghim lên bản đồ
$markersData = [];
foreach ($danhSachPhong as $p) {
    if (!empty($p['ViDo']) && !empty($p['KinhDo'])) {
        $markersData[] = [
            'id' => (int)$p['MaPhong'],
            'title' => $p['TieuDe'],
            'price' => formatTien($p['GiaChoThue']),
            'address' => $p['DiaChi'] . ', ' . $p['PhuongXa'] . ', ' . $p['TinhThanh'],
            'lat' => (float)$p['ViDo'],
            'lng' => (float)$p['KinhDo'],
            'dist' => $p['KhoangCach'] !== null ? round($p['KhoangCach'], 2) : null
        ];
    }
}

// Lấy danh sách MaPhong đã lưu của người thuê đang đăng nhập
$phongDaLuu = [];
if (isset($_SESSION['user']) && $_SESSION['user']['VaiTro'] == 0) {
    $stLuu = $pdo->prepare("SELECT MaPhong FROM LUUTIN WHERE MaNguoiThue = ?");
    $stLuu->execute([$_SESSION['user']['MaND']]);
    $phongDaLuu = $stLuu->fetchAll(PDO::FETCH_COLUMN);
}

require_once 'includes/header.php';
?>

<!-- KHUNG BỘ LỌC TÌM KIẾM ĐA TIÊU CHÍ & BÁN KÍNH -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-primary mb-0"><i class="bi bi-funnel-fill me-2"></i>Tìm Kiếm & Lọc Phòng Trọ</h5>
            <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMapBox" aria-expanded="true">
                <i class="bi bi-map"></i> Ẩn / Hiện Bản Đồ
            </button>
        </div>

        <form method="GET" id="formTimKiem">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Từ khóa / Tên đường</label>
                    <input type="text" name="q" class="form-control" placeholder="Nhập tên đường, khu vực, tiện ích..." value="<?= htmlspecialchars($tuKhoa) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Tỉnh / Thành phố</label>
                    <select name="tinh" id="tinhSelect" class="form-select" onchange="capNhatDanhSachPhuong()">
                        <option value="">-- Tất cả Tỉnh / Thành phố --</option>
                        <?php foreach ($dsTinh as $t): ?>
                            <option value="<?= htmlspecialchars($t) ?>" <?= $tinh === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Phường / Xã</label>
                    <select name="phuong" id="phuongSelect" class="form-select">
                        <option value="">-- Tất cả Phường / Xã --</option>
                        <?php foreach ($dsPhuongHienTai as $px): ?>
                            <option value="<?= htmlspecialchars($px) ?>" <?= $phuong === $px ? 'selected' : '' ?>><?= htmlspecialchars($px) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Giá tối đa (VNĐ)</label>
                    <select name="gia_max" class="form-select">
                        <option value="0">Tất cả mức giá</option>
                        <option value="2000000" <?= $giaMax == 2000000 ? 'selected' : '' ?>>Dưới 2 triệu</option>
                        <option value="3000000" <?= $giaMax == 3000000 ? 'selected' : '' ?>>Dưới 3 triệu</option>
                        <option value="4000000" <?= $giaMax == 4000000 ? 'selected' : '' ?>>Dưới 4 triệu</option>
                        <option value="6000000" <?= $giaMax == 6000000 ? 'selected' : '' ?>>Dưới 6 triệu</option>
                    </select>
                </div>

                <!-- Hàng 2: Diện tích, Sắp xếp & Tìm theo bán kính -->
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Diện tích tối thiểu</label>
                    <select name="dt_min" class="form-select">
                        <option value="0">Tất cả</option>
                        <option value="15" <?= $dienTichMin == 15 ? 'selected' : '' ?>>Từ 15 m²</option>
                        <option value="20" <?= $dienTichMin == 20 ? 'selected' : '' ?>>Từ 20 m²</option>
                        <option value="25" <?= $dienTichMin == 25 ? 'selected' : '' ?>>Từ 25 m²</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Sắp xếp theo</label>
                    <select name="sort" class="form-select">
                        <option value="moi_nhat" <?= $sapXep === 'moi_nhat' ? 'selected' : '' ?>>Mới nhất / Gần nhất</option>
                        <option value="gia_tang" <?= $sapXep === 'gia_tang' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                        <option value="gia_giam" <?= $sapXep === 'gia_giam' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                        <option value="sao_cao" <?= $sapXep === 'sao_cao' ? 'selected' : '' ?>>Đánh giá sao cao nhất</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-danger">
                        <i class="bi bi-geo-alt-fill"></i> Tìm quanh vị trí (Bán kính)
                    </label>
                    <div class="input-group">
                        <button type="button" class="btn btn-outline-danger" onclick="layViTriHienTai()" title="Định vị vị trí hiện tại">
                            <i class="bi bi-crosshair"></i> Định vị
                        </button>
                        <select name="radius" id="radiusSelect" class="form-select" onchange="capNhatVongTronBanKinh()">
                            <option value="0" <?= $banKinh == 0 ? 'selected' : '' ?>>Tắt tìm bán kính</option>
                            <option value="1" <?= $banKinh == 1 ? 'selected' : '' ?>>Bán kính 1 km</option>
                            <option value="3" <?= $banKinh == 3 ? 'selected' : '' ?>>Bán kính 3 km</option>
                            <option value="5" <?= $banKinh == 5 ? 'selected' : '' ?>>Bán kính 5 km</option>
                            <option value="10" <?= $banKinh == 10 ? 'selected' : '' ?>>Bán kính 10 km</option>
                            <option value="20" <?= $banKinh == 20 ? 'selected' : '' ?>>Bán kính 20 km</option>
                        </select>
                    </div>
                    <input type="hidden" name="lat" id="latInput" value="<?= $lat ?? '' ?>">
                    <input type="hidden" name="lng" id="lngInput" value="<?= $lng ?? '' ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="bi bi-search"></i> Tìm kiếm</button>
                    <a href="index.php" class="btn btn-outline-secondary" title="Đặt lại bộ lọc"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </div>

            <!-- BẢN ĐỒ TƯƠNG TÁC CHỌN TÂM BÁN KÍNH & TÌM ĐỊA ĐIỂM -->
            <div class="collapse show mt-3" id="collapseMapBox">
                <div class="p-3 bg-light rounded border">
                    <div class="mb-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-pin-map-fill text-danger"></i></span>
                            <input type="text" id="mapPlaceInput" class="form-control" placeholder="Nhập địa điểm, trường học, chợ hoặc tuyến đường để đặt tâm tìm kiếm..." onkeydown="if(event.key==='Enter'){event.preventDefault(); timDiaDiemTrenBanDo();}">
                            <button type="button" class="btn btn-danger fw-semibold" onclick="timDiaDiemTrenBanDo()">Tìm trên bản đồ</button>
                        </div>
                    </div>

                    <div id="gpsStatus" class="small text-muted mb-2">
                        <?= $coBanKinh
                            ? "Đang lọc trong bán kính {$banKinh} km quanh tâm đã chọn. Click điểm khác trên bản đồ để thay đổi."
                            : "Nhập địa điểm ở trên hoặc click trực tiếp lên bản đồ để chọn tâm tìm kiếm theo bán kính." ?>
                    </div>

                    <div id="mapSearch" style="height: 320px; border-radius: 8px;" class="border"></div>
                    <div class="d-flex gap-3 mt-2 small text-muted">
                        <span><span class="badge bg-danger">●</span> Tâm tìm kiếm</span>
                        <span><span class="badge bg-primary">●</span> Phòng trọ đang trống</span>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- KẾT QUẢ HIỂN THỊ -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Tìm thấy <span class="text-primary"><?= $tongPhong ?></span> phòng trọ đang trống</h5>
    <span class="text-muted small">Trang <?= $page ?> / <?= $tongTrang ?></span>
</div>

<?php if (empty($danhSachPhong)): ?>
    <div class="alert alert-warning text-center py-4">
        Không tìm thấy phòng trọ nào phù hợp với điều kiện lọc hiện tại.
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($danhSachPhong as $p): ?>
            <?php $daLuu = in_array($p['MaPhong'], $phongDaLuu); ?>
            <div class="col-md-4" id="phong-<?= $p['MaPhong'] ?>">
                <div class="card card-phong shadow-sm h-100 position-relative">
                    <div class="position-relative">
                        <img src="<?= getAnhPhong($p['HinhAnh']) ?>" class="card-img-top" alt="Ảnh phòng">
                        <span class="badge bg-danger position-absolute top-0 start-0 m-2 fs-6">
                            <?= formatTien($p['GiaChoThue']) ?>
                        </span>
                        <?php if (!isset($_SESSION['user']) || $_SESSION['user']['VaiTro'] == 0): ?>
                            <a href="detail.php?id=<?= $p['MaPhong'] ?>&action=toggle_save&back=index"
                               class="btn btn-sm <?= $daLuu ? 'btn-danger' : 'btn-light text-danger' ?> position-absolute top-0 end-0 m-2 shadow-sm z-2"
                               title="<?= $daLuu ? 'Bỏ lưu tin' : 'Lưu tin yêu thích' ?>">
                                <i class="bi <?= $daLuu ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($p['KhoangCach'] !== null): ?>
                            <span class="badge bg-dark position-absolute bottom-0 start-0 m-2">
                                <i class="bi bi-cursor-fill text-warning"></i> Cách <?= round($p['KhoangCach'], 2) ?> km
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title fw-bold">
                            <a href="detail.php?id=<?= $p['MaPhong'] ?>" class="text-decoration-none text-dark stretched-link">
                                <?= htmlspecialchars($p['TieuDe']) ?>
                            </a>
                        </h6>
                        <p class="text-muted small mb-2">
                            <i class="bi bi-geo-alt text-danger"></i> <?= htmlspecialchars($p['DiaChi'] . ', ' . $p['PhuongXa'] . ', ' . $p['TinhThanh']) ?>
                        </p>
                        <div class="mt-auto d-flex justify-content-between align-items-center small pt-2 border-top">
                            <span><i class="bi bi-aspect-ratio"></i> <?= $p['DienTich'] ?> m²</span>
                            <span>
                                <i class="bi bi-star-fill star-gold"></i> 
                                <strong><?= $p['DiemTB'] > 0 ? $p['DiemTB'] : 'Mới' ?></strong> 
                                (<?= $p['SoDanhGia'] ?> đánh giá)
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- THANH PHÂN TRANG -->
    <?php if ($tongTrang > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $tongTrang; $i++): ?>
                    <?php
                        $queryArr = $_GET;
                        $queryArr['page'] = $i;
                        $urlPage = '?' . http_build_query($queryArr);
                    ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= $urlPage ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<script>
const mapTinhPhuong = <?= json_encode($mapTinhPhuong, JSON_UNESCAPED_UNICODE) ?>;
const tatCaPhuong = <?= json_encode($tatCaPhuong, JSON_UNESCAPED_UNICODE) ?>;

function capNhatDanhSachPhuong() {
    const tinh = document.getElementById('tinhSelect').value;
    const phuongSelect = document.getElementById('phuongSelect');
    const dsPhuong = (tinh && mapTinhPhuong[tinh]) ? mapTinhPhuong[tinh] : tatCaPhuong;

    phuongSelect.innerHTML = '<option value="">-- Tất cả Phường / Xã --</option>';
    dsPhuong.forEach(px => {
        const opt = document.createElement('option');
        opt.value = px;
        opt.textContent = px;
        phuongSelect.appendChild(opt);
    });
}

const phongMarkers = <?= json_encode($markersData, JSON_UNESCAPED_UNICODE) ?>;
const initLat = <?= $lat !== null ? $lat : 10.776900 ?>;
const initLng = <?= $lng !== null ? $lng : 106.700900 ?>;
const hasCenter = <?= $lat !== null && $lng !== null ? 'true' : 'false' ?>;

const mapSearch = L.map('mapSearch').setView([initLat, initLng], hasCenter ? 14 : 11);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(mapSearch);

const redCenterIcon = new L.Icon({
    iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
    shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    shadowSize: [41, 41]
});

let centerMarker = null;
let radiusCircle = null;

function datTamBanKinh(lat, lng, moTa = '') {
    document.getElementById('latInput').value = lat.toFixed(6);
    document.getElementById('lngInput').value = lng.toFixed(6);

    const radiusSelect = document.getElementById('radiusSelect');
    if (radiusSelect.value === "0") {
        radiusSelect.value = "3";
    }

    if (centerMarker) {
        centerMarker.setLatLng([lat, lng]);
    } else {
        centerMarker = L.marker([lat, lng], { icon: redCenterIcon, draggable: true }).addTo(mapSearch);
        centerMarker.on('dragend', function(e) {
            const pos = e.target.getLatLng();
            datTamBanKinh(pos.lat, pos.lng);
        });
    }
    centerMarker.bindPopup(`<b>Tâm tìm kiếm</b><br>${moTa || lat.toFixed(5) + ', ' + lng.toFixed(5)}`).openPopup();

    capNhatVongTronBanKinh();
    const km = radiusSelect.value;
    document.getElementById('gpsStatus').innerText =
        `Đã đặt tâm tại ${moTa ? moTa + ' ' : ''}(${lat.toFixed(5)}, ${lng.toFixed(5)}) - Bán kính ${km} km. Bấm "Tìm kiếm" để lọc.`;
}

function capNhatVongTronBanKinh() {
    const lat = parseFloat(document.getElementById('latInput').value);
    const lng = parseFloat(document.getElementById('lngInput').value);
    const km = parseFloat(document.getElementById('radiusSelect').value);

    if (radiusCircle) {
        mapSearch.removeLayer(radiusCircle);
        radiusCircle = null;
    }
    if (!isNaN(lat) && !isNaN(lng) && km > 0) {
        radiusCircle = L.circle([lat, lng], {
            color: '#0d6efd',
            fillColor: '#0d6efd',
            fillOpacity: 0.12,
            radius: km * 1000
        }).addTo(mapSearch);
        mapSearch.fitBounds(radiusCircle.getBounds());
    }
}

mapSearch.on('click', function(e) {
    datTamBanKinh(e.latlng.lat, e.latlng.lng);
});

if (hasCenter) {
    datTamBanKinh(initLat, initLng, 'Vị trí đang lọc');
}

const boundsGroup = [];
if (hasCenter) boundsGroup.push([initLat, initLng]);

phongMarkers.forEach(p => {
    const m = L.marker([p.lat, p.lng]).addTo(mapSearch);
    const distBadge = p.dist !== null ? `<br><span class="badge bg-warning text-dark">Cách tâm ${p.dist} km</span>` : '';
    m.bindPopup(`
        <div style="min-width:180px">
            <strong class="d-block mb-1">${p.title}</strong>
            <span class="text-danger fw-bold">${p.price}</span>${distBadge}
            <div class="small text-muted mt-1">${p.address}</div>
            <a href="detail.php?id=${p.id}" class="btn btn-primary btn-sm text-white w-100 mt-2">Xem chi tiết</a>
        </div>
    `);
    boundsGroup.push([p.lat, p.lng]);
});

if (!hasCenter && boundsGroup.length > 1) {
    mapSearch.fitBounds(boundsGroup, { padding: [30, 30] });
}

async function timDiaDiemTrenBanDo() {
    const query = document.getElementById('mapPlaceInput').value.trim();
    const status = document.getElementById('gpsStatus');
    if (!query) {
        status.innerText = "Vui lòng nhập địa điểm cần tìm.";
        return;
    }
    status.innerText = `Đang tìm vị trí "${query}"...`;
    try {
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query + ', Việt Nam')}`);
        const data = await res.json();
        if (data && data.length > 0) {
            const lat = parseFloat(data[0].lat);
            const lng = parseFloat(data[0].lon);
            mapSearch.setView([lat, lng], 15);
            datTamBanKinh(lat, lng, query);
        } else {
            status.innerText = `Không tìm thấy "${query}". Vui lòng thử từ khóa khác hoặc click trực tiếp lên bản đồ.`;
        }
    } catch (e) {
        status.innerText = "Lỗi kết nối bản đồ. Vui lòng click trực tiếp lên bản đồ.";
    }
}

function layViTriHienTai() {
    const status = document.getElementById('gpsStatus');
    if (!navigator.geolocation) {
        status.innerText = "Trình duyệt không hỗ trợ định vị.";
        return;
    }
    status.innerText = "Đang xác định vị trí...";
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            mapSearch.setView([lat, lng], 14);
            datTamBanKinh(lat, lng, 'Vị trí hiện tại');
        },
        () => {
            status.innerText = "Không thể định vị tự động. Vui lòng nhập địa điểm hoặc chọn trực tiếp trên bản đồ.";
        }
    );
}
</script>

<?php require_once 'includes/footer.php'; ?>