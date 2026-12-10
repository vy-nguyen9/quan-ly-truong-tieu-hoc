-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2026 at 04:30 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ct252e_htqltth`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bo_sung_tiet_hk1` (IN `p_ma_nam` VARCHAR(10), IN `p_hoc_ky` VARCHAR(10), IN `p_ma_mon` VARCHAR(10), IN `p_so_tiet_can` INT)   BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE v_ma_tkb VARCHAR(20);
    DECLARE v_ma_truong VARCHAR(10);
    DECLARE v_khoi TINYINT;
    DECLARE v_nhom VARCHAR(10);
    DECLARE v_stt SMALLINT;
    DECLARE v_ma_cb VARCHAR(20);
    DECLARE v_hien_tai INT;
    DECLARE v_can_them INT;
    DECLARE v_thu TINYINT;
    DECLARE v_tiet TINYINT;
    DECLARE v_da_them INT;
    DECLARE v_co_xung INT;

    DECLARE cur_tkb CURSOR FOR
        SELECT ma_tkb, ma_truong, khoi, ma_nhom_lop, stt, ma_can_bo
        FROM thoi_khoa_bieu
        WHERE ma_nam = p_ma_nam
          AND hoc_ky = p_hoc_ky
          AND ma_mon_hoc = p_ma_mon;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    OPEN cur_tkb;
    read_loop: LOOP
        FETCH cur_tkb INTO v_ma_tkb, v_ma_truong, v_khoi, v_nhom, v_stt, v_ma_cb;
        IF done THEN
            LEAVE read_loop;
        END IF;

        SELECT COUNT(*) INTO v_hien_tai
        FROM chi_tiet_tkb
        WHERE ma_tkb = v_ma_tkb;

        SET v_can_them = p_so_tiet_can - v_hien_tai;
        SET v_da_them = 0;

        IF v_can_them > 0 THEN
            SET v_thu = 2;
            thu_loop: WHILE v_thu <= 6 AND v_da_them < v_can_them DO
                SET v_tiet = 1;
                tiet_loop: WHILE v_tiet <= 7 AND v_da_them < v_can_them DO
                    -- Kiểm tra trùng tiết của giáo viên hoặc trùng tiết của lớp trong cùng học kỳ
                    SELECT COUNT(*) INTO v_co_xung
                    FROM thoi_khoa_bieu t2
                    JOIN chi_tiet_tkb c2 ON t2.ma_tkb = c2.ma_tkb
                    WHERE t2.ma_nam = p_ma_nam
                      AND t2.hoc_ky = p_hoc_ky
                      AND c2.thu = v_thu
                      AND c2.tiet = v_tiet
                      AND (
                          t2.ma_can_bo = v_ma_cb
                          OR (
                              t2.ma_truong = v_ma_truong
                              AND t2.khoi = v_khoi
                              AND t2.ma_nhom_lop = v_nhom
                              AND t2.stt = v_stt
                          )
                      );

                    IF v_co_xung = 0 THEN
                        INSERT IGNORE INTO chi_tiet_tkb (ma_tkb, thu, tiet)
                        VALUES (v_ma_tkb, v_thu, v_tiet);
                        SET v_da_them = v_da_them + 1;
                    END IF;

                    SET v_tiet = v_tiet + 1;
                END WHILE tiet_loop;
                SET v_thu = v_thu + 1;
            END WHILE thu_loop;
        END IF;
    END LOOP;
    CLOSE cur_tkb;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `can_bo`
--

