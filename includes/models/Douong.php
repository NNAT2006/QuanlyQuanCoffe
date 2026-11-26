<?php
// Model quản lý đồ uống (CRUD operations)
class Douong {
    // Lưu trữ đối tượng kết nối MySQLi để thực hiện truy vấn
    private $db;
    // Constructor: nhận đối tượng kết nối MySQLi và lưu vào thuộc tính $db
    public function __construct($db) { $this->db = $db; }

    // Lấy danh sách đồ uống, có thể lọc theo từ khóa, loại và chỉ lấy đồ uống đang bán
    public function all($keyword = '', $idLoai = 0, $chiDangBan = false) {
        // Câu SQL cơ bản: JOIN với bảng loại để lấy tên loại
        $sql = "SELECT d.*, l.tenloai AS loai
                FROM douong d
                LEFT JOIN loaidouong l ON l.id_loai = d.id_loai
                WHERE 1=1";
        // Mảng tham số cho prepared statement
        $params = [];
        // Lọc theo từ khóa trong tên đồ uống
        if ($keyword !== '') {
            $sql .= " AND d.ten LIKE :kw";
            $params[':kw'] = '%' . $keyword . '%';
        }
        // Lọc theo loại đồ uống
        if ($idLoai > 0) {
            $sql .= " AND d.id_loai = :loai";
            $params[':loai'] = $idLoai;
        }
        // Chỉ lấy đồ uống đang bán (dùng cho khách hàng và tạo đơn tại quán)
        if ($chiDangBan) {
            $sql .= " AND d.trangthai = 1";
        }
        // Sắp xếp theo loại rồi đến tên
        $sql .= " ORDER BY l.id_loai ASC, d.ten ASC";
        $stm = $this->db->prepare($sql);
        $stm->execute($params);
        return $stm->fetchAll();
    }

    // Tìm một đồ uống theo ID
    public function find($id) {
        // Chuẩn bị câu lệnh SQL với tham số để tránh SQL injection
        $stm = $this->db->prepare("
            SELECT d.*, l.tenloai AS loai
            FROM douong d LEFT JOIN loaidouong l ON l.id_loai = d.id_loai
            WHERE d.id_douong=:id
        ");
        // Thực thi với tham số id
        $stm->execute([':id'=>$id]);
        // Trả về kết quả đầu tiên (hoặc false nếu không tìm thấy)
        return $stm->fetch();
    }

    // Tạo đồ uống mới
    public function create($ten, $gia, $idLoai, $hinh, $trangthai = 1) {
        // Chuẩn bị câu lệnh INSERT với các tham số
        $stm = $this->db->prepare("
            INSERT INTO douong(ten,gia,id_loai,hinh_anh,trangthai)
            VALUES(:ten,:gia,:loai,:hinh,:tt)
        ");
        // Thực thi với các giá trị được truyền vào
        $stm->execute([
            ':ten'=>$ten,     // Tên đồ uống
            ':gia'=>$gia,     // Giá
            ':loai'=>$idLoai, // Mã loại
            ':hinh'=>$hinh,   // Đường dẫn hình ảnh
            ':tt'=>$trangthai // 1 = đang bán, 0 = ngừng bán
        ]);
        // Trả về ID của bản ghi vừa được tạo
        return $this->db->lastInsertId();
    }

    // Cập nhật thông tin đồ uống
    public function update($id, $ten, $gia, $idLoai, $trangthai, $hinh = null) {
        // Nếu không có hình mới, chỉ cập nhật thông tin (giữ nguyên hình cũ)
        if ($hinh === null) {
            $stm = $this->db->prepare("
                UPDATE douong SET ten=:ten, gia=:gia, id_loai=:loai, trangthai=:tt WHERE id_douong=:id
            ");
            // Thực thi và trả về kết quả (true/false)
            return $stm->execute([':ten'=>$ten,':gia'=>$gia,':loai'=>$idLoai,':tt'=>$trangthai,':id'=>$id]);
        }
        // Nếu có hình mới, cập nhật cả hình ảnh
        $stm = $this->db->prepare("
            UPDATE douong SET ten=:ten, gia=:gia, id_loai=:loai, trangthai=:tt, hinh_anh=:hinh WHERE id_douong=:id
        ");
        // Thực thi với tất cả các tham số bao gồm hình ảnh
        return $stm->execute([':ten'=>$ten,':gia'=>$gia,':loai'=>$idLoai,':tt'=>$trangthai,':hinh'=>$hinh,':id'=>$id]);
    }

    // Kiểm tra đồ uống đã xuất hiện trong đơn hàng nào chưa (nếu rồi thì không được xóa)
    public function daCoTrongDonHang($id) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM chitietdonhang WHERE id_douong=:id");
        $stm->execute([':id'=>$id]);
        return $stm->fetchColumn() > 0;
    }

    // Xóa đồ uống theo ID
    public function delete($id) {
        // Chuẩn bị câu lệnh DELETE
        $stm = $this->db->prepare("DELETE FROM douong WHERE id_douong=:id");
        // Thực thi và trả về kết quả
        return $stm->execute([':id'=>$id]);
    }
}
