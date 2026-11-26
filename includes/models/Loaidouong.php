<?php
// Model quản lý loại đồ uống (bảng loaidouong): Cà phê, Trà, Sinh tố...
class Loaidouong {
    // Lưu trữ đối tượng kết nối MySQLi để thực hiện truy vấn
    private $db;
    // Constructor: nhận đối tượng kết nối MySQLi và lưu vào thuộc tính $db
    public function __construct($db) { $this->db = $db; }

    // Lấy tất cả loại đồ uống kèm số lượng đồ uống thuộc loại đó
    // $keyword: nếu có thì chỉ lấy các loại có tên chứa từ khóa
    public function all($keyword = '') {
        $sql = "
            SELECT l.*, COUNT(d.id_douong) AS so_douong
            FROM loaidouong l
            LEFT JOIN douong d ON d.id_loai = l.id_loai
        ";
        $params = [];
        if ($keyword !== '') {
            $sql .= " WHERE l.tenloai LIKE :kw";
            $params[':kw'] = '%' . $keyword . '%';
        }
        $sql .= " GROUP BY l.id_loai, l.tenloai ORDER BY l.id_loai ASC";
        $stm = $this->db->prepare($sql);
        $stm->execute($params);
        return $stm->fetchAll();
    }

    // Tìm một loại theo ID
    public function find($id) {
        $stm = $this->db->prepare("SELECT * FROM loaidouong WHERE id_loai=:id");
        $stm->execute([':id'=>$id]);
        return $stm->fetch();
    }

    // Kiểm tra tên loại đã tồn tại chưa (có thể bỏ qua một ID khi đang sửa)
    public function tenExists($ten, $exceptId = 0) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM loaidouong WHERE tenloai=:t AND id_loai<>:id");
        $stm->execute([':t'=>$ten, ':id'=>$exceptId]);
        return $stm->fetchColumn() > 0;
    }

    // Thêm loại mới
    public function create($ten) {
        $stm = $this->db->prepare("INSERT INTO loaidouong(tenloai) VALUES(:t)");
        $stm->execute([':t'=>$ten]);
        return $this->db->lastInsertId();
    }

    // Đổi tên loại
    public function update($id, $ten) {
        $stm = $this->db->prepare("UPDATE loaidouong SET tenloai=:t WHERE id_loai=:id");
        return $stm->execute([':t'=>$ten, ':id'=>$id]);
    }

    // Đếm số đồ uống đang thuộc loại này (dùng để chặn xóa loại còn đồ uống)
    public function countDouong($id) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM douong WHERE id_loai=:id");
        $stm->execute([':id'=>$id]);
        return (int)$stm->fetchColumn();
    }

    // Xóa loại theo ID
    public function delete($id) {
        $stm = $this->db->prepare("DELETE FROM loaidouong WHERE id_loai=:id");
        return $stm->execute([':id'=>$id]);
    }
}
