<?php
// Model quản lý chi tiết đơn hàng (các món trong đơn hàng)
class Chitietdonhang {
    // Lưu trữ đối tượng kết nối MySQLi để thực hiện truy vấn
    private $db;
    // Constructor: nhận đối tượng kết nối MySQLi và lưu vào thuộc tính $db
    public function __construct($db) { $this->db = $db; }

    // Lấy tất cả chi tiết đơn hàng theo ID đơn hàng, kèm tên đồ uống
    // dongia là giá tại thời điểm đặt hàng nên không bị ảnh hưởng khi quán đổi giá sau này
    public function getByDonhang($id) {
        // Chuẩn bị câu lệnh JOIN để lấy tên đồ uống kèm theo
        $stm = $this->db->prepare("
            SELECT c.*, d.ten
            FROM chitietdonhang c
            JOIN douong d ON c.id_douong = d.id_douong
            WHERE c.id_donhang = :id
            ORDER BY c.id_chitiet ASC
        ");
        // Thực thi với ID đơn hàng
        $stm->execute([':id'=>$id]);
        // Trả về tất cả các dòng kết quả
        return $stm->fetchAll();
    }

    // Thêm một món vào chi tiết đơn hàng
    public function addItem($id_dh, $id_du, $sl, $gia) {
        // Tính thành tiền = số lượng * đơn giá
        $tt = $sl * $gia;
        // Chuẩn bị câu lệnh INSERT
        $stm = $this->db->prepare("
            INSERT INTO chitietdonhang(id_donhang,id_douong,soluong,dongia,thanhtien)
            VALUES(:dh,:du,:sl,:dg,:tt)
        ");
        // Thực thi với các tham số
        $stm->execute([
            ':dh'=>$id_dh,  // ID đơn hàng
            ':du'=>$id_du,  // ID đồ uống
            ':sl'=>$sl,     // Số lượng
            ':dg'=>$gia,    // Đơn giá tại thời điểm đặt
            ':tt'=>$tt      // Thành tiền
        ]);
        // Trả về thành tiền để tính tổng
        return $tt;
    }
}
