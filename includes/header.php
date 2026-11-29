<?php require_once __DIR__ . '/functions.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TrọSinhViên - Tìm kiếm & Đánh giá nhà trọ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Leaflet Map (Miễn phí, dùng cho bản đồ & bán kính) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        body { background-color: #f4f6f9; }
        .card-phong { transition: transform 0.2s; border: none; border-radius: 12px; overflow: hidden; }
        .card-phong:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0,0,0,0.1) !important; }
        .card-img-top { height: 200px; object-fit: cover; }
        .star-gold { color: #ffc107; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-houses-fill me-2"></i>TrọSinhViên</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-search me-1"></i>Tìm phòng trọ</a></li>
                <?php if (isset($_SESSION['user'])): ?>
                    <?php if ($_SESSION['user']['VaiTro'] == 0): ?>
                        <li class="nav-item"><a class="nav-link" href="saved.php"><i class="bi bi-heart-fill text-warning me-1"></i>Tin đã lưu</a></li>
                    <?php elseif ($_SESSION['user']['VaiTro'] == 1): ?>
                        <li class="nav-item"><a class="nav-link" href="chutro.php"><i class="bi bi-plus-circle me-1"></i>Quản lý & Đăng tin</a></li>
                    <?php elseif ($_SESSION['user']['VaiTro'] == 2): ?>
                        <li class="nav-item"><a class="nav-link" href="admin.php"><i class="bi bi-shield-lock me-1"></i>Trang Quản Trị</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <?php if (isset($_SESSION['user'])): ?>
                    <li class="nav-item me-3">
                        <a href="profile.php" class="text-white text-decoration-none" title="Cập nhật hồ sơ & Đổi mật khẩu">
                            <i class="bi bi-person-circle me-1"></i>Xin chào, <strong><?= htmlspecialchars($_SESSION['user']['HoTen']) ?></strong>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="logout.php">Đăng xuất</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item me-2">
                        <a class="btn btn-outline-light btn-sm" href="login.php">Đăng nhập</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-warning btn-sm fw-bold" href="register.php">Đăng ký</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<div class="container my-4">