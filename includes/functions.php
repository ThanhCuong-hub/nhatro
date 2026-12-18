<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrfToken() {
    return $_SESSION['csrf_token'];
}

function kiemTraCsrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

function formatTien($soTien) {
    return number_format((float)$soTien, 0, ',', '.') . ' đ/tháng';
}

function getAnhPhong($tenAnh) {
    $duongDan = __DIR__ . '/../uploads/' . $tenAnh;
    if (!empty($tenAnh) && $tenAnh !== 'default.jpg' && file_exists($duongDan)) {
        return 'uploads/' . rawurlencode($tenAnh);
    }
    return 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
}

function xoaFileAnhVatLy($tenAnh) {
    if (!empty($tenAnh) && $tenAnh !== 'default.jpg') {
        $filePath = __DIR__ . '/../uploads/' . basename($tenAnh);
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }
}

function kiemTraVaiTro($vaiTroYeuCau) {
    if (!isset($_SESSION['user'])) {
        header("Location: login.php");
        exit;
    }
    if ((int)$_SESSION['user']['VaiTro'] !== (int)$vaiTroYeuCau) {
        die("<div class='container mt-5 alert alert-danger'>Bạn không có quyền truy cập chức năng này! <a href='index.php'>Về trang chủ</a></div>");
    }
}
?>