CREATE TABLE `can_bo` (
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `ngay_vao_truong` date DEFAULT NULL,
  `mon_day` varchar(10) DEFAULT NULL,
  `ma_vi_tri_lam` varchar(10) DEFAULT NULL,
  `ma_nhom_chuc_vu` varchar(10) DEFAULT NULL,
  `ma_hinh_thuc` varchar(10) DEFAULT NULL,
  `chu_ky` varchar(500) DEFAULT NULL,
  `ma_truong` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `can_bo`
--

INSERT INTO `can_bo` (`ma_nguoi_dung`, `ngay_vao_truong`, `mon_day`, `ma_vi_tri_lam`, `ma_nhom_chuc_vu`, `ma_hinh_thuc`, `chu_ky`, `ma_truong`) VALUES
('vynguyen', '2026-12-01', NULL, NULL, NULL, NULL, NULL, 'T001');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_tkb`
--

CREATE TABLE `chi_tiet_tkb` (
  `ma_tkb` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `thu` tinyint(4) NOT NULL,
  `tiet` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `danh_gia_mon_hoc`
--

CREATE TABLE `danh_gia_mon_hoc` (
  `ma_hoc_sinh` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_mon_hoc` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `hoc_ky` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_nam` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `diem_giua_ky` decimal(4,2) DEFAULT NULL,
  `muc_dat_giua_ky` varchar(50) DEFAULT NULL,
  `nhan_xet_giua_ky` varchar(1000) DEFAULT NULL,
  `muc_dat_cuoi_ky` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `diem_cuoi_ky` decimal(4,2) DEFAULT NULL,
  `nhan_xet_cuoi_ky` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ngay_cap_nhat` date DEFAULT NULL,
  `hinh_thuc_danh_gia` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `danh_gia_pcnl`
--

CREATE TABLE `danh_gia_pcnl` (
  `ma_hoc_sinh` varchar(20) NOT NULL,
  `hoc_ky` varchar(10) NOT NULL,
  `ma_nam` varchar(10) NOT NULL,
  `ma_pcnl` varchar(10) NOT NULL,
  `muc_dat_giua_ky` varchar(50) DEFAULT NULL,
  `nhan_xet_giua_ky` varchar(1000) DEFAULT NULL,
  `muc_dat_cuoi_ky` varchar(50) DEFAULT NULL,
  `nhan_xet_cuoi_ky` varchar(1000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dan_toc`
--

CREATE TABLE `dan_toc` (
  `ma_dan_toc` varchar(10) NOT NULL,
  `ten_dan_toc` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dan_toc`
--

INSERT INTO `dan_toc` (`ma_dan_toc`, `ten_dan_toc`) VALUES
('DT001', 'Kinh'),
('DT002', 'Tày'),
('DT003', 'Thái'),
('DT004', 'Hoa'),
('DT005', 'Khơ-me'),
('DT006', 'Mường'),
('DT007', 'Nùng'),
('DT008', 'HMông'),
('DT009', 'Dao'),
('DT010', 'Gia-rai'),
('DT011', 'Ngái'),
('DT012', 'Ê-đê'),
('DT013', 'Ba na'),
('DT014', 'Xơ-Đăng'),
('DT015', 'Sán Chay'),
('DT016', 'Cơ-ho'),
('DT017', 'Chăm'),
('DT018', 'Sán Dìu'),
('DT019', 'Hrê'),
('DT020', 'Mnông'),
('DT021', 'Ra-glai'),
('DT022', 'Xtiêng'),
('DT023', 'Bru-Vân Kiều'),
('DT024', 'Thổ'),
('DT025', 'Giáy'),
('DT026', 'Cơ-tu'),
('DT027', 'Gié Triêng'),
('DT028', 'Mạ'),
('DT029', 'Khơ-mú'),
('DT030', 'Co'),
('DT031', 'Tà-ôi'),
('DT032', 'Chơ-ro'),
('DT033', 'Kháng'),
('DT034', 'Xinh-mun'),
('DT035', 'Hà Nhì'),
('DT036', 'Chu ru'),
('DT037', 'Lào'),
('DT038', 'La Chí'),
('DT039', 'La Ha'),
('DT040', 'Phù Lá'),
('DT041', 'La Hủ'),
('DT042', 'Lự'),
('DT043', 'Lô Lô'),
('DT044', 'Chứt'),
('DT045', 'Mảng'),
('DT046', 'Pà Thẻn'),
('DT047', 'Co Lao'),
('DT048', 'Cống'),
('DT049', 'Bố Y'),
('DT050', 'Si La'),
('DT051', 'Pu Péo'),
('DT052', 'Brâu'),
('DT053', 'Ơ Đu'),
('DT054', 'Rơ măm');

-- --------------------------------------------------------

--
-- Table structure for table `day_thay`
--

CREATE TABLE `day_thay` (
  `ma_day_thay` varchar(20) NOT NULL,
  `ma_don` varchar(20) NOT NULL,
  `ma_can_bo_thay` varchar(20) NOT NULL,
  `ma_tkb` varchar(20) NOT NULL,
  `ngay_day` date NOT NULL,
  `ghi_chu` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dia_chi_chi_tiet`
--

CREATE TABLE `dia_chi_chi_tiet` (
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `ma_loai_dia_chi` varchar(10) NOT NULL,
  `ma_tinh_thanh` varchar(10) NOT NULL,
  `ma_xa_phuong` varchar(10) NOT NULL,
  `thon_xom` varchar(200) DEFAULT NULL,
  `so_nha_ten_duong` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `diem_danh`
--

CREATE TABLE `diem_danh` (
  `ma_diem_danh` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_hoc_sinh` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ngay` date NOT NULL,
  `tiet_hoc` tinyint(4) NOT NULL,
  `trang_thai` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ghi_chu` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ma_giao_vien` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_nam` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `khoi` tinyint(4) NOT NULL,
  `ma_nhom_lop` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stt` smallint(6) NOT NULL,
  `ma_truong` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `diem_truong`
--

CREATE TABLE `diem_truong` (
  `ma_diem_truong` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ten_diem` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `la_diem_chinh` tinyint(4) NOT NULL DEFAULT 0,
  `ma_truong` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `diem_truong`
--

INSERT INTO `diem_truong` (`ma_diem_truong`, `ten_diem`, `la_diem_chinh`, `ma_truong`) VALUES
('DT001', 'Điểm chính Ninh Kiều', 1, 'T001'),
('DT002', 'Điểm phụ Cái Khế', 0, 'T001'),
('DT003', 'Điểm phụ An Hòa', 0, 'T001'),
('DT004', 'Điểm phụ Hưng Lợi', 0, 'T001'),
('DT005', 'Điểm chính Thoại Ngọc Hầu', 1, 'T002'),
('DT006', 'Điểm phụ Mỹ Long', 0, 'T002'),
('DT007', 'Điểm phụ Mỹ Bình', 0, 'T002'),
('DT008', 'Điểm chính Nguyễn Thị Minh Khai', 1, 'T003'),
('DT009', 'Điểm phụ Đông Hòa', 0, 'T003'),
('DT010', 'Điểm phụ Tây Hòa', 0, 'T003'),
('DT011', 'Điểm phụ Tân Lập', 0, 'T003'),
('DT012', 'Điểm chính Lý Thường Kiệt', 1, 'T004'),
('DT013', 'Điểm phụ An Bình', 0, 'T004'),
('DT014', 'Điểm phụ Bình Thủy', 0, 'T004'),
('DT015', 'Điểm chính Võ Thị Sáu', 1, 'T005'),
('DT016', 'Điểm phụ Tân An', 0, 'T005'),
('DT017', 'Điểm phụ An Khánh', 0, 'T005'),
('DT018', 'Điểm phụ Xuân Khánh', 0, 'T005'),
('DT019', 'Điểm chính Ngô Thì Nhậm', 1, 'T006'),
('DT020', 'Điểm phụ Long Tuyền', 0, 'T006'),
('DT021', 'Điểm phụ Thới An Đông', 0, 'T006'),
('DT022', 'Điểm chính Phan Bội Châu', 1, 'T007'),
('DT023', 'Điểm phụ Trà Nóc', 0, 'T007'),
('DT024', 'Điểm phụ Bình Thủy', 0, 'T007'),
('DT025', 'Điểm phụ Long Hòa', 0, 'T007'),
('DT026', 'Điểm chính Lê Thánh Tông', 1, 'T008'),
('DT027', 'Điểm phụ Thới Lai', 0, 'T008'),
('DT028', 'Điểm phụ Đông Bình', 0, 'T008'),
('DT029', 'Điểm chính Chu Văn An', 1, 'T009'),
('DT030', 'Điểm phụ Cờ Đỏ', 0, 'T009'),
('DT031', 'Điểm phụ Thạnh Phú', 0, 'T009'),
('DT032', 'Điểm phụ Trung Hưng', 0, 'T009'),
('DT033', 'Điểm chính Trần Quốc Tuấn', 1, 'T010'),
('DT034', 'Điểm phụ Vĩnh Thạnh', 0, 'T010'),
('DT035', 'Điểm phụ Thạnh Mỹ', 0, 'T010');

-- --------------------------------------------------------

--
-- Table structure for table `doi_tuong`
--

CREATE TABLE `doi_tuong` (
  `ma_doi_tuong` varchar(10) NOT NULL,
  `ten_doi_tuong` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doi_tuong`
--

INSERT INTO `doi_tuong` (`ma_doi_tuong`, `ten_doi_tuong`) VALUES
('DTG001', 'AD'),
('DTG002', 'CB'),
('DTG003', 'HS'),
('DTG004', 'ALL');

-- --------------------------------------------------------

--
-- Table structure for table `don_xin_nghi`
--

CREATE TABLE `don_xin_nghi` (
  `ma_don` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_can_bo` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tu_ngay` date NOT NULL,
  `den_ngay` date NOT NULL,
  `ly_do` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `trang_thai` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cho duyet',
  `nguoi_duyet` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `ngay_duyet` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hinh_thuc_hop_dong`
--

CREATE TABLE `hinh_thuc_hop_dong` (
  `ma_hinh_thuc` varchar(10) NOT NULL,
  `hinh_thuc_hop_dong` varchar(100) NOT NULL,
  `ghi_chu` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hinh_thuc_hop_dong`
--

INSERT INTO `hinh_thuc_hop_dong` (`ma_hinh_thuc`, `hinh_thuc_hop_dong`, `ghi_chu`) VALUES
('HD001', 'Hợp đồng làm việc xác định thời hạn theo Luật Viên chức', 'Áp dụng đối với giáo viên được tuyển dụng làm viên chức theo quy định của pháp luật về viên chức.'),
('HD002', 'Hợp đồng làm việc không xác định thời hạn theo Luật Viên chức', 'Áp dụng đối với giáo viên là viên chức thuộc trường hợp được ký hợp đồng làm việc không xác định thời hạn.'),
('HD003', 'Hợp đồng lao động xác định thời hạn theo Bộ luật Lao động 2019', 'Áp dụng đối với giáo viên làm việc theo chế độ hợp đồng lao động có thời hạn không quá 36 tháng.'),
('HD004', 'Hợp đồng lao động không xác định thời hạn theo Bộ luật Lao động 2019', 'Áp dụng đối với giáo viên làm việc theo chế độ hợp đồng lao động không xác định thời hạn.'),
('HD005', 'Hợp đồng lao động đối với giáo viên theo Nghị quyết 102/NQ-CP năm 2020', 'Ghi nhận giáo viên được ký hợp đồng theo cơ chế giải quyết tình trạng thiếu giáo viên trong đơn vị sự nghiệp giáo dục công lập.'),
('HD006', 'Hợp đồng lao động theo Nghị định 111/2022/NĐ-CP', 'Ghi nhận hợp đồng đã ký theo Nghị định 111/2022/NĐ-CP trước ngày 01/07/2026 và tiếp tục thực hiện theo điều khoản chuyển tiếp.'),
('HD007', 'Hợp đồng lao động theo Nghị định 235/2026/NĐ-CP', 'Áp dụng đối với trường hợp ký hợp đồng tại đơn vị sự nghiệp công lập theo Nghị định 235/2026/NĐ-CP và phù hợp với quy định chuyên ngành về nhà giáo.');

-- --------------------------------------------------------

--
-- Table structure for table `hoc_ba`
--

CREATE TABLE `hoc_ba` (
  `ma_hoc_ba` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_hoc_sinh` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_nam` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `khoi` tinyint(4) NOT NULL,
  `ma_nhom_lop` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stt` smallint(6) NOT NULL,
  `ket_qua_ca_nam` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `danh_hieu` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duoc_len_lop` tinyint(4) DEFAULT NULL,
  `da_chot` tinyint(4) NOT NULL DEFAULT 0,
  `ngay_chot` date DEFAULT NULL,
  `ma_truong` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hoc_ky`
--

CREATE TABLE `hoc_ky` (
  `hoc_ky` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hoc_ky`
--

INSERT INTO `hoc_ky` (`hoc_ky`) VALUES
('HK1'),
('HK2');

-- --------------------------------------------------------

--
-- Table structure for table `hoc_ky_nam_hoc`
--

CREATE TABLE `hoc_ky_nam_hoc` (
  `hoc_ky` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_nam` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ngay_bat_dau` date NOT NULL,
  `ngay_ket_thuc` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hoc_ky_nam_hoc`
--

INSERT INTO `hoc_ky_nam_hoc` (`hoc_ky`, `ma_nam`, `ngay_bat_dau`, `ngay_ket_thuc`) VALUES
('HK1', '2026-2027', '2026-09-05', '2027-01-15'),
('HK1', '2324', '2023-09-05', '2024-01-16'),
('HK1', '2425', '2024-09-05', '2025-01-16'),
('HK1', '2526', '2025-09-05', '2026-01-16'),
('HK2', '2026-2027', '2027-01-18', '2027-05-31'),
('HK2', '2324', '2024-01-19', '2024-05-31'),
('HK2', '2425', '2025-01-19', '2025-05-31'),
('HK2', '2526', '2026-01-19', '2026-05-31');

-- --------------------------------------------------------

--
-- Table structure for table `hoc_sinh`
--

CREATE TABLE `hoc_sinh` (
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `ma_diem_truong` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hoc_sinh_lop`
--

CREATE TABLE `hoc_sinh_lop` (
  `ma_hoc_sinh` varchar(20) NOT NULL,
  `ma_nam` varchar(10) NOT NULL,
  `khoi` tinyint(4) NOT NULL,
  `ma_nhom_lop` varchar(10) NOT NULL,
  `stt` smallint(6) NOT NULL,
  `ngay_vao_lop` date DEFAULT NULL,
  `ma_truong` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `khoa_diem`
--

CREATE TABLE `khoa_diem` (
  `ma_truong` varchar(10) NOT NULL,
  `ma_nam` varchar(10) NOT NULL,
  `hoc_ky` varchar(10) NOT NULL,
  `han_khoa_diem` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `khoi`
--

CREATE TABLE `khoi` (
  `khoi` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `khoi`
--

INSERT INTO `khoi` (`khoi`) VALUES
(1),
(2),
(3),
(4),
(5);

-- --------------------------------------------------------

--
-- Table structure for table `loai_dia_chi`
--

CREATE TABLE `loai_dia_chi` (
  `ma_loai_dia_chi` varchar(10) NOT NULL,
  `ten_loai_dia_chi` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loai_dia_chi`
--

INSERT INTO `loai_dia_chi` (`ma_loai_dia_chi`, `ten_loai_dia_chi`) VALUES
('LDC001', 'Thường trú'),
('LDC002', 'Tạm trú');

-- --------------------------------------------------------

--
-- Table structure for table `lop_hoc`
--

CREATE TABLE `lop_hoc` (
  `ma_nam` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `khoi` tinyint(4) NOT NULL,
  `ma_nhom_lop` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stt` smallint(6) NOT NULL,
  `ma_truong` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `si_so_toi_da` smallint(6) DEFAULT NULL,
  `chu_nhiem` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mon_hoc`
--

CREATE TABLE `mon_hoc` (
  `ma_mon` varchar(10) NOT NULL,
  `ten_mon` varchar(100) NOT NULL,
  `hinh_thuc_danh_gia` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mon_hoc`
--

INSERT INTO `mon_hoc` (`ma_mon`, `ten_mon`, `hinh_thuc_danh_gia`) VALUES
('AN', 'Âm nhạc', 'chi_chu'),
('CN', 'Công nghệ', 'diem_va_chu_tu_k3'),
('DD', 'Đạo đức', 'chi_chu'),
('GDDP', 'Giáo dục địa phương', 'chi_chu'),
('GDTC', 'Giáo dục thể chất', 'chi_chu'),
('HDTN', 'Hoạt động trải nghiệm', 'chi_chu'),
('KH', 'Khoa học', 'diem_va_chu_tu_k4'),
('LSDL', 'Lịch sử và Địa lí', 'diem_va_chu_tu_k4'),
('MT', 'Mĩ thuật', 'chi_chu'),
('TA', 'Tiếng Anh', 'diem_va_chu_tu_k3'),
('TH', 'Tin học', 'diem_va_chu_tu_k3'),
('TNXH', 'Tự nhiên và Xã hội', 'chi_chu'),
('TOAN', 'Toán', 'diem_va_chu'),
('TP', 'Tiếng Pháp', 'diem_va_chu_tu_k3'),
('TV', 'Tiếng Việt', 'diem_va_chu');

-- --------------------------------------------------------

--
-- Table structure for table `mon_hoc_khoi`
--

CREATE TABLE `mon_hoc_khoi` (
  `ma_mon` varchar(10) NOT NULL,
  `khoi` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mon_hoc_khoi`
--

INSERT INTO `mon_hoc_khoi` (`ma_mon`, `khoi`) VALUES
('AN', 1),
('AN', 2),
('AN', 3),
('AN', 4),
('AN', 5),
('CN', 3),
('CN', 4),
('CN', 5),
('DD', 1),
('DD', 2),
('DD', 3),
('DD', 4),
('DD', 5),
('GDTC', 1),
('GDTC', 2),
('GDTC', 3),
('GDTC', 4),
('GDTC', 5),
('HDTN', 1),
('HDTN', 2),
('HDTN', 3),
('HDTN', 4),
('HDTN', 5),
('KH', 4),
('KH', 5),
('LSDL', 4),
('LSDL', 5),
('MT', 1),
('MT', 2),
('MT', 3),
('MT', 4),
('MT', 5),
('TA', 1),
('TA', 2),
('TA', 3),
('TA', 4),
('TA', 5),
('TH', 1),
('TH', 2),
('TH', 3),
('TH', 4),
('TH', 5),
('TNXH', 1),
('TNXH', 2),
('TNXH', 3),
('TOAN', 1),
('TOAN', 2),
('TOAN', 3),
('TOAN', 4),
('TOAN', 5),
('TP', 1),
('TP', 2),
('TP', 3),
('TP', 4),
('TP', 5),
('TV', 1),
('TV', 2),
('TV', 3),
('TV', 4),
('TV', 5);

-- --------------------------------------------------------

--
-- Table structure for table `nam_hoc`
--

CREATE TABLE `nam_hoc` (
  `ma_nam` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ngay_bat_dau` date NOT NULL,
  `ngay_ket_thuc` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nam_hoc`
--

INSERT INTO `nam_hoc` (`ma_nam`, `ngay_bat_dau`, `ngay_ket_thuc`) VALUES
('2026-2027', '2026-09-05', '2027-05-31'),
('2324', '2023-09-05', '2024-05-31'),
('2425', '2024-09-05', '2025-05-31'),
('2526', '2025-09-05', '2026-05-31');

-- --------------------------------------------------------

--
-- Table structure for table `nguoi_dung`
--

CREATE TABLE `nguoi_dung` (
  `ma_nguoi_dung` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ho` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ten` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ngay_sinh` date DEFAULT NULL,
  `gioi_tinh` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `so_cccd` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sdt` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ma_quoc_tich` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ma_dan_toc` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ma_vai_tro` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `anh_dai_dien` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nguoi_dung`
--

INSERT INTO `nguoi_dung` (`ma_nguoi_dung`, `ho`, `ten`, `ngay_sinh`, `gioi_tinh`, `so_cccd`, `sdt`, `email`, `ma_quoc_tich`, `ma_dan_toc`, `ma_vai_tro`, `anh_dai_dien`) VALUES
('vynguyen', 'Nguyễn', 'Vy', '2006-09-12', 'Nữ', '90173491374', '0838998565', 'vyb2404930@student.ctu.edu.vn', NULL, 'DT001', 'GV', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `nhan_thong_bao`
--

CREATE TABLE `nhan_thong_bao` (
  `ma_thong_bao` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_nguoi_nhan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `da_doc` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `nhom_chuc_vu`
--

CREATE TABLE `nhom_chuc_vu` (
  `ma_nhom_chuc_vu` varchar(10) NOT NULL,
  `nhom_chuc_vu` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nhom_chuc_vu`
--

INSERT INTO `nhom_chuc_vu` (`ma_nhom_chuc_vu`, `nhom_chuc_vu`) VALUES
('1', 'giáo viên'),
('2', 'tổ trưởng chuyên môn'),
('3', 'tổ phó chuyên môn'),
('4', 'hiệu trưởng'),
('5', 'hiệu phó');

-- --------------------------------------------------------

--
-- Table structure for table `nhom_lop`
--

CREATE TABLE `nhom_lop` (
  `ma_nhom_lop` varchar(10) NOT NULL,
  `ten_nhom_lop` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nhom_lop`
--

INSERT INTO `nhom_lop` (`ma_nhom_lop`, `ten_nhom_lop`) VALUES
('A', 'Tiếng Anh'),
('B', 'Tiếng Pháp');

-- --------------------------------------------------------

--
-- Table structure for table `pham_chat_nang_luc`
--

CREATE TABLE `pham_chat_nang_luc` (
  `ma_pcnl` varchar(10) NOT NULL,
  `ten_pcnl` varchar(200) NOT NULL,
  `mo_ta` varchar(1000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pham_chat_nang_luc`
--

INSERT INTO `pham_chat_nang_luc` (`ma_pcnl`, `ten_pcnl`, `mo_ta`) VALUES
('NL01', 'Tự chủ và tự học', 'Năng lực chung: tự lo việc của mình, tự học và tự hoàn thiện'),
('NL02', 'Giao tiếp và hợp tác', 'Năng lực chung: trao đổi, làm việc nhóm hiệu quả'),
('NL03', 'Giải quyết vấn đề và sáng tạo', 'Năng lực chung: phát hiện và giải quyết vấn đề, có ý tưởng mới'),
('NL04', 'Năng lực ngôn ngữ', 'Năng lực đặc thù: nghe, nói, đọc, viết'),
('NL05', 'Năng lực tính toán', 'Năng lực đặc thù: tư duy và lập luận toán học'),
('NL06', 'Năng lực khoa học', 'Năng lực đặc thù: tìm hiểu tự nhiên và xã hội'),
('NL07', 'Năng lực công nghệ - tin học', 'Năng lực đặc thù: sử dụng công nghệ và thiết bị số'),
('NL08', 'Năng lực thẩm mĩ', 'Năng lực đặc thù: cảm thụ và thể hiện nghệ thuật'),
('NL09', 'Năng lực thể chất', 'Năng lực đặc thù: vận động và chăm sóc sức khỏe'),
('PC01', 'Yêu nước', 'Yêu quê hương, đất nước; tôn trọng các biểu tượng của quốc gia'),
('PC02', 'Nhân ái', 'Yêu quý bạn bè, thầy cô, người thân; biết chia sẻ, giúp đỡ'),
('PC03', 'Chăm chỉ', 'Chăm học, chăm làm, có ý thức vượt khó'),
('PC04', 'Trung thực', 'Nói thật, giữ lời hứa, không gian lận'),
('PC05', 'Trách nhiệm', 'Có trách nhiệm với bản thân, gia đình, nhà trường và cộng đồng');

-- --------------------------------------------------------

--
-- Table structure for table `phan_cong_day`
--

CREATE TABLE `phan_cong_day` (
  `ma_phan_cong_day` varchar(20) NOT NULL,
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `ma_mon` varchar(10) NOT NULL,
  `ma_nam` varchar(10) NOT NULL,
  `khoi` tinyint(4) NOT NULL,
  `ma_nhom_lop` varchar(10) NOT NULL,
  `stt` smallint(6) NOT NULL,
  `hoc_ky` varchar(10) NOT NULL,
  `ma_truong` varchar(10) NOT NULL,
  `so_tiet_tuan` tinyint(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `phan_cong_mon_hoc`
--

CREATE TABLE `phan_cong_mon_hoc` (
  `ma_phan_cong` varchar(20) NOT NULL,
  `ma_can_bo` varchar(20) NOT NULL,
  `ma_mon` varchar(10) NOT NULL,
  `ma_nam` varchar(10) NOT NULL,
  `hoc_ky` varchar(10) NOT NULL,
  `ngay_phan_cong` date DEFAULT NULL,
  `ghi_chu` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `phan_cong_to`
--

CREATE TABLE `phan_cong_to` (
  `ma_to_chuyen_mon` varchar(10) NOT NULL,
  `ma_can_bo` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quoc_tich`
--

CREATE TABLE `quoc_tich` (
  `ma_quoc_tich` varchar(10) NOT NULL,
  `ten_quoc_tich` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quoc_tich`
--

INSERT INTO `quoc_tich` (`ma_quoc_tich`, `ten_quoc_tich`) VALUES
('QT001', 'Afghanistan'),
('QT002', 'Albania'),
('QT003', 'Algérie'),
('QT004', 'Andorra'),
('QT005', 'Angola'),
('QT006', 'Antigua và Barbuda'),
('QT007', 'Argentina'),
('QT008', 'Armenia'),
('QT009', 'Úc'),
('QT010', 'Áo'),
('QT011', 'Azerbaijan'),
('QT012', 'Bahamas'),
('QT013', 'Bahrain'),
('QT014', 'Bangladesh'),
('QT015', 'Barbados'),
('QT016', 'Belarus'),
('QT017', 'Bỉ'),
('QT018', 'Belize'),
('QT019', 'Benin'),
('QT020', 'Bhutan'),
('QT021', 'Bolivia'),
('QT022', 'Bosnia và Herzegovina'),
('QT023', 'Botswana'),
('QT024', 'Brazil'),
('QT025', 'Brunei'),
('QT026', 'Bulgaria'),
('QT027', 'Burkina Faso'),
('QT028', 'Burundi'),
('QT029', 'Cabo Verde'),
('QT030', 'Campuchia'),
('QT031', 'Cameroon'),
('QT032', 'Canada'),
('QT033', 'Cộng hòa Trung Phi'),
('QT034', 'Chad'),
('QT035', 'Chile'),
('QT036', 'Trung Quốc'),
('QT037', 'Colombia'),
('QT038', 'Comoros'),
('QT039', 'Cộng hòa Congo'),
('QT040', 'Costa Rica'),
('QT041', 'Bờ Biển Ngà'),
('QT042', 'Croatia'),
('QT043', 'Cuba'),
('QT044', 'Síp'),
('QT045', 'Séc'),
('QT046', 'Cộng hòa Dân chủ Congo'),
('QT047', 'Đan Mạch'),
('QT048', 'Djibouti'),
('QT049', 'Dominica'),
('QT050', 'Cộng hòa Dominica'),
('QT051', 'Ecuador'),
('QT052', 'Ai Cập'),
('QT053', 'El Salvador'),
('QT054', 'Guinea Xích Đạo'),
('QT055', 'Eritrea'),
('QT056', 'Estonia'),
('QT057', 'Eswatini'),
('QT058', 'Ethiopia'),
('QT059', 'Fiji'),
('QT060', 'Phần Lan'),
('QT061', 'Pháp'),
('QT062', 'Gabon'),
('QT063', 'Gambia'),
('QT064', 'Georgia'),
('QT065', 'Đức'),
('QT066', 'Ghana'),
('QT067', 'Hy Lạp'),
('QT068', 'Grenada'),
('QT069', 'Guatemala'),
('QT070', 'Guinea'),
('QT071', 'Guinea-Bissau'),
('QT072', 'Guyana'),
('QT073', 'Haiti'),
('QT074', 'Honduras'),
('QT075', 'Hungary'),
('QT076', 'Iceland'),
('QT077', 'Ấn Độ'),
('QT078', 'Indonesia'),
('QT079', 'Iran'),
('QT080', 'Iraq'),
('QT081', 'Ireland'),
('QT082', 'Israel'),
('QT083', 'Ý'),
('QT084', 'Jamaica'),
('QT085', 'Nhật Bản'),
('QT086', 'Jordan'),
('QT087', 'Kazakhstan'),
('QT088', 'Kenya'),
('QT089', 'Kiribati'),
('QT090', 'Kuwait'),
('QT091', 'Kyrgyzstan'),
('QT092', 'Lào'),
('QT093', 'Latvia'),
('QT094', 'Liban'),
('QT095', 'Lesotho'),
('QT096', 'Liberia'),
('QT097', 'Libya'),
('QT098', 'Liechtenstein'),
('QT099', 'Litva'),
('QT100', 'Luxembourg'),
('QT101', 'Madagascar'),
('QT102', 'Malawi'),
('QT103', 'Malaysia'),
('QT104', 'Maldives'),
('QT105', 'Mali'),
('QT106', 'Malta'),
('QT107', 'Quần đảo Marshall'),
('QT108', 'Mauritania'),
('QT109', 'Mauritius'),
('QT110', 'Mexico'),
('QT111', 'Micronesia'),
('QT112', 'Moldova'),
('QT113', 'Monaco'),
('QT114', 'Mông Cổ'),
('QT115', 'Montenegro'),
('QT116', 'Ma-rốc'),
('QT117', 'Mozambique'),
('QT118', 'Myanmar'),
('QT119', 'Namibia'),
('QT120', 'Nauru'),
('QT121', 'Nepal'),
('QT122', 'Hà Lan'),
('QT123', 'New Zealand'),
('QT124', 'Nicaragua'),
('QT125', 'Niger'),
('QT126', 'Nigeria'),
('QT127', 'Triều Tiên'),
('QT128', 'Bắc Macedonia'),
('QT129', 'Na Uy'),
('QT130', 'Oman'),
('QT131', 'Pakistan'),
('QT132', 'Palau'),
('QT133', 'Palestine'),
('QT134', 'Panama'),
('QT135', 'Papua New Guinea'),
('QT136', 'Paraguay'),
('QT137', 'Peru'),
('QT138', 'Philippines'),
('QT139', 'Ba Lan'),
('QT140', 'Bồ Đào Nha'),
('QT141', 'Qatar'),
('QT142', 'Romania'),
('QT143', 'Nga'),
('QT144', 'Rwanda'),
('QT145', 'Saint Kitts và Nevis'),
('QT146', 'Saint Lucia'),
('QT147', 'Saint Vincent và Grenadines'),
('QT148', 'Samoa'),
('QT149', 'San Marino'),
('QT150', 'São Tomé và Príncipe'),
('QT151', 'Ả Rập Xê Út'),
('QT152', 'Senegal'),
('QT153', 'Serbia'),
('QT154', 'Seychelles'),
('QT155', 'Sierra Leone'),
('QT156', 'Singapore'),
('QT157', 'Slovakia'),
('QT158', 'Slovenia'),
('QT159', 'Quần đảo Solomon'),
('QT160', 'Somalia'),
('QT161', 'Nam Phi'),
('QT162', 'Hàn Quốc'),
('QT163', 'Nam Sudan'),
('QT164', 'Tây Ban Nha'),
('QT165', 'Sri Lanka'),
('QT166', 'Sudan'),
('QT167', 'Suriname'),
('QT168', 'Thụy Điển'),
('QT169', 'Thụy Sĩ'),
('QT170', 'Syria'),
('QT171', 'Tajikistan'),
('QT172', 'Tanzania'),
('QT173', 'Thái Lan'),
('QT174', 'Đông Timor'),
('QT175', 'Togo'),
('QT176', 'Tonga'),
('QT177', 'Trinidad và Tobago'),
('QT178', 'Tunisia'),
('QT179', 'Thổ Nhĩ Kỳ'),
('QT180', 'Turkmenistan'),
('QT181', 'Tuvalu'),
('QT182', 'Uganda'),
('QT183', 'Ukraina'),
('QT184', 'Các Tiểu vương quốc Ả Rập Thống nhất'),
('QT185', 'Vương quốc Anh'),
('QT186', 'Hoa Kỳ'),
('QT187', 'Uruguay'),
('QT188', 'Uzbekistan'),
('QT189', 'Vanuatu'),
('QT190', 'Thành Vatican'),
('QT191', 'Venezuela'),
('QT192', 'Việt Nam'),
('QT193', 'Yemen'),
('QT194', 'Zambia'),
('QT195', 'Zimbabwe');

-- --------------------------------------------------------

--
-- Table structure for table `tai_khoan`
--

CREATE TABLE `tai_khoan` (
  `user_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ma_nguoi_dung` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mat_khau` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `trang_thai` tinyint(4) NOT NULL DEFAULT 1,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `lan_dang_nhap_cuoi` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tai_khoan`
--

INSERT INTO `tai_khoan` (`user_id`, `ma_nguoi_dung`, `mat_khau`, `trang_thai`, `ngay_tao`, `lan_dang_nhap_cuoi`) VALUES
('vynguyen', 'vynguyen', '$2y$12$RBba1AGewlu9sxgSyMpwPemi.kANDScr9UykVzxM0S6OEG587ZQM2', 1, '2026-12-06 22:26:38', '2026-12-06 22:26:45');

-- --------------------------------------------------------

--
-- Table structure for table `thoi_khoa_bieu`
--

CREATE TABLE `thoi_khoa_bieu` (
  `ma_tkb` varchar(20) NOT NULL,
  `ma_nam` varchar(10) NOT NULL,
  `khoi` tinyint(4) NOT NULL,
  `ma_nhom_lop` varchar(10) NOT NULL,
  `stt` smallint(6) NOT NULL,
  `ma_mon_hoc` varchar(10) NOT NULL,
  `ma_can_bo` varchar(20) NOT NULL,
  `hoc_ky` varchar(10) NOT NULL,
  `ngay_ap_dung` date NOT NULL,
  `ma_truong` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `thong_bao`
--

CREATE TABLE `thong_bao` (
  `ma_thong_bao` varchar(20) NOT NULL,
  `ngay_gui` datetime NOT NULL DEFAULT current_timestamp(),
  `tieu_de` varchar(255) NOT NULL,
  `noi_dung` text NOT NULL,
  `ma_truong` varchar(10) DEFAULT NULL,
  `ma_nguoi_gui` varchar(20) NOT NULL,
  `ma_doi_tuong` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tinh_thanh`
--

CREATE TABLE `tinh_thanh` (
  `ma_tinh_thanh` varchar(10) NOT NULL,
  `ten_tinh_thanh` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tinh_thanh`
--

INSERT INTO `tinh_thanh` (`ma_tinh_thanh`, `ten_tinh_thanh`) VALUES
('TT001', 'An Giang'),
('TT002', 'Bắc Ninh'),
('TT003', 'Cao Bằng'),
('TT004', 'Cà Mau'),
('TT005', 'Cần Thơ'),
('TT006', 'Đà Nẵng'),
('TT007', 'Đắk Lắk'),
('TT008', 'Điện Biên'),
('TT009', 'Đồng Nai'),
('TT010', 'Đồng Tháp'),
('TT011', 'Gia Lai'),
('TT012', 'Hà Nội'),
('TT013', 'Hà Tĩnh'),
('TT014', 'Hải Phòng'),
('TT015', 'Huế'),
('TT016', 'Hưng Yên'),
('TT017', 'Khánh Hòa'),
('TT018', 'Lai Châu'),
('TT019', 'Lâm Đồng'),
('TT020', 'Lạng Sơn'),
('TT021', 'Lào Cai'),
('TT022', 'Nghệ An'),
('TT023', 'Ninh Bình'),
('TT024', 'Phú Thọ'),
('TT025', 'Quảng Ngãi'),
('TT026', 'Quảng Ninh'),
('TT027', 'Quảng Trị'),
('TT028', 'Sơn La'),
('TT029', 'Tây Ninh'),
('TT030', 'Thái Nguyên'),
('TT031', 'Thanh Hóa'),
('TT032', 'Thành phố Hồ Chí Minh'),
('TT033', 'Tuyên Quang'),
('TT034', 'Vĩnh Long');

-- --------------------------------------------------------

--
-- Table structure for table `to_chuyen_mon`
--

CREATE TABLE `to_chuyen_mon` (
  `ma_to_chuyen_mon` varchar(10) NOT NULL,
  `ten_to_chuyen_mon` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `to_chuyen_mon`
--

INSERT INTO `to_chuyen_mon` (`ma_to_chuyen_mon`, `ten_to_chuyen_mon`) VALUES
('TCM1', 'Tổ chuyên môn khối 1'),
('TCM2', 'Tổ chuyên môn khối 2'),
('TCM3', 'Tổ chuyên môn khối 3'),
('TCM4', 'Tổ chuyên môn khối 4'),
('TCM5', 'Tổ chuyên môn khối 5'),
('TCM6', 'Tổ chuyên môn các môn năng khiếu'),
('TCM7', 'Tổ chuyên môn các môn ngoại ngữ'),
('TVP', 'Tổ Văn phòng');

-- --------------------------------------------------------

--
-- Table structure for table `truong`
--

CREATE TABLE `truong` (
  `ma_truong` varchar(10) NOT NULL,
  `ten_truong` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `truong`
--

INSERT INTO `truong` (`ma_truong`, `ten_truong`) VALUES
('T001', 'Trường Tiểu học Ninh Kiều'),
('T002', 'Trường Tiểu học Thoại Ngọc Hầu'),
('T003', 'Trường Tiểu học Nguyễn Thị Minh Khai'),
('T004', 'Trường Tiểu học Lý Thường Kiệt'),
('T005', 'Trường Tiểu học Võ Thị Sáu'),
('T006', 'Trường Tiểu học Ngô Thì Nhậm'),
('T007', 'Trường Tiểu học Phan Bội Châu'),
('T008', 'Trường Tiểu học Lê Thánh Tông'),
('T009', 'Trường Tiểu học Chu Văn An'),
('T010', 'Trường Tiểu học Trần Quốc Tuấn');

-- --------------------------------------------------------

--
-- Table structure for table `vai_tro`
--

CREATE TABLE `vai_tro` (
  `ma_vai_tro` varchar(10) NOT NULL,
  `ten_vai_tro` varchar(100) NOT NULL,
  `ghi_chu` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vai_tro`
--

INSERT INTO `vai_tro` (`ma_vai_tro`, `ten_vai_tro`, `ghi_chu`) VALUES
('ADHT', 'Quản trị viên', 'Quản trị toàn hệ thống'),
('ADT', 'Admin trường', 'Cán bộ, quản trị phạm vi trong 1 trường'),
('GV', 'Giáo viên', 'Giáo viên chủ nhiệm và bộ môn'),
('HS', 'Học sinh', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vi_tri_lam_viec`
--

CREATE TABLE `vi_tri_lam_viec` (
  `ma_vi_tri_lam` varchar(10) NOT NULL,
  `vi_tri_lam_viec` varchar(100) NOT NULL,
  `ghi_chu` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vi_tri_lam_viec`
--

INSERT INTO `vi_tri_lam_viec` (`ma_vi_tri_lam`, `vi_tri_lam_viec`, `ghi_chu`) VALUES
('VT01', 'Hiệu trưởng', NULL),
('VT02', 'Phó hiệu trưởng', NULL),
('VT03', 'Giáo viên chủ nhiệm', 'Phụ trách một lớp'),
('VT04', 'Giáo viên bộ môn', 'Dạy các môn đặc thù'),
('VT05', 'Kế toán', NULL),
('VT06', 'Văn thư', NULL),
('VT07', 'Thư viện - Thiết bị', NULL),
('VT08', 'Y tế học đường', NULL),
('VT09', 'Bảo vệ', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `xa_phuong`
--

CREATE TABLE `xa_phuong` (
  `ma_xa_phuong` varchar(10) NOT NULL,
  `ten_xa_phuong` varchar(100) NOT NULL,
  `ma_tinh_thanh` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `xa_phuong`
--

INSERT INTO `xa_phuong` (`ma_xa_phuong`, `ten_xa_phuong`, `ma_tinh_thanh`) VALUES
('00004', 'Phường Ba Đình', 'TT012'),
('00008', 'Phường Ngọc Hà', 'TT012'),
('00025', 'Phường Giảng Võ', 'TT012'),
('00070', 'Phường Hoàn Kiếm', 'TT012'),
('00082', 'Phường Cửa Nam', 'TT012'),
('00091', 'Phường Phú Thượng', 'TT012'),
('00097', 'Phường Hồng Hà', 'TT012'),
('00103', 'Phường Tây Hồ', 'TT012'),
('00118', 'Phường Bồ Đề', 'TT012'),
('00127', 'Phường Việt Hưng', 'TT012'),
('00136', 'Phường Phúc Lợi', 'TT012'),
('00145', 'Phường Long Biên', 'TT012'),
('00160', 'Phường Nghĩa Đô', 'TT012'),
('00166', 'Phường Cầu Giấy', 'TT012'),
('00175', 'Phường Yên Hoà', 'TT012'),
('00190', 'Phường Ô Chợ Dừa', 'TT012'),
('00199', 'Phường Láng', 'TT012'),
('00226', 'Phường Văn Miếu - Quốc Tử Giám', 'TT012'),
('00229', 'Phường Kim Liên', 'TT012'),
('00235', 'Phường Đống Đa', 'TT012'),
('00256', 'Phường Hai Bà Trưng', 'TT012'),
('00283', 'Phường Vĩnh Tuy', 'TT012'),
('00292', 'Phường Bạch Mai', 'TT012'),
('00301', 'Phường Vĩnh Hưng', 'TT012'),
('00316', 'Phường Định Công', 'TT012'),
('00322', 'Phường Tương Mai', 'TT012'),
('00328', 'Phường Lĩnh Nam', 'TT012'),
('00331', 'Phường Hoàng Mai', 'TT012'),
('00337', 'Phường Hoàng Liệt', 'TT012'),
('00340', 'Phường Yên Sở', 'TT012'),
('00352', 'Phường Phương Liệt', 'TT012'),
('00364', 'Phường Khương Đình', 'TT012'),
('00367', 'Phường Thanh Xuân', 'TT012'),
('00376', 'Xã Sóc Sơn', 'TT012'),
('00382', 'Xã Kim Anh', 'TT012'),
('00385', 'Xã Trung Giã', 'TT012'),
('00430', 'Xã Đa Phúc', 'TT012'),
('00433', 'Xã Nội Bài', 'TT012'),
('00454', 'Xã Đông Anh', 'TT012'),
('00466', 'Xã Phúc Thịnh', 'TT012'),
('00475', 'Xã Thư Lâm', 'TT012'),
('00493', 'Xã Thiên Lộc', 'TT012'),
('00508', 'Xã Vĩnh Thanh', 'TT012'),
('00541', 'Xã Phù Đổng', 'TT012'),
('00562', 'Xã Thuận An', 'TT012'),
('00565', 'Xã Gia Lâm', 'TT012'),
('00577', 'Xã Bát Tràng', 'TT012'),
('00592', 'Phường Từ Liêm', 'TT012'),
('00598', 'Phường Thượng Cát', 'TT012'),
('00602', 'Phường Đông Ngạc', 'TT012'),
('00611', 'Phường Xuân Đỉnh', 'TT012'),
('00613', 'Phường Tây Tựu', 'TT012'),
('00619', 'Phường Phú Diễn', 'TT012'),
('00622', 'Phường Xuân Phương', 'TT012'),
('00634', 'Phường Tây Mỗ', 'TT012'),
('00637', 'Phường Đại Mỗ', 'TT012'),
('00640', 'Xã Thanh Trì', 'TT012'),
('00643', 'Phường Thanh Liệt', 'TT012'),
('00664', 'Xã Đại Thanh', 'TT012'),
('00679', 'Xã Ngọc Hồi', 'TT012'),
('00685', 'Xã Nam Phù', 'TT012'),
('00691', 'Phường Hà Giang 2', 'TT033'),
('00694', 'Phường Hà Giang 1', 'TT033'),
('00700', 'Xã Ngọc Đường', 'TT033'),
('00706', 'Xã Phú Linh', 'TT033'),
('00715', 'Xã Lũng Cú', 'TT033'),
('00721', 'Xã Đồng Văn', 'TT033'),
('00733', 'Xã Sà Phìn', 'TT033'),
('00745', 'Xã Phố Bảng', 'TT033'),
('00763', 'Xã Lũng Phìn', 'TT033'),
('00769', 'Xã Mèo Vạc', 'TT033'),
('00778', 'Xã Sơn Vĩ', 'TT033'),
('00787', 'Xã Sủng Máng', 'TT033'),
('00802', 'Xã Khâu Vai', 'TT033'),
('00808', 'Xã Tát Ngà', 'TT033'),
('00817', 'Xã Niêm Sơn', 'TT033'),
('00820', 'Xã Yên Minh', 'TT033'),
('00829', 'Xã Thắng Mố', 'TT033'),
('00832', 'Xã Bạch Đích', 'TT033'),
('00847', 'Xã Mậu Duệ', 'TT033'),
('00859', 'Xã Ngọc Long', 'TT033'),
('00865', 'Xã Đường Thượng', 'TT033'),
('00871', 'Xã Du Già', 'TT033'),
('00874', 'Xã Quản Bạ', 'TT033'),
('00883', 'Xã Cán Tỷ', 'TT033'),
('00889', 'Xã Nghĩa Thuận', 'TT033'),
('00892', 'Xã Tùng Vài', 'TT033'),
('00901', 'Xã Lùng Tám', 'TT033'),
('00913', 'Xã Vị Xuyên', 'TT033'),
('00919', 'Xã Minh Tân', 'TT033'),
('00922', 'Xã Thuận Hoà', 'TT033'),
('00925', 'Xã Tùng Bá', 'TT033'),
('00928', 'Xã Thanh Thuỷ', 'TT033'),
('00937', 'Xã Lao Chải', 'TT033'),
('00952', 'Xã Cao Bồ', 'TT033'),
('00958', 'Xã Thượng Sơn', 'TT033'),
('00967', 'Xã Việt Lâm', 'TT033'),
('00970', 'Xã Linh Hồ', 'TT033'),
('00976', 'Xã Bạch Ngọc', 'TT033'),
('00982', 'Xã Minh Sơn', 'TT033'),
('00985', 'Xã Giáp Trung', 'TT033'),
('00991', 'Xã Bắc Mê', 'TT033'),
('00994', 'Xã Minh Ngọc', 'TT033'),
('01006', 'Xã Yên Cường', 'TT033'),
('01012', 'Xã Đường Hồng', 'TT033'),
('01021', 'Xã Hoàng Su Phì', 'TT033'),
('01024', 'Xã Bản Máy', 'TT033'),
('01033', 'Xã Thàng Tín', 'TT033'),
('01051', 'Xã Tân Tiến', 'TT033'),
('01057', 'Xã Pờ Ly Ngài', 'TT033'),
('01075', 'Xã Nậm Dịch', 'TT033'),
('01084', 'Xã Hồ Thầu', 'TT033'),
('01090', 'Xã Thông Nguyên', 'TT033'),
('01096', 'Xã Pà Vầy Sủ', 'TT033'),
('01108', 'Xã Xín Mần', 'TT033'),
('01117', 'Xã Trung Thịnh', 'TT033'),
('01141', 'Xã Nấm Dẩn', 'TT033'),
('01144', 'Xã Quảng Nguyên', 'TT033'),
('01147', 'Xã Khuôn Lùng', 'TT033'),
('01153', 'Xã Bắc Quang', 'TT033'),
('01156', 'Xã Vĩnh Tuy', 'TT033'),
('01165', 'Xã Đồng Tâm', 'TT033'),
('01171', 'Xã Tân Quang', 'TT033'),
('01180', 'Xã Bằng Hành', 'TT033'),
('01192', 'Xã Liên Hiệp', 'TT033'),
('01201', 'Xã Hùng An', 'TT033'),
('01216', 'Xã Đồng Yên', 'TT033'),
('01225', 'Xã Tiên Nguyên', 'TT033'),
('01234', 'Xã Yên Thành', 'TT033'),
('01237', 'Xã Quang Bình', 'TT033'),
('01243', 'Xã Tân Trịnh', 'TT033'),
('01246', 'Xã Bằng Lang', 'TT033'),
('01255', 'Xã Xuân Giang', 'TT033'),
('01261', 'Xã Tiên Yên', 'TT033'),
('01273', 'Phường Thục Phán', 'TT003'),
('01279', 'Phường Nùng Trí Cao', 'TT003'),
('01288', 'Phường Tân Giang', 'TT003'),
('01290', 'Xã Bảo Lâm', 'TT003'),
('01294', 'Xã Lý Bôn', 'TT003'),
('01297', 'Xã Nam Quang', 'TT003'),
('01304', 'Xã Quảng Lâm', 'TT003'),
('01318', 'Xã Yên Thổ', 'TT003'),
('01321', 'Xã Bảo Lạc', 'TT003'),
('01324', 'Xã Cốc Pàng', 'TT003'),
('01327', 'Xã Cô Ba', 'TT003'),
('01336', 'Xã Khánh Xuân', 'TT003'),
('01339', 'Xã Xuân Trường', 'TT003'),
('01351', 'Xã Hưng Đạo', 'TT003'),
('01354', 'Xã Huy Giáp', 'TT003'),
('01360', 'Xã Sơn Lộ', 'TT003'),
('01363', 'Xã Thông Nông', 'TT003'),
('01366', 'Xã Cần Yên', 'TT003'),
('01387', 'Xã Thanh Long', 'TT003'),
('01392', 'Xã Trường Hà', 'TT003'),
('01393', 'Xã Lũng Nặm', 'TT003'),
('01414', 'Xã Tổng Cọt', 'TT003'),
('01438', 'Xã Hà Quảng', 'TT003'),
('01447', 'Xã Trà Lĩnh', 'TT003'),
('01456', 'Xã Quang Hán', 'TT003'),
('01465', 'Xã Quang Trung', 'TT003'),
('01477', 'Xã Trùng Khánh', 'TT003'),
('01489', 'Xã Đình Phong', 'TT003'),
('01501', 'Xã Đàm Thủy', 'TT003'),
('01525', 'Xã Đoài Dương', 'TT003'),
('01537', 'Xã Lý Quốc', 'TT003'),
('01552', 'Xã Quang Long', 'TT003'),
('01558', 'Xã Hạ Lang', 'TT003'),
('01561', 'Xã Vinh Quý', 'TT003'),
('01576', 'Xã Quảng Uyên', 'TT003'),
('01594', 'Xã Độc Lập', 'TT003'),
('01618', 'Xã Hạnh Phúc', 'TT003'),
('01636', 'Xã Bế Văn Đàn', 'TT003'),
('01648', 'Xã Phục Hòa', 'TT003'),
('01654', 'Xã Hòa An', 'TT003'),
('01660', 'Xã Nam Tuấn', 'TT003'),
('01699', 'Xã Nguyễn Huệ', 'TT003'),
('01708', 'Xã Bạch Đằng', 'TT003'),
('01726', 'Xã Nguyên Bình', 'TT003'),
('01729', 'Xã Tĩnh Túc', 'TT003'),
('01738', 'Xã Ca Thành', 'TT003'),
('01747', 'Xã Minh Tâm', 'TT003'),
('01768', 'Xã Phan Thanh', 'TT003'),
('01774', 'Xã Tam Kim', 'TT003'),
('01777', 'Xã Thành Công', 'TT003'),
('01786', 'Xã Đông Khê', 'TT003'),
('01789', 'Xã Canh Tân', 'TT003'),
('01792', 'Xã Kim Đồng', 'TT003'),
('01795', 'Xã Minh Khai', 'TT003'),
('01807', 'Xã Thạch An', 'TT003'),
('01822', 'Xã Đức Long', 'TT003'),
('01840', 'Phường Đức Xuân', 'TT030'),
('01843', 'Phường Bắc Kạn', 'TT030'),
('01849', 'Xã Phong Quang', 'TT030'),
('01864', 'Xã Bằng Thành', 'TT030'),
('01879', 'Xã Cao Minh', 'TT030'),
('01882', 'Xã Nghiên Loan', 'TT030'),
('01894', 'Xã Phúc Lộc', 'TT030'),
('01906', 'Xã Ba Bể', 'TT030'),
('01912', 'Xã Chợ Rã', 'TT030'),
('01921', 'Xã Thượng Minh', 'TT030'),
('01933', 'Xã Đồng Phúc', 'TT030'),
('01936', 'Xã Nà Phặc', 'TT030'),
('01942', 'Xã Bằng Vân', 'TT030'),
('01954', 'Xã Ngân Sơn', 'TT030'),
('01957', 'Xã Thượng Quan', 'TT030'),
('01960', 'Xã Hiệp Lực', 'TT030'),
('01969', 'Xã Phủ Thông', 'TT030'),
('01981', 'Xã Vĩnh Thông', 'TT030'),
('02008', 'Xã Cẩm Giàng', 'TT030'),
('02014', 'Xã Bạch Thông', 'TT030'),
('02020', 'Xã Chợ Đồn', 'TT030'),
('02026', 'Xã Nam Cường', 'TT030'),
('02038', 'Xã Quảng Bạch', 'TT030'),
('02044', 'Xã Yên Thịnh', 'TT030'),
('02071', 'Xã Nghĩa Tá', 'TT030'),
('02083', 'Xã Yên Phong', 'TT030'),
('02086', 'Xã Chợ Mới', 'TT030'),
('02101', 'Xã Thanh Mai', 'TT030'),
('02104', 'Xã Tân Kỳ', 'TT030'),
('02107', 'Xã Thanh Thịnh', 'TT030'),
('02116', 'Xã Yên Bình', 'TT030'),
('02143', 'Xã Văn Lang', 'TT030'),
('02152', 'Xã Cường Lợi', 'TT030'),
('02155', 'Xã Na Rì', 'TT030'),
('02176', 'Xã Trần Phú', 'TT030'),
('02185', 'Xã Côn Minh', 'TT030'),
('02191', 'Xã Xuân Dương', 'TT030'),
('02212', 'Phường Nông Tiến', 'TT033'),
('02215', 'Phường Minh Xuân', 'TT033'),
('02221', 'Xã Nà Hang', 'TT033'),
('02239', 'Xã Thượng Nông', 'TT033'),
('02245', 'Xã Côn Lôn', 'TT033'),
('02248', 'Xã Yên Hoa', 'TT033'),
('02260', 'Xã Hồng Thái', 'TT033'),
('02266', 'Xã Lâm Bình', 'TT033'),
('02269', 'Xã Thượng Lâm', 'TT033'),
('02287', 'Xã Chiêm Hoá', 'TT033'),
('02296', 'Xã Bình An', 'TT033'),
('02302', 'Xã Minh Quang', 'TT033'),
('02305', 'Xã Trung Hà', 'TT033'),
('02308', 'Xã Tân Mỹ', 'TT033'),
('02317', 'Xã Yên Lập', 'TT033'),
('02320', 'Xã Tân An', 'TT033'),
('02332', 'Xã Kiên Đài', 'TT033'),
('02350', 'Xã Kim Bình', 'TT033'),
('02353', 'Xã Hoà An', 'TT033'),
('02359', 'Xã Tri Phú', 'TT033'),
('02365', 'Xã Yên Nguyên', 'TT033'),
('02374', 'Xã Hàm Yên', 'TT033'),
('02380', 'Xã Bạch Xa', 'TT033'),
('02392', 'Xã Phù Lưu', 'TT033'),
('02398', 'Xã Yên Phú', 'TT033'),
('02404', 'Xã Bình Xa', 'TT033'),
('02407', 'Xã Thái Sơn', 'TT033'),
('02419', 'Xã Thái Hoà', 'TT033'),
('02425', 'Xã Hùng Đức', 'TT033'),
('02434', 'Xã Lực Hành', 'TT033'),
('02437', 'Xã Kiến Thiết', 'TT033'),
('02449', 'Xã Xuân Vân', 'TT033'),
('02455', 'Xã Hùng Lợi', 'TT033'),
('02458', 'Xã Trung Sơn', 'TT033'),
('02470', 'Xã Tân Long', 'TT033'),
('02473', 'Xã Yên Sơn', 'TT033'),
('02494', 'Xã Thái Bình', 'TT033'),
('02509', 'Phường Mỹ Lâm', 'TT033'),
('02512', 'Phường An Tường', 'TT033'),
('02524', 'Phường Bình Thuận', 'TT033'),
('02530', 'Xã Nhữ Khê', 'TT033'),
('02536', 'Xã Sơn Dương', 'TT033'),
('02545', 'Xã Tân Trào', 'TT033'),
('02548', 'Xã Bình Ca', 'TT033'),
('02554', 'Xã Minh Thanh', 'TT033'),
('02572', 'Xã Đông Thọ', 'TT033'),
('02578', 'Xã Tân Thanh', 'TT033'),
('02608', 'Xã Hồng Sơn', 'TT033'),
('02611', 'Xã Phú Lương', 'TT033'),
('02620', 'Xã Sơn Thuỷ', 'TT033'),
('02623', 'Xã Trường Sinh', 'TT033'),
('02647', 'Phường Lào Cai', 'TT021'),
('02671', 'Phường Cam Đường', 'TT021'),
('02680', 'Xã Hợp Thành', 'TT021'),
('02683', 'Xã Bát Xát', 'TT021'),
('02686', 'Xã A Mú Sung', 'TT021'),
('02695', 'Xã Trịnh Tường', 'TT021'),
('02701', 'Xã Y Tý', 'TT021'),
('02707', 'Xã Dền Sáng', 'TT021'),
('02725', 'Xã Bản Xèo', 'TT021'),
('02728', 'Xã Mường Hum', 'TT021'),
('02746', 'Xã Cốc San', 'TT021'),
('02752', 'Xã Pha Long', 'TT021'),
('02761', 'Xã Mường Khương', 'TT021'),
('02782', 'Xã Cao Sơn', 'TT021'),
('02788', 'Xã Bản Lầu', 'TT021'),
('02809', 'Xã Si Ma Cai', 'TT021'),
('02824', 'Xã Sín Chéng', 'TT021'),
('02839', 'Xã Bắc Hà', 'TT021'),
('02842', 'Xã Tả Củ Tỷ', 'TT021'),
('02848', 'Xã Lùng Phình', 'TT021'),
('02869', 'Xã Bản Liền', 'TT021'),
('02890', 'Xã Bảo Nhai', 'TT021'),
('02896', 'Xã Cốc Lầu', 'TT021'),
('02902', 'Xã Phong Hải', 'TT021'),
('02905', 'Xã Bảo Thắng', 'TT021'),
('02908', 'Xã Tằng Loỏng', 'TT021'),
('02923', 'Xã Gia Phú', 'TT021'),
('02926', 'Xã Xuân Quang', 'TT021'),
('02947', 'Xã Bảo Yên', 'TT021'),
('02953', 'Xã Nghĩa Đô', 'TT021'),
('02962', 'Xã Xuân Hoà', 'TT021'),
('02968', 'Xã Thượng Hà', 'TT021'),
('02989', 'Xã Bảo Hà', 'TT021'),
('02998', 'Xã Phúc Khánh', 'TT021'),
('03004', 'Xã Ngũ Chỉ Sơn', 'TT021'),
('03006', 'Phường Sa Pa', 'TT021'),
('03013', 'Xã Tả Phìn', 'TT021'),
('03037', 'Xã Tả Van', 'TT021'),
('03043', 'Xã Mường Bo', 'TT021'),
('03046', 'Xã Bản Hồ', 'TT021'),
('03061', 'Xã Võ Lao', 'TT021'),
('03076', 'Xã Nậm Chày', 'TT021'),
('03082', 'Xã Văn Bàn', 'TT021'),
('03085', 'Xã Nậm Xé', 'TT021'),
('03091', 'Xã Chiềng Ken', 'TT021'),
('03103', 'Xã Khánh Yên', 'TT021'),
('03106', 'Xã Dương Quỳ', 'TT021'),
('03121', 'Xã Minh Lương', 'TT021'),
('03127', 'Phường Điện Biên Phủ', 'TT008'),
('03151', 'Phường Mường Lay', 'TT008'),
('03158', 'Xã Sín Thầu', 'TT008'),
('03160', 'Xã Mường Nhé', 'TT008'),
('03162', 'Xã Nậm Kè', 'TT008'),
('03163', 'Xã Mường Toong', 'TT008'),
('03164', 'Xã Quảng Lâm', 'TT008'),
('03166', 'Xã Mường Chà', 'TT008'),
('03169', 'Xã Nà Hỳ', 'TT008'),
('03172', 'Xã Na Sang', 'TT008'),
('03175', 'Xã Chà Tở', 'TT008'),
('03176', 'Xã Nà Bủng', 'TT008'),
('03181', 'Xã Mường Tùng', 'TT008'),
('03193', 'Xã Pa Ham', 'TT008'),
('03194', 'Xã Nậm Nèn', 'TT008'),
('03199', 'Xã Si Pa Phìn', 'TT008'),
('03202', 'Xã Mường Pồn', 'TT008'),
('03203', 'Xã Na Son', 'TT008'),
('03208', 'Xã Xa Dung', 'TT008'),
('03214', 'Xã Mường Luân', 'TT008'),
('03217', 'Xã Tủa Chùa', 'TT008'),
('03220', 'Xã Tủa Thàng', 'TT008'),
('03226', 'Xã Sín Chải', 'TT008'),
('03241', 'Xã Sính Phình', 'TT008'),
('03244', 'Xã Sáng Nhè', 'TT008'),
('03253', 'Xã Tuần Giáo', 'TT008'),
('03256', 'Xã Mường Ảng', 'TT008'),
('03260', 'Xã Pú Nhung', 'TT008'),
('03268', 'Xã Mường Mùn', 'TT008'),
('03283', 'Xã Chiềng Sinh', 'TT008'),
('03295', 'Xã Quài Tở', 'TT008'),
('03301', 'Xã Búng Lao', 'TT008'),
('03313', 'Xã Mường Lạn', 'TT008'),
('03316', 'Xã Nà Tấu', 'TT008'),
('03325', 'Xã Mường Phăng', 'TT008'),
('03328', 'Xã Thanh Nưa', 'TT008'),
('03334', 'Phường Mường Thanh', 'TT008'),
('03349', 'Xã Thanh Yên', 'TT008'),
('03352', 'Xã Thanh An', 'TT008'),
('03356', 'Xã Sam Mứn', 'TT008'),
('03358', 'Xã Núa Ngam', 'TT008'),
('03368', 'Xã Mường Nhà', 'TT008'),
('03370', 'Xã Pu Nhi', 'TT008'),
('03382', 'Xã Phình Giàng', 'TT008'),
('03385', 'Xã Tìa Dình', 'TT008'),
('03388', 'Phường Đoàn Kết', 'TT018'),
('03390', 'Xã Bình Lư', 'TT018'),
('03394', 'Xã Sin Suối Hồ', 'TT018'),
('03405', 'Xã Tả Lèng', 'TT018'),
('03408', 'Phường Tân Phong', 'TT018'),
('03424', 'Xã Bản Bo', 'TT018'),
('03430', 'Xã Khun Há', 'TT018'),
('03433', 'Xã Bum Tở', 'TT018'),
('03434', 'Xã Nậm Hàng', 'TT018'),
('03439', 'Xã Thu Lũm', 'TT018'),
('03442', 'Xã Pa Ủ', 'TT018'),
('03445', 'Xã Mường Tè', 'TT018'),
('03451', 'Xã Mù Cả', 'TT018'),
('03460', 'Xã Hua Bum', 'TT018'),
('03463', 'Xã Tà Tổng', 'TT018'),
('03466', 'Xã Bum Nưa', 'TT018'),
('03472', 'Xã Mường Mô', 'TT018'),
('03478', 'Xã Sìn Hồ', 'TT018'),
('03487', 'Xã Lê Lợi', 'TT018'),
('03503', 'Xã Pa Tần', 'TT018'),
('03508', 'Xã Hồng Thu', 'TT018'),
('03517', 'Xã Nậm Tăm', 'TT018'),
('03529', 'Xã Tủa Sín Chải', 'TT018'),
('03532', 'Xã Pu Sam Cáp', 'TT018'),
('03538', 'Xã Nậm Mạ', 'TT018'),
('03544', 'Xã Nậm Cuổi', 'TT018'),
('03549', 'Xã Phong Thổ', 'TT018'),
('03562', 'Xã Sì Lở Lầu', 'TT018'),
('03571', 'Xã Dào San', 'TT018'),
('03583', 'Xã Khổng Lào', 'TT018'),
('03595', 'Xã Than Uyên', 'TT018'),
('03598', 'Xã Tân Uyên', 'TT018'),
('03601', 'Xã Mường Khoa', 'TT018'),
('03613', 'Xã Nậm Sỏ', 'TT018'),
('03616', 'Xã Pắc Ta', 'TT018'),
('03618', 'Xã Mường Than', 'TT018'),
('03637', 'Xã Mường Kim', 'TT018'),
('03640', 'Xã Khoen On', 'TT018'),
('03646', 'Phường Tô Hiệu', 'TT028'),
('03664', 'Phường Chiềng An', 'TT028'),
('03670', 'Phường Chiềng Cơi', 'TT028'),
('03679', 'Phường Chiềng Sinh', 'TT028'),
('03688', 'Xã Mường Chiên', 'TT028'),
('03694', 'Xã Mường Giôn', 'TT028'),
('03703', 'Xã Quỳnh Nhai', 'TT028'),
('03712', 'Xã Mường Sại', 'TT028'),
('03721', 'Xã Thuận Châu', 'TT028'),
('03724', 'Xã Bình Thuận', 'TT028'),
('03727', 'Xã Mường É', 'TT028'),
('03754', 'Xã Chiềng La', 'TT028'),
('03757', 'Xã Mường Khiêng', 'TT028'),
('03760', 'Xã Mường Bám', 'TT028'),
('03763', 'Xã Long Hẹ', 'TT028'),
('03781', 'Xã Co Mạ', 'TT028'),
('03784', 'Xã Nậm Lầu', 'TT028'),
('03799', 'Xã Muổi Nọi', 'TT028'),
('03808', 'Xã Mường La', 'TT028'),
('03814', 'Xã Chiềng Lao', 'TT028'),
('03820', 'Xã Ngọc Chiến', 'TT028'),
('03847', 'Xã Mường Bú', 'TT028'),
('03850', 'Xã Chiềng Hoa', 'TT028'),
('03856', 'Xã Bắc Yên', 'TT028'),
('03862', 'Xã Xím Vàng', 'TT028'),
('03868', 'Xã Tà Xùa', 'TT028'),
('03871', 'Xã Pắc Ngà', 'TT028'),
('03880', 'Xã Tạ Khoa', 'TT028'),
('03892', 'Xã Chiềng Sại', 'TT028'),
('03901', 'Xã Suối Tọ', 'TT028'),
('03907', 'Xã Mường Cơi', 'TT028'),
('03910', 'Xã Phù Yên', 'TT028'),
('03922', 'Xã Gia Phù', 'TT028'),
('03943', 'Xã Mường Bang', 'TT028'),
('03958', 'Xã Tường Hạ', 'TT028'),
('03961', 'Xã Kim Bon', 'TT028'),
('03970', 'Xã Tân Phong', 'TT028'),
('03979', 'Phường Mộc Sơn', 'TT028'),
('03980', 'Phường Mộc Châu', 'TT028'),
('03982', 'Phường Thảo Nguyên', 'TT028'),
('03985', 'Xã Chiềng Sơn', 'TT028'),
('03997', 'Xã Tân Yên', 'TT028'),
('04000', 'Xã Đoàn Kết', 'TT028'),
('04006', 'Xã Song Khủa', 'TT028'),
('04018', 'Xã Tô Múa', 'TT028'),
('04033', 'Phường Vân Sơn', 'TT028'),
('04045', 'Xã Lóng Sập', 'TT028'),
('04048', 'Xã Vân Hồ', 'TT028'),
('04057', 'Xã Xuân Nha', 'TT028'),
('04075', 'Xã Yên Châu', 'TT028'),
('04078', 'Xã Chiềng Hặc', 'TT028'),
('04087', 'Xã Yên Sơn', 'TT028'),
('04096', 'Xã Lóng Phiêng', 'TT028'),
('04099', 'Xã Phiêng Khoài', 'TT028'),
('04105', 'Xã Mai Sơn', 'TT028'),
('04108', 'Xã Chiềng Sung', 'TT028'),
('04117', 'Xã Mường Chanh', 'TT028'),
('04123', 'Xã Chiềng Mung', 'TT028'),
('04132', 'Xã Chiềng Mai', 'TT028'),
('04136', 'Xã Tà Hộc', 'TT028'),
('04144', 'Xã Phiêng Cằm', 'TT028'),
('04159', 'Xã Phiêng Pằn', 'TT028'),
('04168', 'Xã Sông Mã', 'TT028'),
('04171', 'Xã Bó Sinh', 'TT028'),
('04183', 'Xã Mường Lầm', 'TT028'),
('04186', 'Xã Nậm Ty', 'TT028'),
('04195', 'Xã Chiềng Sơ', 'TT028'),
('04204', 'Xã Chiềng Khoong', 'TT028'),
('04210', 'Xã Huổi Một', 'TT028'),
('04219', 'Xã Mường Hung', 'TT028'),
('04222', 'Xã Chiềng Khương', 'TT028'),
('04228', 'Xã Púng Bánh', 'TT028'),
('04231', 'Xã Sốp Cộp', 'TT028'),
('04240', 'Xã Mường Lèo', 'TT028'),
('04246', 'Xã Mường Lạn', 'TT028'),
('04252', 'Phường Yên Bái', 'TT021'),
('04273', 'Phường Nam Cường', 'TT021'),
('04279', 'Phường Văn Phú', 'TT021'),
('04288', 'Phường Nghĩa Lộ', 'TT021'),
('04303', 'Xã Lục Yên', 'TT021'),
('04309', 'Xã Lâm Thượng', 'TT021'),
('04336', 'Xã Tân Lĩnh', 'TT021'),
('04342', 'Xã Khánh Hoà', 'TT021'),
('04345', 'Xã Mường Lai', 'TT021'),
('04363', 'Xã Phúc Lợi', 'TT021'),
('04375', 'Xã Mậu A', 'TT021'),
('04381', 'Xã Lâm Giang', 'TT021'),
('04387', 'Xã Châu Quế', 'TT021'),
('04399', 'Xã Đông Cuông', 'TT021'),
('04402', 'Xã Phong Dụ Hạ', 'TT021'),
('04423', 'Xã Phong Dụ Thượng', 'TT021'),
('04429', 'Xã Tân Hợp', 'TT021'),
('04441', 'Xã Xuân Ái', 'TT021'),
('04450', 'Xã Mỏ Vàng', 'TT021'),
('04456', 'Xã Mù Cang Chải', 'TT021'),
('04462', 'Xã Nậm Có', 'TT021'),
('04465', 'Xã Khao Mang', 'TT021'),
('04474', 'Xã Lao Chải', 'TT021'),
('04489', 'Xã Chế Tạo', 'TT021'),
('04492', 'Xã Púng Luông', 'TT021'),
('04498', 'Xã Trấn Yên', 'TT021'),
('04531', 'Xã Quy Mông', 'TT021'),
('04537', 'Xã Lương Thịnh', 'TT021'),
('04543', 'Phường Âu Lâu', 'TT021'),
('04564', 'Xã Việt Hồng', 'TT021'),
('04576', 'Xã Hưng Khánh', 'TT021'),
('04585', 'Xã Hạnh Phúc', 'TT021'),
('04603', 'Xã Tà Xi Láng', 'TT021'),
('04606', 'Xã Trạm Tấu', 'TT021'),
('04609', 'Xã Phình Hồ', 'TT021'),
('04630', 'Xã Tú Lệ', 'TT021'),
('04636', 'Xã Gia Hội', 'TT021'),
('04651', 'Xã Sơn Lương', 'TT021'),
('04660', 'Xã Liên Sơn', 'TT021'),
('04663', 'Phường Trung Tâm', 'TT021'),
('04672', 'Xã Văn Chấn', 'TT021'),
('04681', 'Phường Cầu Thia', 'TT021'),
('04693', 'Xã Cát Thịnh', 'TT021'),
('04699', 'Xã Chấn Thịnh', 'TT021'),
('04705', 'Xã Thượng Bằng La', 'TT021'),
('04711', 'Xã Nghĩa Tâm', 'TT021'),
('04714', 'Xã Yên Bình', 'TT021'),
('04717', 'Xã Thác Bà', 'TT021'),
('04726', 'Xã Cảm Nhân', 'TT021'),
('04744', 'Xã Yên Thành', 'TT021'),
('04750', 'Xã Bảo Ái', 'TT021'),
('04792', 'Phường Tân Hoà', 'TT024'),
('04795', 'Phường Hoà Bình', 'TT024'),
('04828', 'Phường Thống Nhất', 'TT024'),
('04831', 'Xã Đà Bắc', 'TT024'),
('04846', 'Xã Đức Nhàn', 'TT024'),
('04849', 'Xã Tân Pheo', 'TT024'),
('04873', 'Xã Quy Đức', 'TT024'),
('04876', 'Xã Cao Sơn', 'TT024'),
('04891', 'Xã Tiền Phong', 'TT024'),
('04894', 'Phường Kỳ Sơn', 'TT024'),
('04897', 'Xã Thịnh Minh', 'TT024'),
('04924', 'Xã Lương Sơn', 'TT024'),
('04930', 'Xã Yên Xuân', 'TT012'),
('04960', 'Xã Liên Sơn', 'TT024'),
('04978', 'Xã Kim Bôi', 'TT024'),
('04990', 'Xã Nật Sơn', 'TT024'),
('05014', 'Xã Mường Động', 'TT024'),
('05047', 'Xã Cao Dương', 'TT024'),
('05068', 'Xã Hợp Kim', 'TT024'),
('05086', 'Xã Dũng Tiến', 'TT024'),
('05089', 'Xã Cao Phong', 'TT024'),
('05092', 'Xã Thung Nai', 'TT024'),
('05116', 'Xã Mường Thàng', 'TT024'),
('05128', 'Xã Tân Lạc', 'TT024'),
('05134', 'Xã Mường Hoa', 'TT024'),
('05152', 'Xã Vân Sơn', 'TT024'),
('05158', 'Xã Mường Bi', 'TT024'),
('05191', 'Xã Toàn Thắng', 'TT024'),
('05200', 'Xã Mai Châu', 'TT024'),
('05206', 'Xã Tân Mai', 'TT024'),
('05212', 'Xã Pà Cò', 'TT024'),
('05245', 'Xã Bao La', 'TT024'),
('05251', 'Xã Mai Hạ', 'TT024'),
('05266', 'Xã Lạc Sơn', 'TT024'),
('05287', 'Xã Mường Vang', 'TT024'),
('05290', 'Xã Nhân Nghĩa', 'TT024'),
('05293', 'Xã Thượng Cốc', 'TT024'),
('05305', 'Xã Yên Phú', 'TT024'),
('05323', 'Xã Quyết Thắng', 'TT024'),
('05329', 'Xã Ngọc Sơn', 'TT024'),
('05347', 'Xã Đại Đồng', 'TT024'),
('05353', 'Xã Yên Thuỷ', 'TT024'),
('05362', 'Xã Lạc Lương', 'TT024'),
('05386', 'Xã Yên Trị', 'TT024'),
('05392', 'Xã Lạc Thuỷ', 'TT024'),
('05395', 'Xã An Nghĩa', 'TT024'),
('05425', 'Xã An Bình', 'TT024'),
('05443', 'Phường Phan Đình Phùng', 'TT030'),
('05455', 'Phường Quyết Thắng', 'TT030'),
('05467', 'Phường Gia Sàng', 'TT030'),
('05482', 'Phường Quan Triều', 'TT030'),
('05488', 'Xã Đại Phúc', 'TT030'),
('05500', 'Phường Tích Lương', 'TT030'),
('05503', 'Xã Tân Cương', 'TT030'),
('05518', 'Phường Sông Công', 'TT030'),
('05528', 'Phường Bách Quang', 'TT030'),
('05533', 'Phường Bá Xuyên', 'TT030'),
('05542', 'Xã Lam Vỹ', 'TT030'),
('05551', 'Xã Kim Phượng', 'TT030'),
('05563', 'Xã Phượng Tiến', 'TT030'),
('05569', 'Xã Định Hoá', 'TT030'),
('05581', 'Xã Trung Hội', 'TT030'),
('05587', 'Xã Bình Yên', 'TT030'),
('05602', 'Xã Phú Đình', 'TT030'),
('05605', 'Xã Bình Thành', 'TT030'),
('05611', 'Xã Phú Lương', 'TT030'),
('05620', 'Xã Yên Trạch', 'TT030'),
('05632', 'Xã Hợp Thành', 'TT030'),
('05641', 'Xã Vô Tranh', 'TT030'),
('05662', 'Xã Trại Cau', 'TT030'),
('05665', 'Xã Văn Lăng', 'TT030'),
('05674', 'Xã Quang Sơn', 'TT030'),
('05680', 'Xã Văn Hán', 'TT030'),
('05692', 'Xã Đồng Hỷ', 'TT030'),
('05707', 'Xã Nam Hoà', 'TT030'),
('05710', 'Phường Linh Sơn', 'TT030'),
('05716', 'Xã Võ Nhai', 'TT030'),
('05719', 'Xã Sảng Mộc', 'TT030'),
('05722', 'Xã Nghinh Tường', 'TT030'),
('05725', 'Xã Thần Sa', 'TT030'),
('05740', 'Xã La Hiên', 'TT030'),
('05746', 'Xã Tràng Xá', 'TT030'),
('05755', 'Xã Dân Tiến', 'TT030'),
('05773', 'Xã Phú Xuyên', 'TT030'),
('05776', 'Xã Đức Lương', 'TT030'),
('05788', 'Xã Phú Lạc', 'TT030'),
('05800', 'Xã Phú Thịnh', 'TT030'),
('05809', 'Xã An Khánh', 'TT030'),
('05818', 'Xã La Bằng', 'TT030'),
('05830', 'Xã Đại Từ', 'TT030'),
('05845', 'Xã Vạn Phú', 'TT030'),
('05851', 'Xã Quân Chu', 'TT030'),
('05857', 'Phường Phúc Thuận', 'TT030'),
('05860', 'Phường Phổ Yên', 'TT030'),
('05881', 'Xã Thành Công', 'TT030'),
('05890', 'Phường Vạn Xuân', 'TT030'),
('05899', 'Phường Trung Thành', 'TT030'),
('05908', 'Xã Phú Bình', 'TT030'),
('05917', 'Xã Tân Khánh', 'TT030'),
('05923', 'Xã Tân Thành', 'TT030'),
('05941', 'Xã Điềm Thuỵ', 'TT030'),
('05953', 'Xã Kha Sơn', 'TT030'),
('05977', 'Phường Đông Kinh', 'TT020'),
('05983', 'Phường Lương Văn Tri', 'TT020'),
('05986', 'Phường Tam Thanh', 'TT020'),
('06001', 'Xã Đoàn Kết', 'TT020'),
('06004', 'Xã Quốc Khánh', 'TT020'),
('06019', 'Xã Tân Tiến', 'TT020'),
('06037', 'Xã Kháng Chiến', 'TT020'),
('06040', 'Xã Thất Khê', 'TT020'),
('06046', 'Xã Tràng Định', 'TT020'),
('06058', 'Xã Quốc Việt', 'TT020'),
('06073', 'Xã Hoa Thám', 'TT020'),
('06076', 'Xã Quý Hoà', 'TT020'),
('06079', 'Xã Hồng Phong', 'TT020'),
('06085', 'Xã Thiện Hoà', 'TT020'),
('06091', 'Xã Thiện Thuật', 'TT020'),
('06103', 'Xã Thiện Long', 'TT020'),
('06112', 'Xã Bình Gia', 'TT020'),
('06115', 'Xã Tân Văn', 'TT020'),
('06124', 'Xã Na Sầm', 'TT020'),
('06148', 'Xã Thuỵ Hùng', 'TT020'),
('06151', 'Xã Hội Hoan', 'TT020'),
('06154', 'Xã Văn Lãng', 'TT020'),
('06172', 'Xã Hoàng Văn Thụ', 'TT020'),
('06184', 'Xã Đồng Đăng', 'TT020'),
('06187', 'Phường Kỳ Lừa', 'TT020'),
('06196', 'Xã Ba Sơn', 'TT020'),
('06211', 'Xã Cao Lộc', 'TT020'),
('06220', 'Xã Công Sơn', 'TT020'),
('06253', 'Xã Văn Quan', 'TT020'),
('06280', 'Xã Điềm He', 'TT020'),
('06286', 'Xã Khánh Khê', 'TT020'),
('06298', 'Xã Yên Phúc', 'TT020'),
('06313', 'Xã Tri Lễ', 'TT020'),
('06316', 'Xã Tân Đoàn', 'TT020'),
('06325', 'xã Bắc Sơn', 'TT020'),
('06337', 'Xã Tân Tri', 'TT020'),
('06349', 'Xã Hưng Vũ', 'TT020'),
('06364', 'Xã Vũ Lễ', 'TT020'),
('06367', 'Xã Vũ Lăng', 'TT020'),
('06376', 'Xã Nhất Hoà', 'TT020'),
('06385', 'Xã Hữu Lũng', 'TT020'),
('06391', 'Xã Yên Bình', 'TT020'),
('06400', 'Xã Hữu Liên', 'TT020'),
('06415', 'Xã Vân Nham', 'TT020'),
('06427', 'Xã Cai Kinh', 'TT020'),
('06436', 'Xã Thiện Tân', 'TT020'),
('06445', 'Xã Tân Thành', 'TT020'),
('06457', 'Xã Tuấn Sơn', 'TT020'),
('06463', 'Xã Chi Lăng', 'TT020'),
('06475', 'Xã Bằng Mạc', 'TT020'),
('06481', 'Xã Chiến Thắng', 'TT020'),
('06496', 'Xã Nhân Lý', 'TT020'),
('06505', 'Xã Vạn Linh', 'TT020'),
('06517', 'Xã Quan Sơn', 'TT020'),
('06526', 'Xã Na Dương', 'TT020'),
('06529', 'Xã Lộc Bình', 'TT020'),
('06541', 'Xã Mẫu Sơn', 'TT020'),
('06565', 'Xã Khuất Xá', 'TT020'),
('06577', 'Xã Thống Nhất', 'TT020'),
('06601', 'Xã Lợi Bác', 'TT020'),
('06607', 'Xã Xuân Dương', 'TT020'),
('06613', 'Xã Đình Lập', 'TT020'),
('06616', 'Xã Thái Bình', 'TT020'),
('06625', 'Xã Kiên Mộc', 'TT020'),
('06637', 'Xã Châu Sơn', 'TT020'),
('06652', 'Phường Hà Tu', 'TT026'),
('06658', 'Phường Cao Xanh', 'TT026'),
('06661', 'Phường Việt Hưng', 'TT026'),
('06673', 'Phường Bãi Cháy', 'TT026'),
('06676', 'Phường Hà Lầm', 'TT026'),
('06685', 'Phường Hồng Gai', 'TT026'),
('06688', 'Phường Hạ Long', 'TT026'),
('06706', 'Phường Tuần Châu', 'TT026'),
('06709', 'Phường Móng Cái 2', 'TT026'),
('06712', 'Phường Móng Cái 1', 'TT026'),
('06724', 'Xã Hải Sơn', 'TT026'),
('06733', 'Xã Hải Ninh', 'TT026'),
('06736', 'Phường Móng Cái 3', 'TT026'),
('06757', 'Xã Vĩnh Thực', 'TT026'),
('06760', 'Phường Mông Dương', 'TT026'),
('06778', 'Phường Quang Hanh', 'TT026'),
('06781', 'Phường Cửa Ông', 'TT026'),
('06793', 'Phường Cẩm Phả', 'TT026'),
('06799', 'Xã Hải Hoà', 'TT026'),
('06811', 'Phường Uông Bí', 'TT026'),
('06820', 'Phường Vàng Danh', 'TT026'),
('06832', 'Phường Yên Tử', 'TT026'),
('06838', 'Xã Bình Liêu', 'TT026'),
('06841', 'Xã Hoành Mô', 'TT026'),
('06856', 'Xã Lục Hồn', 'TT026'),
('06862', 'Xã Tiên Yên', 'TT026'),
('06874', 'Xã Điền Xá', 'TT026'),
('06877', 'Xã Đông Ngũ', 'TT026'),
('06886', 'Xã Hải Lạng', 'TT026'),
('06895', 'Xã Đầm Hà', 'TT026'),
('06913', 'Xã Quảng Tân', 'TT026'),
('06922', 'Xã Quảng Hà', 'TT026'),
('06931', 'Xã Quảng Đức', 'TT026'),
('06946', 'Xã Đường Hoa', 'TT026'),
('06967', 'Xã Cái Chiên', 'TT026'),
('06970', 'Xã Ba Chẽ', 'TT026'),
('06979', 'Xã Kỳ Thượng', 'TT026'),
('06985', 'Xã Lương Minh', 'TT026'),
('06994', 'Đặc khu Vân Đồn', 'TT026'),
('07030', 'Phường Hoành Bồ', 'TT026'),
('07054', 'Xã Quảng La', 'TT026'),
('07060', 'Xã Thống Nhất', 'TT026'),
('07069', 'Phường Mạo Khê', 'TT026'),
('07081', 'Phường Bình Khê', 'TT026'),
('07090', 'Phường An Sinh', 'TT026'),
('07093', 'Phường Đông Triều', 'TT026'),
('07114', 'Phường Hoàng Quế', 'TT026'),
('07132', 'Phường Quảng Yên', 'TT026'),
('07135', 'Phường Đông Mai', 'TT026'),
('07147', 'Phường Hiệp Hoà', 'TT026'),
('07168', 'Phường Hà An', 'TT026'),
('07180', 'Phường Liên Hoà', 'TT026'),
('07183', 'Phường Phong Cốc', 'TT026'),
('07192', 'Đặc khu Cô Tô', 'TT026'),
('07210', 'Phường Bắc Giang', 'TT002'),
('07228', 'Phường Đa Mai', 'TT002'),
('07246', 'Xã Xuân Lương', 'TT002'),
('07264', 'Xã Tam Tiến', 'TT002'),
('07282', 'Xã Đồng Kỳ', 'TT002'),
('07288', 'Xã Yên Thế', 'TT002'),
('07294', 'Phường Bố Hạ', 'TT002'),
('07306', 'Xã Nhã Nam', 'TT002'),
('07330', 'Xã Phúc Hoà', 'TT002'),
('07333', 'Xã Quang Trung', 'TT002'),
('07339', 'Xã Tân Yên', 'TT002'),
('07351', 'Xã Ngọc Thiện', 'TT002'),
('07375', 'Phường Lạng Giang', 'TT002'),
('07381', 'Xã Tiên Lục', 'TT002'),
('07399', 'Phường Kép', 'TT002'),
('07420', 'Xã Mỹ Thái', 'TT002'),
('07432', 'Xã Tân Dĩnh', 'TT002'),
('07444', 'Phường Lục Nam', 'TT002'),
('07450', 'Xã Đông Phú', 'TT002'),
('07462', 'Xã Bảo Đài', 'TT002'),
('07486', 'Xã Nghĩa Phương', 'TT002'),
('07489', 'Xã Trường Sơn', 'TT002'),
('07492', 'Xã Lục Sơn', 'TT002'),
('07498', 'Xã Bắc Lũng', 'TT002'),
('07519', 'Xã Cẩm Lý', 'TT002'),
('07525', 'Phường Chũ', 'TT002'),
('07531', 'Xã Tân Sơn', 'TT002'),
('07534', 'Xã Sa Lý', 'TT002'),
('07537', 'Xã Biên Sơn', 'TT002'),
('07543', 'Xã Sơn Hải', 'TT002'),
('07552', 'Xã Kiên Lao', 'TT002'),
('07573', 'Xã Biển Động', 'TT002'),
('07582', 'Xã Lục Ngạn', 'TT002'),
('07594', 'Xã Đèo Gia', 'TT002'),
('07603', 'Xã Nam Dương', 'TT002'),
('07612', 'Phường Phượng Sơn', 'TT002'),
('07615', 'Xã Sơn Động', 'TT002'),
('07616', 'Xã Tây Yên Tử', 'TT002'),
('07621', 'Xã Vân Sơn', 'TT002'),
('07627', 'Xã Đại Sơn', 'TT002'),
('07642', 'Xã Yên Định', 'TT002'),
('07654', 'Xã An Lạc', 'TT002'),
('07663', 'Xã Tuấn Đạo', 'TT002'),
('07672', 'Xã Dương Hưu', 'TT002'),
('07681', 'Phường Yên Dũng', 'TT002'),
('07682', 'Phường Tân An', 'TT002'),
('07696', 'Phường Tiền Phong', 'TT002'),
('07699', 'Phường Tân Tiến', 'TT002'),
('07735', 'Xã Đồng Việt', 'TT002'),
('07738', 'Phường Cảnh Thụy', 'TT002'),
('07774', 'Phường Tự Lạn', 'TT002'),
('07777', 'Phường Việt Yên', 'TT002'),
('07795', 'Phường Nếnh', 'TT002'),
('07798', 'Phường Vân Hà', 'TT002'),
('07822', 'Xã Hoàng Vân', 'TT002'),
('07840', 'Phường Hiệp Hòa', 'TT002'),
('07864', 'Xã Hợp Thịnh', 'TT002'),
('07870', 'Xã Xuân Cẩm', 'TT002'),
('07894', 'Phường Nông Trang', 'TT024'),
('07900', 'Phường Việt Trì', 'TT024'),
('07909', 'Phường Thanh Miếu', 'TT024'),
('07918', 'Phường Vân Phú', 'TT024'),
('07942', 'Phường Phú Thọ', 'TT024'),
('07948', 'Phường Âu Cơ', 'TT024'),
('07954', 'Phường Phong Châu', 'TT024'),
('07969', 'Xã Đoan Hùng', 'TT024'),
('07996', 'Xã Bằng Luân', 'TT024'),
('07999', 'Xã Chí Đám', 'TT024'),
('08023', 'Xã Tây Cốc', 'TT024'),
('08038', 'Xã Chân Mộng', 'TT024'),
('08053', 'Xã Hạ Hoà', 'TT024'),
('08071', 'Xã Đan Thượng', 'TT024'),
('08110', 'Xã Hiền Lương', 'TT024'),
('08113', 'Xã Yên Kỳ', 'TT024'),
('08134', 'Xã Văn Lang', 'TT024'),
('08143', 'Xã Vĩnh Chân', 'TT024'),
('08152', 'Xã Thanh Ba', 'TT024'),
('08173', 'Xã Quảng Yên', 'TT024'),
('08203', 'Xã Hoàng Cương', 'TT024'),
('08209', 'Xã Đông Thành', 'TT024'),
('08218', 'Xã Chí Tiên', 'TT024'),
('08227', 'Xã Liên Minh', 'TT024'),
('08230', 'Xã Phù Ninh', 'TT024'),
('08236', 'Xã Phú Mỹ', 'TT024'),
('08245', 'Xã Trạm Thản', 'TT024'),
('08254', 'Xã Dân Chủ', 'TT024'),
('08275', 'Xã Bình Phú', 'TT024'),
('08290', 'Xã Yên Lập', 'TT024'),
('08296', 'Xã Sơn Lương', 'TT024'),
('08305', 'Xã Xuân Viên', 'TT024'),
('08311', 'Xã Trung Sơn', 'TT024'),
('08323', 'Xã Thượng Long', 'TT024'),
('08338', 'Xã Minh Hoà', 'TT024'),
('08341', 'Xã Cẩm Khê', 'TT024'),
('08344', 'Xã Tiên Lương', 'TT024'),
('08377', 'Xã Vân Bán', 'TT024'),
('08398', 'Xã Phú Khê', 'TT024'),
('08416', 'Xã Hùng Việt', 'TT024'),
('08431', 'Xã Đồng Lương', 'TT024'),
('08434', 'Xã Tam Nông', 'TT024'),
('08443', 'Xã Hiền Quan', 'TT024'),
('08467', 'Xã Vạn Xuân', 'TT024'),
('08479', 'Xã Thọ Văn', 'TT024'),
('08494', 'Xã Lâm Thao', 'TT024'),
('08500', 'Xã Xuân Lũng', 'TT024'),
('08515', 'Xã Hy Cương', 'TT024'),
('08521', 'Xã Phùng Nguyên', 'TT024'),
('08527', 'Xã Bản Nguyên', 'TT024'),
('08542', 'Xã Thanh Sơn', 'TT024'),
('08545', 'Xã Thu Cúc', 'TT024'),
('08560', 'Xã Lai Đồng', 'TT024'),
('08566', 'Xã Tân Sơn', 'TT024'),
('08584', 'Xã Võ Miếu', 'TT024'),
('08590', 'Xã Xuân Đài', 'TT024'),
('08593', 'Xã Minh Đài', 'TT024'),
('08611', 'Xã Văn Miếu', 'TT024'),
('08614', 'Xã Cự Đồng', 'TT024'),
('08620', 'Xã Long Cốc', 'TT024'),
('08632', 'Xã Hương Cần', 'TT024'),
('08635', 'Xã Khả Cửu', 'TT024'),
('08656', 'Xã Yên Sơn', 'TT024'),
('08662', 'Xã Đào Xá', 'TT024'),
('08674', 'Xã Thanh Thuỷ', 'TT024'),
('08686', 'Xã Tu Vũ', 'TT024'),
('08707', 'Phường Vĩnh Yên', 'TT024'),
('08716', 'Phường Vĩnh Phúc', 'TT024'),
('08740', 'Phường Phúc Yên', 'TT024'),
('08746', 'Phường Xuân Hoà', 'TT024'),
('08761', 'Xã Lập Thạch', 'TT024'),
('08770', 'Xã Hợp Lý', 'TT024'),
('08773', 'Xã Yên Lãng', 'TT024'),
('08782', 'Xã Hải Lựu', 'TT024'),
('08788', 'Xã Thái Hoà', 'TT024'),
('08812', 'Xã Liên Hoà', 'TT024'),
('08824', 'Xã Tam Sơn', 'TT024'),
('08842', 'Xã Tiên Lữ', 'TT024'),
('08848', 'Xã Sông Lô', 'TT024'),
('08866', 'Xã Sơn Đông', 'TT024'),
('08869', 'Xã Tam Dương', 'TT024'),
('08872', 'Xã Tam Dương Bắc', 'TT024'),
('08896', 'Xã Hoàng An', 'TT024'),
('08905', 'Xã Hội Thịnh', 'TT024'),
('08911', 'Xã Tam Đảo', 'TT024'),
('08914', 'Xã Đạo Trù', 'TT024'),
('08923', 'Xã Đại Đình', 'TT024'),
('08935', 'Xã Bình Nguyên', 'TT024'),
('08944', 'Xã Bình Tuyền', 'TT024'),
('08950', 'Xã Bình Xuyên', 'TT024'),
('08971', 'Xã Xuân Lãng', 'TT024'),
('08974', 'Xã Quang Minh', 'TT012'),
('08980', 'Xã Yên Lãng', 'TT012'),
('08995', 'Xã Tiến Thắng', 'TT012'),
('09022', 'Xã Mê Linh', 'TT012'),
('09025', 'Xã Yên Lạc', 'TT024'),
('09040', 'Xã Tề Lỗ', 'TT024'),
('09043', 'Xã Tam Hồng', 'TT024'),
('09052', 'Xã Nguyệt Đức', 'TT024'),
('09064', 'Xã Liên Châu', 'TT024'),
('09076', 'Xã Vĩnh Tường', 'TT024'),
('09079', 'Xã Vĩnh An', 'TT024'),
('09100', 'Xã Vĩnh Hưng', 'TT024'),
('09106', 'Xã Vĩnh Thành', 'TT024'),
('09112', 'Xã Thổ Tang', 'TT024'),
('09154', 'Xã Vĩnh Phú', 'TT024'),
('09169', 'Phường Vũ Ninh', 'TT002'),
('09187', 'Phường Kinh Bắc', 'TT002'),
('09190', 'Phường Võ Cường', 'TT002'),
('09193', 'Phường Yên Phong', 'TT002'),
('09202', 'Xã Tam Giang', 'TT002'),
('09205', 'Xã Yên Trung', 'TT002'),
('09208', 'Xã Tam Đa', 'TT002'),
('09238', 'Xã Văn Môn', 'TT002'),
('09247', 'Phường Quế Võ', 'TT002'),
('09253', 'Phường Nhân Hòa', 'TT002'),
('09265', 'Phường Phương Liễu', 'TT002'),
('09286', 'Phường Nam Sơn', 'TT002'),
('09292', 'Phường Phù Lãng', 'TT002'),
('09295', 'Phường Bồng Lai', 'TT002'),
('09301', 'Phường Đào Viên', 'TT002'),
('09313', 'Phường Chi Lăng', 'TT002'),
('09319', 'Phường Tiên Du', 'TT002'),
('09325', 'Phường Hạp Lĩnh', 'TT002'),
('09334', 'Xã Liên Bão', 'TT002'),
('09340', 'Xã Đại Đồng', 'TT002'),
('09343', 'Xã Tân Chi', 'TT002'),
('09349', 'Xã Phật Tích', 'TT002'),
('09367', 'Phường Từ Sơn', 'TT002'),
('09370', 'Phường Tam Sơn', 'TT002'),
('09379', 'Phường Phù Khê', 'TT002'),
('09385', 'Phường Đồng Nguyên', 'TT002'),
('09400', 'Phường Thuận Thành', 'TT002'),
('09409', 'Phường Mão Điền', 'TT002'),
('09427', 'Phường Trí Quả', 'TT002'),
('09430', 'Phường Trạm Lộ', 'TT002'),
('09433', 'Phường Song Liễu', 'TT002'),
('09445', 'Phường Ninh Xá', 'TT002'),
('09454', 'Phường Gia Bình', 'TT002'),
('09466', 'Xã Cao Đức', 'TT002'),
('09469', 'Xã Đại Lai', 'TT002'),
('09475', 'Phường Nhân Thắng', 'TT002'),
('09487', 'Xã Đông Cứu', 'TT002'),
('09496', 'Phường Lương Tài', 'TT002'),
('09499', 'Xã Trung Kênh', 'TT002'),
('09523', 'Xã Trung Chính', 'TT002'),
('09529', 'Xã Lâm Thao', 'TT002'),
('09552', 'Phường Kiến Hưng', 'TT012'),
('09556', 'Phường Hà Đông', 'TT012'),
('09562', 'Phường Yên Nghĩa', 'TT012'),
('09568', 'Phường Phú Lương', 'TT012'),
('09574', 'Phường Sơn Tây', 'TT012'),
('09604', 'Phường Tùng Thiện', 'TT012'),
('09616', 'Xã Đoài Phương', 'TT012'),
('09619', 'Xã Quảng Oai', 'TT012'),
('09634', 'Xã Cổ Đô', 'TT012'),
('09661', 'Xã Minh Châu', 'TT012'),
('09664', 'Xã Vật Lại', 'TT012'),
('09676', 'Xã Bất Bạt', 'TT012'),
('09694', 'Xã Suối Hai', 'TT012'),
('09700', 'Xã Ba Vì', 'TT012'),
('09706', 'Xã Yên Bài', 'TT012'),
('09715', 'Xã Phúc Thọ', 'TT012'),
('09739', 'Xã Phúc Lộc', 'TT012'),
('09772', 'Xã Hát Môn', 'TT012'),
('09784', 'Xã Đan Phượng', 'TT012'),
('09787', 'Xã Liên Minh', 'TT012'),
('09817', 'Xã Ô Diên', 'TT012'),
('09832', 'Xã Hoài Đức', 'TT012'),
('09856', 'Xã Dương Hoà', 'TT012'),
('09871', 'Xã Sơn Đồng', 'TT012'),
('09877', 'Xã An Khánh', 'TT012'),
('09886', 'Phường Dương Nội', 'TT012'),
('09895', 'Xã Quốc Oai', 'TT012'),
('09910', 'Xã Kiều Phú', 'TT012'),
('09931', 'Xã Hưng Đạo', 'TT012'),
('09952', 'Xã Phú Cát', 'TT012'),
('09955', 'Xã Thạch Thất', 'TT012'),
('09982', 'Xã Hạ Bằng', 'TT012'),
('09988', 'Xã Hoà Lạc', 'TT012'),
('10003', 'Xã Tây Phương', 'TT012'),
('10015', 'Phường Chương Mỹ', 'TT012'),
('10030', 'Xã Phú Nghĩa', 'TT012'),
('10045', 'Xã Xuân Mai', 'TT012'),
('10072', 'Xã Quảng Bị', 'TT012'),
('10081', 'Xã Trần Phú', 'TT012'),
('10096', 'Xã Hoà Phú', 'TT012'),
('10114', 'Xã Thanh Oai', 'TT012'),
('10126', 'Xã Bình Minh', 'TT012'),
('10144', 'Xã Tam Hưng', 'TT012'),
('10180', 'Xã Dân Hoà', 'TT012'),
('10183', 'Xã Thường Tín', 'TT012'),
('10210', 'Xã Hồng Vân', 'TT012'),
('10231', 'Xã Thượng Phúc', 'TT012'),
('10237', 'Xã Chương Dương', 'TT012'),
('10273', 'Xã Phú Xuyên', 'TT012'),
('10279', 'Xã Phượng Dực', 'TT012'),
('10330', 'Xã Chuyên Mỹ', 'TT012'),
('10342', 'Xã Đại Xuyên', 'TT012'),
('10354', 'Xã Vân Đình', 'TT012'),
('10369', 'Xã Ứng Thiên', 'TT012'),
('10402', 'Xã Ứng Hoà', 'TT012'),
('10417', 'Xã Hoà Xá', 'TT012'),
('10441', 'Xã Mỹ Đức', 'TT012'),
('10459', 'Xã Phúc Sơn', 'TT012'),
('10465', 'Xã Hồng Sơn', 'TT012'),
('10489', 'Xã Hương Sơn', 'TT012'),
('10507', 'Phường Thành Đông', 'TT014'),
('10525', 'Phường Hải Dương', 'TT014'),
('10532', 'Phường Lê Thanh Nghị', 'TT014'),
('10537', 'Phường Tân Hưng', 'TT014'),
('10543', 'Phường Việt Hoà', 'TT014'),
('10546', 'Phường Chí Linh', 'TT014'),
('10549', 'Phường Chu Văn An', 'TT014'),
('10552', 'Phường Nguyễn Trãi', 'TT014'),
('10570', 'Phường Trần Hưng Đạo', 'TT014'),
('10573', 'Phường Trần Nhân Tông', 'TT014'),
('10603', 'Phường Lê Đại Hành', 'TT014'),
('10606', 'Xã Nam Sách', 'TT014'),
('10615', 'Xã Hợp Tiến', 'TT014'),
('10633', 'Xã Trần Phú', 'TT014'),
('10642', 'Xã Thái Tân', 'TT014'),
('10645', 'Xã An Phú', 'TT014'),
('10660', 'Phường Ái Quốc', 'TT014'),
('10675', 'Phường Kinh Môn', 'TT014'),
('10678', 'Phường Bắc An Phụ', 'TT014'),
('10705', 'Xã Nam An Phụ', 'TT014'),
('10714', 'Phường Nhị Chiểu', 'TT014'),
('10726', 'Phường Phạm Sư Mạnh', 'TT014'),
('10729', 'Phường Trần Liễu', 'TT014'),
('10744', 'Phường Nguyễn Đại Năng', 'TT014'),
('10750', 'Xã Phú Thái', 'TT014'),
('10756', 'Xã Lai Khê', 'TT014'),
('10792', 'Xã An Thành', 'TT014'),
('10804', 'Xã Kim Thành', 'TT014'),
('10813', 'Xã Thanh Hà', 'TT014'),
('10816', 'Xã Hà Bắc', 'TT014'),
('10837', 'Phường Nam Đồng', 'TT014'),
('10843', 'Xã Hà Nam', 'TT014'),
('10846', 'Xã Hà Tây', 'TT014'),
('10882', 'Xã Hà Đông', 'TT014'),
('10888', 'Xã Cẩm Giang', 'TT014'),
('10891', 'Phường Tứ Minh', 'TT014'),
('10903', 'Xã Cẩm Giàng', 'TT014'),
('10909', 'Xã Tuệ Tĩnh', 'TT014'),
('10930', 'Xã Mao Điền', 'TT014'),
('10945', 'Xã Kẻ Sặt', 'TT014'),
('10966', 'Xã Bình Giang', 'TT014'),
('10972', 'Xã Đường An', 'TT014'),
('10993', 'Xã Thượng Hồng', 'TT014'),
('10999', 'Xã Gia Lộc', 'TT014'),
('11002', 'Phường Thạch Khôi', 'TT014'),
('11020', 'Xã Yết Kiêu', 'TT014'),
('11050', 'Xã Gia Phúc', 'TT014'),
('11065', 'Xã Trường Tân', 'TT014'),
('11074', 'Xã Tứ Kỳ', 'TT014'),
('11086', 'Xã Đại Sơn', 'TT014'),
('11113', 'Xã Tân Kỳ', 'TT014'),
('11131', 'Xã Chí Minh', 'TT014'),
('11140', 'Xã Lạc Phượng', 'TT014'),
('11146', 'Xã Nguyên Giáp', 'TT014'),
('11164', 'Xã Vĩnh Lại', 'TT014'),
('11167', 'Xã Tân An', 'TT014'),
('11203', 'Xã Ninh Giang', 'TT014'),
('11218', 'Xã Hồng Châu', 'TT014'),
('11224', 'Xã Khúc Thừa Dụ', 'TT014'),
('11239', 'Xã Thanh Miện', 'TT014'),
('11242', 'Xã Nguyễn Lương Bằng', 'TT014'),
('11254', 'Xã Bắc Thanh Miện', 'TT014'),
('11257', 'Xã Hải Hưng', 'TT014'),
('11284', 'Xã Nam Thanh Miện', 'TT014'),
('11311', 'Phường Hồng Bàng', 'TT014'),
('11329', 'Phường Ngô Quyền', 'TT014'),
('11359', 'Phường Gia Viên', 'TT014'),
('11383', 'Phường Lê Chân', 'TT014'),
('11407', 'Phường An Biên', 'TT014'),
('11411', 'Phường Đông Hải', 'TT014'),
('11413', 'Phường Hải An', 'TT014'),
('11443', 'Phường Kiến An', 'TT014'),
('11446', 'Phường Phù Liễn', 'TT014'),
('11455', 'Phường Đồ Sơn', 'TT014'),
('11473', 'Phường Bạch Đằng', 'TT014'),
('11488', 'Phường Lưu Kiếm', 'TT014'),
('11503', 'Xã Việt Khê', 'TT014'),
('11506', 'Phường Lê Ích Mộc', 'TT014'),
('11533', 'Phường Hoà Bình', 'TT014'),
('11542', 'Phường Nam Triệu', 'TT014'),
('11557', 'Phường Thiên Hương', 'TT014'),
('11560', 'Phường Thuỷ Nguyên', 'TT014'),
('11581', 'Phường An Dương', 'TT014'),
('11593', 'Phường An Phong', 'TT014'),
('11602', 'Phường Hồng An', 'TT014'),
('11617', 'Phường An Hải', 'TT014'),
('11629', 'Xã An Lão', 'TT014'),
('11635', 'Xã An Trường', 'TT014'),
('11647', 'Xã An Quang', 'TT014'),
('11668', 'Xã An Khánh', 'TT014'),
('11674', 'Xã An Hưng', 'TT014'),
('11680', 'Xã Kiến Thuỵ', 'TT014'),
('11689', 'Phường Hưng Đạo', 'TT014'),
('11692', 'Phường Dương Kinh', 'TT014'),
('11713', 'Xã Nghi Dương', 'TT014'),
('11725', 'Xã Kiến Minh', 'TT014'),
('11728', 'Xã Kiến Hưng', 'TT014'),
('11737', 'Phường Nam Đồ Sơn', 'TT014'),
('11749', 'Xã Kiến Hải', 'TT014'),
('11755', 'Xã Tiên Lãng', 'TT014'),
('11761', 'Xã Quyết Thắng', 'TT014'),
('11779', 'Xã Tân Minh', 'TT014'),
('11791', 'Xã Tiên Minh', 'TT014'),
('11806', 'Xã Chấn Hưng', 'TT014'),
('11809', 'Xã Hùng Thắng', 'TT014'),
('11824', 'Xã Vĩnh Bảo', 'TT014'),
('11836', 'Xã Vĩnh Thịnh', 'TT014'),
('11842', 'Xã Vĩnh Thuận', 'TT014'),
('11848', 'Xã Vĩnh Hoà', 'TT014'),
('11875', 'Xã Vĩnh Hải', 'TT014'),
('11887', 'Xã Vĩnh Am', 'TT014'),
('11911', 'Xã Nguyễn Bỉnh Khiêm', 'TT014'),
('11914', 'Đặc khu Cát Hải', 'TT014'),
('11948', 'Đặc khu Bạch Long Vĩ', 'TT014'),
('11953', 'Phường Phố Hiến', 'TT016'),
('11977', 'Xã Tân Hưng', 'TT016'),
('11980', 'Phường Hồng Châu', 'TT016'),
('11983', 'Phường Sơn Nam', 'TT016'),
('11992', 'Xã Lạc Đạo', 'TT016'),
('11995', 'Xã Đại Đồng', 'TT016'),
('12004', 'Xã Như Quỳnh', 'TT016'),
('12019', 'Xã Văn Giang', 'TT016'),
('12025', 'Xã Phụng Công', 'TT016'),
('12031', 'Xã Nghĩa Trụ', 'TT016'),
('12049', 'Xã Mễ Sở', 'TT016'),
('12064', 'Xã Nguyễn Văn Linh', 'TT016'),
('12070', 'Xã Hoàn Long', 'TT016'),
('12073', 'Xã Yên Mỹ', 'TT016'),
('12091', 'Xã Việt Yên', 'TT016'),
('12103', 'Phường Mỹ Hào', 'TT016'),
('12127', 'Phường Thượng Hồng', 'TT016'),
('12133', 'Phường Đường Hào', 'TT016'),
('12142', 'Xã Ân Thi', 'TT016'),
('12148', 'Xã Phạm Ngũ Lão', 'TT016'),
('12166', 'Xã Xuân Trúc', 'TT016'),
('12184', 'Xã Nguyễn Trãi', 'TT016'),
('12196', 'Xã Hồng Quang', 'TT016'),
('12205', 'Xã Khoái Châu', 'TT016'),
('12223', 'Xã Triệu Việt Vương', 'TT016'),
('12238', 'Xã Việt Tiến', 'TT016'),
('12247', 'Xã Châu Ninh', 'TT016'),
('12271', 'Xã Chí Minh', 'TT016'),
('12280', 'Xã Lương Bằng', 'TT016'),
('12286', 'Xã Nghĩa Dân', 'TT016'),
('12313', 'Xã Đức Hợp', 'TT016'),
('12322', 'Xã Hiệp Cường', 'TT016'),
('12337', 'Xã Hoàng Hoa Thám', 'TT016'),
('12361', 'Xã Tiên Hoa', 'TT016'),
('12364', 'Xã Tiên Lữ', 'TT016'),
('12391', 'Xã Quang Hưng', 'TT016'),
('12406', 'Xã Đoàn Đào', 'TT016'),
('12424', 'Xã Tiên Tiến', 'TT016'),
('12427', 'Xã Tống Trân', 'TT016'),
('12452', 'Phường Trần Hưng Đạo', 'TT016'),
('12454', 'Phường Trần Lãm', 'TT016'),
('12466', 'Phường Vũ Phúc', 'TT016'),
('12472', 'Xã Quỳnh Phụ', 'TT016'),
('12499', 'Xã A Sào', 'TT016'),
('12511', 'Xã Minh Thọ', 'TT016'),
('12517', 'Xã Ngọc Lâm', 'TT016'),
('12523', 'Xã Phụ Dực', 'TT016'),
('12526', 'Xã Đồng Bằng', 'TT016'),
('12532', 'Xã Nguyễn Du', 'TT016'),
('12577', 'Xã Quỳnh An', 'TT016'),
('12583', 'Xã Tân Tiến', 'TT016'),
('12586', 'Xã Hưng Hà', 'TT016'),
('12595', 'Xã Ngự Thiên', 'TT016'),
('12613', 'Xã Long Hưng', 'TT016'),
('12619', 'Xã Diên Hà', 'TT016'),
('12631', 'Xã Thần Khê', 'TT016'),
('12634', 'Xã Tiên La', 'TT016'),
('12676', 'Xã Lê Quý Đôn', 'TT016'),
('12685', 'Xã Hồng Minh', 'TT016'),
('12688', 'Xã Đông Hưng', 'TT016'),
('12694', 'Xã Bắc Đông Hưng', 'TT016'),
('12700', 'Xã Bắc Tiên Hưng', 'TT016'),
('12736', 'Xã Đông Tiên Hưng', 'TT016'),
('12745', 'Xã Bắc Đông Quan', 'TT016'),
('12754', 'Xã Tiên Hưng', 'TT016'),
('12763', 'Xã Nam Tiên Hưng', 'TT016'),
('12775', 'Xã Nam Đông Hưng', 'TT016'),
('12793', 'Xã Đông Quan', 'TT016'),
('12817', 'Phường Trà Lý', 'TT016'),
('12826', 'Xã Thái Thuỵ', 'TT016'),
('12850', 'Xã Tây Thuỵ Anh', 'TT016'),
('12859', 'Xã Bắc Thuỵ Anh', 'TT016'),
('12862', 'Xã Đông Thuỵ Anh', 'TT016'),
('12865', 'Xã Thuỵ Anh', 'TT016'),
('12904', 'Xã Nam Thuỵ Anh', 'TT016'),
('12916', 'Xã Bắc Thái Ninh', 'TT016'),
('12919', 'Xã Tây Thái Ninh', 'TT016'),
('12922', 'Xã Thái Ninh', 'TT016'),
('12943', 'Xã Đông Thái Ninh', 'TT016'),
('12961', 'Xã Nam Thái Ninh', 'TT016'),
('12970', 'Xã Tiền Hải', 'TT016'),
('12988', 'Xã Đông Tiền Hải', 'TT016'),
('13003', 'Xã Đồng Châu', 'TT016'),
('13021', 'Xã Ái Quốc', 'TT016'),
('13039', 'Xã Tây Tiền Hải', 'TT016'),
('13057', 'Xã Nam Cường', 'TT016'),
('13063', 'Xã Nam Tiền Hải', 'TT016'),
('13066', 'Xã Hưng Phú', 'TT016'),
('13075', 'Xã Kiến Xương', 'TT016'),
('13093', 'Xã Trà Giang', 'TT016'),
('13096', 'Xã Bình Nguyên', 'TT016'),
('13120', 'Xã Lê Lợi', 'TT016'),
('13132', 'Xã Quang Lịch', 'TT016'),
('13141', 'Xã Vũ Quý', 'TT016'),
('13159', 'Xã Hồng Vũ', 'TT016'),
('13183', 'Xã Bình Thanh', 'TT016'),
('13186', 'Xã Bình Định', 'TT016'),
('13192', 'Xã Vũ Thư', 'TT016'),
('13219', 'Xã Vạn Xuân', 'TT016'),
('13222', 'Xã Thư Trì', 'TT016'),
('13225', 'Phường Thái Bình', 'TT016'),
('13246', 'Xã Tân Thuận', 'TT016'),
('13264', 'Xã Thư Vũ', 'TT016'),
('13279', 'Xã Vũ Tiên', 'TT016'),
('13285', 'Phường Phủ Lý', 'TT023'),
('13291', 'Phường Phù Vân', 'TT023'),
('13318', 'Phường Châu Sơn', 'TT023'),
('13324', 'Phường Duy Tiên', 'TT023'),
('13330', 'Phường Duy Tân', 'TT023'),
('13336', 'Phường Duy Hà', 'TT023'),
('13348', 'Phường Đồng Văn', 'TT023'),
('13363', 'Phường Tiên Sơn', 'TT023'),
('13366', 'Phường Hà Nam', 'TT023'),
('13384', 'Phường Kim Bảng', 'TT023'),
('13393', 'Phường Lê Hồ', 'TT023'),
('13396', 'Phường Nguyễn Úy', 'TT023'),
('13402', 'Phường Kim Thanh', 'TT023'),
('13420', 'Phường Tam Chúc', 'TT023'),
('13435', 'Phường Lý Thường Kiệt', 'TT023'),
('13444', 'Phường Liêm Tuyền', 'TT023'),
('13456', 'Xã Liêm Hà', 'TT023'),
('13474', 'Xã Tân Thanh', 'TT023'),
('13483', 'Xã Thanh Bình', 'TT023'),
('13489', 'Xã Thanh Lâm', 'TT023'),
('13495', 'Xã Thanh Liêm', 'TT023'),
('13501', 'Xã Bình Mỹ', 'TT023'),
('13504', 'Xã Bình Lục', 'TT023'),
('13531', 'Xã Bình Giang', 'TT023'),
('13540', 'Xã Bình An', 'TT023'),
('13558', 'Xã Bình Sơn', 'TT023'),
('13573', 'Xã Lý Nhân', 'TT023'),
('13579', 'Xã Bắc Lý', 'TT023'),
('13591', 'Xã Nam Xang', 'TT023'),
('13594', 'Xã Trần Thương', 'TT023'),
('13597', 'Xã Vĩnh Trụ', 'TT023'),
('13609', 'Xã Nhân Hà', 'TT023'),
('13627', 'Xã Nam Lý', 'TT023'),
('13669', 'Phường Nam Định', 'TT023'),
('13684', 'Phường Thiên Trường', 'TT023'),
('13693', 'Phường Đông A', 'TT023'),
('13699', 'Phường Thành Nam', 'TT023'),
('13708', 'Phường Mỹ Lộc', 'TT023'),
('13741', 'Xã Vụ Bản', 'TT023'),
('13750', 'Xã Minh Tân', 'TT023'),
('13753', 'Xã Hiển Khánh', 'TT023'),
('13777', 'Phường Trường Thi', 'TT023'),
('13786', 'Xã Liên Minh', 'TT023'),
('13795', 'Xã Ý Yên', 'TT023'),
('13807', 'Xã Tân Minh', 'TT023'),
('13822', 'Xã Phong Doanh', 'TT023'),
('13834', 'Xã Vũ Dương', 'TT023'),
('13864', 'Xã Vạn Thắng', 'TT023'),
('13870', 'Xã Yên Cường', 'TT023'),
('13879', 'Xã Yên Đồng', 'TT023'),
('13891', 'Xã Nghĩa Hưng', 'TT023'),
('13894', 'Xã Rạng Đông', 'TT023'),
('13900', 'Xã Đồng Thịnh', 'TT023'),
('13918', 'Xã Nghĩa Sơn', 'TT023'),
('13927', 'Xã Hồng Phong', 'TT023'),
('13939', 'Xã Quỹ Nhất', 'TT023'),
('13957', 'Xã Nghĩa Lâm', 'TT023'),
('13966', 'Xã Nam Trực', 'TT023'),
('13972', 'Phường Vị Khê', 'TT023'),
('13984', 'Phường Hồng Quang', 'TT023'),
('13987', 'Xã Nam Hồng', 'TT023'),
('14005', 'Xã Nam Ninh', 'TT023'),
('14011', 'Xã Nam Minh', 'TT023'),
('14014', 'Xã Nam Đồng', 'TT023'),
('14026', 'Xã Cổ Lễ', 'TT023'),
('14038', 'Xã Ninh Giang', 'TT023'),
('14053', 'Xã Trực Ninh', 'TT023'),
('14056', 'Xã Cát Thành', 'TT023'),
('14062', 'Xã Quang Hưng', 'TT023'),
('14071', 'Xã Minh Thái', 'TT023'),
('14077', 'Xã Ninh Cường', 'TT023'),
('14089', 'Xã Xuân Trường', 'TT023'),
('14095', 'Xã Xuân Hồng', 'TT023'),
('14104', 'Xã Xuân Giang', 'TT023'),
('14122', 'Xã Xuân Hưng', 'TT023'),
('14161', 'Xã Giao Minh', 'TT023'),
('14167', 'Xã Giao Thuỷ', 'TT023'),
('14179', 'Xã Giao Hưng', 'TT023'),
('14182', 'Xã Giao Hoà', 'TT023'),
('14194', 'Xã Giao Bình', 'TT023'),
('14203', 'Xã Giao Phúc', 'TT023'),
('14212', 'Xã Giao Ninh', 'TT023'),
('14215', 'Xã Hải Hậu', 'TT023'),
('14218', 'Xã Hải Tiến', 'TT023'),
('14221', 'Xã Hải Thịnh', 'TT023'),
('14236', 'Xã Hải Anh', 'TT023'),
('14248', 'Xã Hải Hưng', 'TT023'),
('14281', 'Xã Hải An', 'TT023'),
('14287', 'Xã Hải Quang', 'TT023'),
('14308', 'Xã Hải Xuân', 'TT023'),
('14329', 'Phường Hoa Lư', 'TT023'),
('14359', 'Phường Nam Hoa Lư', 'TT023'),
('14362', 'Phường Tam Điệp', 'TT023'),
('14365', 'Phường Trung Sơn', 'TT023'),
('14371', 'Phường Yên Sơn', 'TT023'),
('14389', 'Xã Gia Lâm', 'TT023'),
('14401', 'Xã Gia Tường', 'TT023'),
('14404', 'Xã Cúc Phương', 'TT023'),
('14407', 'Xã Phú Sơn', 'TT023'),
('14428', 'Xã Nho Quan', 'TT023'),
('14434', 'Xã Thanh Sơn', 'TT023'),
('14452', 'Xã Quỳnh Lưu', 'TT023'),
('14458', 'Xã Phú Long', 'TT023'),
('14464', 'Xã Gia Viễn', 'TT023'),
('14482', 'Xã Gia Hưng', 'TT023'),
('14488', 'Xã Gia Vân', 'TT023'),
('14494', 'Xã Gia Trấn', 'TT023'),
('14500', 'Xã Đại Hoàng', 'TT023'),
('14524', 'Xã Gia Phong', 'TT023'),
('14533', 'Phường Tây Hoa Lư', 'TT023'),
('14560', 'Xã Yên Khánh', 'TT023'),
('14563', 'Xã Khánh Thiện', 'TT023'),
('14566', 'Phường Đông Hoa Lư', 'TT023'),
('14608', 'Xã Khánh Trung', 'TT023'),
('14611', 'Xã Khánh Nhạc', 'TT023'),
('14614', 'Xã Khánh Hội', 'TT023'),
('14620', 'Xã Phát Diệm', 'TT023'),
('14623', 'Xã Bình Minh', 'TT023'),
('14638', 'Xã Kim Sơn', 'TT023'),
('14647', 'Xã Quang Thiện', 'TT023'),
('14653', 'Xã Chất Bình', 'TT023'),
('14674', 'Xã Lai Thành', 'TT023'),
('14677', 'Xã Định Hoá', 'TT023'),
('14698', 'Xã Kim Đông', 'TT023'),
('14701', 'Xã Yên Mô', 'TT023'),
('14725', 'Phường Yên Thắng', 'TT023'),
('14728', 'Xã Yên Từ', 'TT023'),
('14743', 'Xã Yên Mạc', 'TT023'),
('14746', 'Xã Đồng Thái', 'TT023'),
('14758', 'Phường Hàm Rồng', 'TT031'),
('14797', 'Phường Hạc Thành', 'TT031'),
('14812', 'Phường Bỉm Sơn', 'TT031'),
('14818', 'Phường Quang Trung', 'TT031'),
('14845', 'Xã Mường Lát', 'TT031'),
('14848', 'Xã Tam Chung', 'TT031'),
('14854', 'Xã Mường Lý', 'TT031'),
('14857', 'Xã Trung Lý', 'TT031'),
('14860', 'Xã Quang Chiểu', 'TT031'),
('14863', 'Xã Pù Nhi', 'TT031'),
('14864', 'Xã Nhi Sơn', 'TT031'),
('14866', 'Xã Mường Chanh', 'TT031'),
('14869', 'Xã Hồi Xuân', 'TT031'),
('14872', 'Xã Trung Thành', 'TT031'),
('14875', 'Xã Trung Sơn', 'TT031'),
('14878', 'Xã Phú Lệ', 'TT031'),
('14890', 'Xã Phú Xuân', 'TT031'),
('14896', 'Xã Hiền Kiệt', 'TT031'),
('14902', 'Xã Nam Xuân', 'TT031'),
('14908', 'Xã Thiên Phủ', 'TT031'),
('14923', 'Xã Bá Thước', 'TT031'),
('14932', 'Xã Điền Quang', 'TT031'),
('14950', 'Xã Điền Lư', 'TT031'),
('14953', 'Xã Quý Lương', 'TT031'),
('14956', 'Xã Pù Luông', 'TT031'),
('14959', 'Xã Cổ Lũng', 'TT031'),
('14974', 'Xã Văn Nho', 'TT031'),
('14980', 'Xã Thiết Ống', 'TT031'),
('15001', 'Xã Trung Hạ', 'TT031'),
('15007', 'Xã Tam Thanh', 'TT031'),
('15010', 'Xã Sơn Thuỷ', 'TT031'),
('15013', 'Xã Na Mèo', 'TT031'),
('15016', 'Xã Quan Sơn', 'TT031'),
('15019', 'Xã Tam Lư', 'TT031'),
('15022', 'Xã Sơn Điện', 'TT031'),
('15025', 'Xã Mường Mìn', 'TT031'),
('15031', 'Xã Yên Khương', 'TT031'),
('15034', 'Xã Yên Thắng', 'TT031'),
('15043', 'Xã Giao An', 'TT031'),
('15049', 'Xã Văn Phú', 'TT031'),
('15055', 'Xã Linh Sơn', 'TT031'),
('15058', 'Xã Đồng Lương', 'TT031'),
('15061', 'Xã Ngọc Lặc', 'TT031'),
('15085', 'Xã Thạch Lập', 'TT031'),
('15091', 'Xã Ngọc Liên', 'TT031'),
('15106', 'Xã Nguyệt Ấn', 'TT031'),
('15112', 'Xã Kiên Thọ', 'TT031'),
('15124', 'Xã Minh Sơn', 'TT031'),
('15127', 'Xã Cẩm Thuỷ', 'TT031'),
('15142', 'Xã Cẩm Thạch', 'TT031'),
('15148', 'Xã Cẩm Tú', 'TT031'),
('15163', 'Xã Cẩm Vân', 'TT031'),
('15178', 'Xã Cẩm Tân', 'TT031'),
('15187', 'Xã Kim Tân', 'TT031'),
('15190', 'Xã Vân Du', 'TT031'),
('15199', 'Xã Thạch Quảng', 'TT031'),
('15211', 'Xã Thạch Bình', 'TT031'),
('15229', 'Xã Thành Vinh', 'TT031'),
('15250', 'Xã Ngọc Trạo', 'TT031'),
('15271', 'Xã Hà Trung', 'TT031'),
('15274', 'Xã Hà Long', 'TT031'),
('15286', 'Xã Hoạt Giang', 'TT031'),
('15298', 'Xã Lĩnh Toại', 'TT031'),
('15316', 'Xã Tống Sơn', 'TT031'),
('15349', 'Xã Vĩnh Lộc', 'TT031'),
('15361', 'Xã Tây Đô', 'TT031'),
('15382', 'Xã Biện Thượng', 'TT031'),
('15409', 'Xã Yên Phú', 'TT031'),
('15412', 'Xã Quý Lộc', 'TT031'),
('15421', 'Xã Yên Trường', 'TT031'),
('15442', 'Xã Yên Ninh', 'TT031'),
('15448', 'Xã Định Hoà', 'TT031'),
('15457', 'Xã Định Tân', 'TT031'),
('15469', 'Xã Yên Định', 'TT031'),
('15499', 'Xã Thọ Xuân', 'TT031'),
('15505', 'Xã Thọ Long', 'TT031'),
('15520', 'Xã Xuân Hoà', 'TT031'),
('15544', 'Xã Lam Sơn', 'TT031'),
('15553', 'Xã Sao Vàng', 'TT031'),
('15568', 'Xã Thọ Lập', 'TT031'),
('15574', 'Xã Xuân Tín', 'TT031'),
('15592', 'Xã Xuân Lập', 'TT031'),
('15607', 'Xã Bát Mọt', 'TT031'),
('15610', 'Xã Yên Nhân', 'TT031'),
('15622', 'Xã Vạn Xuân', 'TT031'),
('15628', 'Xã Lương Sơn', 'TT031'),
('15634', 'Xã Luận Thành', 'TT031'),
('15643', 'Xã Thắng Lộc', 'TT031'),
('15646', 'Xã Thường Xuân', 'TT031'),
('15658', 'Xã Xuân Chinh', 'TT031');
INSERT INTO `xa_phuong` (`ma_xa_phuong`, `ten_xa_phuong`, `ma_tinh_thanh`) VALUES
('15661', 'Xã Tân Thành', 'TT031'),
('15664', 'Xã Triệu Sơn', 'TT031'),
('15667', 'Xã Thọ Bình', 'TT031'),
('15682', 'Xã Hợp Tiến', 'TT031'),
('15715', 'Xã Tân Ninh', 'TT031'),
('15724', 'Xã Đồng Tiến', 'TT031'),
('15754', 'Xã Thọ Ngọc', 'TT031'),
('15763', 'Xã Thọ Phú', 'TT031'),
('15766', 'Xã An Nông', 'TT031'),
('15772', 'Xã Thiệu Hoá', 'TT031'),
('15778', 'Xã Thiệu Tiến', 'TT031'),
('15796', 'Xã Thiệu Quang', 'TT031'),
('15820', 'Xã Thiệu Toán', 'TT031'),
('15835', 'Xã Thiệu Trung', 'TT031'),
('15853', 'Phường Đông Tiến', 'TT031'),
('15865', 'Xã Hoằng Hoá', 'TT031'),
('15880', 'Xã Hoằng Giang', 'TT031'),
('15889', 'Xã Hoằng Phú', 'TT031'),
('15910', 'Xã Hoằng Sơn', 'TT031'),
('15925', 'Phường Nguyệt Viên', 'TT031'),
('15961', 'Xã Hoằng Lộc', 'TT031'),
('15976', 'Xã Hoằng Châu', 'TT031'),
('15991', 'Xã Hoằng Tiến', 'TT031'),
('16000', 'Xã Hoằng Thanh', 'TT031'),
('16012', 'Xã Hậu Lộc', 'TT031'),
('16021', 'Xã Triệu Lộc', 'TT031'),
('16033', 'Xã Đông Thành', 'TT031'),
('16072', 'Xã Hoa Lộc', 'TT031'),
('16078', 'Xã Vạn Lộc', 'TT031'),
('16093', 'Xã Nga Sơn', 'TT031'),
('16108', 'Xã Tân Tiến', 'TT031'),
('16114', 'Xã Nga Thắng', 'TT031'),
('16138', 'Xã Hồ Vương', 'TT031'),
('16144', 'Xã Nga An', 'TT031'),
('16171', 'Xã Ba Đình', 'TT031'),
('16174', 'Xã Như Xuân', 'TT031'),
('16177', 'Xã Xuân Bình', 'TT031'),
('16186', 'Xã Hoá Quỳ', 'TT031'),
('16213', 'Xã Thanh Phong', 'TT031'),
('16222', 'Xã Thanh Quân', 'TT031'),
('16225', 'Xã Thượng Ninh', 'TT031'),
('16228', 'Xã Như Thanh', 'TT031'),
('16234', 'Xã Xuân Du', 'TT031'),
('16249', 'Xã Mậu Lâm', 'TT031'),
('16258', 'Xã Xuân Thái', 'TT031'),
('16264', 'Xã Yên Thọ', 'TT031'),
('16273', 'Xã Thanh Kỳ', 'TT031'),
('16279', 'Xã Nông Cống', 'TT031'),
('16297', 'Xã Trung Chính', 'TT031'),
('16309', 'Xã Thắng Lợi', 'TT031'),
('16342', 'Xã Thăng Bình', 'TT031'),
('16348', 'Xã Trường Văn', 'TT031'),
('16363', 'Xã Tượng Lĩnh', 'TT031'),
('16369', 'Xã Công Chính', 'TT031'),
('16378', 'Phường Đông Sơn', 'TT031'),
('16417', 'Phường Đông Quang', 'TT031'),
('16438', 'Xã Lưu Vệ', 'TT031'),
('16480', 'Xã Quảng Yên', 'TT031'),
('16489', 'Xã Quảng Chính', 'TT031'),
('16498', 'Xã Quảng Ngọc', 'TT031'),
('16516', 'Phường Nam Sầm Sơn', 'TT031'),
('16522', 'Phường Quảng Phú', 'TT031'),
('16531', 'Phường Sầm Sơn', 'TT031'),
('16540', 'Xã Quảng Ninh', 'TT031'),
('16543', 'Xã Quảng Bình', 'TT031'),
('16549', 'Xã Tiên Trang', 'TT031'),
('16561', 'Phường Tĩnh Gia', 'TT031'),
('16576', 'Phường Ngọc Sơn', 'TT031'),
('16591', 'Xã Các Sơn', 'TT031'),
('16594', 'Phường Tân Dân', 'TT031'),
('16597', 'Phường Hải Lĩnh', 'TT031'),
('16609', 'Phường Đào Duy Từ', 'TT031'),
('16624', 'Phường Trúc Lâm', 'TT031'),
('16636', 'Xã Trường Lâm', 'TT031'),
('16645', 'Phường Hải Bình', 'TT031'),
('16654', 'Phường Nghi Sơn', 'TT031'),
('16681', 'Phường Thành Vinh', 'TT022'),
('16690', 'Phường Trường Vinh', 'TT022'),
('16702', 'Phường Vinh Phú', 'TT022'),
('16708', 'Phường Vinh Lộc', 'TT022'),
('16732', 'Phường Cửa Lò', 'TT022'),
('16738', 'Xã Quế Phong', 'TT022'),
('16744', 'Xã Thông Thụ', 'TT022'),
('16750', 'Xã Tiền Phong', 'TT022'),
('16756', 'Xã Tri Lễ', 'TT022'),
('16774', 'Xã Mường Quàng', 'TT022'),
('16777', 'Xã Quỳ Châu', 'TT022'),
('16792', 'Xã Châu Tiến', 'TT022'),
('16801', 'Xã Hùng Chân', 'TT022'),
('16804', 'Xã Châu Bình', 'TT022'),
('16813', 'Xã Mường Xén', 'TT022'),
('16816', 'Xã Mỹ Lý', 'TT022'),
('16819', 'Xã Bắc Lý', 'TT022'),
('16822', 'Xã Keng Đu', 'TT022'),
('16828', 'Xã Huồi Tụ', 'TT022'),
('16831', 'Xã Mường Lống', 'TT022'),
('16834', 'Xã Na Loi', 'TT022'),
('16837', 'Xã Nậm Cắn', 'TT022'),
('16849', 'Xã Hữu Kiệm', 'TT022'),
('16855', 'Xã Chiêu Lưu', 'TT022'),
('16858', 'Xã Mường Típ', 'TT022'),
('16870', 'Xã Na Ngoi', 'TT022'),
('16876', 'Xã Tương Dương', 'TT022'),
('16882', 'Xã Nhôn Mai', 'TT022'),
('16885', 'Xã Hữu Khuông', 'TT022'),
('16903', 'Xã Nga My', 'TT022'),
('16906', 'Xã Lượng Minh', 'TT022'),
('16909', 'Xã Yên Hoà', 'TT022'),
('16912', 'Xã Yên Na', 'TT022'),
('16933', 'Xã Tam Quang', 'TT022'),
('16936', 'Xã Tam Thái', 'TT022'),
('16939', 'Phường Thái Hoà', 'TT022'),
('16941', 'Xã Nghĩa Đàn', 'TT022'),
('16951', 'Xã Nghĩa Lâm', 'TT022'),
('16969', 'Xã Nghĩa Thọ', 'TT022'),
('16972', 'Xã Nghĩa Hưng', 'TT022'),
('16975', 'Xã Nghĩa Mai', 'TT022'),
('17011', 'Phường Tây Hiếu', 'TT022'),
('17017', 'Xã Đông Hiếu', 'TT022'),
('17029', 'Xã Nghĩa Lộc', 'TT022'),
('17032', 'Xã Nghĩa Khánh', 'TT022'),
('17035', 'Xã Quỳ Hợp', 'TT022'),
('17044', 'Xã Châu Hồng', 'TT022'),
('17056', 'Xã Châu Lộc', 'TT022'),
('17059', 'Xã Tam Hợp', 'TT022'),
('17071', 'Xã Minh Hợp', 'TT022'),
('17077', 'Xã Mường Ham', 'TT022'),
('17089', 'Xã Mường Chọng', 'TT022'),
('17110', 'Phường Hoàng Mai', 'TT022'),
('17125', 'Phường Quỳnh Mai', 'TT022'),
('17128', 'Phường Tân Mai', 'TT022'),
('17143', 'Xã Quỳnh Văn', 'TT022'),
('17149', 'Xã Quỳnh Tam', 'TT022'),
('17170', 'Xã Quỳnh Sơn', 'TT022'),
('17176', 'Xã Quỳnh Anh', 'TT022'),
('17179', 'Xã Quỳnh Lưu', 'TT022'),
('17212', 'Xã Quỳnh Phú', 'TT022'),
('17224', 'Xã Quỳnh Thắng', 'TT022'),
('17230', 'Xã Bình Chuẩn', 'TT022'),
('17239', 'Xã Mậu Thạch', 'TT022'),
('17242', 'Xã Cam Phục', 'TT022'),
('17248', 'Xã Châu Khê', 'TT022'),
('17254', 'Xã Con Cuông', 'TT022'),
('17263', 'Xã Môn Sơn', 'TT022'),
('17266', 'Xã Tân Kỳ', 'TT022'),
('17272', 'Xã Tân Phú', 'TT022'),
('17278', 'Xã Giai Xuân', 'TT022'),
('17284', 'Xã Nghĩa Đồng', 'TT022'),
('17287', 'Xã Tiên Đồng', 'TT022'),
('17305', 'Xã Tân An', 'TT022'),
('17326', 'Xã Nghĩa Hành', 'TT022'),
('17329', 'Xã Anh Sơn', 'TT022'),
('17335', 'Xã Thành Bình Thọ', 'TT022'),
('17344', 'Xã Nhân Hoà', 'TT022'),
('17357', 'Xã Vĩnh Tường', 'TT022'),
('17365', 'Xã Anh Sơn Đông', 'TT022'),
('17380', 'Xã Yên Xuân', 'TT022'),
('17395', 'Xã Hùng Châu', 'TT022'),
('17416', 'Xã Đức Châu', 'TT022'),
('17419', 'Xã Hải Châu', 'TT022'),
('17443', 'Xã Quảng Châu', 'TT022'),
('17464', 'Xã Diễn Châu', 'TT022'),
('17476', 'Xã Minh Châu', 'TT022'),
('17479', 'Xã An Châu', 'TT022'),
('17488', 'Xã Tân Châu', 'TT022'),
('17506', 'Xã Yên Thành', 'TT022'),
('17515', 'Xã Bình Minh', 'TT022'),
('17521', 'Xã Quang Đồng', 'TT022'),
('17524', 'Xã Giai Lạc', 'TT022'),
('17530', 'Xã Đông Thành', 'TT022'),
('17560', 'Xã Vân Du', 'TT022'),
('17569', 'Xã Quan Thành', 'TT022'),
('17605', 'Xã Hợp Minh', 'TT022'),
('17611', 'Xã Vân Tụ', 'TT022'),
('17623', 'Xã Bạch Ngọc', 'TT022'),
('17641', 'Xã Lương Sơn', 'TT022'),
('17662', 'Xã Đô Lương', 'TT022'),
('17677', 'Xã Văn Hiến', 'TT022'),
('17689', 'Xã Thuần Trung', 'TT022'),
('17707', 'Xã Bạch Hà', 'TT022'),
('17713', 'Xã Đại Đồng', 'TT022'),
('17722', 'Xã Hạnh Lâm', 'TT022'),
('17728', 'Xã Cát Ngạn', 'TT022'),
('17743', 'Xã Tam Đồng', 'TT022'),
('17759', 'Xã Sơn Lâm', 'TT022'),
('17770', 'Xã Hoa Quân', 'TT022'),
('17779', 'Xã Xuân Lâm', 'TT022'),
('17791', 'Xã Kim Bảng', 'TT022'),
('17818', 'Xã Bích Hào', 'TT022'),
('17827', 'Xã Nghi Lộc', 'TT022'),
('17833', 'Xã Hải Lộc', 'TT022'),
('17842', 'Xã Thần Lĩnh', 'TT022'),
('17854', 'Xã Văn Kiều', 'TT022'),
('17857', 'Xã Phúc Lộc', 'TT022'),
('17866', 'Xã Trung Lộc', 'TT022'),
('17878', 'Xã Đông Lộc', 'TT022'),
('17920', 'Phường Vinh Hưng', 'TT022'),
('17935', 'Xã Nam Đàn', 'TT022'),
('17944', 'Xã Đại Huệ', 'TT022'),
('17950', 'Xã Vạn An', 'TT022'),
('17971', 'Xã Kim Liên', 'TT022'),
('17989', 'Xã Thiên Nhẫn', 'TT022'),
('18001', 'Xã Hưng Nguyên', 'TT022'),
('18007', 'Xã Yên Trung', 'TT022'),
('18028', 'Xã Hưng Nguyên Nam', 'TT022'),
('18040', 'Xã Lam Thành', 'TT022'),
('18073', 'Phường Thành Sen', 'TT013'),
('18100', 'Phường Trần Phú', 'TT013'),
('18115', 'Phường Bắc Hồng Lĩnh', 'TT013'),
('18118', 'Phường Nam Hồng Lĩnh', 'TT013'),
('18133', 'Xã Hương Sơn', 'TT013'),
('18160', 'Xã Sơn Hồng', 'TT013'),
('18163', 'Xã Sơn Tiến', 'TT013'),
('18172', 'Xã Sơn Tây', 'TT013'),
('18184', 'Xã Sơn Giang', 'TT013'),
('18196', 'Xã Sơn Kim 1', 'TT013'),
('18199', 'Xã Sơn Kim 2', 'TT013'),
('18202', 'Xã Tứ Mỹ', 'TT013'),
('18223', 'Xã Kim Hoa', 'TT013'),
('18229', 'Xã Đức Thọ', 'TT013'),
('18244', 'Xã Đức Minh', 'TT013'),
('18262', 'Xã Đức Quang', 'TT013'),
('18277', 'Xã Đức Thịnh', 'TT013'),
('18304', 'Xã Đức Đồng', 'TT013'),
('18313', 'Xã Vũ Quang', 'TT013'),
('18322', 'Xã Mai Hoa', 'TT013'),
('18328', 'Xã Thượng Đức', 'TT013'),
('18352', 'Xã Nghi Xuân', 'TT013'),
('18364', 'Xã Đan Hải', 'TT013'),
('18373', 'Xã Tiên Điền', 'TT013'),
('18394', 'Xã Cổ Đạm', 'TT013'),
('18406', 'Xã Can Lộc', 'TT013'),
('18409', 'Xã Hồng Lộc', 'TT013'),
('18418', 'Xã Tùng Lộc', 'TT013'),
('18436', 'Xã Trường Lưu', 'TT013'),
('18466', 'Xã Gia Hanh', 'TT013'),
('18481', 'Xã Xuân Lộc', 'TT013'),
('18484', 'Xã Đồng Lộc', 'TT013'),
('18496', 'Xã Hương Khê', 'TT013'),
('18502', 'Xã Hà Linh', 'TT013'),
('18523', 'Xã Hương Bình', 'TT013'),
('18532', 'Xã Hương Phố', 'TT013'),
('18544', 'Xã Hương Xuân', 'TT013'),
('18547', 'Xã Phúc Trạch', 'TT013'),
('18550', 'Xã Hương Đô', 'TT013'),
('18562', 'Xã Thạch Hà', 'TT013'),
('18568', 'Xã Lộc Hà', 'TT013'),
('18583', 'Xã Mai Phụ', 'TT013'),
('18586', 'Xã Đông Kinh', 'TT013'),
('18601', 'Xã Việt Xuyên', 'TT013'),
('18604', 'Xã Thạch Khê', 'TT013'),
('18619', 'Xã Đồng Tiến', 'TT013'),
('18628', 'Xã Thạch Lạc', 'TT013'),
('18634', 'Xã Toàn Lưu', 'TT013'),
('18652', 'Phường Hà Huy Tập', 'TT013'),
('18667', 'Xã Thạch Xuân', 'TT013'),
('18673', 'Xã Cẩm Xuyên', 'TT013'),
('18676', 'Xã Thiên Cầm', 'TT013'),
('18682', 'Xã Yên Hoà', 'TT013'),
('18685', 'Xã Cẩm Bình', 'TT013'),
('18736', 'Xã Cẩm Hưng', 'TT013'),
('18739', 'Xã Cẩm Duệ', 'TT013'),
('18742', 'Xã Cẩm Trung', 'TT013'),
('18748', 'Xã Cẩm Lạc', 'TT013'),
('18754', 'Phường Sông Trí', 'TT013'),
('18766', 'Xã Kỳ Xuân', 'TT013'),
('18775', 'Xã Kỳ Anh', 'TT013'),
('18781', 'Phường Hải Ninh', 'TT013'),
('18787', 'Xã Kỳ Văn', 'TT013'),
('18790', 'Xã Kỳ Khang', 'TT013'),
('18814', 'Xã Kỳ Hoa', 'TT013'),
('18823', 'Phường Vũng Áng', 'TT013'),
('18832', 'Phường Hoành Sơn', 'TT013'),
('18838', 'Xã Kỳ Lạc', 'TT013'),
('18844', 'Xã Kỳ Thượng', 'TT013'),
('18859', 'Phường Đồng Thuận', 'TT027'),
('18871', 'Phường Đồng Sơn', 'TT027'),
('18880', 'Phường Đồng Hới', 'TT027'),
('18901', 'Xã Minh Hoá', 'TT027'),
('18904', 'Xã Dân Hoá', 'TT027'),
('18919', 'Xã Tân Thành', 'TT027'),
('18922', 'Xã Kim Điền', 'TT027'),
('18943', 'Xã Kim Phú', 'TT027'),
('18949', 'Xã Đồng Lê', 'TT027'),
('18952', 'Xã Tuyên Sơn', 'TT027'),
('18958', 'Xã Tuyên Lâm', 'TT027'),
('18985', 'Xã Tuyên Phú', 'TT027'),
('18991', 'Xã Tuyên Bình', 'TT027'),
('18997', 'Xã Tuyên Hoá', 'TT027'),
('19009', 'Phường Ba Đồn', 'TT027'),
('19021', 'Xã Phú Trạch', 'TT027'),
('19030', 'Xã Trung Thuần', 'TT027'),
('19033', 'Xã Hoà Trạch', 'TT027'),
('19051', 'Xã Tân Gianh', 'TT027'),
('19057', 'Xã Quảng Trạch', 'TT027'),
('19066', 'Phường Bắc Gianh', 'TT027'),
('19075', 'Xã Nam Ba Đồn', 'TT027'),
('19093', 'Xã Nam Gianh', 'TT027'),
('19111', 'Xã Hoàn Lão', 'TT027'),
('19126', 'Xã Bắc Trạch', 'TT027'),
('19138', 'Xã Phong Nha', 'TT027'),
('19141', 'Xã Bố Trạch', 'TT027'),
('19147', 'Xã Thượng Trạch', 'TT027'),
('19159', 'Xã Đông Trạch', 'TT027'),
('19198', 'Xã Nam Trạch', 'TT027'),
('19204', 'Xã Trường Sơn', 'TT027'),
('19207', 'Xã Quảng Ninh', 'TT027'),
('19225', 'Xã Ninh Châu', 'TT027'),
('19237', 'Xã Trường Ninh', 'TT027'),
('19246', 'Xã Lệ Ninh', 'TT027'),
('19249', 'Xã Lệ Thuỷ', 'TT027'),
('19255', 'Xã Cam Hồng', 'TT027'),
('19288', 'Xã Sen Ngư', 'TT027'),
('19291', 'Xã Tân Mỹ', 'TT027'),
('19309', 'Xã Trường Phú', 'TT027'),
('19318', 'Xã Kim Ngân', 'TT027'),
('19333', 'Phường Đông Hà', 'TT027'),
('19351', 'Phường Nam Đông Hà', 'TT027'),
('19360', 'Phường Quảng Trị', 'TT027'),
('19363', 'Xã Vĩnh Linh', 'TT027'),
('19366', 'Xã Bến Quan', 'TT027'),
('19372', 'Xã Vĩnh Hoàng', 'TT027'),
('19405', 'Xã Vĩnh Thuỷ', 'TT027'),
('19414', 'Xã Cửa Tùng', 'TT027'),
('19429', 'Xã Khe Sanh', 'TT027'),
('19432', 'Xã Lao Bảo', 'TT027'),
('19435', 'Xã Hướng Lập', 'TT027'),
('19441', 'Xã Hướng Phùng', 'TT027'),
('19462', 'Xã Tân Lập', 'TT027'),
('19483', 'Xã A Dơi', 'TT027'),
('19489', 'Xã Lìa', 'TT027'),
('19495', 'Xã Gio Linh', 'TT027'),
('19496', 'Xã Cửa Việt', 'TT027'),
('19501', 'Xã Bến Hải', 'TT027'),
('19537', 'Xã Cồn Tiên', 'TT027'),
('19555', 'Xã Hướng Hiệp', 'TT027'),
('19564', 'Xã Đakrông', 'TT027'),
('19567', 'Xã Ba Lòng', 'TT027'),
('19588', 'Xã Tà Rụt', 'TT027'),
('19594', 'Xã La Lay', 'TT027'),
('19597', 'Xã Cam Lộ', 'TT027'),
('19603', 'Xã Hiếu Giang', 'TT027'),
('19624', 'Xã Triệu Phong', 'TT027'),
('19639', 'Xã Nam Cửa Việt', 'TT027'),
('19645', 'Xã Triệu Bình', 'TT027'),
('19654', 'Xã Triệu Cơ', 'TT027'),
('19669', 'Xã Ái Tử', 'TT027'),
('19681', 'Xã Diên Sanh', 'TT027'),
('19699', 'Xã Vĩnh Định', 'TT027'),
('19702', 'Xã Hải Lăng', 'TT027'),
('19735', 'Xã Nam Hải Lăng', 'TT027'),
('19741', 'Xã Mỹ Thuỷ', 'TT027'),
('19742', 'Đặc khu Cồn Cỏ', 'TT027'),
('19753', 'Phường Phú Xuân', 'TT015'),
('19774', 'Phường Kim Long', 'TT015'),
('19777', 'Phường Vỹ Dạ', 'TT015'),
('19789', 'Phường Thuận Hoá', 'TT015'),
('19804', 'Phường Hương An', 'TT015'),
('19813', 'Phường Thuỷ Xuân', 'TT015'),
('19815', 'Phường An Cựu', 'TT015'),
('19819', 'Phường Phong Điền', 'TT015'),
('19828', 'Phường Phong Phú', 'TT015'),
('19831', 'Phường Phong Dinh', 'TT015'),
('19858', 'Phường Phong Thái', 'TT015'),
('19867', 'Xã Quảng Điền', 'TT015'),
('19873', 'Phường Phong Quảng', 'TT015'),
('19885', 'Xã Đan Điền', 'TT015'),
('19900', 'Phường Thuận An', 'TT015'),
('19909', 'Phường Dương Nỗ', 'TT015'),
('19918', 'Xã Phú Hồ', 'TT015'),
('19930', 'Phường Mỹ Thượng', 'TT015'),
('19942', 'Xã Phú Vang', 'TT015'),
('19945', 'Xã Phú Vinh', 'TT015'),
('19960', 'Phường Phú Bài', 'TT015'),
('19969', 'Phường Thanh Thuỷ', 'TT015'),
('19975', 'Phường Hương Thuỷ', 'TT015'),
('19996', 'Phường Hương Trà', 'TT015'),
('20014', 'Phường Hoá Châu', 'TT015'),
('20017', 'Phường Kim Trà', 'TT015'),
('20035', 'Xã Bình Điền', 'TT015'),
('20044', 'Xã A Lưới 2', 'TT015'),
('20050', 'Xã A Lưới 5', 'TT015'),
('20056', 'Xã A Lưới 1', 'TT015'),
('20071', 'Xã A Lưới 3', 'TT015'),
('20101', 'Xã A Lưới 4', 'TT015'),
('20107', 'Xã Phú Lộc', 'TT015'),
('20122', 'Xã Vinh Lộc', 'TT015'),
('20131', 'Xã Hưng Lộc', 'TT015'),
('20137', 'Xã Chân Mây - Lăng Cô', 'TT015'),
('20140', 'Xã Lộc An', 'TT015'),
('20161', 'Xã Khe Tre', 'TT015'),
('20179', 'Xã Nam Đông', 'TT015'),
('20182', 'Xã Long Quảng', 'TT015'),
('20194', 'Phường Hải Vân', 'TT006'),
('20197', 'Phường Liên Chiểu', 'TT006'),
('20200', 'Phường Hòa Khánh', 'TT006'),
('20209', 'Phường Thanh Khê', 'TT006'),
('20242', 'Phường Hải Châu', 'TT006'),
('20257', 'Phường Hòa Cường', 'TT006'),
('20260', 'Phường Cẩm Lệ', 'TT006'),
('20263', 'Phường Sơn Trà', 'TT006'),
('20275', 'Phường An Hải', 'TT006'),
('20285', 'Phường Ngũ Hành Sơn', 'TT006'),
('20305', 'Phường An Khê', 'TT006'),
('20308', 'Xã Bà Nà', 'TT006'),
('20314', 'Phường Hòa Xuân', 'TT006'),
('20320', 'Xã Hòa Vang', 'TT006'),
('20332', 'Xã Hòa Tiến', 'TT006'),
('20333', 'Đặc khu Hoàng Sa', 'TT006'),
('20335', 'Phường Bàn Thạch', 'TT006'),
('20341', 'Phường Tam Kỳ', 'TT006'),
('20350', 'Phường Hương Trà', 'TT006'),
('20356', 'Phường Quảng Phú', 'TT006'),
('20364', 'Xã Chiên Đàn', 'TT006'),
('20380', 'Xã Tây Hồ', 'TT006'),
('20392', 'Xã Phú Ninh', 'TT006'),
('20401', 'Phường Hội An Tây', 'TT006'),
('20410', 'Phường Hội An', 'TT006'),
('20413', 'Phường Hội An Đông', 'TT006'),
('20434', 'Xã Tân Hiệp', 'TT006'),
('20443', 'Xã Hùng Sơn', 'TT006'),
('20455', 'Xã Tây Giang', 'TT006'),
('20458', 'Xã Avương', 'TT006'),
('20467', 'Xã Đông Giang', 'TT006'),
('20476', 'Xã Sông Kôn', 'TT006'),
('20485', 'Xã Sông Vàng', 'TT006'),
('20494', 'Xã Bến Hiên', 'TT006'),
('20500', 'Xã Đại Lộc', 'TT006'),
('20506', 'Xã Thượng Đức', 'TT006'),
('20515', 'Xã Hà Nha', 'TT006'),
('20539', 'Xã Vu Gia', 'TT006'),
('20542', 'Xã Phú Thuận', 'TT006'),
('20551', 'Phường Điện Bàn', 'TT006'),
('20557', 'Phường Điện Bàn Bắc', 'TT006'),
('20569', 'Xã Điện Bàn Tây', 'TT006'),
('20575', 'Phường An Thắng', 'TT006'),
('20579', 'Phường Điện Bàn Đông', 'TT006'),
('20587', 'Xã Gò Nổi', 'TT006'),
('20599', 'Xã Nam Phước', 'TT006'),
('20611', 'Xã Thu Bồn', 'TT006'),
('20623', 'Xã Duy Xuyên', 'TT006'),
('20635', 'Xã Duy Nghĩa', 'TT006'),
('20641', 'Xã Quế Sơn', 'TT006'),
('20650', 'Xã Xuân Phú', 'TT006'),
('20656', 'Xã Nông Sơn', 'TT006'),
('20662', 'Xã Quế Sơn Trung', 'TT006'),
('20669', 'Xã Quế Phước', 'TT006'),
('20695', 'Xã Thạnh Mỹ', 'TT006'),
('20698', 'Xã La Êê', 'TT006'),
('20704', 'Xã La Dêê', 'TT006'),
('20707', 'Xã Nam Giang', 'TT006'),
('20710', 'Xã Bến Giằng', 'TT006'),
('20716', 'Xã Đắc Pring', 'TT006'),
('20722', 'Xã Khâm Đức', 'TT006'),
('20728', 'Xã Phước Hiệp', 'TT006'),
('20734', 'Xã Phước Năng', 'TT006'),
('20740', 'Xã Phước Chánh', 'TT006'),
('20752', 'Xã Phước Thành', 'TT006'),
('20767', 'Xã Việt An', 'TT006'),
('20770', 'Xã Phước Trà', 'TT006'),
('20779', 'Xã Hiệp Đức', 'TT006'),
('20791', 'Xã Thăng Bình', 'TT006'),
('20794', 'Xã Thăng An', 'TT006'),
('20818', 'Xã Đồng Dương', 'TT006'),
('20827', 'Xã Thăng Phú', 'TT006'),
('20836', 'Xã Thăng Trường', 'TT006'),
('20848', 'Xã Thăng Điền', 'TT006'),
('20854', 'Xã Tiên Phước', 'TT006'),
('20857', 'Xã Sơn Cẩm Hà', 'TT006'),
('20875', 'Xã Lãnh Ngọc', 'TT006'),
('20878', 'Xã Thạnh Bình', 'TT006'),
('20900', 'Xã Trà My', 'TT006'),
('20908', 'Xã Trà Liên', 'TT006'),
('20920', 'Xã Trà Đốc', 'TT006'),
('20923', 'Xã Trà Tân', 'TT006'),
('20929', 'Xã Trà Giáp', 'TT006'),
('20938', 'Xã Trà Leng', 'TT006'),
('20941', 'Xã Trà Tập', 'TT006'),
('20944', 'Xã Nam Trà My', 'TT006'),
('20950', 'Xã Trà Linh', 'TT006'),
('20959', 'Xã Trà Vân', 'TT006'),
('20965', 'Xã Núi Thành', 'TT006'),
('20971', 'Xã Tam Xuân', 'TT006'),
('20977', 'Xã Đức Phú', 'TT006'),
('20984', 'Xã Tam Anh', 'TT006'),
('20992', 'Xã Tam Hải', 'TT006'),
('21004', 'Xã Tam Mỹ', 'TT006'),
('21025', 'Phường Cẩm Thành', 'TT025'),
('21028', 'Phường Nghĩa Lộ', 'TT025'),
('21034', 'Xã An Phú', 'TT025'),
('21040', 'Xã Bình Sơn', 'TT025'),
('21061', 'Xã Vạn Tường', 'TT025'),
('21085', 'Xã Bình Minh', 'TT025'),
('21100', 'Xã Bình Chương', 'TT025'),
('21109', 'Xã Đông Sơn', 'TT025'),
('21115', 'Xã Trà Bồng', 'TT025'),
('21124', 'Xã Thanh Bồng', 'TT025'),
('21127', 'Xã Đông Trà Bồng', 'TT025'),
('21136', 'Xã Cà Đam', 'TT025'),
('21154', 'Xã Tây Trà', 'TT025'),
('21157', 'Xã Tây Trà Bồng', 'TT025'),
('21172', 'Phường Trương Quang Trọng', 'TT025'),
('21181', 'Xã Thọ Phong', 'TT025'),
('21196', 'Xã Trường Giang', 'TT025'),
('21205', 'Xã Ba Gia', 'TT025'),
('21211', 'Xã Tịnh Khê', 'TT025'),
('21220', 'Xã Sơn Tịnh', 'TT025'),
('21235', 'Xã Tư Nghĩa', 'TT025'),
('21238', 'Xã Vệ Giang', 'TT025'),
('21244', 'Xã Trà Giang', 'TT025'),
('21250', 'Xã Nghĩa Giang', 'TT025'),
('21289', 'Xã Sơn Hà', 'TT025'),
('21292', 'Xã Sơn Hạ', 'TT025'),
('21307', 'Xã Sơn Linh', 'TT025'),
('21319', 'Xã Sơn Thuỷ', 'TT025'),
('21325', 'Xã Sơn Kỳ', 'TT025'),
('21334', 'Xã Sơn Tây Thượng', 'TT025'),
('21340', 'Xã Sơn Tây', 'TT025'),
('21343', 'Xã Sơn Tây Hạ', 'TT025'),
('21349', 'Xã Sơn Mai', 'TT025'),
('21361', 'Xã Minh Long', 'TT025'),
('21364', 'Xã Nghĩa Hành', 'TT025'),
('21370', 'Xã Phước Giang', 'TT025'),
('21385', 'Xã Đình Cương', 'TT025'),
('21388', 'Xã Thiện Tín', 'TT025'),
('21400', 'Xã Mộ Đức', 'TT025'),
('21409', 'Xã Long Phụng', 'TT025'),
('21421', 'Xã Mỏ Cày', 'TT025'),
('21433', 'Xã Lân Phong', 'TT025'),
('21439', 'Phường Đức Phổ', 'TT025'),
('21451', 'Phường Trà Câu', 'TT025'),
('21457', 'Xã Nguyễn Nghiêm', 'TT025'),
('21472', 'Xã Khánh Cường', 'TT025'),
('21478', 'Phường Sa Huỳnh', 'TT025'),
('21484', 'Xã Ba Tơ', 'TT025'),
('21490', 'Xã Ba Vinh', 'TT025'),
('21496', 'Xã Ba Động', 'TT025'),
('21499', 'Xã Ba Dinh', 'TT025'),
('21520', 'Xã Đặng Thuỳ Trâm', 'TT025'),
('21523', 'Xã Ba Tô', 'TT025'),
('21529', 'Xã Ba Vì', 'TT025'),
('21538', 'Xã Ba Xa', 'TT025'),
('21548', 'Đặc khu Lý Sơn', 'TT025'),
('21553', 'Phường Quy Nhơn Bắc', 'TT011'),
('21583', 'Phường Quy Nhơn', 'TT011'),
('21589', 'Phường Quy Nhơn Tây', 'TT011'),
('21592', 'Phường Quy Nhơn Nam', 'TT011'),
('21601', 'Phường Quy Nhơn Đông', 'TT011'),
('21607', 'Xã Nhơn Châu', 'TT011'),
('21609', 'Xã An Lão', 'TT011'),
('21616', 'Xã An Vinh', 'TT011'),
('21622', 'Xã An Toàn', 'TT011'),
('21628', 'Xã An Hoà', 'TT011'),
('21637', 'Phường Tam Quan', 'TT011'),
('21640', 'Phường Bồng Sơn', 'TT011'),
('21655', 'Phường Hoài Nhơn Bắc', 'TT011'),
('21661', 'Phường Hoài Nhơn Tây', 'TT011'),
('21664', 'Phường Hoài Nhơn', 'TT011'),
('21670', 'Phường Hoài Nhơn Đông', 'TT011'),
('21673', 'Phường Hoài Nhơn Nam', 'TT011'),
('21688', 'Xã Hoài Ân', 'TT011'),
('21697', 'Xã Ân Hảo', 'TT011'),
('21703', 'Xã Vạn Đức', 'TT011'),
('21715', 'Xã Ân Tường', 'TT011'),
('21727', 'Xã Kim Sơn', 'TT011'),
('21730', 'Xã Phù Mỹ', 'TT011'),
('21733', 'Xã Bình Dương', 'TT011'),
('21739', 'Xã Phù Mỹ Bắc', 'TT011'),
('21751', 'Xã Phù Mỹ Đông', 'TT011'),
('21757', 'Xã Phù Mỹ Tây', 'TT011'),
('21769', 'Xã An Lương', 'TT011'),
('21775', 'Xã Phù Mỹ Nam', 'TT011'),
('21786', 'Xã Vĩnh Thạnh', 'TT011'),
('21787', 'Xã Vĩnh Sơn', 'TT011'),
('21796', 'Xã Vĩnh Thịnh', 'TT011'),
('21805', 'Xã Vĩnh Quang', 'TT011'),
('21808', 'Xã Tây Sơn', 'TT011'),
('21817', 'Xã Bình Hiệp', 'TT011'),
('21820', 'Xã Bình Khê', 'TT011'),
('21829', 'Xã Bình An', 'TT011'),
('21835', 'Xã Bình Phú', 'TT011'),
('21853', 'Xã Phù Cát', 'TT011'),
('21859', 'Xã Đề Gi', 'TT011'),
('21868', 'Xã Hội Sơn', 'TT011'),
('21871', 'Xã Hoà Hội', 'TT011'),
('21880', 'Xã Cát Tiến', 'TT011'),
('21892', 'Xã Xuân An', 'TT011'),
('21901', 'Xã Ngô Mây', 'TT011'),
('21907', 'Phường Bình Định', 'TT011'),
('21910', 'Phường An Nhơn', 'TT011'),
('21925', 'Phường An Nhơn Bắc', 'TT011'),
('21934', 'Phường An Nhơn Đông', 'TT011'),
('21940', 'Xã An Nhơn Tây', 'TT011'),
('21943', 'Phường An Nhơn Nam', 'TT011'),
('21952', 'Xã Tuy Phước', 'TT011'),
('21964', 'Xã Tuy Phước Bắc', 'TT011'),
('21970', 'Xã Tuy Phước Đông', 'TT011'),
('21985', 'Xã Tuy Phước Tây', 'TT011'),
('21994', 'Xã Vân Canh', 'TT011'),
('21997', 'Xã Canh Liên', 'TT011'),
('22006', 'Xã Canh Vinh', 'TT011'),
('22015', 'Phường Tuy Hòa', 'TT007'),
('22045', 'Phường Bình Kiến', 'TT007'),
('22051', 'Phường Sông Cầu', 'TT007'),
('22057', 'Xã Xuân Lộc', 'TT007'),
('22060', 'Xã Xuân Cảnh', 'TT007'),
('22075', 'Xã Xuân Thọ', 'TT007'),
('22076', 'Phường Xuân Đài', 'TT007'),
('22081', 'Xã Đồng Xuân', 'TT007'),
('22090', 'Xã Xuân Lãnh', 'TT007'),
('22096', 'Xã Phú Mỡ', 'TT007'),
('22111', 'Xã Xuân Phước', 'TT007'),
('22114', 'Xã Tuy An Bắc', 'TT007'),
('22120', 'Xã Tuy An Đông', 'TT007'),
('22132', 'Xã Tuy An Tây', 'TT007'),
('22147', 'Xã Ô Loan', 'TT007'),
('22153', 'Xã Tuy An Nam', 'TT007'),
('22165', 'Xã Sơn Hòa', 'TT007'),
('22171', 'Xã Tây Sơn', 'TT007'),
('22177', 'Xã Vân Hòa', 'TT007'),
('22192', 'Xã Suối Trai', 'TT007'),
('22207', 'Xã Sông Hinh', 'TT007'),
('22222', 'Xã Đức Bình', 'TT007'),
('22225', 'Xã Ea Bá', 'TT007'),
('22237', 'Xã Ea Ly', 'TT007'),
('22240', 'Phường Phú Yên', 'TT007'),
('22250', 'Xã Sơn Thành', 'TT007'),
('22255', 'Xã Tây Hòa', 'TT007'),
('22258', 'Phường Đông Hòa', 'TT007'),
('22261', 'Phường Hòa Hiệp', 'TT007'),
('22276', 'Xã Hòa Thịnh', 'TT007'),
('22285', 'Xã Hòa Mỹ', 'TT007'),
('22291', 'Xã Hòa Xuân', 'TT007'),
('22303', 'Xã Phú Hòa 2', 'TT007'),
('22319', 'Xã Phú Hòa 1', 'TT007'),
('22333', 'Phường Bắc Nha Trang', 'TT017'),
('22366', 'Phường Nha Trang', 'TT017'),
('22390', 'Phường Tây Nha Trang', 'TT017'),
('22402', 'Phường Nam Nha Trang', 'TT017'),
('22411', 'Phường Bắc Cam Ranh', 'TT017'),
('22420', 'Phường Cam Ranh', 'TT017'),
('22423', 'Phường Ba Ngòi', 'TT017'),
('22432', 'Phường Cam Linh', 'TT017'),
('22435', 'Xã Cam Hiệp', 'TT017'),
('22453', 'Xã Cam Lâm', 'TT017'),
('22465', 'Xã Cam An', 'TT017'),
('22480', 'Xã Nam Cam Ranh', 'TT017'),
('22489', 'Xã Vạn Ninh', 'TT017'),
('22498', 'Xã Tu Bông', 'TT017'),
('22504', 'Xã Đại Lãnh', 'TT017'),
('22516', 'Xã Vạn Thắng', 'TT017'),
('22525', 'Xã Vạn Hưng', 'TT017'),
('22528', 'Phường Ninh Hoà', 'TT017'),
('22546', 'Xã Bắc Ninh Hoà', 'TT017'),
('22552', 'Xã Tây Ninh Hoà', 'TT017'),
('22558', 'Xã Hoà Trí', 'TT017'),
('22561', 'Phường Đông Ninh Hoà', 'TT017'),
('22576', 'Xã Tân Định', 'TT017'),
('22591', 'Phường Hoà Thắng', 'TT017'),
('22597', 'Xã Nam Ninh Hoà', 'TT017'),
('22609', 'Xã Khánh Vĩnh', 'TT017'),
('22612', 'Xã Trung Khánh Vĩnh', 'TT017'),
('22615', 'Xã Bắc Khánh Vĩnh', 'TT017'),
('22624', 'Xã Tây Khánh Vĩnh', 'TT017'),
('22648', 'Xã Nam Khánh Vĩnh', 'TT017'),
('22651', 'Xã Diên Khánh', 'TT017'),
('22657', 'Xã Diên Điền', 'TT017'),
('22660', 'Xã Diên Lâm', 'TT017'),
('22672', 'Xã Diên Thọ', 'TT017'),
('22678', 'Xã Diên Lạc', 'TT017'),
('22702', 'Xã Suối Hiệp', 'TT017'),
('22708', 'Xã Suối Dầu', 'TT017'),
('22714', 'Xã Khánh Sơn', 'TT017'),
('22720', 'Xã Tây Khánh Sơn', 'TT017'),
('22732', 'Xã Đông Khánh Sơn', 'TT017'),
('22736', 'Đặc khu Trường Sa', 'TT017'),
('22738', 'Phường Đô Vinh', 'TT017'),
('22741', 'Phường Bảo An', 'TT017'),
('22759', 'Phường Phan Rang', 'TT017'),
('22780', 'Phường Đông Hải', 'TT017'),
('22786', 'Xã Bác Ái Tây', 'TT017'),
('22795', 'Xã Bác Ái', 'TT017'),
('22801', 'Xã Bác Ái Đông', 'TT017'),
('22810', 'Xã Ninh Sơn', 'TT017'),
('22813', 'Xã Lâm Sơn', 'TT017'),
('22822', 'Xã Mỹ Sơn', 'TT017'),
('22828', 'Xã Anh Dũng', 'TT017'),
('22834', 'Phường Ninh Chử', 'TT017'),
('22840', 'Xã Công Hải', 'TT017'),
('22846', 'Xã Vĩnh Hải', 'TT017'),
('22849', 'Xã Thuận Bắc', 'TT017'),
('22852', 'Xã Ninh Hải', 'TT017'),
('22861', 'Xã Xuân Hải', 'TT017'),
('22870', 'Xã Ninh Phước', 'TT017'),
('22873', 'Xã Phước Hậu', 'TT017'),
('22888', 'Xã Phước Dinh', 'TT017'),
('22891', 'Xã Phước Hữu', 'TT017'),
('22897', 'Xã Thuận Nam', 'TT017'),
('22900', 'Xã Phước Hà', 'TT017'),
('22909', 'Xã Cà Ná', 'TT017'),
('22918', 'Phường Mũi Né', 'TT019'),
('22924', 'Phường Phú Thuỷ', 'TT019'),
('22933', 'Phường Hàm Thắng', 'TT019'),
('22945', 'Phường Phan Thiết', 'TT019'),
('22954', 'Phường Tiến Thành', 'TT019'),
('22960', 'Phường Bình Thuận', 'TT019'),
('22963', 'Xã Tuyên Quang', 'TT019'),
('22969', 'Xã Liên Hương', 'TT019'),
('22972', 'Xã Phan Rí Cửa', 'TT019'),
('22978', 'Xã Tuy Phong', 'TT019'),
('22981', 'Xã Vĩnh Hảo', 'TT019'),
('23005', 'Xã Bắc Bình', 'TT019'),
('23008', 'Xã Phan Sơn', 'TT019'),
('23020', 'Xã Hải Ninh', 'TT019'),
('23023', 'Xã Sông Luỹ', 'TT019'),
('23032', 'Xã Lương Sơn', 'TT019'),
('23041', 'Xã Hồng Thái', 'TT019'),
('23053', 'Xã Hoà Thắng', 'TT019'),
('23059', 'Xã Hàm Thuận', 'TT019'),
('23065', 'Xã La Dạ', 'TT019'),
('23074', 'Xã Đông Giang', 'TT019'),
('23086', 'Xã Hồng Sơn', 'TT019'),
('23089', 'Xã Hàm Thuận Bắc', 'TT019'),
('23095', 'Xã Hàm Liêm', 'TT019'),
('23110', 'Xã Hàm Thuận Nam', 'TT019'),
('23122', 'Xã Hàm Thạnh', 'TT019'),
('23128', 'Xã Hàm Kiệm', 'TT019'),
('23134', 'Xã Tân Lập', 'TT019'),
('23143', 'Xã Tân Thành', 'TT019'),
('23149', 'Xã Tánh Linh', 'TT019'),
('23152', 'Xã Bắc Ruộng', 'TT019'),
('23158', 'Xã Nghị Đức', 'TT019'),
('23173', 'Xã Đồng Kho', 'TT019'),
('23188', 'Xã Suối Kiết', 'TT019'),
('23191', 'Xã Đức Linh', 'TT019'),
('23194', 'Xã Hoài Đức', 'TT019'),
('23200', 'Xã Nam Thành', 'TT019'),
('23227', 'Xã Trà Tân', 'TT019'),
('23230', 'Xã Tân Minh', 'TT019'),
('23231', 'Phường Phước Hội', 'TT019'),
('23235', 'Phường La Gi', 'TT019'),
('23236', 'Xã Hàm Tân', 'TT019'),
('23246', 'Xã Tân Hải', 'TT019'),
('23266', 'Xã Sơn Mỹ', 'TT019'),
('23272', 'Đặc khu Phú Quý', 'TT019'),
('23284', 'Phường Đăk Cấm', 'TT025'),
('23293', 'Phường Kon Tum', 'TT025'),
('23302', 'Phường Đăk Bla', 'TT025'),
('23317', 'Xã Ngọk Bay', 'TT025'),
('23326', 'Xã Ia Chim', 'TT025'),
('23332', 'Xã Đăk Rơ Wa', 'TT025'),
('23341', 'Xã Đăk Pék', 'TT025'),
('23344', 'Xã Đăk Plô', 'TT025'),
('23356', 'Xã Xốp', 'TT025'),
('23365', 'Xã Ngọc Linh', 'TT025'),
('23368', 'Xã Đăk Long', 'TT025'),
('23374', 'Xã Đăk Môn', 'TT025'),
('23377', 'Xã Bờ Y', 'TT025'),
('23383', 'Xã Dục Nông', 'TT025'),
('23392', 'Xã Sa Loong', 'TT025'),
('23401', 'Xã Đăk Tô', 'TT025'),
('23416', 'Xã Đăk Sao', 'TT025'),
('23419', 'Xã Đăk Tờ Kan', 'TT025'),
('23425', 'Xã Tu Mơ Rông', 'TT025'),
('23428', 'Xã Ngọk Tụ', 'TT025'),
('23430', 'Xã Kon Đào', 'TT025'),
('23446', 'Xã Măng Ri', 'TT025'),
('23455', 'Xã Măng Bút', 'TT025'),
('23473', 'Xã Măng Đen', 'TT025'),
('23476', 'Xã Kon Plông', 'TT025'),
('23479', 'Xã Đăk Rve', 'TT025'),
('23485', 'Xã Đăk Kôi', 'TT025'),
('23497', 'Xã Kon Braih', 'TT025'),
('23500', 'Xã Đăk Hà', 'TT025'),
('23504', 'Xã Đăk Pxi', 'TT025'),
('23510', 'Xã Đăk Ui', 'TT025'),
('23512', 'Xã Đăk Mar', 'TT025'),
('23515', 'Xã Ngọk Réo', 'TT025'),
('23527', 'Xã Sa Thầy', 'TT025'),
('23530', 'Xã Rờ Kơi', 'TT025'),
('23534', 'Xã Sa Bình', 'TT025'),
('23535', 'Xã Ia Đal', 'TT025'),
('23536', 'Xã Mô Rai', 'TT025'),
('23538', 'Xã Ia Tơi', 'TT025'),
('23548', 'Xã Ya Ly', 'TT025'),
('23563', 'Phường Diên Hồng', 'TT011'),
('23575', 'Phường Pleiku', 'TT011'),
('23584', 'Phường Thống Nhất', 'TT011'),
('23586', 'Phường Hội Phú', 'TT011'),
('23590', 'Xã Biển Hồ', 'TT011'),
('23602', 'Phường An Phú', 'TT011'),
('23611', 'Xã Gào', 'TT011'),
('23614', 'Phường An Bình', 'TT011'),
('23617', 'Phường An Khê', 'TT011'),
('23629', 'Xã Cửu An', 'TT011'),
('23638', 'Xã Kbang', 'TT011'),
('23644', 'Xã Đak Rong', 'TT011'),
('23647', 'Xã Sơn Lang', 'TT011'),
('23650', 'Xã Krong', 'TT011'),
('23668', 'Xã Tơ Tung', 'TT011'),
('23674', 'Xã Kông Bơ La', 'TT011'),
('23677', 'Xã Đak Đoa', 'TT011'),
('23683', 'Xã Đak Sơmei', 'TT011'),
('23701', 'Xã Kon Gang', 'TT011'),
('23710', 'Xã Ia Băng', 'TT011'),
('23714', 'Xã KDang', 'TT011'),
('23722', 'Xã Chư Păh', 'TT011'),
('23728', 'Xã Ia Khươl', 'TT011'),
('23734', 'Xã Ia Ly', 'TT011'),
('23749', 'Xã Ia Phí', 'TT011'),
('23764', 'Xã Ia Grai', 'TT011'),
('23767', 'Xã Ia Hrung', 'TT011'),
('23776', 'Xã Ia Krái', 'TT011'),
('23782', 'Xã Ia O', 'TT011'),
('23788', 'Xã Ia Chia', 'TT011'),
('23794', 'Xã Mang Yang', 'TT011'),
('23798', 'Xã Ayun', 'TT011'),
('23799', 'Xã Hra', 'TT011'),
('23812', 'Xã Lơ Pang', 'TT011'),
('23818', 'Xã Kon Chiêng', 'TT011'),
('23824', 'Xã Kông Chro', 'TT011'),
('23830', 'Xã Chư Krey', 'TT011'),
('23833', 'Xã Ya Ma', 'TT011'),
('23839', 'Xã SRó', 'TT011'),
('23842', 'Xã Đăk Song', 'TT011'),
('23851', 'Xã Chơ Long', 'TT011'),
('23857', 'Xã Đức Cơ', 'TT011'),
('23866', 'Xã Ia Krêl', 'TT011'),
('23869', 'Xã Ia Dơk', 'TT011'),
('23872', 'Xã Ia Dom', 'TT011'),
('23881', 'Xã Ia Pnôn', 'TT011'),
('23884', 'Xã Ia Nan', 'TT011'),
('23887', 'Xã Chư Prông', 'TT011'),
('23896', 'Xã Bàu Cạn', 'TT011'),
('23908', 'Xã Ia Tôr', 'TT011'),
('23911', 'Xã Ia Boòng', 'TT011'),
('23917', 'Xã Ia Púch', 'TT011'),
('23926', 'Xã Ia Pia', 'TT011'),
('23935', 'Xã Ia Lâu', 'TT011'),
('23938', 'Xã Ia Mơ', 'TT011'),
('23941', 'Xã Chư Sê', 'TT011'),
('23942', 'Xã Chư Pưh', 'TT011'),
('23947', 'Xã Bờ Ngoong', 'TT011'),
('23954', 'Xã Al Bá', 'TT011'),
('23971', 'Xã Ia Hrú', 'TT011'),
('23977', 'Xã Ia Ko', 'TT011'),
('23986', 'Xã Ia Le', 'TT011'),
('23995', 'Xã Đak Pơ', 'TT011'),
('24007', 'Xã Ya Hội', 'TT011'),
('24013', 'Xã Pờ Tó', 'TT011'),
('24022', 'Xã Ia Pa', 'TT011'),
('24028', 'Xã Ia Tul', 'TT011'),
('24043', 'Xã Phú Thiện', 'TT011'),
('24044', 'Phường Ayun Pa', 'TT011'),
('24049', 'Xã Chư A Thai', 'TT011'),
('24061', 'Xã Ia Hiao', 'TT011'),
('24065', 'Xã Ia Rbol', 'TT011'),
('24073', 'Xã Ia Sao', 'TT011'),
('24076', 'Xã Phú Túc', 'TT011'),
('24100', 'Xã Ia Dreh', 'TT011'),
('24109', 'Xã Uar', 'TT011'),
('24112', 'Xã Ia Rsai', 'TT011'),
('24121', 'Phường Tân Lập', 'TT007'),
('24133', 'Phường Buôn Ma Thuột', 'TT007'),
('24154', 'Phường Thành Nhất', 'TT007'),
('24163', 'Phường Tân An', 'TT007'),
('24169', 'Phường Ea Kao', 'TT007'),
('24175', 'Xã Hòa Phú', 'TT007'),
('24181', 'Xã Ea Drăng', 'TT007'),
('24184', 'Xã Ea H’Leo', 'TT007'),
('24187', 'Xã Ea Hiao', 'TT007'),
('24193', 'Xã Ea Wy', 'TT007'),
('24208', 'Xã Ea Khăl', 'TT007'),
('24211', 'Xã Ea Súp', 'TT007'),
('24214', 'Xã Ia Lốp', 'TT007'),
('24217', 'Xã Ea Rốk', 'TT007'),
('24221', 'Xã Ia Rvê', 'TT007'),
('24229', 'Xã Ea Bung', 'TT007'),
('24235', 'Xã Buôn Đôn', 'TT007'),
('24241', 'Xã Ea Wer', 'TT007'),
('24250', 'Xã Ea Nuôl', 'TT007'),
('24259', 'Xã Quảng Phú', 'TT007'),
('24265', 'Xã Ea Kiết', 'TT007'),
('24277', 'Xã Ea Tul', 'TT007'),
('24280', 'Xã Cư M’gar', 'TT007'),
('24286', 'Xã Ea M’Droh', 'TT007'),
('24301', 'Xã Cuôr Đăng', 'TT007'),
('24305', 'Phường Buôn Hồ', 'TT007'),
('24310', 'Xã Krông Búk', 'TT007'),
('24313', 'Xã Cư Pơng', 'TT007'),
('24316', 'Xã Pơng Drang', 'TT007'),
('24328', 'Xã Ea Drông', 'TT007'),
('24340', 'Phường Cư Bao', 'TT007'),
('24343', 'Xã Krông Năng', 'TT007'),
('24346', 'Xã Dliê Ya', 'TT007'),
('24352', 'Xã Tam Giang', 'TT007'),
('24364', 'Xã Phú Xuân', 'TT007'),
('24373', 'Xã Ea Kar', 'TT007'),
('24376', 'Xã Ea Knốp', 'TT007'),
('24400', 'Xã Ea Păl', 'TT007'),
('24403', 'Xã Ea Ô', 'TT007'),
('24406', 'Xã Cư Yang', 'TT007'),
('24412', 'Xã M’Drắk', 'TT007'),
('24415', 'Xã Cư Prao', 'TT007'),
('24433', 'Xã Ea Riêng', 'TT007'),
('24436', 'Xã Cư M’ta', 'TT007'),
('24444', 'Xã Krông Á', 'TT007'),
('24445', 'Xã Ea Trang', 'TT007'),
('24448', 'Xã Krông Bông', 'TT007'),
('24454', 'Xã Dang Kang', 'TT007'),
('24472', 'Xã Hòa Sơn', 'TT007'),
('24478', 'Xã Cư Pui', 'TT007'),
('24484', 'Xã Yang Mao', 'TT007'),
('24490', 'Xã Krông Pắc', 'TT007'),
('24496', 'Xã Ea Kly', 'TT007'),
('24502', 'Xã Ea Phê', 'TT007'),
('24505', 'Xã Ea Knuếc', 'TT007'),
('24526', 'Xã Tân Tiến', 'TT007'),
('24529', 'Xã Vụ Bổn', 'TT007'),
('24538', 'Xã Krông Ana', 'TT007'),
('24540', 'Xã Ea Ning', 'TT007'),
('24544', 'Xã Ea Ktur', 'TT007'),
('24559', 'Xã Ea Na', 'TT007'),
('24561', 'Xã Dray Bhăng', 'TT007'),
('24568', 'Xã Dur Kmăl', 'TT007'),
('24580', 'Xã Liên Sơn Lắk', 'TT007'),
('24595', 'Xã Đắk Liêng', 'TT007'),
('24598', 'Xã Đắk Phơi', 'TT007'),
('24604', 'Xã Krông Nô', 'TT007'),
('24607', 'Xã Nam Ka', 'TT007'),
('24611', 'Phường Bắc Gia Nghĩa', 'TT019'),
('24615', 'Phường Nam Gia Nghĩa', 'TT019'),
('24616', 'Xã Quảng Sơn', 'TT019'),
('24617', 'Phường Đông Gia Nghĩa', 'TT019'),
('24620', 'Xã Quảng Hoà', 'TT019'),
('24631', 'Xã Quảng Khê', 'TT019'),
('24637', 'Xã Tà Đùng', 'TT019'),
('24640', 'Xã Cư Jút', 'TT019'),
('24646', 'Xã Đắk Wil', 'TT019'),
('24649', 'Xã Nam Dong', 'TT019'),
('24664', 'Xã Đức Lập', 'TT019'),
('24670', 'Xã Đắk Mil', 'TT019'),
('24678', 'Xã Đắk Sắk', 'TT019'),
('24682', 'Xã Thuận An', 'TT019'),
('24688', 'Xã Krông Nô', 'TT019'),
('24697', 'Xã Nam Đà', 'TT019'),
('24703', 'Xã Nâm Nung', 'TT019'),
('24712', 'Xã Quảng Phú', 'TT019'),
('24717', 'Xã Đức An', 'TT019'),
('24718', 'Xã Đắk Song', 'TT019'),
('24722', 'Xã Thuận Hạnh', 'TT019'),
('24730', 'Xã Trường Xuân', 'TT019'),
('24733', 'Xã Kiến Đức', 'TT019'),
('24736', 'Xã Quảng Trực', 'TT019'),
('24739', 'Xã Tuy Đức', 'TT019'),
('24748', 'Xã Quảng Tân', 'TT019'),
('24751', 'Xã Nhân Cơ', 'TT019'),
('24760', 'Xã Quảng Tín', 'TT019'),
('24778', 'Phường Lâm Viên - Đà Lạt', 'TT019'),
('24781', 'Phường Xuân Hương - Đà Lạt', 'TT019'),
('24787', 'Phường Cam Ly - Đà Lạt', 'TT019'),
('24805', 'Phường Xuân Trường - Đà Lạt', 'TT019'),
('24820', 'Phường 2 Bảo Lộc', 'TT019'),
('24823', 'Phường 1 Bảo Lộc', 'TT019'),
('24829', 'Phường B\'Lao', 'TT019'),
('24841', 'Phường 3 Bảo Lộc', 'TT019'),
('24846', 'Phường Lang Biang - Đà Lạt', 'TT019'),
('24848', 'Xã Lạc Dương', 'TT019'),
('24853', 'Xã Đam Rông 4', 'TT019'),
('24868', 'Xã Nam Ban Lâm Hà', 'TT019'),
('24871', 'Xã Đinh Văn Lâm Hà', 'TT019'),
('24875', 'Xã Đam Rông 3', 'TT019'),
('24877', 'Xã Đam Rông 2', 'TT019'),
('24883', 'Xã Nam Hà Lâm Hà', 'TT019'),
('24886', 'Xã Đam Rông 1', 'TT019'),
('24895', 'Xã Phú Sơn Lâm Hà', 'TT019'),
('24907', 'Xã Phúc Thọ Lâm Hà', 'TT019'),
('24916', 'Xã Tân Hà Lâm Hà', 'TT019'),
('24931', 'Xã Đơn Dương', 'TT019'),
('24934', 'Xã D\'Ran', 'TT019'),
('24943', 'Xã Ka Đô', 'TT019'),
('24955', 'Xã Quảng Lập', 'TT019'),
('24958', 'Xã Đức Trọng', 'TT019'),
('24967', 'Xã Hiệp Thạnh', 'TT019'),
('24976', 'Xã Tân Hội', 'TT019'),
('24985', 'Xã Ninh Gia', 'TT019'),
('24988', 'Xã Tà Năng', 'TT019'),
('24991', 'Xã Tà Hine', 'TT019'),
('25000', 'Xã Di Linh', 'TT019'),
('25007', 'Xã Đinh Trang Thượng', 'TT019'),
('25015', 'Xã Gia Hiệp', 'TT019'),
('25018', 'Xã Bảo Thuận', 'TT019'),
('25036', 'Xã Hoà Ninh', 'TT019'),
('25042', 'Xã Hoà Bắc', 'TT019'),
('25051', 'Xã Sơn Điền', 'TT019'),
('25054', 'Xã Bảo Lâm 1', 'TT019'),
('25057', 'Xã Bảo Lâm 5', 'TT019'),
('25063', 'Xã Bảo Lâm 4', 'TT019'),
('25084', 'Xã Bảo Lâm 2', 'TT019'),
('25093', 'Xã Bảo Lâm 3', 'TT019'),
('25099', 'Xã Đạ Huoai', 'TT019'),
('25105', 'Xã Đạ Huoai 2', 'TT019'),
('25114', 'Xã Đạ Huoai 3', 'TT019'),
('25126', 'Xã Đạ Tẻh', 'TT019'),
('25135', 'Xã Đạ Tẻh 3', 'TT019'),
('25138', 'Xã Đạ Tẻh 2', 'TT019'),
('25159', 'Xã Cát Tiên', 'TT019'),
('25162', 'Xã Cát Tiên 3', 'TT019'),
('25180', 'Xã Cát Tiên 2', 'TT019'),
('25195', 'Phường Bình Phước', 'TT009'),
('25210', 'Phường Đồng Xoài', 'TT009'),
('25217', 'Phường Phước Long', 'TT009'),
('25220', 'Phường Phước Bình', 'TT009'),
('25222', 'Xã Bù Gia Mập', 'TT009'),
('25225', 'Xã Đăk Ơ', 'TT009'),
('25231', 'Xã Đa Kia', 'TT009'),
('25246', 'Xã Bình Tân', 'TT009'),
('25252', 'Xã Phú Riềng', 'TT009'),
('25255', 'Xã Long Hà', 'TT009'),
('25261', 'Xã Phú Trung', 'TT009'),
('25267', 'Xã Phú Nghĩa', 'TT009'),
('25270', 'Phường Lộc Ninh', 'TT009'),
('25279', 'Xã Lộc Tấn', 'TT009'),
('25280', 'Xã Lộc Thạnh', 'TT009'),
('25292', 'Xã Lộc Quang', 'TT009'),
('25294', 'Xã Lộc Thành', 'TT009'),
('25303', 'Xã Lộc Hưng', 'TT009'),
('25308', 'Xã Thiện Hưng', 'TT009'),
('25309', 'Xã Hưng Phước', 'TT009'),
('25318', 'Xã Tân Tiến', 'TT009'),
('25326', 'Phường Bình Long', 'TT009'),
('25333', 'Phường An Lộc', 'TT009'),
('25345', 'Xã Tân Hưng', 'TT009'),
('25349', 'Xã Minh Đức', 'TT009'),
('25351', 'Xã Tân Quan', 'TT009'),
('25357', 'Phường Tân Khai', 'TT009'),
('25363', 'Phường Đồng Phú', 'TT009'),
('25378', 'Xã Tân Lợi', 'TT009'),
('25387', 'Xã Thuận Lợi', 'TT009'),
('25390', 'Xã Đồng Tâm', 'TT009'),
('25396', 'Xã Bù Đăng', 'TT009'),
('25399', 'Xã Đak Nhau', 'TT009'),
('25402', 'Xã Thọ Sơn', 'TT009'),
('25405', 'Xã Bom Bo', 'TT009'),
('25417', 'Xã Nghĩa Trung', 'TT009'),
('25420', 'Xã Phước Sơn', 'TT009'),
('25432', 'Phường Chơn Thành', 'TT009'),
('25441', 'Phường Minh Hưng', 'TT009'),
('25450', 'Xã Nha Bích', 'TT009'),
('25459', 'Phường Tân Ninh', 'TT029'),
('25480', 'Phường Bình Minh', 'TT029'),
('25486', 'Xã Tân Biên', 'TT029'),
('25489', 'Xã Tân Lập', 'TT029'),
('25498', 'Xã Thạnh Bình', 'TT029'),
('25510', 'Xã Trà Vong', 'TT029'),
('25516', 'Xã Tân Châu', 'TT029'),
('25522', 'Xã Tân Đông', 'TT029'),
('25525', 'Xã Tân Hội', 'TT029'),
('25531', 'Xã Tân Hoà', 'TT029'),
('25534', 'Xã Tân Thành', 'TT029'),
('25549', 'Xã Tân Phú', 'TT029'),
('25552', 'Xã Dương Minh Châu', 'TT029'),
('25567', 'Phường Ninh Thạnh', 'TT029'),
('25573', 'Xã Cầu Khởi', 'TT029'),
('25579', 'Xã Lộc Ninh', 'TT029'),
('25585', 'Xã Châu Thành', 'TT029'),
('25588', 'Xã Hảo Đước', 'TT029'),
('25591', 'Xã Phước Vinh', 'TT029'),
('25606', 'Xã Hoà Hội', 'TT029'),
('25621', 'Xã Ninh Điền', 'TT029'),
('25630', 'Phường Long Hoa', 'TT029'),
('25633', 'Phường Thanh Điền', 'TT029'),
('25645', 'Phường Hoà Thành', 'TT029'),
('25654', 'Phường Gò Dầu', 'TT029'),
('25657', 'Xã Thạnh Đức', 'TT029'),
('25663', 'Xã Phước Thạnh', 'TT029'),
('25666', 'Xã Truông Mít', 'TT029'),
('25672', 'Phường Gia Lộc', 'TT029'),
('25681', 'Xã Bến Cầu', 'TT029'),
('25684', 'Xã Long Chữ', 'TT029'),
('25702', 'Xã Long Thuận', 'TT029'),
('25708', 'Phường Trảng Bàng', 'TT029'),
('25711', 'Xã Hưng Thuận', 'TT029'),
('25729', 'Xã Phước Chỉ', 'TT029'),
('25732', 'Phường An Tịnh', 'TT029'),
('25747', 'Phường Thủ Dầu Một', 'TT032'),
('25750', 'Phường Phú Lợi', 'TT032'),
('25760', 'Phường Bình Dương', 'TT032'),
('25768', 'Phường Phú An', 'TT032'),
('25771', 'Phường Chánh Hiệp', 'TT032'),
('25777', 'Xã Dầu Tiếng', 'TT032'),
('25780', 'Xã Minh Thạnh', 'TT032'),
('25792', 'Xã Long Hoà', 'TT032'),
('25807', 'Xã Thanh An', 'TT032'),
('25813', 'Phường Bến Cát', 'TT032'),
('25819', 'Xã Trừ Văn Thố', 'TT032'),
('25822', 'Xã Bàu Bàng', 'TT032'),
('25837', 'Phường Chánh Phú Hoà', 'TT032'),
('25840', 'Phường Long Nguyên', 'TT032'),
('25843', 'Phường Tây Nam', 'TT032'),
('25846', 'Phường Thới Hoà', 'TT032'),
('25849', 'Phường Hoà Lợi', 'TT032'),
('25858', 'Xã Phú Giáo', 'TT032'),
('25864', 'Xã Phước Thành', 'TT032'),
('25867', 'Xã An Long', 'TT032'),
('25882', 'Xã Phước Hoà', 'TT032'),
('25888', 'Phường Tân Uyên', 'TT032'),
('25891', 'Phường Tân Khánh', 'TT032'),
('25906', 'Xã Bắc Tân Uyên', 'TT032'),
('25909', 'Xã Thường Tân', 'TT032'),
('25912', 'Phường Vĩnh Tân', 'TT032'),
('25915', 'Phường Bình Cơ', 'TT032'),
('25920', 'Phường Tân Hiệp', 'TT032'),
('25942', 'Phường Dĩ An', 'TT032'),
('25945', 'Phường Tân Đông Hiệp', 'TT032'),
('25951', 'Phường Đông Hoà', 'TT032'),
('25966', 'Phường Lái Thiêu', 'TT032'),
('25969', 'Phường Thuận Giao', 'TT032'),
('25975', 'Phường An Phú', 'TT032'),
('25978', 'Phường Thuận An', 'TT032'),
('25987', 'Phường Bình Hoà', 'TT032'),
('25993', 'Phường Trảng Dài', 'TT009'),
('26005', 'Phường Hố Nai', 'TT009'),
('26017', 'Phường Tam Hiệp', 'TT009'),
('26020', 'Phường Long Bình', 'TT009'),
('26041', 'Phường Trấn Biên', 'TT009'),
('26068', 'Phường Biên Hoà', 'TT009'),
('26080', 'Phường Long Khánh', 'TT009'),
('26089', 'Phường Bình Lộc', 'TT009'),
('26098', 'Phường Bảo Vinh', 'TT009'),
('26104', 'Phường Xuân Lập', 'TT009'),
('26113', 'Phường Hàng Gòn', 'TT009'),
('26116', 'Phường Tân Phú', 'TT009'),
('26119', 'Xã Đak Lua', 'TT009'),
('26122', 'Xã Nam Cát Tiên', 'TT009'),
('26134', 'Xã Tà Lài', 'TT009'),
('26158', 'Xã Phú Lâm', 'TT009'),
('26170', 'Phường Trị An', 'TT009'),
('26173', 'Xã Phú Lý', 'TT009'),
('26179', 'Xã Tân An', 'TT009'),
('26188', 'Phường Tân Triều', 'TT009'),
('26206', 'Xã Định Quán', 'TT009'),
('26209', 'Xã Thanh Sơn', 'TT009'),
('26215', 'Xã Phú Vinh', 'TT009'),
('26221', 'Xã Phú Hoà', 'TT009'),
('26227', 'Xã La Ngà', 'TT009'),
('26248', 'Phường Trảng Bom', 'TT009'),
('26254', 'Xã Bàu Hàm', 'TT009'),
('26278', 'Xã Bình Minh', 'TT009'),
('26281', 'Xã Hưng Thịnh', 'TT009'),
('26296', 'Xã An Viễn', 'TT009'),
('26299', 'Xã Thống Nhất', 'TT009'),
('26311', 'Xã Gia Kiệm', 'TT009'),
('26326', 'Phường Dầu Giây', 'TT009'),
('26332', 'Xã Xuân Quế', 'TT009'),
('26341', 'Xã Cẩm Mỹ', 'TT009'),
('26347', 'Xã Xuân Đường', 'TT009'),
('26359', 'Xã Xuân Đông', 'TT009'),
('26362', 'Xã Sông Ray', 'TT009'),
('26368', 'Phường Long Thành', 'TT009'),
('26374', 'Phường Tam Phước', 'TT009'),
('26377', 'Phường Phước Tân', 'TT009'),
('26380', 'Phường Long Hưng', 'TT009'),
('26383', 'Xã An Phước', 'TT009'),
('26389', 'Xã Bình An', 'TT009'),
('26413', 'Xã Long Phước', 'TT009'),
('26422', 'Xã Phước Thái', 'TT009'),
('26425', 'Phường Xuân Lộc', 'TT009'),
('26428', 'Xã Xuân Bắc', 'TT009'),
('26434', 'Xã Xuân Thành', 'TT009'),
('26446', 'Xã Xuân Hoà', 'TT009'),
('26458', 'Xã Xuân Phú', 'TT009'),
('26461', 'Xã Xuân Định', 'TT009'),
('26485', 'Phường Nhơn Trạch', 'TT009'),
('26491', 'Xã Đại Phước', 'TT009'),
('26503', 'Xã Phước An', 'TT009'),
('26506', 'Phường Vũng Tàu', 'TT032'),
('26526', 'Phường Tam Thắng', 'TT032'),
('26536', 'Phường Rạch Dừa', 'TT032'),
('26542', 'Phường Phước Thắng', 'TT032'),
('26545', 'Xã Long Sơn', 'TT032'),
('26560', 'Phường Bà Rịa', 'TT032'),
('26566', 'Phường Long Hương', 'TT032'),
('26572', 'Phường Tam Long', 'TT032'),
('26575', 'Xã Ngãi Giao', 'TT032'),
('26584', 'Xã Xuân Sơn', 'TT032'),
('26590', 'Xã Bình Giã', 'TT032'),
('26596', 'Xã Châu Đức', 'TT032'),
('26608', 'Xã Kim Long', 'TT032'),
('26617', 'Xã Nghĩa Thành', 'TT032'),
('26620', 'Xã Hồ Tràm', 'TT032'),
('26632', 'Xã Xuyên Mộc', 'TT032'),
('26638', 'Xã Bàu Lâm', 'TT032'),
('26641', 'Xã Hoà Hội', 'TT032'),
('26647', 'Xã Hoà Hiệp', 'TT032'),
('26656', 'Xã Bình Châu', 'TT032'),
('26659', 'Xã Long Điền', 'TT032'),
('26662', 'Xã Long Hải', 'TT032'),
('26680', 'Xã Đất Đỏ', 'TT032'),
('26686', 'Xã Phước Hải', 'TT032'),
('26704', 'Phường Phú Mỹ', 'TT032'),
('26710', 'Phường Tân Hải', 'TT032'),
('26713', 'Phường Tân Phước', 'TT032'),
('26725', 'Phường Tân Thành', 'TT032'),
('26728', 'Xã Châu Pha', 'TT032'),
('26732', 'Đặc khu Côn Đảo', 'TT032'),
('26737', 'Phường Tân Định', 'TT032'),
('26740', 'Phường Sài Gòn', 'TT032'),
('26743', 'Phường Bến Thành', 'TT032'),
('26758', 'Phường Cầu Ông Lãnh', 'TT032'),
('26767', 'Phường An Phú Đông', 'TT032'),
('26773', 'Phường Thới An', 'TT032'),
('26782', 'Phường Tân Thới Hiệp', 'TT032'),
('26785', 'Phường Trung Mỹ Tây', 'TT032'),
('26791', 'Phường Đông Hưng Thuận', 'TT032'),
('26800', 'Phường Linh Xuân', 'TT032'),
('26803', 'Phường Tam Bình', 'TT032'),
('26809', 'Phường Hiệp Bình', 'TT032'),
('26824', 'Phường Thủ Đức', 'TT032'),
('26833', 'Phường Long Bình', 'TT032'),
('26842', 'Phường Tăng Nhơn Phú', 'TT032'),
('26848', 'Phường Phước Long', 'TT032'),
('26857', 'Phường Long Phước', 'TT032'),
('26860', 'Phường Long Trường', 'TT032'),
('26876', 'Phường An Nhơn', 'TT032'),
('26878', 'Phường An Hội Đông', 'TT032'),
('26882', 'Phường An Hội Tây', 'TT032'),
('26884', 'Phường Gò Vấp', 'TT032'),
('26890', 'Phường Hạnh Thông', 'TT032'),
('26898', 'Phường Thông Tây Hội', 'TT032'),
('26905', 'Phường Bình Lợi Trung', 'TT032'),
('26911', 'Phường Bình Quới', 'TT032'),
('26929', 'Phường Bình Thạnh', 'TT032'),
('26944', 'Phường Gia Định', 'TT032'),
('26956', 'Phường Thạnh Mỹ Tây', 'TT032'),
('26968', 'Phường Tân Sơn Nhất', 'TT032'),
('26977', 'Phường Tân Sơn Hoà', 'TT032'),
('26983', 'Phường Bảy Hiền', 'TT032'),
('26995', 'Phường Tân Hoà', 'TT032'),
('27004', 'Phường Tân Bình', 'TT032'),
('27007', 'Phường Tân Sơn', 'TT032'),
('27013', 'Phường Tây Thạnh', 'TT032'),
('27019', 'Phường Tân Sơn Nhì', 'TT032'),
('27022', 'Phường Phú Thọ Hoà', 'TT032'),
('27028', 'Phường Phú Thạnh', 'TT032'),
('27031', 'Phường Tân Phú', 'TT032'),
('27043', 'Phường Đức Nhuận', 'TT032'),
('27058', 'Phường Cầu Kiệu', 'TT032'),
('27073', 'Phường Phú Nhuận', 'TT032'),
('27094', 'Phường An Khánh', 'TT032'),
('27097', 'Phường Bình Trưng', 'TT032'),
('27112', 'Phường Cát Lái', 'TT032'),
('27139', 'Phường Xuân Hoà', 'TT032'),
('27142', 'Phường Nhiêu Lộc', 'TT032'),
('27154', 'Phường Bàn Cờ', 'TT032'),
('27163', 'Phường Hoà Hưng', 'TT032'),
('27169', 'Phường Diên Hồng', 'TT032'),
('27190', 'Phường Vườn Lài', 'TT032'),
('27211', 'Phường Hoà Bình', 'TT032'),
('27226', 'Phường Phú Thọ', 'TT032'),
('27232', 'Phường Bình Thới', 'TT032'),
('27238', 'Phường Minh Phụng', 'TT032'),
('27259', 'Phường Xóm Chiếu', 'TT032'),
('27265', 'Phường Khánh Hội', 'TT032'),
('27286', 'Phường Vĩnh Hội', 'TT032'),
('27301', 'Phường Chợ Quán', 'TT032'),
('27316', 'Phường An Đông', 'TT032'),
('27343', 'Phường Chợ Lớn', 'TT032'),
('27349', 'Phường Phú Lâm', 'TT032'),
('27364', 'Phường Bình Phú', 'TT032'),
('27367', 'Phường Bình Tây', 'TT032'),
('27373', 'Phường Bình Tiên', 'TT032'),
('27418', 'Phường Chánh Hưng', 'TT032'),
('27424', 'Phường Bình Đông', 'TT032'),
('27427', 'Phường Phú Định', 'TT032'),
('27439', 'Phường Bình Hưng Hoà', 'TT032'),
('27442', 'Phường Bình Tân', 'TT032'),
('27448', 'Phường Bình Trị Đông', 'TT032'),
('27457', 'Phường Tân Tạo', 'TT032'),
('27460', 'Phường An Lạc', 'TT032'),
('27475', 'Phường Tân Hưng', 'TT032'),
('27478', 'Phường Tân Thuận', 'TT032'),
('27484', 'Phường Phú Thuận', 'TT032'),
('27487', 'Phường Tân Mỹ', 'TT032'),
('27496', 'Xã Tân An Hội', 'TT032'),
('27508', 'Xã An Nhơn Tây', 'TT032'),
('27511', 'Xã Nhuận Đức', 'TT032'),
('27526', 'Xã Thái Mỹ', 'TT032'),
('27541', 'Xã Phú Hoà Đông', 'TT032'),
('27544', 'Xã Bình Mỹ', 'TT032'),
('27553', 'Xã Củ Chi', 'TT032'),
('27559', 'Xã Hóc Môn', 'TT032'),
('27568', 'Xã Đông Thạnh', 'TT032'),
('27577', 'Xã Xuân Thới Sơn', 'TT032'),
('27592', 'Xã Bà Điểm', 'TT032'),
('27595', 'Xã Tân Nhựt', 'TT032'),
('27601', 'Xã Vĩnh Lộc', 'TT032'),
('27604', 'Xã Tân Vĩnh Lộc', 'TT032'),
('27610', 'Xã Bình Lợi', 'TT032'),
('27619', 'Xã Bình Hưng', 'TT032'),
('27628', 'Xã Hưng Long', 'TT032'),
('27637', 'Xã Bình Chánh', 'TT032'),
('27655', 'Xã Nhà Bè', 'TT032'),
('27658', 'Xã Hiệp Phước', 'TT032'),
('27664', 'Xã Cần Giờ', 'TT032'),
('27667', 'Xã Bình Khánh', 'TT032'),
('27673', 'Xã An Thới Đông', 'TT032'),
('27676', 'Xã Thạnh An', 'TT032'),
('27694', 'Phường Long An', 'TT029'),
('27712', 'Phường Tân An', 'TT029'),
('27715', 'Phường Khánh Hậu', 'TT029'),
('27721', 'Xã Tân Hưng', 'TT029'),
('27727', 'Xã Hưng Điền', 'TT029'),
('27736', 'Xã Vĩnh Thạnh', 'TT029'),
('27748', 'Xã Vĩnh Châu', 'TT029'),
('27757', 'Xã Vĩnh Hưng', 'TT029'),
('27763', 'Xã Khánh Hưng', 'TT029'),
('27775', 'Xã Tuyên Bình', 'TT029'),
('27787', 'Phường Kiến Tường', 'TT029'),
('27793', 'Xã Bình Hiệp', 'TT029'),
('27811', 'Xã Bình Hoà', 'TT029'),
('27817', 'Xã Tuyên Thạnh', 'TT029'),
('27823', 'Xã Mộc Hoá', 'TT029'),
('27826', 'Xã Tân Thạnh', 'TT029'),
('27838', 'Xã Nhơn Hoà Lập', 'TT029'),
('27841', 'Xã Hậu Thạnh', 'TT029'),
('27856', 'Xã Nhơn Ninh', 'TT029'),
('27865', 'Xã Thạnh Hoá', 'TT029'),
('27868', 'Xã Bình Thành', 'TT029'),
('27877', 'Xã Thạnh Phước', 'TT029'),
('27889', 'Xã Tân Tây', 'TT029'),
('27898', 'Xã Đông Thành', 'TT029'),
('27907', 'Xã Mỹ Quý', 'TT029'),
('27925', 'Xã Đức Huệ', 'TT029'),
('27931', 'Xã Hậu Nghĩa', 'TT029'),
('27937', 'Xã Đức Hoà', 'TT029'),
('27943', 'Xã An Ninh', 'TT029'),
('27952', 'Xã Hiệp Hoà', 'TT029'),
('27964', 'Xã Đức Lập', 'TT029'),
('27976', 'Xã Mỹ Hạnh', 'TT029'),
('27979', 'Xã Hoà Khánh', 'TT029'),
('27991', 'Xã Bến Lức', 'TT029'),
('27994', 'Xã Thạnh Lợi', 'TT029'),
('28003', 'Xã Lương Hoà', 'TT029'),
('28015', 'Xã Bình Đức', 'TT029'),
('28018', 'Xã Mỹ Yên', 'TT029'),
('28036', 'Xã Thủ Thừa', 'TT029'),
('28051', 'Xã Mỹ Thạnh', 'TT029'),
('28066', 'Xã Mỹ An', 'TT029'),
('28072', 'Xã Tân Long', 'TT029'),
('28075', 'Xã Tân Trụ', 'TT029'),
('28087', 'Xã Nhựt Tảo', 'TT029'),
('28093', 'Xã Vàm Cỏ', 'TT029'),
('28108', 'Xã Cần Đước', 'TT029'),
('28114', 'Xã Rạch Kiến', 'TT029'),
('28126', 'Xã Long Cang', 'TT029'),
('28132', 'Xã Mỹ Lệ', 'TT029'),
('28138', 'Xã Tân Lân', 'TT029'),
('28144', 'Xã Long Hựu', 'TT029'),
('28159', 'Xã Cần Giuộc', 'TT029'),
('28165', 'Xã Phước Lý', 'TT029'),
('28177', 'Xã Mỹ Lộc', 'TT029'),
('28201', 'Xã Phước Vĩnh Tây', 'TT029'),
('28207', 'Xã Tân Tập', 'TT029'),
('28210', 'Xã Tầm Vu', 'TT029'),
('28222', 'Xã Vĩnh Công', 'TT029'),
('28225', 'Xã Thuận Mỹ', 'TT029'),
('28243', 'Xã An Lục Long', 'TT029'),
('28249', 'Phường Đạo Thạnh', 'TT010'),
('28261', 'Phường Mỹ Tho', 'TT010'),
('28270', 'Phường Thới Sơn', 'TT010'),
('28273', 'Phường Mỹ Phong', 'TT010'),
('28285', 'Phường Trung An', 'TT010'),
('28297', 'Phường Long Thuận', 'TT010'),
('28306', 'Phường Gò Công', 'TT010'),
('28315', 'Phường Bình Xuân', 'TT010'),
('28321', 'Xã Tân Phước 1', 'TT010'),
('28327', 'Xã Tân Phước 2', 'TT010'),
('28336', 'Xã Hưng Thạnh', 'TT010'),
('28345', 'Xã Tân Phước 3', 'TT010'),
('28360', 'Xã Cái Bè', 'TT010'),
('28366', 'Xã Hậu Mỹ', 'TT010'),
('28378', 'Xã Mỹ Thiện', 'TT010'),
('28393', 'Xã Hội Cư', 'TT010'),
('28405', 'Xã Mỹ Đức Tây', 'TT010'),
('28414', 'Xã Mỹ Lợi', 'TT010'),
('28426', 'Xã Thanh Hưng', 'TT010'),
('28429', 'Xã An Hữu', 'TT010'),
('28435', 'Phường Mỹ Phước Tây', 'TT010'),
('28436', 'Phường Thanh Hoà', 'TT010'),
('28439', 'Phường Cai Lậy', 'TT010'),
('28444', 'Xã Thạnh Phú', 'TT010'),
('28456', 'Xã Mỹ Thành', 'TT010'),
('28468', 'Xã Tân Phú', 'TT010'),
('28471', 'Xã Bình Phú', 'TT010'),
('28477', 'Phường Nhị Quý', 'TT010'),
('28501', 'Xã Hiệp Đức', 'TT010'),
('28504', 'Xã Long Tiên', 'TT010'),
('28516', 'Xã Ngũ Hiệp', 'TT010'),
('28519', 'Xã Châu Thành', 'TT010'),
('28525', 'Xã Tân Hương', 'TT010'),
('28537', 'Xã Long Hưng', 'TT010'),
('28543', 'Xã Long Định', 'TT010'),
('28564', 'Xã Bình Trưng', 'TT010'),
('28576', 'Xã Vĩnh Kim', 'TT010'),
('28582', 'Xã Kim Sơn', 'TT010'),
('28594', 'Xã Chợ Gạo', 'TT010'),
('28603', 'Xã Mỹ Tịnh An', 'TT010'),
('28615', 'Xã Lương Hoà Lạc', 'TT010'),
('28627', 'Xã Tân Thuận Bình', 'TT010'),
('28633', 'Xã An Thạnh Thuỷ', 'TT010'),
('28648', 'Xã Bình Ninh', 'TT010'),
('28651', 'Xã Vĩnh Bình', 'TT010'),
('28660', 'Xã Đồng Sơn', 'TT010'),
('28663', 'Xã Phú Thành', 'TT010'),
('28678', 'Xã Vĩnh Hựu', 'TT010'),
('28687', 'Xã Long Bình', 'TT010'),
('28693', 'Xã Tân Thới', 'TT010'),
('28696', 'Xã Tân Phú Đông', 'TT010'),
('28702', 'Xã Tân Hoà', 'TT010'),
('28720', 'Xã Gia Thuận', 'TT010'),
('28723', 'Xã Tân Đông', 'TT010'),
('28729', 'Phường Sơn Qui', 'TT010'),
('28738', 'Xã Tân Điền', 'TT010'),
('28747', 'Xã Gò Công Đông', 'TT010'),
('28756', 'Phường Phú Khương', 'TT034'),
('28777', 'Phường An Hội', 'TT034'),
('28783', 'Phường Sơn Đông', 'TT034'),
('28789', 'Phường Bến Tre', 'TT034'),
('28807', 'Xã Giao Long', 'TT034'),
('28810', 'Xã Phú Túc', 'TT034'),
('28840', 'Xã Tân Phú', 'TT034'),
('28858', 'Phường Phú Tân', 'TT034'),
('28861', 'Xã Tiên Thuỷ', 'TT034'),
('28870', 'Xã Chợ Lách', 'TT034'),
('28879', 'Xã Phú Phụng', 'TT034'),
('28894', 'Xã Vĩnh Thành', 'TT034'),
('28901', 'Xã Hưng Khánh Trung', 'TT034'),
('28903', 'Xã Mỏ Cày', 'TT034'),
('28915', 'Xã Phước Mỹ Trung', 'TT034'),
('28921', 'Xã Tân Thành Bình', 'TT034'),
('28945', 'Xã Đồng Khởi', 'TT034'),
('28948', 'Xã Nhuận Phú Tân', 'TT034'),
('28957', 'Xã An Định', 'TT034'),
('28969', 'Xã Thành Thới', 'TT034'),
('28981', 'Xã Hương Mỹ', 'TT034'),
('28984', 'Xã Giồng Trôm', 'TT034'),
('28987', 'Xã Lương Hoà', 'TT034');
INSERT INTO `xa_phuong` (`ma_xa_phuong`, `ten_xa_phuong`, `ma_tinh_thanh`) VALUES
('28993', 'Xã Lương Phú', 'TT034'),
('28996', 'Xã Châu Hoà', 'TT034'),
('29020', 'Xã Phước Long', 'TT034'),
('29029', 'Xã Tân Hào', 'TT034'),
('29044', 'Xã Hưng Nhượng', 'TT034'),
('29050', 'Xã Bình Đại', 'TT034'),
('29062', 'Xã Phú Thuận', 'TT034'),
('29077', 'Xã Lộc Thuận', 'TT034'),
('29083', 'Xã Châu Hưng', 'TT034'),
('29089', 'Xã Thạnh Trị', 'TT034'),
('29104', 'Xã Thạnh Phước', 'TT034'),
('29107', 'Xã Thới Thuận', 'TT034'),
('29110', 'Xã Ba Tri', 'TT034'),
('29122', 'Xã Mỹ Chánh Hoà', 'TT034'),
('29125', 'Xã Bảo Thạnh', 'TT034'),
('29137', 'Xã Tân Xuân', 'TT034'),
('29143', 'Xã An Ngãi Trung', 'TT034'),
('29158', 'Xã An Hiệp', 'TT034'),
('29167', 'Xã Tân Thuỷ', 'TT034'),
('29182', 'Xã Thạnh Phú', 'TT034'),
('29191', 'Xã Quới Điền', 'TT034'),
('29194', 'Xã Đại Điền', 'TT034'),
('29221', 'Xã Thạnh Hải', 'TT034'),
('29224', 'Xã An Qui', 'TT034'),
('29227', 'Xã Thạnh Phong', 'TT034'),
('29242', 'Phường Trà Vinh', 'TT034'),
('29254', 'Phường Nguyệt Hoá', 'TT034'),
('29263', 'Phường Long Đức', 'TT034'),
('29266', 'Xã Càng Long', 'TT034'),
('29275', 'Xã An Trường', 'TT034'),
('29278', 'Xã Tân An', 'TT034'),
('29287', 'Xã Bình Phú', 'TT034'),
('29302', 'Xã Nhị Long', 'TT034'),
('29308', 'Xã Cầu Kè', 'TT034'),
('29317', 'Xã An Phú Tân', 'TT034'),
('29329', 'Xã Phong Thạnh', 'TT034'),
('29335', 'Xã Tam Ngãi', 'TT034'),
('29341', 'Xã Tiểu Cần', 'TT034'),
('29362', 'Xã Hùng Hoà', 'TT034'),
('29365', 'Xã Tập Ngãi', 'TT034'),
('29371', 'Xã Tân Hoà', 'TT034'),
('29374', 'Xã Châu Thành', 'TT034'),
('29386', 'Xã Song Lộc', 'TT034'),
('29398', 'Phường Hoà Thuận', 'TT034'),
('29407', 'Xã Hưng Mỹ', 'TT034'),
('29410', 'Xã Hoà Minh', 'TT034'),
('29413', 'Xã Long Hoà', 'TT034'),
('29416', 'Xã Cầu Ngang', 'TT034'),
('29419', 'Xã Mỹ Long', 'TT034'),
('29431', 'Xã Vinh Kim', 'TT034'),
('29446', 'Xã Nhị Trường', 'TT034'),
('29455', 'Xã Hiệp Mỹ', 'TT034'),
('29461', 'Xã Trà Cú', 'TT034'),
('29467', 'Xã Tập Sơn', 'TT034'),
('29476', 'Xã Lưu Nghiệp Anh', 'TT034'),
('29489', 'Xã Hàm Giang', 'TT034'),
('29491', 'Xã Đại An', 'TT034'),
('29497', 'Xã Đôn Châu', 'TT034'),
('29506', 'Xã Long Hiệp', 'TT034'),
('29512', 'Phường Duyên Hải', 'TT034'),
('29513', 'Xã Long Thành', 'TT034'),
('29516', 'Phường Trường Long Hoà', 'TT034'),
('29518', 'Xã Long Hữu', 'TT034'),
('29530', 'Xã Ngũ Lạc', 'TT034'),
('29533', 'Xã Long Vĩnh', 'TT034'),
('29536', 'Xã Đông Hải', 'TT034'),
('29551', 'Phường Long Châu', 'TT034'),
('29557', 'Phường Phước Hậu', 'TT034'),
('29566', 'Phường Tân Ngãi', 'TT034'),
('29584', 'Xã An Bình', 'TT034'),
('29590', 'Phường Thanh Đức', 'TT034'),
('29593', 'Phường Tân Hạnh', 'TT034'),
('29602', 'Xã Long Hồ', 'TT034'),
('29611', 'Xã Phú Quới', 'TT034'),
('29623', 'Xã Nhơn Phú', 'TT034'),
('29638', 'Xã Bình Phước', 'TT034'),
('29641', 'Xã Cái Nhum', 'TT034'),
('29653', 'Xã Tân Long Hội', 'TT034'),
('29659', 'Xã Trung Thành', 'TT034'),
('29668', 'Xã Quới An', 'TT034'),
('29677', 'Xã Quới Thiện', 'TT034'),
('29683', 'Xã Trung Hiệp', 'TT034'),
('29698', 'Xã Trung Ngãi', 'TT034'),
('29701', 'Xã Hiếu Phụng', 'TT034'),
('29713', 'Xã Hiếu Thành', 'TT034'),
('29719', 'Xã Tam Bình', 'TT034'),
('29728', 'Xã Cái Ngang', 'TT034'),
('29734', 'Xã Hoà Hiệp', 'TT034'),
('29740', 'Xã Song Phú', 'TT034'),
('29767', 'Xã Ngãi Tứ', 'TT034'),
('29770', 'Phường Cái Vồn', 'TT034'),
('29771', 'Phường Bình Minh', 'TT034'),
('29785', 'Xã Tân Lược', 'TT034'),
('29788', 'Xã Mỹ Thuận', 'TT034'),
('29800', 'Xã Tân Quới', 'TT034'),
('29812', 'Phường Đông Thành', 'TT034'),
('29821', 'Xã Trà Ôn', 'TT034'),
('29830', 'Xã Hoà Bình', 'TT034'),
('29836', 'Xã Trà Côn', 'TT034'),
('29845', 'Xã Vĩnh Xuân', 'TT034'),
('29857', 'Xã Lục Sĩ Thành', 'TT034'),
('29869', 'Phường Cao Lãnh', 'TT010'),
('29884', 'Phường Mỹ Ngãi', 'TT010'),
('29888', 'Phường Mỹ Trà', 'TT010'),
('29905', 'Phường Sa Đéc', 'TT010'),
('29926', 'Xã Tân Hồng', 'TT010'),
('29929', 'Xã Tân Hộ Cơ', 'TT010'),
('29938', 'Xã Tân Thành', 'TT010'),
('29944', 'Xã An Phước', 'TT010'),
('29954', 'Phường An Bình', 'TT010'),
('29955', 'Phường Hồng Ngự', 'TT010'),
('29971', 'Xã Thường Phước', 'TT010'),
('29978', 'Phường Thường Lạc', 'TT010'),
('29983', 'Xã Long Khánh', 'TT010'),
('29992', 'Xã Long Phú Thuận', 'TT010'),
('30001', 'Xã Tràm Chim', 'TT010'),
('30010', 'Xã Tam Nông', 'TT010'),
('30019', 'Xã An Hoà', 'TT010'),
('30025', 'Xã Phú Cường', 'TT010'),
('30028', 'Xã An Long', 'TT010'),
('30034', 'Xã Phú Thọ', 'TT010'),
('30037', 'Xã Tháp Mười', 'TT010'),
('30043', 'Xã Phương Thịnh', 'TT010'),
('30046', 'Xã Trường Xuân', 'TT010'),
('30055', 'Xã Mỹ Quí', 'TT010'),
('30061', 'Xã Đốc Binh Kiều', 'TT010'),
('30073', 'Xã Thanh Mỹ', 'TT010'),
('30076', 'Xã Mỹ Thọ', 'TT010'),
('30085', 'Xã Ba Sao', 'TT010'),
('30088', 'Xã Phong Mỹ', 'TT010'),
('30112', 'Xã Mỹ Hiệp', 'TT010'),
('30118', 'Xã Bình Hàng Trung', 'TT010'),
('30130', 'Xã Thanh Bình', 'TT010'),
('30154', 'Xã Tân Long', 'TT010'),
('30157', 'Xã Tân Thạnh', 'TT010'),
('30163', 'Xã Bình Thành', 'TT010'),
('30169', 'Xã Lấp Vò', 'TT010'),
('30178', 'Xã Mỹ An Hưng', 'TT010'),
('30184', 'Xã Tân Khánh Trung', 'TT010'),
('30208', 'Xã Hoà Long', 'TT010'),
('30214', 'Xã Tân Dương', 'TT010'),
('30226', 'Xã Lai Vung', 'TT010'),
('30235', 'Xã Phong Hoà', 'TT010'),
('30244', 'Xã Phú Hựu', 'TT010'),
('30253', 'Xã Tân Nhuận Đông', 'TT010'),
('30259', 'Xã Tân Phú Trung', 'TT010'),
('30292', 'Phường Bình Đức', 'TT001'),
('30301', 'Phường Mỹ Thới', 'TT001'),
('30307', 'Phường Long Xuyên', 'TT001'),
('30313', 'Xã Mỹ Hòa Hưng', 'TT001'),
('30316', 'Phường Châu Đốc', 'TT001'),
('30325', 'Phường Vĩnh Tế', 'TT001'),
('30337', 'Xã An Phú', 'TT001'),
('30341', 'Xã Khánh Bình', 'TT001'),
('30346', 'Xã Nhơn Hội', 'TT001'),
('30352', 'Xã Phú Hữu', 'TT001'),
('30367', 'Xã Vĩnh Hậu', 'TT001'),
('30376', 'Phường Tân Châu', 'TT001'),
('30377', 'Phường Long Phú', 'TT001'),
('30385', 'Xã Vĩnh Xương', 'TT001'),
('30388', 'Xã Tân An', 'TT001'),
('30403', 'Xã Châu Phong', 'TT001'),
('30406', 'Xã Phú Tân', 'TT001'),
('30409', 'Xã Chợ Vàm', 'TT001'),
('30421', 'Xã Phú Lâm', 'TT001'),
('30430', 'Xã Hòa Lạc', 'TT001'),
('30436', 'Xã Phú An', 'TT001'),
('30445', 'Xã Bình Thạnh Đông', 'TT001'),
('30463', 'Xã Châu Phú', 'TT001'),
('30469', 'Xã Mỹ Đức', 'TT001'),
('30478', 'Xã Vĩnh Thạnh Trung', 'TT001'),
('30481', 'Xã Thạnh Mỹ Tây', 'TT001'),
('30487', 'Xã Bình Mỹ', 'TT001'),
('30502', 'Phường Thới Sơn', 'TT001'),
('30505', 'Phường Chi Lăng', 'TT001'),
('30520', 'Phường Tịnh Biên', 'TT001'),
('30526', 'Xã An Cư', 'TT001'),
('30538', 'Xã Núi Cấm', 'TT001'),
('30544', 'Xã Tri Tôn', 'TT001'),
('30547', 'Xã Ba Chúc', 'TT001'),
('30568', 'Xã Vĩnh Gia', 'TT001'),
('30577', 'Xã Ô Lâm', 'TT001'),
('30580', 'Xã Cô Tô', 'TT001'),
('30589', 'Xã An Châu', 'TT001'),
('30595', 'Xã Cần Đăng', 'TT001'),
('30604', 'Xã Vĩnh An', 'TT001'),
('30607', 'Xã Bình Hòa', 'TT001'),
('30619', 'Xã Vĩnh Hanh', 'TT001'),
('30628', 'Xã Chợ Mới', 'TT001'),
('30631', 'Xã Long Điền', 'TT001'),
('30643', 'Xã Cù Lao Giêng', 'TT001'),
('30658', 'Xã Nhơn Mỹ', 'TT001'),
('30664', 'Xã Long Kiến', 'TT001'),
('30673', 'Xã Hội An', 'TT001'),
('30682', 'Xã Thoại Sơn', 'TT001'),
('30685', 'Xã Phú Hòa', 'TT001'),
('30688', 'Xã Óc Eo', 'TT001'),
('30691', 'Xã Tây Phú', 'TT001'),
('30697', 'Xã Vĩnh Trạch', 'TT001'),
('30709', 'Xã Định Mỹ', 'TT001'),
('30742', 'Phường Rạch Giá', 'TT001'),
('30760', 'Phường Vĩnh Thông', 'TT001'),
('30766', 'Phường Tô Châu', 'TT001'),
('30769', 'Phường Hà Tiên', 'TT001'),
('30781', 'Xã Tiên Hải', 'TT001'),
('30787', 'Xã Kiên Lương', 'TT001'),
('30790', 'Xã Hòa Điền', 'TT001'),
('30793', 'Xã Vĩnh Điều', 'TT001'),
('30796', 'Xã Giang Thành', 'TT001'),
('30811', 'Xã Sơn Hải', 'TT001'),
('30814', 'Xã Hòn Nghệ', 'TT001'),
('30817', 'Xã Hòn Đất', 'TT001'),
('30823', 'Xã Bình Sơn', 'TT001'),
('30826', 'Xã Bình Giang', 'TT001'),
('30835', 'Xã Sơn Kiên', 'TT001'),
('30838', 'Xã Mỹ Thuận', 'TT001'),
('30850', 'Xã Tân Hiệp', 'TT001'),
('30856', 'Xã Tân Hội', 'TT001'),
('30874', 'Xã Thạnh Đông', 'TT001'),
('30880', 'Xã Châu Thành', 'TT001'),
('30886', 'Xã Thạnh Lộc', 'TT001'),
('30898', 'Xã Bình An', 'TT001'),
('30904', 'Xã Giồng Riềng', 'TT001'),
('30910', 'Xã Thạnh Hưng', 'TT001'),
('30928', 'Xã Ngọc Chúc', 'TT001'),
('30934', 'Xã Hòa Hưng', 'TT001'),
('30943', 'Xã Long Thạnh', 'TT001'),
('30949', 'Xã Hòa Thuận', 'TT001'),
('30952', 'Xã Gò Quao', 'TT001'),
('30958', 'Xã Định Hòa', 'TT001'),
('30970', 'Xã Vĩnh Hòa Hưng', 'TT001'),
('30982', 'Xã Vĩnh Tuy', 'TT001'),
('30985', 'Xã An Biên', 'TT001'),
('30988', 'Xã Tây Yên', 'TT001'),
('31006', 'Xã Đông Thái', 'TT001'),
('31012', 'Xã Vĩnh Hòa', 'TT001'),
('31018', 'Xã An Minh', 'TT001'),
('31024', 'Xã Đông Hòa', 'TT001'),
('31027', 'Xã U Minh Thượng', 'TT001'),
('31031', 'Xã Tân Thạnh', 'TT001'),
('31036', 'Xã Đông Hưng', 'TT001'),
('31042', 'Xã Vân Khánh', 'TT001'),
('31051', 'Xã Vĩnh Phong', 'TT001'),
('31064', 'Xã Vĩnh Bình', 'TT001'),
('31069', 'Xã Vĩnh Thuận', 'TT001'),
('31078', 'Đặc khu Phú Quốc', 'TT001'),
('31105', 'Đặc khu Thổ Châu', 'TT001'),
('31108', 'Đặc khu Kiên Hải', 'TT001'),
('31120', 'Phường Cái Khế', 'TT005'),
('31135', 'Phường Ninh Kiều', 'TT005'),
('31147', 'Phường Tân An', 'TT005'),
('31150', 'Phường An Bình', 'TT005'),
('31153', 'Phường Ô Môn', 'TT005'),
('31157', 'Phường Thới Long', 'TT005'),
('31162', 'Phường Phước Thới', 'TT005'),
('31168', 'Phường Bình Thủy', 'TT005'),
('31174', 'Phường Thới An Đông', 'TT005'),
('31183', 'Phường Long Tuyền', 'TT005'),
('31186', 'Phường Cái Răng', 'TT005'),
('31201', 'Phường Hưng Phú', 'TT005'),
('31207', 'Phường Thốt Nốt', 'TT005'),
('31213', 'Phường Tân Lộc', 'TT005'),
('31217', 'Phường Trung Nhứt', 'TT005'),
('31228', 'Phường Thuận Hưng', 'TT005'),
('31231', 'Xã Thạnh An', 'TT005'),
('31232', 'Xã Vĩnh Thạnh', 'TT005'),
('31237', 'Xã Vĩnh Trinh', 'TT005'),
('31246', 'Xã Thạnh Quới', 'TT005'),
('31249', 'Xã Thạnh Phú', 'TT005'),
('31255', 'Xã Trung Hưng', 'TT005'),
('31258', 'Xã Thới Lai', 'TT005'),
('31261', 'Xã Cờ Đỏ', 'TT005'),
('31264', 'Xã Thới Hưng', 'TT005'),
('31273', 'Xã Đông Hiệp', 'TT005'),
('31282', 'Xã Đông Thuận', 'TT005'),
('31288', 'Xã Trường Thành', 'TT005'),
('31294', 'Xã Trường Xuân', 'TT005'),
('31299', 'Xã Phong Điền', 'TT005'),
('31309', 'Xã Trường Long', 'TT005'),
('31315', 'Xã Nhơn Ái', 'TT005'),
('31321', 'Phường Vị Thanh', 'TT005'),
('31333', 'Phường Vị Tân', 'TT005'),
('31338', 'Xã Hỏa Lựu', 'TT005'),
('31340', 'Phường Ngã Bảy', 'TT005'),
('31342', 'Xã Tân Hòa', 'TT005'),
('31348', 'Xã Trường Long Tây', 'TT005'),
('31360', 'Xã Thạnh Xuân', 'TT005'),
('31366', 'Xã Châu Thành', 'TT005'),
('31369', 'Xã Đông Phước', 'TT005'),
('31378', 'Xã Phú Hữu', 'TT005'),
('31393', 'Xã Hòa An', 'TT005'),
('31396', 'Xã Hiệp Hưng', 'TT005'),
('31399', 'Xã Tân Bình', 'TT005'),
('31408', 'Xã Thạnh Hòa', 'TT005'),
('31411', 'Phường Đại Thành', 'TT005'),
('31420', 'Xã Phụng Hiệp', 'TT005'),
('31426', 'Xã Phương Bình', 'TT005'),
('31432', 'Xã Tân Phước Hưng', 'TT005'),
('31441', 'Xã Vị Thủy', 'TT005'),
('31453', 'Xã Vĩnh Thuận Đông', 'TT005'),
('31459', 'Xã Vĩnh Tường', 'TT005'),
('31465', 'Xã Vị Thanh 1', 'TT005'),
('31471', 'Phường Long Mỹ', 'TT005'),
('31473', 'Phường Long Bình', 'TT005'),
('31480', 'Phường Long Phú 1', 'TT005'),
('31489', 'Xã Vĩnh Viễn', 'TT005'),
('31492', 'Xã Lương Tâm', 'TT005'),
('31495', 'Xã Xà Phiên', 'TT005'),
('31507', 'Phường Sóc Trăng', 'TT005'),
('31510', 'Phường Phú Lợi', 'TT005'),
('31528', 'Xã Kế Sách', 'TT005'),
('31531', 'Xã An Lạc Thôn', 'TT005'),
('31537', 'Xã Phong Nẫm', 'TT005'),
('31540', 'Xã Thới An Hội', 'TT005'),
('31552', 'Xã Nhơn Mỹ', 'TT005'),
('31561', 'Xã Đại Hải', 'TT005'),
('31567', 'Xã Mỹ Tú', 'TT005'),
('31569', 'Xã Phú Tâm', 'TT005'),
('31570', 'Xã Hồ Đắc Kiện', 'TT005'),
('31579', 'Xã Long Hưng', 'TT005'),
('31582', 'Xã Thuận Hòa', 'TT005'),
('31591', 'Xã Mỹ Hương', 'TT005'),
('31594', 'Xã An Ninh', 'TT005'),
('31603', 'Xã Mỹ Phước', 'TT005'),
('31615', 'Xã An Thạnh', 'TT005'),
('31633', 'Xã Cù Lao Dung', 'TT005'),
('31639', 'Xã Long Phú', 'TT005'),
('31645', 'Xã Đại Ngãi', 'TT005'),
('31654', 'Xã Trường Khánh', 'TT005'),
('31666', 'Xã Tân Thạnh', 'TT005'),
('31673', 'Xã Trần Đề', 'TT005'),
('31675', 'Xã Liêu Tú', 'TT005'),
('31679', 'Xã Lịch Hội Thượng', 'TT005'),
('31684', 'Phường Mỹ Xuyên', 'TT005'),
('31687', 'Xã Tài Văn', 'TT005'),
('31699', 'Xã Thạnh Thới An', 'TT005'),
('31708', 'Xã Nhu Gia', 'TT005'),
('31717', 'Xã Hòa Tú', 'TT005'),
('31723', 'Xã Ngọc Tố', 'TT005'),
('31726', 'Xã Gia Hòa', 'TT005'),
('31732', 'Phường Ngã Năm', 'TT005'),
('31741', 'Xã Tân Long', 'TT005'),
('31753', 'Phường Mỹ Quới', 'TT005'),
('31756', 'Xã Phú Lộc', 'TT005'),
('31759', 'Xã Lâm Tân', 'TT005'),
('31777', 'Xã Vĩnh Lợi', 'TT005'),
('31783', 'Phường Vĩnh Châu', 'TT005'),
('31789', 'Phường Khánh Hòa', 'TT005'),
('31795', 'Xã Vĩnh Hải', 'TT005'),
('31804', 'Phường Vĩnh Phước', 'TT005'),
('31810', 'Xã Lai Hòa', 'TT005'),
('31825', 'Phường Bạc Liêu', 'TT004'),
('31834', 'Phường Vĩnh Trạch', 'TT004'),
('31840', 'Phường Hiệp Thành', 'TT004'),
('31843', 'Xã Hồng Dân', 'TT004'),
('31849', 'Xã Ninh Quới', 'TT004'),
('31858', 'Xã Vĩnh Lộc', 'TT004'),
('31864', 'Xã Ninh Thạnh Lợi', 'TT004'),
('31867', 'Xã Phước Long', 'TT004'),
('31876', 'Xã Vĩnh Phước', 'TT004'),
('31882', 'Xã Vĩnh Thanh', 'TT004'),
('31885', 'Xã Phong Hiệp', 'TT004'),
('31891', 'Xã Hoà Bình', 'TT004'),
('31894', 'Xã Châu Thới', 'TT004'),
('31900', 'Xã Vĩnh Lợi', 'TT004'),
('31906', 'Xã Hưng Hội', 'TT004'),
('31918', 'Xã Vĩnh Mỹ', 'TT004'),
('31927', 'Xã Vĩnh Hậu', 'TT004'),
('31942', 'Phường Giá Rai', 'TT004'),
('31951', 'Phường Láng Tròn', 'TT004'),
('31957', 'Xã Phong Thạnh', 'TT004'),
('31972', 'Xã Gành Hào', 'TT004'),
('31975', 'Xã Đông Hải', 'TT004'),
('31985', 'Xã Long Điền', 'TT004'),
('31988', 'Xã An Trạch', 'TT004'),
('31993', 'Xã Định Thành', 'TT004'),
('32002', 'Phường An Xuyên', 'TT004'),
('32014', 'Phường Lý Văn Lâm', 'TT004'),
('32025', 'Phường Tân Thành', 'TT004'),
('32041', 'Phường Hoà Thành', 'TT004'),
('32044', 'Xã Nguyễn Phích', 'TT004'),
('32047', 'Xã U Minh', 'TT004'),
('32059', 'Xã Khánh An', 'TT004'),
('32062', 'Xã Khánh Lâm', 'TT004'),
('32065', 'Xã Thới Bình', 'TT004'),
('32069', 'Xã Biển Bạch', 'TT004'),
('32071', 'Xã Trí Phải', 'TT004'),
('32083', 'Xã Tân Lộc', 'TT004'),
('32092', 'Xã Hồ Thị Kỷ', 'TT004'),
('32095', 'Xã Trần Văn Thời', 'TT004'),
('32098', 'Xã Sông Đốc', 'TT004'),
('32104', 'Xã Đá Bạc', 'TT004'),
('32110', 'Xã Khánh Bình', 'TT004'),
('32119', 'Xã Khánh Hưng', 'TT004'),
('32128', 'Xã Cái Nước', 'TT004'),
('32134', 'Xã Lương Thế Trân', 'TT004'),
('32137', 'Xã Tân Hưng', 'TT004'),
('32140', 'Xã Hưng Mỹ', 'TT004'),
('32152', 'Xã Đầm Dơi', 'TT004'),
('32155', 'Xã Tạ An Khương', 'TT004'),
('32161', 'Xã Trần Phán', 'TT004'),
('32167', 'Xã Tân Thuận', 'TT004'),
('32182', 'Xã Quách Phẩm', 'TT004'),
('32185', 'Xã Thanh Tùng', 'TT004'),
('32188', 'Xã Tân Tiến', 'TT004'),
('32191', 'Xã Năm Căn', 'TT004'),
('32201', 'Xã Đất Mới', 'TT004'),
('32206', 'Xã Tam Giang', 'TT004'),
('32212', 'Xã Cái Đôi Vàm', 'TT004'),
('32214', 'Xã Phú Mỹ', 'TT004'),
('32218', 'Xã Phú Tân', 'TT004'),
('32227', 'Xã Nguyễn Việt Khái', 'TT004'),
('32236', 'Xã Tân Ân', 'TT004'),
('32244', 'Xã Phan Ngọc Hiển', 'TT004'),
('32248', 'Xã Đất Mũi', 'TT004');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `can_bo`
--
ALTER TABLE `can_bo`
  ADD PRIMARY KEY (`ma_nguoi_dung`),
  ADD KEY `fk_cb_mon` (`mon_day`),
  ADD KEY `fk_cb_vtl` (`ma_vi_tri_lam`),
  ADD KEY `fk_cb_ncv` (`ma_nhom_chuc_vu`),
  ADD KEY `fk_cb_ht` (`ma_hinh_thuc`),
  ADD KEY `fk_cb_tr` (`ma_truong`);

--
-- Indexes for table `chi_tiet_tkb`
--
ALTER TABLE `chi_tiet_tkb`
  ADD PRIMARY KEY (`ma_tkb`,`thu`,`tiet`);

--
-- Indexes for table `danh_gia_mon_hoc`
--
ALTER TABLE `danh_gia_mon_hoc`
  ADD PRIMARY KEY (`ma_hoc_sinh`,`ma_mon_hoc`,`hoc_ky`,`ma_nam`),
  ADD KEY `fk_dgm_mon` (`ma_mon_hoc`),
  ADD KEY `fk_dgm_hknh` (`hoc_ky`,`ma_nam`);

--
-- Indexes for table `danh_gia_pcnl`
--
ALTER TABLE `danh_gia_pcnl`
  ADD PRIMARY KEY (`ma_hoc_sinh`,`hoc_ky`,`ma_nam`,`ma_pcnl`),
  ADD KEY `fk_dgp_hknh` (`hoc_ky`,`ma_nam`),
  ADD KEY `fk_dgp_pcnl` (`ma_pcnl`);

--
-- Indexes for table `dan_toc`
--
ALTER TABLE `dan_toc`
  ADD PRIMARY KEY (`ma_dan_toc`);

--
-- Indexes for table `day_thay`
--
ALTER TABLE `day_thay`
  ADD PRIMARY KEY (`ma_day_thay`),
  ADD UNIQUE KEY `uq_day_thay` (`ma_tkb`,`ngay_day`),
  ADD KEY `fk_dth_don` (`ma_don`),
  ADD KEY `fk_dth_cb` (`ma_can_bo_thay`);

--
-- Indexes for table `dia_chi_chi_tiet`
--
ALTER TABLE `dia_chi_chi_tiet`
  ADD PRIMARY KEY (`ma_nguoi_dung`,`ma_loai_dia_chi`,`ma_tinh_thanh`,`ma_xa_phuong`),
  ADD KEY `fk_dc_ldc` (`ma_loai_dia_chi`),
  ADD KEY `fk_dc_tinh` (`ma_tinh_thanh`),
  ADD KEY `fk_dc_xp` (`ma_xa_phuong`);

--
-- Indexes for table `diem_danh`
--
ALTER TABLE `diem_danh`
  ADD PRIMARY KEY (`ma_diem_danh`),
  ADD UNIQUE KEY `uq_dd` (`ma_hoc_sinh`,`ngay`,`tiet_hoc`),
  ADD KEY `fk_dd_gv` (`ma_giao_vien`),
  ADD KEY `fk_dd_lh` (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`);

--
-- Indexes for table `diem_truong`
--
ALTER TABLE `diem_truong`
  ADD PRIMARY KEY (`ma_diem_truong`),
  ADD KEY `fk_dt_tr` (`ma_truong`);

--
-- Indexes for table `doi_tuong`
--
ALTER TABLE `doi_tuong`
  ADD PRIMARY KEY (`ma_doi_tuong`);

--
-- Indexes for table `don_xin_nghi`
--
ALTER TABLE `don_xin_nghi`
  ADD PRIMARY KEY (`ma_don`),
  ADD KEY `fk_dxn_cb` (`ma_can_bo`),
  ADD KEY `fk_dxn_duyet` (`nguoi_duyet`);

--
-- Indexes for table `hinh_thuc_hop_dong`
--
ALTER TABLE `hinh_thuc_hop_dong`
  ADD PRIMARY KEY (`ma_hinh_thuc`);

--
-- Indexes for table `hoc_ba`
--
ALTER TABLE `hoc_ba`
  ADD PRIMARY KEY (`ma_hoc_ba`),
  ADD UNIQUE KEY `uq_hb_hs_nam` (`ma_hoc_sinh`,`ma_nam`),
  ADD KEY `fk_hb_lh` (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`);

--
-- Indexes for table `hoc_ky`
--
ALTER TABLE `hoc_ky`
  ADD PRIMARY KEY (`hoc_ky`);

--
-- Indexes for table `hoc_ky_nam_hoc`
--
ALTER TABLE `hoc_ky_nam_hoc`
  ADD PRIMARY KEY (`hoc_ky`,`ma_nam`),
  ADD KEY `fk_hknh_nh` (`ma_nam`);

--
-- Indexes for table `hoc_sinh`
--
ALTER TABLE `hoc_sinh`
  ADD PRIMARY KEY (`ma_nguoi_dung`),
  ADD KEY `fk_hs_dt` (`ma_diem_truong`);

--
-- Indexes for table `hoc_sinh_lop`
--
ALTER TABLE `hoc_sinh_lop`
  ADD PRIMARY KEY (`ma_hoc_sinh`,`ma_nam`),
  ADD KEY `fk_hsl_lh` (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`);

--
-- Indexes for table `khoa_diem`
--
ALTER TABLE `khoa_diem`
  ADD PRIMARY KEY (`ma_truong`,`ma_nam`,`hoc_ky`),
  ADD KEY `fk_kd_hknh` (`hoc_ky`,`ma_nam`);

--
-- Indexes for table `khoi`
--
ALTER TABLE `khoi`
  ADD PRIMARY KEY (`khoi`);

--
-- Indexes for table `loai_dia_chi`
--
ALTER TABLE `loai_dia_chi`
  ADD PRIMARY KEY (`ma_loai_dia_chi`);

--
-- Indexes for table `lop_hoc`
--
ALTER TABLE `lop_hoc`
  ADD PRIMARY KEY (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`),
  ADD KEY `fk_lh_khoi` (`khoi`),
  ADD KEY `fk_lh_nl` (`ma_nhom_lop`),
  ADD KEY `fk_lh_cn` (`chu_nhiem`),
  ADD KEY `fk_lh_tr` (`ma_truong`),
  ADD KEY `fk_lh_nh` (`ma_nam`);

--
-- Indexes for table `mon_hoc`
--
ALTER TABLE `mon_hoc`
  ADD PRIMARY KEY (`ma_mon`);

--
-- Indexes for table `mon_hoc_khoi`
--
ALTER TABLE `mon_hoc_khoi`
  ADD PRIMARY KEY (`ma_mon`,`khoi`),
  ADD KEY `khoi` (`khoi`);

--
-- Indexes for table `nam_hoc`
--
ALTER TABLE `nam_hoc`
  ADD PRIMARY KEY (`ma_nam`);

--
-- Indexes for table `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD PRIMARY KEY (`ma_nguoi_dung`),
  ADD UNIQUE KEY `uq_nd_cccd` (`so_cccd`),
  ADD UNIQUE KEY `uq_nd_email` (`email`),
  ADD KEY `fk_nd_qt` (`ma_quoc_tich`),
  ADD KEY `fk_nd_dt` (`ma_dan_toc`),
  ADD KEY `fk_nd_vt` (`ma_vai_tro`);

--
-- Indexes for table `nhan_thong_bao`
--
ALTER TABLE `nhan_thong_bao`
  ADD PRIMARY KEY (`ma_thong_bao`,`ma_nguoi_nhan`),
  ADD KEY `fk_ntb_nd` (`ma_nguoi_nhan`);

--
-- Indexes for table `nhom_chuc_vu`
--
ALTER TABLE `nhom_chuc_vu`
  ADD PRIMARY KEY (`ma_nhom_chuc_vu`);

--
-- Indexes for table `nhom_lop`
--
ALTER TABLE `nhom_lop`
  ADD PRIMARY KEY (`ma_nhom_lop`);

--
-- Indexes for table `pham_chat_nang_luc`
--
ALTER TABLE `pham_chat_nang_luc`
  ADD PRIMARY KEY (`ma_pcnl`);

--
-- Indexes for table `phan_cong_day`
--
ALTER TABLE `phan_cong_day`
  ADD PRIMARY KEY (`ma_phan_cong_day`),
  ADD UNIQUE KEY `uq_pcd` (`ma_nguoi_dung`,`ma_mon`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`,`hoc_ky`),
  ADD KEY `fk_pcd_mon` (`ma_mon`),
  ADD KEY `fk_pcd_hknh` (`hoc_ky`,`ma_nam`),
  ADD KEY `fk_pcd_lh` (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`);

--
-- Indexes for table `phan_cong_mon_hoc`
--
ALTER TABLE `phan_cong_mon_hoc`
  ADD PRIMARY KEY (`ma_phan_cong`),
  ADD UNIQUE KEY `uq_pcmh_giao_vien_mon` (`ma_can_bo`,`ma_mon`,`ma_nam`,`hoc_ky`),
  ADD KEY `fk_pcmh_mon` (`ma_mon`),
  ADD KEY `fk_pcmh_hoc_ky_nam` (`hoc_ky`,`ma_nam`);

--
-- Indexes for table `phan_cong_to`
--
ALTER TABLE `phan_cong_to`
  ADD PRIMARY KEY (`ma_to_chuyen_mon`,`ma_can_bo`),
  ADD KEY `fk_pct_cb` (`ma_can_bo`);

--
-- Indexes for table `quoc_tich`
--
ALTER TABLE `quoc_tich`
  ADD PRIMARY KEY (`ma_quoc_tich`);

--
-- Indexes for table `tai_khoan`
--
ALTER TABLE `tai_khoan`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_tk_nd` (`ma_nguoi_dung`);

--
-- Indexes for table `thoi_khoa_bieu`
--
ALTER TABLE `thoi_khoa_bieu`
  ADD PRIMARY KEY (`ma_tkb`),
  ADD UNIQUE KEY `uq_tkb` (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`,`ma_mon_hoc`,`hoc_ky`,`ngay_ap_dung`),
  ADD KEY `fk_tkb_mon` (`ma_mon_hoc`),
  ADD KEY `fk_tkb_cb` (`ma_can_bo`),
  ADD KEY `fk_tkb_hknh` (`hoc_ky`,`ma_nam`),
  ADD KEY `fk_tkb_lh` (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`);

--
-- Indexes for table `thong_bao`
--
ALTER TABLE `thong_bao`
  ADD PRIMARY KEY (`ma_thong_bao`),
  ADD KEY `fk_tb_tr` (`ma_truong`),
  ADD KEY `fk_tb_ng` (`ma_nguoi_gui`),
  ADD KEY `fk_tb_dt` (`ma_doi_tuong`);

--
-- Indexes for table `tinh_thanh`
--
ALTER TABLE `tinh_thanh`
  ADD PRIMARY KEY (`ma_tinh_thanh`);

--
-- Indexes for table `to_chuyen_mon`
--
ALTER TABLE `to_chuyen_mon`
  ADD PRIMARY KEY (`ma_to_chuyen_mon`);

--
-- Indexes for table `truong`
--
ALTER TABLE `truong`
  ADD PRIMARY KEY (`ma_truong`);

--
-- Indexes for table `vai_tro`
--
ALTER TABLE `vai_tro`
  ADD PRIMARY KEY (`ma_vai_tro`);

--
-- Indexes for table `vi_tri_lam_viec`
--
ALTER TABLE `vi_tri_lam_viec`
  ADD PRIMARY KEY (`ma_vi_tri_lam`);

--
-- Indexes for table `xa_phuong`
--
ALTER TABLE `xa_phuong`
  ADD PRIMARY KEY (`ma_xa_phuong`),
  ADD KEY `fk_xp_tinh` (`ma_tinh_thanh`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `can_bo`
--
ALTER TABLE `can_bo`
  ADD CONSTRAINT `fk_cb_ht` FOREIGN KEY (`ma_hinh_thuc`) REFERENCES `hinh_thuc_hop_dong` (`ma_hinh_thuc`),
  ADD CONSTRAINT `fk_cb_mon` FOREIGN KEY (`mon_day`) REFERENCES `mon_hoc` (`ma_mon`),
  ADD CONSTRAINT `fk_cb_ncv` FOREIGN KEY (`ma_nhom_chuc_vu`) REFERENCES `nhom_chuc_vu` (`ma_nhom_chuc_vu`),
  ADD CONSTRAINT `fk_cb_nd` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_cb_tr` FOREIGN KEY (`ma_truong`) REFERENCES `truong` (`ma_truong`),
  ADD CONSTRAINT `fk_cb_vtl` FOREIGN KEY (`ma_vi_tri_lam`) REFERENCES `vi_tri_lam_viec` (`ma_vi_tri_lam`);

--
-- Constraints for table `chi_tiet_tkb`
--
ALTER TABLE `chi_tiet_tkb`
  ADD CONSTRAINT `fk_ct_tkb` FOREIGN KEY (`ma_tkb`) REFERENCES `thoi_khoa_bieu` (`ma_tkb`) ON DELETE CASCADE;

--
-- Constraints for table `danh_gia_mon_hoc`
--
ALTER TABLE `danh_gia_mon_hoc`
  ADD CONSTRAINT `fk_dgm_hknh` FOREIGN KEY (`hoc_ky`,`ma_nam`) REFERENCES `hoc_ky_nam_hoc` (`hoc_ky`, `ma_nam`),
  ADD CONSTRAINT `fk_dgm_hs` FOREIGN KEY (`ma_hoc_sinh`) REFERENCES `hoc_sinh` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_dgm_mon` FOREIGN KEY (`ma_mon_hoc`) REFERENCES `mon_hoc` (`ma_mon`);

--
-- Constraints for table `danh_gia_pcnl`
--
ALTER TABLE `danh_gia_pcnl`
  ADD CONSTRAINT `fk_dgp_hknh` FOREIGN KEY (`hoc_ky`,`ma_nam`) REFERENCES `hoc_ky_nam_hoc` (`hoc_ky`, `ma_nam`),
  ADD CONSTRAINT `fk_dgp_hs` FOREIGN KEY (`ma_hoc_sinh`) REFERENCES `hoc_sinh` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_dgp_pcnl` FOREIGN KEY (`ma_pcnl`) REFERENCES `pham_chat_nang_luc` (`ma_pcnl`);

--
-- Constraints for table `day_thay`
--
ALTER TABLE `day_thay`
  ADD CONSTRAINT `fk_dth_cb` FOREIGN KEY (`ma_can_bo_thay`) REFERENCES `can_bo` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_dth_don` FOREIGN KEY (`ma_don`) REFERENCES `don_xin_nghi` (`ma_don`),
  ADD CONSTRAINT `fk_dth_tkb` FOREIGN KEY (`ma_tkb`) REFERENCES `thoi_khoa_bieu` (`ma_tkb`);

--
-- Constraints for table `dia_chi_chi_tiet`
--
ALTER TABLE `dia_chi_chi_tiet`
  ADD CONSTRAINT `fk_dc_ldc` FOREIGN KEY (`ma_loai_dia_chi`) REFERENCES `loai_dia_chi` (`ma_loai_dia_chi`),
  ADD CONSTRAINT `fk_dc_nd` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_dc_tinh` FOREIGN KEY (`ma_tinh_thanh`) REFERENCES `tinh_thanh` (`ma_tinh_thanh`),
  ADD CONSTRAINT `fk_dc_xp` FOREIGN KEY (`ma_xa_phuong`) REFERENCES `xa_phuong` (`ma_xa_phuong`);

--
-- Constraints for table `diem_danh`
--
ALTER TABLE `diem_danh`
  ADD CONSTRAINT `fk_dd_gv` FOREIGN KEY (`ma_giao_vien`) REFERENCES `can_bo` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_dd_hs` FOREIGN KEY (`ma_hoc_sinh`) REFERENCES `hoc_sinh` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_dd_lh` FOREIGN KEY (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`) REFERENCES `lop_hoc` (`ma_truong`, `ma_nam`, `khoi`, `ma_nhom_lop`, `stt`);

--
-- Constraints for table `diem_truong`
--
ALTER TABLE `diem_truong`
  ADD CONSTRAINT `fk_dt_tr` FOREIGN KEY (`ma_truong`) REFERENCES `truong` (`ma_truong`);

--
-- Constraints for table `don_xin_nghi`
--
ALTER TABLE `don_xin_nghi`
  ADD CONSTRAINT `fk_dxn_cb` FOREIGN KEY (`ma_can_bo`) REFERENCES `can_bo` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_dxn_duyet` FOREIGN KEY (`nguoi_duyet`) REFERENCES `can_bo` (`ma_nguoi_dung`);

--
-- Constraints for table `hoc_ba`
--
ALTER TABLE `hoc_ba`
  ADD CONSTRAINT `fk_hb_hs` FOREIGN KEY (`ma_hoc_sinh`) REFERENCES `hoc_sinh` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_hb_lh` FOREIGN KEY (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`) REFERENCES `lop_hoc` (`ma_truong`, `ma_nam`, `khoi`, `ma_nhom_lop`, `stt`);

--
-- Constraints for table `hoc_ky_nam_hoc`
--
ALTER TABLE `hoc_ky_nam_hoc`
  ADD CONSTRAINT `fk_hknh_hk` FOREIGN KEY (`hoc_ky`) REFERENCES `hoc_ky` (`hoc_ky`),
  ADD CONSTRAINT `fk_hknh_nh` FOREIGN KEY (`ma_nam`) REFERENCES `nam_hoc` (`ma_nam`);

--
-- Constraints for table `hoc_sinh`
--
ALTER TABLE `hoc_sinh`
  ADD CONSTRAINT `fk_hs_dt` FOREIGN KEY (`ma_diem_truong`) REFERENCES `diem_truong` (`ma_diem_truong`),
  ADD CONSTRAINT `fk_hs_nd` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`);

--
-- Constraints for table `hoc_sinh_lop`
--
ALTER TABLE `hoc_sinh_lop`
  ADD CONSTRAINT `fk_hsl_hs` FOREIGN KEY (`ma_hoc_sinh`) REFERENCES `hoc_sinh` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_hsl_lh` FOREIGN KEY (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`) REFERENCES `lop_hoc` (`ma_truong`, `ma_nam`, `khoi`, `ma_nhom_lop`, `stt`);

--
-- Constraints for table `khoa_diem`
--
ALTER TABLE `khoa_diem`
  ADD CONSTRAINT `fk_kd_hknh` FOREIGN KEY (`hoc_ky`,`ma_nam`) REFERENCES `hoc_ky_nam_hoc` (`hoc_ky`, `ma_nam`),
  ADD CONSTRAINT `fk_kd_tr` FOREIGN KEY (`ma_truong`) REFERENCES `truong` (`ma_truong`);

--
-- Constraints for table `lop_hoc`
--
ALTER TABLE `lop_hoc`
  ADD CONSTRAINT `fk_lh_cn` FOREIGN KEY (`chu_nhiem`) REFERENCES `can_bo` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_lh_khoi` FOREIGN KEY (`khoi`) REFERENCES `khoi` (`khoi`),
  ADD CONSTRAINT `fk_lh_nh` FOREIGN KEY (`ma_nam`) REFERENCES `nam_hoc` (`ma_nam`),
  ADD CONSTRAINT `fk_lh_nl` FOREIGN KEY (`ma_nhom_lop`) REFERENCES `nhom_lop` (`ma_nhom_lop`),
  ADD CONSTRAINT `fk_lh_tr` FOREIGN KEY (`ma_truong`) REFERENCES `truong` (`ma_truong`);

--
-- Constraints for table `mon_hoc_khoi`
--
ALTER TABLE `mon_hoc_khoi`
  ADD CONSTRAINT `mon_hoc_khoi_ibfk_1` FOREIGN KEY (`ma_mon`) REFERENCES `mon_hoc` (`ma_mon`),
  ADD CONSTRAINT `mon_hoc_khoi_ibfk_2` FOREIGN KEY (`khoi`) REFERENCES `khoi` (`khoi`);

--
-- Constraints for table `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD CONSTRAINT `fk_nd_dt` FOREIGN KEY (`ma_dan_toc`) REFERENCES `dan_toc` (`ma_dan_toc`),
  ADD CONSTRAINT `fk_nd_qt` FOREIGN KEY (`ma_quoc_tich`) REFERENCES `quoc_tich` (`ma_quoc_tich`),
  ADD CONSTRAINT `fk_nd_vt` FOREIGN KEY (`ma_vai_tro`) REFERENCES `vai_tro` (`ma_vai_tro`);

--
-- Constraints for table `nhan_thong_bao`
--
ALTER TABLE `nhan_thong_bao`
  ADD CONSTRAINT `fk_ntb_nd` FOREIGN KEY (`ma_nguoi_nhan`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_ntb_tb` FOREIGN KEY (`ma_thong_bao`) REFERENCES `thong_bao` (`ma_thong_bao`) ON DELETE CASCADE;

--
-- Constraints for table `phan_cong_day`
--
ALTER TABLE `phan_cong_day`
  ADD CONSTRAINT `fk_pcd_cb` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `can_bo` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_pcd_hknh` FOREIGN KEY (`hoc_ky`,`ma_nam`) REFERENCES `hoc_ky_nam_hoc` (`hoc_ky`, `ma_nam`),
  ADD CONSTRAINT `fk_pcd_lh` FOREIGN KEY (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`) REFERENCES `lop_hoc` (`ma_truong`, `ma_nam`, `khoi`, `ma_nhom_lop`, `stt`),
  ADD CONSTRAINT `fk_pcd_mon` FOREIGN KEY (`ma_mon`) REFERENCES `mon_hoc` (`ma_mon`);

--
-- Constraints for table `phan_cong_mon_hoc`
--
ALTER TABLE `phan_cong_mon_hoc`
  ADD CONSTRAINT `fk_pcmh_can_bo` FOREIGN KEY (`ma_can_bo`) REFERENCES `can_bo` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_pcmh_hoc_ky_nam` FOREIGN KEY (`hoc_ky`,`ma_nam`) REFERENCES `hoc_ky_nam_hoc` (`hoc_ky`, `ma_nam`),
  ADD CONSTRAINT `fk_pcmh_mon` FOREIGN KEY (`ma_mon`) REFERENCES `mon_hoc` (`ma_mon`);

--
-- Constraints for table `phan_cong_to`
--
ALTER TABLE `phan_cong_to`
  ADD CONSTRAINT `fk_pct_cb` FOREIGN KEY (`ma_can_bo`) REFERENCES `can_bo` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_pct_to` FOREIGN KEY (`ma_to_chuyen_mon`) REFERENCES `to_chuyen_mon` (`ma_to_chuyen_mon`);

--
-- Constraints for table `tai_khoan`
--
ALTER TABLE `tai_khoan`
  ADD CONSTRAINT `fk_tk_nd` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`);

--
-- Constraints for table `thoi_khoa_bieu`
--
ALTER TABLE `thoi_khoa_bieu`
  ADD CONSTRAINT `fk_tkb_cb` FOREIGN KEY (`ma_can_bo`) REFERENCES `can_bo` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_tkb_hknh` FOREIGN KEY (`hoc_ky`,`ma_nam`) REFERENCES `hoc_ky_nam_hoc` (`hoc_ky`, `ma_nam`),
  ADD CONSTRAINT `fk_tkb_lh` FOREIGN KEY (`ma_truong`,`ma_nam`,`khoi`,`ma_nhom_lop`,`stt`) REFERENCES `lop_hoc` (`ma_truong`, `ma_nam`, `khoi`, `ma_nhom_lop`, `stt`),
  ADD CONSTRAINT `fk_tkb_mon` FOREIGN KEY (`ma_mon_hoc`) REFERENCES `mon_hoc` (`ma_mon`);

--
-- Constraints for table `thong_bao`
--
ALTER TABLE `thong_bao`
  ADD CONSTRAINT `fk_tb_dt` FOREIGN KEY (`ma_doi_tuong`) REFERENCES `doi_tuong` (`ma_doi_tuong`),
  ADD CONSTRAINT `fk_tb_ng` FOREIGN KEY (`ma_nguoi_gui`) REFERENCES `can_bo` (`ma_nguoi_dung`),
  ADD CONSTRAINT `fk_tb_tr` FOREIGN KEY (`ma_truong`) REFERENCES `truong` (`ma_truong`);

--
-- Constraints for table `xa_phuong`
--
ALTER TABLE `xa_phuong`
  ADD CONSTRAINT `fk_xp_tinh` FOREIGN KEY (`ma_tinh_thanh`) REFERENCES `tinh_thanh` (`ma_tinh_thanh`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
