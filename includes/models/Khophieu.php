<?php
// Model quản lý phiếu nhập/xuất kho nguyên liệu (bảng kho_phieu)
require_once __DIR__ . '/Nguyenlieu.php';

class Khophieu {
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function all($limit = 30) {
        return $this->db->query("
            SELECT k.*, n.ten AS ten_nl, n.donvi, c.ten AS ten_ncc, nv.hoten AS ten_nv
            FROM kho_phieu k
            JOIN nguyenlieu n ON n.id_nl = k.id_nl
            LEFT JOIN nhacungcap c ON c.id_ncc = k.id_ncc
            LEFT JOIN nhanvien nv ON nv.id_nhanvien = k.id_nhanvien
            ORDER BY k.ngay DESC LIMIT " . (int)$limit
        )->fetchAll();
    }

    public function byLoai($loai, $limit = 30) {
        $stm = $this->db->prepare("
            SELECT k.*, n.ten AS ten_nl, n.donvi, c.ten AS ten_ncc, nv.hoten AS ten_nv
            FROM kho_phieu k
            JOIN nguyenlieu n ON n.id_nl = k.id_nl
            LEFT JOIN nhacungcap c ON c.id_ncc = k.id_ncc
            LEFT JOIN nhanvien nv ON nv.id_nhanvien = k.id_nhanvien
            WHERE k.loai = :l
            ORDER BY k.ngay DESC LIMIT " . (int)$limit
        );
        $stm->execute([':l' => $loai]);
        return $stm->fetchAll();
    }

    // Tạo phiếu nhập/xuất và cập nhật tồn kho trong 1 transaction
    public function taoPhieu($loai, $idNl, $soluong, $dongia, $idNcc, $ghichu, $idNhanvien) {
        if ($soluong <= 0) throw new RuntimeException('Số lượng phải lớn hơn 0');
        $this->db->beginTransaction();
        try {
            $nlModel = new Nguyenlieu($this->db);
            $nl = $nlModel->find($idNl);
            if (!$nl) throw new RuntimeException('Nguyên liệu không tồn tại');
            if ($loai === 'xuat' && (float)$nl['soluong_ton'] < $soluong) {
                throw new RuntimeException('Tồn kho không đủ để xuất (còn ' . $nl['soluong_ton'] . ' ' . $nl['donvi'] . ')');
            }
            $stm = $this->db->prepare("
                INSERT INTO kho_phieu(loai,id_ncc,id_nl,soluong,dongia,ghichu,id_nhanvien)
                VALUES(:l,:c,:n,:s,:d,:g,:nv)
            ");
            $stm->execute([
                ':l' => $loai, ':c' => $loai === 'nhap' ? $idNcc : null, ':n' => $idNl,
                ':s' => $soluong, ':d' => $dongia, ':g' => $ghichu, ':nv' => $idNhanvien
            ]);
            $nlModel->dieuChinhTon($idNl, $loai === 'nhap' ? $soluong : -$soluong);
            $this->db->commit();
            return (int)$this->db->lastInsertId();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function tongNhapThang() {
        return (float)$this->db->query("
            SELECT COALESCE(SUM(soluong*dongia),0) FROM kho_phieu
            WHERE loai='nhap' AND YEAR(ngay)=YEAR(CURDATE()) AND MONTH(ngay)=MONTH(CURDATE())
        ")->fetchColumn();
    }
}
