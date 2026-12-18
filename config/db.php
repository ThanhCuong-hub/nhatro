<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = '127.0.0.1';
$dbname = 'ql_nhatro';
$username = 'root';
$password = '';
$ports = [3309, 3306]; // Tự động thử cổng 3309 trước, nếu không có thì chuyển sang 3306

$pdo = null;
foreach ($ports as$port) {
    try {
        $dsn = "mysql:host=$host; port=$port; dbname=$dbname; charset=utf8mb4";
        $pdo = new PDO($dsn, $username,$password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        break;
    } catch (PDOException $e) {
        continue;
    }
}

if (!$pdo) {
    die("Lỗi kết nối cơ sở dữ liệu MySQL! Vui lòng kiểm tra WampServer đã bật chưa.");
}
?>