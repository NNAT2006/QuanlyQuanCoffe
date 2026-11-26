<?php
// Model thống kê và báo cáo doanh thu
// Quy ước: doanh thu chỉ tính các đơn có trạng thái "Hoàn thành" và theo ngày đặt đơn
class Baocao {
    // Lưu trữ đối tượng kết nối MySQLi để thực hiện truy vấn
    private $db;
    // Constructor: nhận đối tượng kết nối MySQLi và lưu vào thuộc tính $db
    public function __construct($db) { $this->db = $db; }

    // Số liệu tổng quan hiển thị trên trang dashboard
    public function tongQuan() {
        // Doanh thu và số đơn hoàn thành trong ngày hôm nay
        $hn = $this->db->query("
            SELECT COUNT(*) AS so_don, COALESCE(SUM(tongtien),0) AS doanh_thu
            FROM donhang WHERE trangthai='hoanthanh' AND DATE(ngaydat)=CURDATE()
        ")->fetch();
        // Tổng số đơn được tạo trong ngày hôm nay (mọi trạng thái)
        $tao = $this->db->query("SELECT COUNT(*) FROM donhang WHERE DATE(ngaydat)=CURDATE()")->fetchColumn();
        // Doanh thu tháng này
        $thang = $this->db->query("
            SELECT COALESCE(SUM(tongtien),0) FROM donhang
            WHERE trangthai='hoanthanh' AND YEAR(ngaydat)=YEAR(CURDATE()) AND MONTH(ngaydat)=MONTH(CURDATE())
        ")->fetchColumn();
        // Số bàn theo trạng thái
        $ban = $this->db->query("
            SELECT COUNT(*) AS tong, COALESCE(SUM(trangthai='cokhach'),0) AS co_khach FROM ban
        ")->fetch();
        // Số đồ uống đang bán
        $du = $this->db->query("SELECT COUNT(*) FROM douong WHERE trangthai=1")->fetchColumn();
        return [
            'doanhthu_homnay' => (float)$hn['doanh_thu'],
            'sodon_hoanthanh_homnay' => (int)$hn['so_don'],
            'sodon_tao_homnay' => (int)$tao,
            'doanhthu_thang' => (float)$thang,
            'so_ban' => (int)$ban['tong'],
            'ban_cokhach' => (int)$ban['co_khach'],
            'so_douong' => (int)$du,
        ];
    }

    // Doanh thu theo từng ngày trong khoảng [tu, den] (định dạng Y-m-d)
    public function doanhThuTheoNgay($tu, $den) {
        $stm = $this->db->prepare("
            SELECT DATE(ngaydat) AS ngay, COUNT(*) AS so_don, SUM(tongtien) AS doanh_thu
            FROM donhang
            WHERE trangthai='hoanthanh' AND DATE(ngaydat) BETWEEN :tu AND :den
            GROUP BY DATE(ngaydat)
            ORDER BY ngay ASC
        ");
        $stm->execute([':tu'=>$tu, ':den'=>$den]);
        return $stm->fetchAll();
    }

    // Tổng doanh thu, số đơn và giá trị trung bình mỗi đơn trong khoảng ngày
    public function tongHop($tu, $den) {
        $stm = $this->db->prepare("
            SELECT COUNT(*) AS so_don, COALESCE(SUM(tongtien),0) AS doanh_thu
            FROM donhang
            WHERE trangthai='hoanthanh' AND DATE(ngaydat) BETWEEN :tu AND :den
        ");
        $stm->execute([':tu'=>$tu, ':den'=>$den]);
        $r = $stm->fetch();
        $soDon = (int)$r['so_don'];
        $doanhThu = (float)$r['doanh_thu'];
        return [
            'so_don' => $soDon,
            'doanh_thu' => $doanhThu,
            'tb_don' => $soDon > 0 ? $doanhThu / $soDon : 0,
        ];
    }

    // Top đồ uống bán chạy nhất (theo số ly) trong khoảng ngày
    public function topDouong($tu, $den, $limit = 5) {
        $stm = $this->db->prepare("
            SELECT d.ten, SUM(c.soluong) AS so_luong, SUM(c.thanhtien) AS doanh_thu
            FROM chitietdonhang c
            JOIN donhang dh ON dh.id_donhang = c.id_donhang
            JOIN douong d ON d.id_douong = c.id_douong
            WHERE dh.trangthai='hoanthanh' AND DATE(dh.ngaydat) BETWEEN :tu AND :den
            GROUP BY d.id_douong, d.ten
            ORDER BY so_luong DESC, doanh_thu DESC
            LIMIT " . (int)$limit
        );
        $stm->execute([':tu'=>$tu, ':den'=>$den]);
        return $stm->fetchAll();
    }

    // Doanh thu theo loại đồ uống trong khoảng ngày
    public function theoLoai($tu, $den) {
        $stm = $this->db->prepare("
            SELECT COALESCE(l.tenloai,'Chưa phân loại') AS tenloai,
                   SUM(c.soluong) AS so_luong, SUM(c.thanhtien) AS doanh_thu
            FROM chitietdonhang c
            JOIN donhang dh ON dh.id_donhang = c.id_donhang
            JOIN douong d ON d.id_douong = c.id_douong
            LEFT JOIN loaidouong l ON l.id_loai = d.id_loai
            WHERE dh.trangthai='hoanthanh' AND DATE(dh.ngaydat) BETWEEN :tu AND :den
            GROUP BY l.id_loai, l.tenloai
            ORDER BY doanh_thu DESC
        ");
        $stm->execute([':tu'=>$tu, ':den'=>$den]);
        return $stm->fetchAll();
    }

    // Doanh thu theo hình thức đặt hàng (tại quán / giao hàng) trong khoảng ngày
    public function theoHinhThuc($tu, $den) {
        $stm = $this->db->prepare("
            SELECT hinhthuc, COUNT(*) AS so_don, SUM(tongtien) AS doanh_thu
            FROM donhang
            WHERE trangthai='hoanthanh' AND DATE(ngaydat) BETWEEN :tu AND :den
            GROUP BY hinhthuc
        ");
        $stm->execute([':tu'=>$tu, ':den'=>$den]);
        return $stm->fetchAll();
    }
}
