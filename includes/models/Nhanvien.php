<?php
// Model quản lý tài khoản nhân viên và quản trị viên (bảng nhanvien)
class Nhanvien {
    // Lưu trữ đối tượng kết nối MySQLi để thực hiện truy vấn
    private $db;
    // Constructor: nhận đối tượng kết nối MySQLi và lưu vào thuộc tính $db
    public function __construct($db) { $this->db = $db; }

    // Lấy tất cả tài khoản, quản trị viên xếp trước rồi đến nhân viên
    public function all() {
        return $this->db->query("
            SELECT * FROM nhanvien ORDER BY vaitro ASC, id_nhanvien ASC
        ")->fetchAll();
    }

    // Tìm một tài khoản theo ID
    public function find($id) {
        $stm = $this->db->prepare("SELECT * FROM nhanvien WHERE id_nhanvien=:id");
        $stm->execute([':id'=>$id]);
        return $stm->fetch();
    }

    // Kiểm tra tên đăng nhập đã tồn tại hay chưa
    public function usernameExists($username) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM nhanvien WHERE username=:u");
        $stm->execute([':u'=>$username]);
        return $stm->fetchColumn() > 0;
    }

    // Tạo tài khoản mới, mật khẩu được băm bằng password_hash trước khi lưu
    public function create($username, $password, $hoten, $sdt, $vaitro) {
        $stm = $this->db->prepare("
            INSERT INTO nhanvien(username,password,hoten,sdt,vaitro)
            VALUES(:u,:p,:h,:s,:v)
        ");
        $stm->execute([
            ':u'=>$username,
            ':p'=>password_hash($password, PASSWORD_DEFAULT), // Băm mật khẩu
            ':h'=>$hoten,
            ':s'=>$sdt,
            ':v'=>$vaitro
        ]);
        // Trả về ID của tài khoản vừa tạo
        return $this->db->lastInsertId();
    }

    // Cập nhật thông tin tài khoản; chỉ đổi mật khẩu khi $password khác rỗng
    public function update($id, $hoten, $sdt, $vaitro, $trangthai, $password = '') {
        if ($password !== '') {
            // Trường hợp có đặt lại mật khẩu mới
            $stm = $this->db->prepare("
                UPDATE nhanvien SET hoten=:h, sdt=:s, vaitro=:v, trangthai=:t, password=:p
                WHERE id_nhanvien=:id
            ");
            return $stm->execute([
                ':h'=>$hoten, ':s'=>$sdt, ':v'=>$vaitro, ':t'=>$trangthai,
                ':p'=>password_hash($password, PASSWORD_DEFAULT), ':id'=>$id
            ]);
        }
        // Trường hợp giữ nguyên mật khẩu cũ
        $stm = $this->db->prepare("
            UPDATE nhanvien SET hoten=:h, sdt=:s, vaitro=:v, trangthai=:t
            WHERE id_nhanvien=:id
        ");
        return $stm->execute([':h'=>$hoten, ':s'=>$sdt, ':v'=>$vaitro, ':t'=>$trangthai, ':id'=>$id]);
    }
}
