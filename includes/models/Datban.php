<?php
// Model quản lý đặt bàn giữ chỗ trước (bảng dat_ban) - khác với trạng thái tức thời của bảng ban
class Datban {
    private $db;
    public function __construct($db) { $this->db = $db; }

    const TRANGTHAI = [
        'cho'       => ['Chờ xác nhận', 'wait'],
        'xacnhan'   => ['Đã xác nhận',  ''],
        'hoanthanh' => ['Đã nhận bàn',  'done'],
        'dahuy'     => ['Đã hủy',       'cancel'],
    ];

    public function all(array $filters = []) {
        $where = ' WHERE 1=1';
        $params = [];
        if (!empty($filters['trangthai'])) { $where .= ' AND d.trangthai=:tt'; $params[':tt'] = $filters['trangthai']; }
        if (!empty($filters['sap_toi'])) { $where .= ' AND d.ngay >= CURDATE() AND d.trangthai IN ("cho","xacnhan")'; }
        $stm = $this->db->prepare("SELECT d.*, b.tenban FROM dat_ban d LEFT JOIN ban b ON b.id_ban=d.id_ban" . $where . " ORDER BY d.ngay ASC, d.gio ASC");
        $stm->execute($params);
        return $stm->fetchAll();
    }

    public function byUser($idUser) {
        $stm = $this->db->prepare("SELECT d.*, b.tenban FROM dat_ban d LEFT JOIN ban b ON b.id_ban=d.id_ban WHERE d.id_user=:u ORDER BY d.ngay DESC, d.gio DESC");
        $stm->execute([':u' => $idUser]);
        return $stm->fetchAll();
    }

    public function find($id) {
        $stm = $this->db->prepare("SELECT d.*, b.tenban FROM dat_ban d LEFT JOIN ban b ON b.id_ban=d.id_ban WHERE d.id_dat=:id");
        $stm->execute([':id' => $id]);
        return $stm->fetch();
    }

    public function create($idUser, $hoten, $sdt, $ngay, $gio, $soKhach, $khuvuc, $ghichu) {
        $stm = $this->db->prepare("
            INSERT INTO dat_ban(id_user,hoten,sdt,ngay,gio,soluong_khach,khuvuc,ghichu)
            VALUES(:u,:h,:s,:n,:g,:sk,:kv,:gc)
        ");
        $stm->execute([
            ':u' => $idUser, ':h' => $hoten, ':s' => $sdt, ':n' => $ngay, ':g' => $gio,
            ':sk' => $soKhach, ':kv' => $khuvuc, ':gc' => $ghichu
        ]);
        return $this->db->lastInsertId();
    }

    public function setTrangthai($id, $trangthai, $idBan = null) {
        if ($idBan !== null) {
            $stm = $this->db->prepare("UPDATE dat_ban SET trangthai=:t, id_ban=:b WHERE id_dat=:id");
            return $stm->execute([':t' => $trangthai, ':b' => $idBan, ':id' => $id]);
        }
        $stm = $this->db->prepare("UPDATE dat_ban SET trangthai=:t WHERE id_dat=:id");
        return $stm->execute([':t' => $trangthai, ':id' => $id]);
    }
}
