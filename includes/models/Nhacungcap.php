<?php
// Model quản lý nhà cung cấp nguyên liệu
class Nhacungcap {
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function all() {
        return $this->db->query("SELECT * FROM nhacungcap ORDER BY ten ASC")->fetchAll();
    }

    public function find($id) {
        $stm = $this->db->prepare("SELECT * FROM nhacungcap WHERE id_ncc=:id");
        $stm->execute([':id' => $id]);
        return $stm->fetch();
    }

    public function create($ten, $dt, $dc) {
        $stm = $this->db->prepare("INSERT INTO nhacungcap(ten,dienthoai,diachi) VALUES(:t,:d,:a)");
        $stm->execute([':t' => $ten, ':d' => $dt, ':a' => $dc]);
        return $this->db->lastInsertId();
    }

    public function update($id, $ten, $dt, $dc) {
        $stm = $this->db->prepare("UPDATE nhacungcap SET ten=:t, dienthoai=:d, diachi=:a WHERE id_ncc=:id");
        return $stm->execute([':t' => $ten, ':d' => $dt, ':a' => $dc, ':id' => $id]);
    }

    public function delete($id) {
        $stm = $this->db->prepare("DELETE FROM nhacungcap WHERE id_ncc=:id");
        return $stm->execute([':id' => $id]);
    }
}
