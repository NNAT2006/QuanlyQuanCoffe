<?php
// Model quản lý tài khoản khách hàng (bảng users) - khác với nhanvien (nhân viên/quản trị)
class User {
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function all() {
        return $this->db->query("SELECT * FROM users ORDER BY id_user DESC")->fetchAll();
    }

    public function find($id) {
        $stm = $this->db->prepare("SELECT * FROM users WHERE id_user=:id");
        $stm->execute([':id' => $id]);
        return $stm->fetch();
    }

    public function findByEmail($email) {
        $stm = $this->db->prepare("SELECT * FROM users WHERE email=:e");
        $stm->execute([':e' => $email]);
        return $stm->fetch();
    }

    public function emailExists($email) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM users WHERE email=:e");
        $stm->execute([':e' => $email]);
        return $stm->fetchColumn() > 0;
    }

    public function create($hoten, $email, $sdt, $password) {
        $stm = $this->db->prepare("INSERT INTO users(hoten,email,sdt,password) VALUES(:h,:e,:s,:p)");
        $stm->execute([
            ':h' => $hoten, ':e' => $email, ':s' => $sdt,
            ':p' => password_hash($password, PASSWORD_DEFAULT)
        ]);
        return $this->db->lastInsertId();
    }

    public function updateProfile($id, $hoten, $sdt) {
        $stm = $this->db->prepare("UPDATE users SET hoten=:h, sdt=:s WHERE id_user=:id");
        return $stm->execute([':h' => $hoten, ':s' => $sdt, ':id' => $id]);
    }

    public function updatePassword($id, $newPassword) {
        $stm = $this->db->prepare("UPDATE users SET password=:p WHERE id_user=:id");
        return $stm->execute([':p' => password_hash($newPassword, PASSWORD_DEFAULT), ':id' => $id]);
    }

    public function setTrangthai($id, $trangthai) {
        $stm = $this->db->prepare("UPDATE users SET trangthai=:t WHERE id_user=:id");
        return $stm->execute([':t' => $trangthai, ':id' => $id]);
    }
}
