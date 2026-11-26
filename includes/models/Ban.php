<?php
// Model quản lý bàn trong quán (bảng ban)
class Ban {
    // Lưu trữ đối tượng kết nối MySQLi để thực hiện truy vấn
    private $db;
    // Constructor: nhận đối tượng kết nối MySQLi và lưu vào thuộc tính $db
    public function __construct($db) { $this->db = $db; }

    // Lấy tất cả bàn kèm mã đơn hàng đang phục vụ (nếu bàn đang có khách)
    public function all() {
        return $this->db->query("
            SELECT b.*,
                (SELECT MAX(d.id_donhang) FROM donhang d
                 WHERE d.id_ban = b.id_ban AND d.trangthai IN ('cho','phache')) AS id_donhang_hientai
            FROM ban b
            ORDER BY b.id_ban ASC
        ")->fetchAll();
    }

    // Lấy danh sách các bàn đang trống (dùng khi tạo đơn tại quán)
    public function listTrong() {
        return $this->db->query("SELECT * FROM ban WHERE trangthai='trong' ORDER BY id_ban ASC")->fetchAll();
    }

    // Tìm một bàn theo ID
    public function find($id) {
        $stm = $this->db->prepare("SELECT * FROM ban WHERE id_ban=:id");
        $stm->execute([':id'=>$id]);
        return $stm->fetch();
    }

    // Kiểm tra tên bàn đã tồn tại chưa (có thể bỏ qua một ID khi đang sửa)
    public function tenExists($ten, $exceptId = 0) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM ban WHERE tenban=:t AND id_ban<>:id");
        $stm->execute([':t'=>$ten, ':id'=>$exceptId]);
        return $stm->fetchColumn() > 0;
    }

    // Thêm bàn mới (mặc định trạng thái trống)
    public function create($ten, $succhua) {
        $stm = $this->db->prepare("INSERT INTO ban(tenban,succhua) VALUES(:t,:s)");
        $stm->execute([':t'=>$ten, ':s'=>$succhua]);
        return $this->db->lastInsertId();
    }

    // Sửa tên và sức chứa của bàn
    public function update($id, $ten, $succhua) {
        $stm = $this->db->prepare("UPDATE ban SET tenban=:t, succhua=:s WHERE id_ban=:id");
        return $stm->execute([':t'=>$ten, ':s'=>$succhua, ':id'=>$id]);
    }

    // Cập nhật trạng thái bàn: 'trong' hoặc 'cokhach'
    public function setTrangthai($id, $trangthai) {
        $stm = $this->db->prepare("UPDATE ban SET trangthai=:t WHERE id_ban=:id");
        return $stm->execute([':t'=>$trangthai, ':id'=>$id]);
    }

    // Kiểm tra bàn còn đơn hàng chưa xử lý xong (chờ xử lý hoặc đang pha chế) hay không
    public function conDonDangXuLy($id) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM donhang WHERE id_ban=:id AND trangthai IN ('cho','phache')");
        $stm->execute([':id'=>$id]);
        return $stm->fetchColumn() > 0;
    }

    // Đếm số đơn hàng đã từng gắn với bàn này (dùng để chặn xóa bàn có lịch sử)
    public function countDonhang($id) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM donhang WHERE id_ban=:id");
        $stm->execute([':id'=>$id]);
        return (int)$stm->fetchColumn();
    }

    // Xóa bàn theo ID
    public function delete($id) {
        $stm = $this->db->prepare("DELETE FROM ban WHERE id_ban=:id");
        return $stm->execute([':id'=>$id]);
    }
}
