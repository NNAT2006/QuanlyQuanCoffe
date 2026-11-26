-- =====================================================================
-- CSDL cho hệ thống quản lý quán cà phê (cafe_db)
-- Tương thích MySQL 5.7+ / MariaDB 10.2+
-- LƯU Ý: file này xóa và tạo lại toàn bộ các bảng, chỉ dùng để cài mới.
-- Tài khoản mẫu: admin / 123456 (quản trị viên), nhanvien1 / 123456, nhanvien2 / 123456 (nhân viên)
-- =====================================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS cafe_db
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafe_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS kho_phieu;
DROP TABLE IF EXISTS nguyenlieu;
DROP TABLE IF EXISTS nhacungcap;
DROP TABLE IF EXISTS dat_ban;
DROP TABLE IF EXISTS chitietdonhang;
DROP TABLE IF EXISTS donhang;
DROP TABLE IF EXISTS douong;
DROP TABLE IF EXISTS loaidouong;
DROP TABLE IF EXISTS ban;
DROP TABLE IF EXISTS nhanvien;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS admin;
SET FOREIGN_KEY_CHECKS = 1;

-- Bảng nhân viên và quản trị viên (vaitro: admin | nhanvien)
CREATE TABLE nhanvien (
  id_nhanvien INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  hoten VARCHAR(100) NOT NULL,
  sdt VARCHAR(20) NULL,
  vaitro ENUM('admin','nhanvien') NOT NULL DEFAULT 'nhanvien',
  trangthai TINYINT(1) NOT NULL DEFAULT 1,
  ngaytao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Bảng loại đồ uống
CREATE TABLE loaidouong (
  id_loai INT AUTO_INCREMENT PRIMARY KEY,
  tenloai VARCHAR(100) NOT NULL UNIQUE
);

-- Bảng đồ uống (trangthai: 1 = đang bán, 0 = ngừng bán)
CREATE TABLE douong (
  id_douong INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(255) NOT NULL,
  gia DECIMAL(12,2) NOT NULL,
  id_loai INT NULL,
  hinh_anh VARCHAR(255) NULL,
  trangthai TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (id_loai) REFERENCES loaidouong(id_loai) ON DELETE RESTRICT
);

-- Bảng bàn trong quán (trangthai: trong | cokhach)
CREATE TABLE ban (
  id_ban INT AUTO_INCREMENT PRIMARY KEY,
  tenban VARCHAR(50) NOT NULL UNIQUE,
  succhua INT NOT NULL DEFAULT 2,
  trangthai ENUM('trong','cokhach') NOT NULL DEFAULT 'trong'
);

-- Bảng đơn hàng
-- hinhthuc: taiquan (nhân viên tạo tại quầy, có bàn) | giaohang (khách đặt online, có địa chỉ)
-- trangthai: cho -> phache -> hoanthanh, hoặc dahuy
CREATE TABLE donhang (
  id_donhang INT AUTO_INCREMENT PRIMARY KEY,
  hoten_kh VARCHAR(255) NOT NULL DEFAULT 'Khách tại quán',
  sdt VARCHAR(20) NULL,
  diachi VARCHAR(255) NULL,
  ghichu VARCHAR(255) NULL,
  hinhthuc ENUM('taiquan','giaohang') NOT NULL DEFAULT 'giaohang',
  id_ban INT NULL,
  trangthai ENUM('cho','phache','hoanthanh','dahuy') NOT NULL DEFAULT 'cho',
  id_nhanvien INT NULL,
  ngaydat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngaycapnhat DATETIME NULL,
  tongtien DECIMAL(12,2) NOT NULL DEFAULT 0,
  INDEX idx_trangthai (trangthai),
  INDEX idx_ngaydat (ngaydat),
  FOREIGN KEY (id_ban) REFERENCES ban(id_ban) ON DELETE RESTRICT,
  FOREIGN KEY (id_nhanvien) REFERENCES nhanvien(id_nhanvien) ON DELETE SET NULL
);

-- Bảng chi tiết đơn hàng (dongia = giá tại thời điểm đặt)
CREATE TABLE chitietdonhang (
  id_chitiet INT AUTO_INCREMENT PRIMARY KEY,
  id_donhang INT NOT NULL,
  id_douong INT NOT NULL,
  soluong INT NOT NULL,
  dongia DECIMAL(12,2) NOT NULL,
  thanhtien DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (id_donhang) REFERENCES donhang(id_donhang) ON DELETE CASCADE,
  FOREIGN KEY (id_douong) REFERENCES douong(id_douong) ON DELETE RESTRICT
);

-- =====================  DỮ LIỆU MẪU  =====================

INSERT INTO nhanvien(username,password,hoten,sdt,vaitro,trangthai) VALUES
('admin','$2y$10$XLKiMl6PxgOv0eodS.nKDOGy.RfyDivaq2cNqdMKSjwbLFGvgP2ke','Nguyễn Ngọc Anh Tú','0908000001','admin',1),
('nhanvien1','$2y$10$F00t7UI0xS92x/RftvUXRu4VN1yMPSPenL2kKQlIW6H3Y8fTZrpLO','Trần Thị Mai','0908000002','nhanvien',1),
('nhanvien2','$2y$10$EBudNEUUT1Y8HnaSfiAxPeSm61Gq5MrUyqd5jncuCFgzce7TUjCeq','Lê Văn Hùng','0908000003','nhanvien',1);

INSERT INTO loaidouong(tenloai) VALUES
('Cà phê'),
('Trà trái cây'),
('Trà sữa'),
('Sinh tố & Nước ép'),
('Đá xay');

INSERT INTO douong(ten,gia,id_loai,hinh_anh,trangthai) VALUES
('Cà phê đen',25000,1,'assets/samples/ca-phe-den.png',1),
('Cà phê sữa',29000,1,'assets/samples/ca-phe-sua.png',1),
('Bạc xỉu',32000,1,'assets/samples/bac-xiu.png',1),
('Cappuccino',45000,1,'assets/samples/cappuccino.png',1),
('Latte',49000,1,'assets/samples/latte.png',1),
('Trà đào cam sả',45000,2,'assets/samples/tra-dao-cam-sa.png',1),
('Trà vải',42000,2,'assets/samples/tra-vai.png',1),
('Trà sữa trân châu',39000,3,'assets/samples/tra-sua-tran-chau.png',1),
('Trà sữa matcha',45000,3,'assets/samples/tra-sua-matcha.png',1),
('Sinh tố bơ',49000,4,'assets/samples/sinh-to-bo.png',1),
('Nước ép cam',39000,4,'assets/samples/nuoc-ep-cam.png',1),
('Cookies & Cream đá xay',55000,5,'assets/samples/cookies-cream.png',1);

INSERT INTO ban(tenban,succhua,trangthai) VALUES
('Bàn 1',2,'trong'),
('Bàn 2',2,'trong'),
('Bàn 3',4,'cokhach'),
('Bàn 4',4,'trong'),
('Bàn 5',4,'cokhach'),
('Bàn 6',6,'trong'),
('Bàn 7',6,'trong'),
('Bàn 8',8,'trong');

INSERT INTO donhang(id_donhang,hoten_kh,sdt,diachi,ghichu,hinhthuc,id_ban,trangthai,id_nhanvien,ngaydat,ngaycapnhat,tongtien) VALUES
(1,'Trần Minh Tuấn','0912345678','102 Lê Lợi, Quận 1, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '11:15:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '11:15:00'), INTERVAL 20 MINUTE),100000),
(2,'Khách tại quán',NULL,NULL,NULL,'taiquan',8,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '16:15:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '16:15:00'), INTERVAL 20 MINUTE),194000),
(3,'Khách tại quán',NULL,NULL,NULL,'taiquan',4,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '17:00:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '17:00:00'), INTERVAL 20 MINUTE),157000),
(4,'Trần Minh Tuấn','0912345678','102 Lê Lợi, Quận 1, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '18:15:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '18:15:00'), INTERVAL 20 MINUTE),39000),
(5,'Khách tại quán',NULL,NULL,NULL,'taiquan',7,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '07:00:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '07:00:00'), INTERVAL 20 MINUTE),223000),
(6,'Khách tại quán',NULL,NULL,NULL,'taiquan',3,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '07:30:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '07:30:00'), INTERVAL 20 MINUTE),118000),
(7,'Võ Ngọc Hân','0977123456','88 Phan Xích Long, Phú Nhuận, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:00:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:00:00'), INTERVAL 20 MINUTE),71000),
(8,'Phạm Quốc Bảo','0933456789','12 Cách Mạng Tháng 8, Quận 3, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '14:45:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '14:45:00'), INTERVAL 20 MINUTE),84000),
(9,'Khách tại quán',NULL,NULL,NULL,'taiquan',1,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '18:00:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '18:00:00'), INTERVAL 20 MINUTE),152000),
(10,'Võ Ngọc Hân','0977123456','88 Phan Xích Long, Phú Nhuận, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:15:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:15:00'), INTERVAL 20 MINUTE),68000),
(11,'Khách tại quán',NULL,NULL,NULL,'taiquan',1,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '11:30:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '11:30:00'), INTERVAL 20 MINUTE),45000),
(12,'Khách tại quán',NULL,NULL,NULL,'taiquan',4,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '15:30:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '15:30:00'), INTERVAL 20 MINUTE),142000),
(13,'Võ Ngọc Hân','0977123456','88 Phan Xích Long, Phú Nhuận, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '16:45:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '16:45:00'), INTERVAL 20 MINUTE),148000),
(14,'Khách tại quán',NULL,NULL,NULL,'taiquan',2,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '07:30:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '07:30:00'), INTERVAL 20 MINUTE),84000),
(15,'Lê Hoàng Anh','0987654321','45 Điện Biên Phủ, Bình Thạnh, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:15:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:15:00'), INTERVAL 20 MINUTE),227000),
(16,'Khách tại quán',NULL,NULL,NULL,'taiquan',5,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:45:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:45:00'), INTERVAL 20 MINUTE),148000),
(17,'Khách tại quán',NULL,NULL,NULL,'taiquan',8,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '11:00:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '11:00:00'), INTERVAL 20 MINUTE),49000),
(18,'Khách tại quán',NULL,NULL,NULL,'taiquan',3,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '11:45:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '11:45:00'), INTERVAL 20 MINUTE),171000),
(19,'Khách tại quán',NULL,NULL,NULL,'taiquan',8,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '14:45:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '14:45:00'), INTERVAL 20 MINUTE),148000),
(20,'Trần Minh Tuấn','0912345678','102 Lê Lợi, Quận 1, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:00:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:00:00'), INTERVAL 20 MINUTE),178000),
(21,'Khách tại quán',NULL,NULL,NULL,'taiquan',2,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:45:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:45:00'), INTERVAL 20 MINUTE),74000),
(22,'Đặng Thu Hà','0966789012','7 Trường Chinh, Tân Bình, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:30:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:30:00'), INTERVAL 20 MINUTE),74000),
(23,'Khách tại quán',NULL,NULL,NULL,'taiquan',6,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:45:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:45:00'), INTERVAL 20 MINUTE),135000),
(24,'Khách tại quán',NULL,NULL,NULL,'taiquan',5,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '14:30:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '14:30:00'), INTERVAL 20 MINUTE),45000),
(25,'Phạm Quốc Bảo','0933456789','12 Cách Mạng Tháng 8, Quận 3, TP.HCM','Khách đổi ý, hủy đơn','giaohang',NULL,'dahuy',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '15:20:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '15:20:00'), INTERVAL 20 MINUTE),135000),
(26,'Lê Hoàng Anh','0987654321','45 Điện Biên Phủ, Bình Thạnh, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '07:30:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '07:30:00'), INTERVAL 20 MINUTE),90000),
(27,'Khách tại quán',NULL,NULL,NULL,'taiquan',5,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:15:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:15:00'), INTERVAL 20 MINUTE),88000),
(28,'Khách tại quán',NULL,NULL,NULL,'taiquan',2,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '14:30:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '14:30:00'), INTERVAL 20 MINUTE),29000),
(29,'Khách tại quán',NULL,NULL,NULL,'taiquan',8,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '15:15:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '15:15:00'), INTERVAL 20 MINUTE),103000),
(30,'Trần Minh Tuấn','0912345678','102 Lê Lợi, Quận 1, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '15:45:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '15:45:00'), INTERVAL 20 MINUTE),92000),
(31,'Khách tại quán',NULL,NULL,NULL,'taiquan',3,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '17:00:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '17:00:00'), INTERVAL 20 MINUTE),180000),
(32,'Khách tại quán',NULL,NULL,NULL,'taiquan',1,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '18:00:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '18:00:00'), INTERVAL 20 MINUTE),86000),
(33,'Khách tại quán',NULL,NULL,NULL,'taiquan',2,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 0 DAY), '07:40:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 0 DAY), '07:40:00'), INTERVAL 20 MINUTE),54000),
(34,'Khách tại quán',NULL,NULL,NULL,'taiquan',2,'hoanthanh',3,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 0 DAY), '08:25:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 0 DAY), '08:25:00'), INTERVAL 20 MINUTE),137000),
(35,'Trần Minh Tuấn','0912345678','102 Lê Lợi, Quận 1, TP.HCM',NULL,'giaohang',NULL,'hoanthanh',2,TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 0 DAY), '09:10:00'),DATE_ADD(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 0 DAY), '09:10:00'), INTERVAL 20 MINUTE),81000),
(36,'Lê Hoàng Anh','0987654321','45 Điện Biên Phủ, Bình Thạnh, TP.HCM',NULL,'giaohang',NULL,'phache',2,DATE_SUB(NOW(), INTERVAL 40 MINUTE),DATE_ADD(DATE_SUB(NOW(), INTERVAL 40 MINUTE), INTERVAL 20 MINUTE),139000),
(37,'Khách tại quán',NULL,NULL,NULL,'taiquan',3,'phache',2,DATE_SUB(NOW(), INTERVAL 25 MINUTE),DATE_ADD(DATE_SUB(NOW(), INTERVAL 25 MINUTE), INTERVAL 20 MINUTE),143000),
(38,'Nguyễn Thị Lan','0901234567','25 Nguyễn Huệ, Quận 1, TP.HCM','Giao trước 10h giúp em','giaohang',NULL,'cho',NULL,DATE_SUB(NOW(), INTERVAL 12 MINUTE),NULL,100000),
(39,'Khách tại quán',NULL,NULL,'Ít đường','taiquan',5,'cho',3,DATE_SUB(NOW(), INTERVAL 6 MINUTE),NULL,107000);

INSERT INTO chitietdonhang(id_donhang,id_douong,soluong,dongia,thanhtien) VALUES
(1,4,1,45000,45000),
(1,12,1,55000,55000),
(2,2,5,29000,145000),
(2,5,1,49000,49000),
(3,1,1,25000,25000),
(3,4,1,45000,45000),
(3,6,1,45000,45000),
(3,7,1,42000,42000),
(4,8,1,39000,39000),
(5,4,1,45000,45000),
(5,5,1,49000,49000),
(5,6,2,45000,90000),
(5,8,1,39000,39000),
(6,1,1,25000,25000),
(6,2,1,29000,29000),
(6,3,2,32000,64000),
(7,3,1,32000,32000),
(7,11,1,39000,39000),
(8,9,1,45000,45000),
(8,11,1,39000,39000),
(9,3,1,32000,32000),
(9,7,1,42000,42000),
(9,8,1,39000,39000),
(9,11,1,39000,39000),
(10,2,1,29000,29000),
(10,8,1,39000,39000),
(11,6,1,45000,45000),
(12,2,2,29000,58000),
(12,7,2,42000,84000),
(13,1,1,25000,25000),
(13,7,2,42000,84000),
(13,11,1,39000,39000),
(14,7,2,42000,84000),
(15,4,2,45000,90000),
(15,5,2,49000,98000),
(15,8,1,39000,39000),
(16,3,2,32000,64000),
(16,4,1,45000,45000),
(16,8,1,39000,39000),
(17,5,1,49000,49000),
(18,2,3,29000,87000),
(18,4,1,45000,45000),
(18,8,1,39000,39000),
(19,2,2,29000,58000),
(19,4,2,45000,90000),
(20,4,1,45000,45000),
(20,8,2,39000,78000),
(20,12,1,55000,55000),
(21,2,1,29000,29000),
(21,9,1,45000,45000),
(22,2,1,29000,29000),
(22,6,1,45000,45000),
(23,6,2,45000,90000),
(23,9,1,45000,45000),
(24,6,1,45000,45000),
(25,4,3,45000,135000),
(26,4,1,45000,45000),
(26,6,1,45000,45000),
(27,10,1,49000,49000),
(27,11,1,39000,39000),
(28,2,1,29000,29000),
(29,1,1,25000,25000),
(29,8,1,39000,39000),
(29,11,1,39000,39000),
(30,1,2,25000,50000),
(30,7,1,42000,42000),
(31,1,1,25000,25000),
(31,9,1,45000,45000),
(31,12,2,55000,110000),
(32,1,1,25000,25000),
(32,2,1,29000,29000),
(32,3,1,32000,32000),
(33,1,1,25000,25000),
(33,2,1,29000,29000),
(34,5,2,49000,98000),
(34,11,1,39000,39000),
(35,3,1,32000,32000),
(35,5,1,49000,49000),
(36,9,2,45000,90000),
(36,10,1,49000,49000),
(37,5,2,49000,98000),
(37,6,1,45000,45000),
(38,4,1,45000,45000),
(38,12,1,55000,55000),
(39,2,1,29000,29000),
(39,8,2,39000,78000);

-- =====================================================================
-- BỔ SUNG: tài khoản khách hàng, đặt bàn giữ chỗ, quản lý kho nguyên liệu
-- (Các bảng này KHÔNG có trong bản coffee-shop-main gốc, được thêm riêng
--  cho Góc Phố Cà Phê theo yêu cầu giữ lại tính năng cũ.)
-- =====================================================================

-- Tài khoản khách hàng (khác với bảng nhanvien dành cho nhân viên/quản trị)
CREATE TABLE users (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  hoten VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  sdt VARCHAR(20) NULL,
  password VARCHAR(255) NOT NULL,
  trangthai TINYINT(1) NOT NULL DEFAULT 1,
  ngaytao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Thêm liên kết đơn hàng -> tài khoản khách (NULL nếu khách đặt không đăng nhập)
ALTER TABLE donhang ADD COLUMN id_user INT NULL AFTER id_nhanvien;
ALTER TABLE donhang ADD FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL;

-- Đặt bàn giữ chỗ trước (khác với trạng thái "đang có khách" tức thời của bảng ban)
CREATE TABLE dat_ban (
  id_dat INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NULL,
  hoten VARCHAR(150) NOT NULL,
  sdt VARCHAR(20) NOT NULL,
  ngay DATE NOT NULL,
  gio TIME NOT NULL,
  soluong_khach INT NOT NULL DEFAULT 2,
  khuvuc ENUM('trongnha','sanvuon','phongnhom') NOT NULL DEFAULT 'trongnha',
  id_ban INT NULL,
  ghichu VARCHAR(255) NULL,
  trangthai ENUM('cho','xacnhan','dahuy','hoanthanh') NOT NULL DEFAULT 'cho',
  ngaytao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL,
  FOREIGN KEY (id_ban) REFERENCES ban(id_ban) ON DELETE SET NULL
);

-- Nhà cung cấp nguyên liệu
CREATE TABLE nhacungcap (
  id_ncc INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(150) NOT NULL,
  dienthoai VARCHAR(20) NULL,
  diachi VARCHAR(255) NULL
);

-- Nguyên liệu pha chế (tồn kho)
CREATE TABLE nguyenlieu (
  id_nl INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(150) NOT NULL,
  donvi VARCHAR(30) NOT NULL DEFAULT 'kg',
  id_ncc INT NULL,
  soluong_ton DECIMAL(12,2) NOT NULL DEFAULT 0,
  muc_canhbao DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (id_ncc) REFERENCES nhacungcap(id_ncc) ON DELETE SET NULL
);

-- Phiếu nhập/xuất kho
CREATE TABLE kho_phieu (
  id_phieu INT AUTO_INCREMENT PRIMARY KEY,
  loai ENUM('nhap','xuat') NOT NULL,
  id_ncc INT NULL,
  id_nl INT NOT NULL,
  soluong DECIMAL(12,2) NOT NULL,
  dongia DECIMAL(12,2) NOT NULL DEFAULT 0,
  ghichu VARCHAR(255) NULL,
  id_nhanvien INT NULL,
  ngay DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_ncc) REFERENCES nhacungcap(id_ncc) ON DELETE SET NULL,
  FOREIGN KEY (id_nl) REFERENCES nguyenlieu(id_nl) ON DELETE CASCADE,
  FOREIGN KEY (id_nhanvien) REFERENCES nhanvien(id_nhanvien) ON DELETE SET NULL
);

-- Dữ liệu mẫu
SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO nhacungcap(ten,dienthoai,diachi) VALUES
('Cầu Đất Farm','0909111222','Cầu Đất, Đà Lạt'),
('Vinamilk','0909333444','TP.HCM'),
('Chợ đầu mối Thủ Đức','0909555666','Thủ Đức, TP.HCM'),
('Trà Bảo Lộc Hương Việt','0909777888','Bảo Lộc, Lâm Đồng'),
('Bao bì Minh Phát','0909999000','Bình Tân, TP.HCM');

INSERT INTO nguyenlieu(ten,donvi,id_ncc,soluong_ton,muc_canhbao) VALUES
('Cà phê hạt Arabica','kg',1,18,10),
('Cà phê hạt Robusta','kg',1,25,10),
('Sữa đặc','lon',2,40,15),
('Sữa tươi','lít',2,22,10),
('Trà đen','kg',4,6,8),
('Đường','kg',3,30,10),
('Đào ngâm','hộp',3,9,6),
('Ly nhựa size M','cái',5,300,150);

INSERT INTO kho_phieu(loai,id_ncc,id_nl,soluong,dongia,ghichu,id_nhanvien) VALUES
('nhap',1,1,20,220000,'Nhập đầu tháng',1),
('nhap',2,3,50,18000,'Nhập đầu tháng',1),
('xuat',NULL,1,2,0,'Hao hụt pha chế',2),
('xuat',NULL,5,2,0,'Hết hạn, hủy',2);

INSERT INTO users(hoten,email,sdt,password) VALUES
('Nguyễn Văn A','vana@email.com','0912000111','$2y$10$XLKiMl6PxgOv0eodS.nKDOGy.RfyDivaq2cNqdMKSjwbLFGvgP2ke');

INSERT INTO dat_ban(id_user,hoten,sdt,ngay,gio,soluong_khach,khuvuc,trangthai) VALUES
(1,'Nguyễn Văn A','0912000111', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', 4, 'trongnha', 'cho');

-- =====================================================================
-- BỔ SUNG DỮ LIỆU MẪU (Bài tập Chương 3): đảm bảo MỖI BẢNG có ít nhất 5 bản ghi
-- Mật khẩu mẫu của mọi tài khoản thêm vào bên dưới đều là: 123456
-- =====================================================================

-- nhanvien: từ 3 lên 5 bản ghi
INSERT INTO nhanvien(username,password,hoten,sdt,vaitro,trangthai) VALUES
('nhanvien3','$2y$10$F00t7UI0xS92x/RftvUXRu4VN1yMPSPenL2kKQlIW6H3Y8fTZrpLO','Phạm Thị Lan','0908000004','nhanvien',1),
('nhanvien4','$2y$10$F00t7UI0xS92x/RftvUXRu4VN1yMPSPenL2kKQlIW6H3Y8fTZrpLO','Võ Minh Khang','0908000005','nhanvien',1);

-- users: từ 1 lên 5 bản ghi
INSERT INTO users(hoten,email,sdt,password) VALUES
('Trần Thị Bích','bich@email.com','0912000222','$2y$10$XLKiMl6PxgOv0eodS.nKDOGy.RfyDivaq2cNqdMKSjwbLFGvgP2ke'),
('Lê Quốc Cường','cuong@email.com','0912000333','$2y$10$XLKiMl6PxgOv0eodS.nKDOGy.RfyDivaq2cNqdMKSjwbLFGvgP2ke'),
('Phạm Ngọc Diệp','diep@email.com','0912000444','$2y$10$XLKiMl6PxgOv0eodS.nKDOGy.RfyDivaq2cNqdMKSjwbLFGvgP2ke'),
('Hoàng Gia Huy','huy@email.com','0912000555','$2y$10$XLKiMl6PxgOv0eodS.nKDOGy.RfyDivaq2cNqdMKSjwbLFGvgP2ke');

-- dat_ban: từ 1 lên 5 bản ghi
INSERT INTO dat_ban(id_user,hoten,sdt,ngay,gio,soluong_khach,khuvuc,id_ban,ghichu,trangthai) VALUES
(2,'Trần Thị Bích','0912000222', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '19:00:00', 2, 'sanvuon', 2, NULL, 'xacnhan'),
(3,'Lê Quốc Cường','0912000333', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '18:30:00', 6, 'phongnhom', 6, 'Sinh nhật, cần trang trí bàn', 'xacnhan'),
(4,'Phạm Ngọc Diệp','0912000444', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '09:00:00', 3, 'trongnha', NULL, 'Cần ổ điện để làm việc', 'cho'),
(NULL,'Đỗ Thanh Tùng','0912000666', DATE_SUB(CURDATE(), INTERVAL 1 DAY), '20:00:00', 4, 'trongnha', 4, NULL, 'dahuy');

-- kho_phieu: từ 4 lên 7 bản ghi
INSERT INTO kho_phieu(loai,id_ncc,id_nl,soluong,dongia,ghichu,id_nhanvien) VALUES
('nhap',4,5,10,150000,'Nhập trà đen bổ sung',1),
('nhap',5,8,500,700,'Nhập ly nhựa size M',1),
('nhap',3,7,12,45000,'Nhập đào ngâm',1);

SET FOREIGN_KEY_CHECKS = 1;
