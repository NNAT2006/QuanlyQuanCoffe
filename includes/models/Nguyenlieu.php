<?php
// Model quản lý nguyên liệu và tồn kho (bảng nguyenlieu)
class Nguyenlieu {
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function all() {
        // JOIN với bảng nhacungcap để lấy luôn tên nhà cung cấp và số điện thoại liên hệ
        return $this->db->query("
            SELECT nl.*, ncc.ten AS ten_ncc, ncc.dienthoai AS sdt_ncc
            FROM nguyenlieu nl
            LEFT JOIN nhacungcap ncc ON nl.id_ncc = ncc.id_ncc
            ORDER BY nl.ten ASC
        ")->fetchAll();
    }

    public function find($id) {
        $stm = $this->db->prepare("
            SELECT nl.*, ncc.ten AS ten_ncc, ncc.dienthoai AS sdt_ncc
            FROM nguyenlieu nl
            LEFT JOIN nhacungcap ncc ON nl.id_ncc = ncc.id_ncc
            WHERE nl.id_nl = :id
        ");
        $stm->execute([':id' => $id]);
        return $stm->fetch();
    }

    public function tenExists($ten, $exceptId = 0) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM nguyenlieu WHERE ten=:t AND id_nl<>:id");
        $stm->execute([':t' => $ten, ':id' => $exceptId]);
        return $stm->fetchColumn() > 0;
    }

    public function create($ten, $donvi, $tonBanDau, $mucCanhBao, $idNcc = null) {
        $stm = $this->db->prepare("INSERT INTO nguyenlieu(ten,donvi,id_ncc,soluong_ton,muc_canhbao) VALUES(:t,:d,:ncc,:s,:m)");
        $stm->execute([
            ':t'   => $ten,
            ':d'   => $donvi,
            ':ncc' => $idNcc ?: null,
            ':s'   => $tonBanDau,
            ':m'   => $mucCanhBao
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $ten, $donvi, $mucCanhBao, $idNcc = null) {
        $stm = $this->db->prepare("UPDATE nguyenlieu SET ten=:t, donvi=:d, id_ncc=:ncc, muc_canhbao=:m WHERE id_nl=:id");
        return $stm->execute([
            ':t'   => $ten,
            ':d'   => $donvi,
            ':ncc' => $idNcc ?: null,
            ':m'   => $mucCanhBao,
            ':id'  => $id
        ]);
    }

    public function delete($id) {
        $stm = $this->db->prepare("DELETE FROM nguyenlieu WHERE id_nl=:id");
        return $stm->execute([':id' => $id]);
    }

    // Cộng/trừ tồn kho (dùng khi ghi phiếu nhập/xuất)
    public function dieuChinhTon($id, $delta) {
        $stm = $this->db->prepare("UPDATE nguyenlieu SET soluong_ton = soluong_ton + :d WHERE id_nl=:id");
        return $stm->execute([':d' => $delta, ':id' => $id]);
    }

    public function demSapHet() {
        return (int)$this->db->query("SELECT COUNT(*) FROM nguyenlieu WHERE soluong_ton <= muc_canhbao")->fetchColumn();
    }

    // Đếm số nguyên liệu thuộc về một nhà cung cấp (dùng để chặn xóa nhà cung cấp khi còn nguyên liệu)
    public function countBySupplier($idNcc) {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM nguyenlieu WHERE id_ncc=:id");
        $stm->execute([':id' => $idNcc]);
        return (int)$stm->fetchColumn();
    }
}
