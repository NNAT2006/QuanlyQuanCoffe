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

    // Một lượt đặt bàn giữ chỗ chiếm bàn trong khoảng này (giây). Hai đơn cùng bàn, cùng ngày
    // mà giờ đến lệch nhau DƯỚI khoảng này thì bị coi là trùng. 7200 = 2 giờ, chỉnh theo thực tế quán.
    const KHUNG_GIO_GIAY = 7200;

    // Các trạng thái đang giữ bàn (đã gán bàn và chưa hủy)
    const TT_GIU_BAN = "'xacnhan','hoanthanh'";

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

    // Danh sách id_ban đã bị giữ trong khung giờ của lượt đặt (ngày, giờ), bỏ qua chính đơn $boQuaId
    public function banDaDat($ngay, $gio, $boQuaId = 0) {
        $stm = $this->db->prepare("
            SELECT DISTINCT id_ban FROM dat_ban
            WHERE id_ban IS NOT NULL AND ngay=:ngay AND id_dat<>:bo
              AND trangthai IN (" . self::TT_GIU_BAN . ")
              AND ABS(TIME_TO_SEC(TIMEDIFF(gio, :gio))) < " . (int)self::KHUNG_GIO_GIAY . "
        ");
        $stm->execute([':ngay' => $ngay, ':gio' => $gio, ':bo' => (int)$boQuaId]);
        return array_map('intval', array_column($stm->fetchAll(), 'id_ban'));
    }

    // Khách gửi lại đúng yêu cầu cũ (cùng SĐT, ngày, giờ) khi đơn trước còn hiệu lực
    public function trungYeuCau($sdt, $ngay, $gio) {
        $stm = $this->db->prepare("
            SELECT COUNT(*) FROM dat_ban
            WHERE sdt=:sdt AND ngay=:ngay AND gio=:gio AND trangthai IN ('cho','xacnhan')
        ");
        $stm->execute([':sdt' => $sdt, ':ngay' => $ngay, ':gio' => $gio]);
        return (int)$stm->fetchColumn() > 0;
    }

    // Xác nhận đặt bàn kèm gán bàn, kiểm tra trùng trong giao dịch có khóa dòng bàn
    // để hai nhân viên bấm cùng lúc cũng không gán trùng. Trả về: 'ok' | 'khong_co_ban' | 'trung' | 'loi'
    public function xacNhan($id, $idBan) {
        $dat = $this->find($id);
        if (!$dat) return 'loi';
        $this->db->beginTransaction();
        $stm = $this->db->prepare("SELECT id_ban FROM ban WHERE id_ban=:ban FOR UPDATE");
        $stm->execute([':ban' => (int)$idBan]);
        if (!$stm->fetch()) { $this->db->rollBack(); return 'khong_co_ban'; }
        if (in_array((int)$idBan, $this->banDaDat($dat['ngay'], $dat['gio'], $id), true)) {
            $this->db->rollBack(); return 'trung';
        }
        $ok = $this->setTrangthai($id, 'xacnhan', (int)$idBan);
        if (!$ok) { $this->db->rollBack(); return 'loi'; }
        $this->db->commit();
        return 'ok';
    }
}
