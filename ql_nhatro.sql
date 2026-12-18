-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1:3309
-- Thời gian đã tạo: Th10 29, 2026 lúc 03:01 PM
-- Phiên bản máy phục vụ: 8.4.7
-- Phiên bản PHP: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `ql_nhatro`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danhgia`
--

DROP TABLE IF EXISTS `danhgia`;
CREATE TABLE IF NOT EXISTS `danhgia` (
  `MaDanhGia` int NOT NULL AUTO_INCREMENT,
  `MaPhong` int NOT NULL,
  `MaNguoiThue` int NOT NULL,
  `DiemSao` int NOT NULL,
  `BinhLuan` text COLLATE utf8mb4_unicode_ci,
  `NgayTao` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`MaDanhGia`),
  KEY `FK_DanhGia_PhongTro` (`MaPhong`),
  KEY `FK_DanhGia_NguoiThue` (`MaNguoiThue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;;

--
-- Đang đổ dữ liệu cho bảng `danhgia`
--

INSERT INTO `danhgia` (`MaDanhGia`, `MaPhong`, `MaNguoiThue`, `DiemSao`, `BinhLuan`, `NgayTao`) VALUES
(1, 1, 4, 5, 'Phòng rất gần trường STU, đi bộ 3 phút tới lớp, chủ trọ thân thiện.', '2026-11-29 20:21:10'),
(2, 1, 5, 4, 'Phòng mát mẻ, wifi mạnh, mỗi tội hẻm giờ tan tầm hơi đông.', '2026-11-29 20:21:10'),
(3, 2, 4, 5, 'Giá quá hợp lý cho sinh viên, máy lạnh chạy êm.', '2026-11-29 20:21:10'),
(4, 3, 5, 4, 'Vị trí trung tâm đi đâu cũng tiện, phòng đúng như mô tả.', '2026-11-29 20:21:10'),
(5, 1, 6, 5, 'phòng tiện nghi, đẹp, 5 sao', '2026-11-29 21:49:49');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hinhanh_phong`
--

DROP TABLE IF EXISTS `hinhanh_phong`;
CREATE TABLE IF NOT EXISTS `hinhanh_phong` (
  `MaHinh` int NOT NULL AUTO_INCREMENT,
  `MaPhong` int NOT NULL,
  `DuongDan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`MaHinh`),
  KEY `FK_HinhAnh_PhongTro` (`MaPhong`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `hinhanh_phong`
--

INSERT INTO `hinhanh_phong` (`MaHinh`, `MaPhong`, `DuongDan`) VALUES
(1, 8, 'sub_1795964160_0_670.jpg'),
(2, 8, 'sub_1795964160_1_467.jpg');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `luutin`
--

DROP TABLE IF EXISTS `luutin`;
CREATE TABLE IF NOT EXISTS `luutin` (
  `MaNguoiThue` int NOT NULL,
  `MaPhong` int NOT NULL,
  `NgayLuu` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`MaNguoiThue`,`MaPhong`),
  KEY `FK_LuuTin_PhongTro` (`MaPhong`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `luutin`
--

INSERT INTO `luutin` (`MaNguoiThue`, `MaPhong`, `NgayLuu`) VALUES
(4, 1, '2026-11-29 20:21:10'),
(4, 3, '2026-11-29 20:21:10'),
(6, 1, '2026-11-29 21:49:06'),
(6, 5, '2026-11-29 21:49:14');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguoidung`
--

DROP TABLE IF EXISTS `nguoidung`;
CREATE TABLE IF NOT EXISTS `nguoidung` (
  `MaND` int NOT NULL AUTO_INCREMENT,
  `HoTen` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `SDT` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `TenDangNhap` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `MatKhau` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `VaiTro` int NOT NULL DEFAULT '0',
  `TrangThai` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`MaND`),
  UNIQUE KEY `TenDangNhap` (`TenDangNhap`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nguoidung`
--

INSERT INTO `nguoidung` (`MaND`, `HoTen`, `SDT`, `TenDangNhap`, `MatKhau`, `VaiTro`, `TrangThai`) VALUES
(1, 'Quản Trị Viên Hệ Thống', '0901000001', 'admin', '$2y$10$wS2.A1/B8M8C/qO.5y9GDe5R7vF1eK2pL4mN6oP8qR0sT2uV4wX6y', 2, 1),
(2, 'Nguyễn Văn Chủ Trọ', '0902000002', 'chutro1', '$2y$10$wS2.A1/B8M8C/qO.5y9GDe5R7vF1eK2pL4mN6oP8qR0sT2uV4wX6y', 1, 1),
(3, 'Trần Thị Chủ Nhà', '0903000003', 'chutro2', '$2y$10$wS2.A1/B8M8C/qO.5y9GDe5R7vF1eK2pL4mN6oP8qR0sT2uV4wX6y', 1, 1),
(4, 'Phương Thanh Cường', '0904000004', 'sinhvien1', '$2y$10$wS2.A1/B8M8C/qO.5y9GDe5R7vF1eK2pL4mN6oP8qR0sT2uV4wX6y', 0, 1),
(5, 'Nguyễn Quốc Anh', '0905000005', 'sinhvien2', '$2y$10$wS2.A1/B8M8C/qO.5y9GDe5R7vF1eK2pL4mN6oP8qR0sT2uV4wX6y', 0, 1),
(6, 'Phương Thanh Cường', '0898682730', 'Cuong', '$2y$10$ytUHe8m6Xld5cLyMwnTBxOXY9uc99MrYb3Fe3b1r7w5ggrCAX6bVC', 0, 1),
(7, 'chutro_test', '0901000006', 'chutro_test', '$2y$10$UNlb4SItxdFku1dGcEg68ewHrflD7Om1iEYep3yQel/3hxFu/LRk.', 1, 1),
(8, 'admin_test', '0901000007', 'admin_test', '$2y$10$HWO19KJC4mjv8tI/CPmH1.Bv9Yd5NOmY0tFID79aI33PvDKYaUCV2', 2, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phongtro`
--

DROP TABLE IF EXISTS `phongtro`;
CREATE TABLE IF NOT EXISTS `phongtro` (
  `MaPhong` int NOT NULL AUTO_INCREMENT,
  `TieuDe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `MoTa` text COLLATE utf8mb4_unicode_ci,
  `GiaChoThue` decimal(12,0) NOT NULL,
  `DienTich` float NOT NULL,
  `DiaChi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `PhuongXa` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `TinhThanh` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TP. Hồ Chí Minh',
  `ViDo` decimal(10,8) DEFAULT NULL,
  `KinhDo` decimal(11,8) DEFAULT NULL,
  `HinhAnh` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'default.jpg',
  `TrangThaiDuyet` int NOT NULL DEFAULT '0',
  `TrangThaiThue` tinyint(1) NOT NULL DEFAULT '0',
  `MaChuTro` int NOT NULL,
  `NgayDang` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`MaPhong`),
  KEY `FK_PhongTro_ChuTro` (`MaChuTro`),
  KEY `idx_trangthai` (`TrangThaiDuyet`,`TrangThaiThue`),
  KEY `idx_gia` (`GiaChoThue`),
  KEY `idx_toado` (`ViDo`,`KinhDo`),
  KEY `idx_khuvuc` (`TinhThanh`,`PhuongXa`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phongtro`
--

INSERT INTO `phongtro` (`MaPhong`, `TieuDe`, `MoTa`, `GiaChoThue`, `DienTich`, `DiaChi`, `PhuongXa`, `TinhThanh`, `ViDo`, `KinhDo`, `HinhAnh`, `TrangThaiDuyet`, `TrangThaiThue`, `MaChuTro`, `NgayDang`) VALUES
(1, 'Phòng trọ mới xây sát ĐH Công Nghệ Sài Gòn (STU), có gác lửng', 'Phòng sạch sẽ, giờ giấc tự do, wifi tốc độ cao, camera an ninh 24/7, cách cổng trường STU 300m.', 2800000, 22, '180 Cao Lỗ', 'Phường Chánh Hưng', 'TP. Hồ Chí Minh', 10.73815000, 106.67782000, 'default.jpg', 1, 0, 2, '2026-11-29 20:21:10'),
(2, 'Ký túc xá cao cấp máy lạnh bao điện nước gần Phạm Hùng', 'Giường tầng có rèm che riêng tư, tủ đồ khóa từ, máy giặt sân thượng miễn phí.', 1600000, 30, '245 Phạm Hùng', 'Phường Chánh Hưng', 'TP. Hồ Chí Minh', 10.73540000, 106.67450000, 'default.jpg', 1, 0, 2, '2026-11-29 20:21:10'),
(3, 'Phòng ban công thoáng mát trung tâm Quận 5 gần ĐH Sài Gòn', 'Nằm ngay trục đường Nguyễn Trãi, tiện di chuyển qua Q1, Q10. Có chỗ để xe tầng trệt.', 3500000, 25, '312 Nguyễn Trãi', 'Phường An Đông', 'TP. Hồ Chí Minh', 10.75680000, 106.67520000, 'default.jpg', 1, 0, 3, '2026-11-29 20:21:10'),
(4, 'Căn hộ mini full nội thất Quận 1 ', 'Đầy đủ máy lạnh, tủ lạnh, nệm, bếp từ. Phù hợp ở 2 người.', 5200000, 28, '45 Nguyễn Thị Minh Khai', 'Phường Sài Gòn', 'TP. Hồ Chí Minh', 10.78510000, 106.70030000, 'default.jpg', 1, 0, 3, '2026-11-29 20:21:10'),
(5, 'Phòng trọ sinh viên giá rẻ gần ĐH Bách Khoa Hà Nội', 'An ninh tốt, gần chợ Bách Khoa, điện 3.5k/số, nước 80k/người.', 2200000, 18, 'Ngõ 40 Tạ Quang Bửu', 'Phường Bạch Mai', 'Hà Nội', 21.00420000, 105.84650000, 'default.jpg', 1, 0, 2, '2026-11-29 20:21:10'),
(6, 'Phòng trọ view biển Sơn Trà gần ĐH Kinh Tế Đà Nẵng', 'Phòng mới sơn sửa, thoáng gió biển, miễn phí gửi xe.', 2000000, 20, '112 Ngô Quyền', 'Phường An Hải', 'Đà Nẵng', 16.07150000, 108.23410000, 'default.jpg', 1, 0, 3, '2026-11-29 20:21:10'),
(7, 'trọ 1', '', 20000000, 200, '393 ụ cây', 'Phường Chánh Hưng', 'TP. Hồ Chí Minh', 10.73800000, 106.67780000, 'default.jpg', 1, 0, 7, '2026-11-29 21:04:27'),
(8, 'trọ 2', '', 2500000, 30, '391 ụ cây', 'chánh hưng', 'TP. Hồ Chí Minh', 10.77550000, 106.70210000, 'main_1795964160_312.jpg', 1, 0, 7, '2026-11-29 21:56:00');

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `danhgia`
--
ALTER TABLE `danhgia`
  ADD CONSTRAINT `FK_DanhGia_NguoiThue` FOREIGN KEY (`MaNguoiThue`) REFERENCES `nguoidung` (`MaND`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_DanhGia_PhongTro` FOREIGN KEY (`MaPhong`) REFERENCES `phongtro` (`MaPhong`) ON DELETE CASCADE;

--
-- Ràng buộc cho bảng `hinhanh_phong`
--
ALTER TABLE `hinhanh_phong`
  ADD CONSTRAINT `FK_HinhAnh_PhongTro` FOREIGN KEY (`MaPhong`) REFERENCES `phongtro` (`MaPhong`) ON DELETE CASCADE;

--
-- Ràng buộc cho bảng `luutin`
--
ALTER TABLE `luutin`
  ADD CONSTRAINT `FK_LuuTin_NguoiThue` FOREIGN KEY (`MaNguoiThue`) REFERENCES `nguoidung` (`MaND`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_LuuTin_PhongTro` FOREIGN KEY (`MaPhong`) REFERENCES `phongtro` (`MaPhong`) ON DELETE CASCADE;

--
-- Ràng buộc cho bảng `phongtro`
--
ALTER TABLE `phongtro`
  ADD CONSTRAINT `FK_PhongTro_ChuTro` FOREIGN KEY (`MaChuTro`) REFERENCES `nguoidung` (`MaND`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
