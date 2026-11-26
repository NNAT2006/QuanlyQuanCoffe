<?php
// Hằng số trạng thái đơn hàng và các model được dùng bên trong khi tạo đơn hàng
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/Douong.php';
require_once __DIR__ . '/Chitietdonhang.php';

// Model quản lý đơn hàng (CRUD, tạo đơn, chuyển trạng thái)
class Donhang {
    // Lưu trữ đối tượng kết nối MySQLi để thực hiện truy vấn
    private $db;
    // Constructor: nhận đối tượng kết nối MySQLi và lưu vào thuộc tính $db
    public function __construct($db) { $this->db = $db; }

    // Ghép điều kiện WHERE từ các bộ lọc (trạng thái, từ khóa, khoảng ngày)
    // Trả về mảng [chuỗi điều kiện, mảng tham số]
    private function buildWhere(array $f) {
        $where = " WHERE 1=1";
        $params = [];
        // Lọc theo trạng thái đơn hàng
        if (!empty($f['trangthai']) && isset(TRANGTHAI_DON[$f['trangthai']])) {
            $where .= " AND d.trangthai = :tt";
            $params[':tt'] = $f['trangthai'];
        }
        // Tìm theo mã đơn, tên khách hoặc số điện thoại
        if (!empty($f['q'])) {
            $where .= " AND (d.id_donhang = :qid OR d.hoten_kh LIKE :q OR d.sdt LIKE :q)";
            $params[':qid'] = (int)$f['q'];
            $params[':q'] = '%' . $f['q'] . '%';
        }
        // Lọc từ ngày
        if (!empty($f['tu'])) {
            $where .= " AND DATE(d.ngaydat) >= :tu";
            $params[':tu'] = $f['tu'];
        }
        // Lọc đến ngày
        if (!empty($f['den'])) {
            $where .= " AND DATE(d.ngaydat) <= :den";
            $params[':den'] = $f['den'];
        }
        return [$where, $params];
    }

    // Lấy danh sách đơn hàng theo bộ lọc, có phân trang, mới nhất trước
    public function all(array $filters = [], $limit = 10, $offset = 0) {
        list($where, $params) = $this->buildWhere($filters);
        $sql = "SELECT d.*, b.tenban
                FROM donhang d
                LEFT JOIN ban b ON b.id_ban = d.id_ban" . $where . "
                ORDER BY d.ngaydat DESC, d.id_donhang DESC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        $stm = $this->db->prepare($sql);
        $stm->execute($params);
        return $stm->fetchAll();
    }

    // Đếm số đơn hàng theo bộ lọc (dùng để tính tổng số trang)
    public function count(array $filters = []) {
        list($where, $params) = $this->buildWhere($filters);
        $stm = $this->db->prepare("SELECT COUNT(*) FROM donhang d" . $where);
        $stm->execute($params);
        return (int)$stm->fetchColumn();
    }

    // Đếm số đơn hàng theo từng trạng thái, trả về mảng dạng ['cho'=>3, 'phache'=>1, ...]
    public function countByTrangthai() {
        // Khởi tạo tất cả trạng thái bằng 0 để luôn có đủ 4 khóa
        $kq = array_fill_keys(array_keys(TRANGTHAI_DON), 0);
        $rows = $this->db->query("SELECT trangthai, COUNT(*) AS n FROM donhang GROUP BY trangthai")->fetchAll();
        foreach ($rows as $r) {
            $kq[$r['trangthai']] = (int)$r['n'];
        }
        return $kq;
    }

    // Lấy lịch sử đơn hàng của một tài khoản khách hàng đã đăng nhập
    public function byUser($idUser, $limit = 50) {
        $stm = $this->db->prepare("
            SELECT d.*, b.tenban FROM donhang d LEFT JOIN ban b ON b.id_ban = d.id_ban
            WHERE d.id_user = :u ORDER BY d.ngaydat DESC LIMIT " . (int)$limit
        );
        $stm->execute([':u' => $idUser]);
        return $stm->fetchAll();
    }

    // Tìm một đơn hàng theo ID, kèm tên bàn và tên nhân viên xử lý
    public function find($id) {
        // Chuẩn bị câu lệnh SQL với tham số để tránh SQL injection
        $stm = $this->db->prepare("
            SELECT d.*, b.tenban, nv.hoten AS ten_nhanvien
            FROM donhang d
            LEFT JOIN ban b ON b.id_ban = d.id_ban
            LEFT JOIN nhanvien nv ON nv.id_nhanvien = d.id_nhanvien
            WHERE d.id_donhang=:id
        ");
        // Thực thi với tham số id
        $stm->execute([':id'=>$id]);
        // Trả về kết quả đầu tiên (hoặc false nếu không tìm thấy)
        return $stm->fetch();
    }

    // Tạo đơn hàng hoàn chỉnh (đơn + các món + tổng tiền) trong một transaction
    // $items là mảng các phần tử ['id'=>mã đồ uống, 'quantity'=>số lượng]
    // Trả về mảng ['id'=>mã đơn, 'total'=>tổng tiền]; ném RuntimeException nếu dữ liệu không hợp lệ
    public function taoDonHang($hoten, $sdt, $diachi, $hinhthuc, $idBan, $ghichu, $idNhanvien, array $items, $idUser = null) {
        // Đơn phải có ít nhất một món
        if (empty($items)) {
            throw new RuntimeException('Đơn hàng chưa có món nào');
        }
        // Khởi tạo các model phụ
        $drinkModel = new Douong($this->db);
        $ctModel = new Chitietdonhang($this->db);

        // Bắt đầu transaction để đảm bảo tính toàn vẹn dữ liệu
        $this->db->beginTransaction();
        try {
            // Nếu là đơn tại quán thì kiểm tra và giữ bàn
            if ($hinhthuc === 'taiquan') {
                // Khóa dòng bàn để tránh hai nhân viên cùng chọn một bàn
                $stm = $this->db->prepare("SELECT trangthai FROM ban WHERE id_ban=:id FOR UPDATE");
                $stm->execute([':id'=>$idBan]);
                $ban = $stm->fetch();
                if (!$ban) throw new RuntimeException('Bàn không tồn tại');
                if ($ban['trangthai'] !== 'trong') throw new RuntimeException('Bàn này đang có khách, vui lòng chọn bàn khác');
            } else {
                // Đơn giao hàng không gắn với bàn nào
                $idBan = null;
            }

            // Tạo bản ghi đơn hàng với tổng tiền ban đầu bằng 0
            $stm = $this->db->prepare("
                INSERT INTO donhang(hoten_kh,sdt,diachi,ghichu,hinhthuc,id_ban,id_nhanvien,id_user)
                VALUES(:ho,:sdt,:dc,:gc,:ht,:ban,:nv,:u)
            ");
            $stm->execute([
                ':ho'=>$hoten, ':sdt'=>$sdt, ':dc'=>$diachi, ':gc'=>$ghichu,
                ':ht'=>$hinhthuc, ':ban'=>$idBan, ':nv'=>$idNhanvien, ':u'=>$idUser
            ]);
            $orderId = (int)$this->db->lastInsertId();

            // Duyệt qua từng món, cộng dồn tổng tiền
            $total = 0;
            foreach ($items as $item) {
                // Lấy ID đồ uống và số lượng, ép kiểu integer
                $drinkId = isset($item['id']) ? (int)$item['id'] : 0;
                $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                // Kiểm tra tính hợp lệ của dữ liệu
                if ($drinkId <= 0 || $quantity <= 0 || $quantity > 99) {
                    throw new RuntimeException('Sản phẩm trong đơn hàng không hợp lệ');
                }
                // Tìm đồ uống trong database
                $drink = $drinkModel->find($drinkId);
                // Kiểm tra đồ uống có tồn tại và còn bán không
                if (!$drink || (int)$drink['trangthai'] !== 1) {
                    throw new RuntimeException('Đồ uống không tồn tại hoặc đã ngừng bán');
                }
                // Thêm món vào chi tiết đơn hàng (luôn lấy giá từ database, không tin giá do client gửi)
                $total += $ctModel->addItem($orderId, $drinkId, $quantity, (float)$drink['gia']);
            }

            // Cập nhật tổng tiền của đơn hàng
            $this->updateTongTien($orderId, $total);
            // Đơn tại quán: chuyển bàn sang trạng thái có khách
            if ($hinhthuc === 'taiquan') {
                $this->db->prepare("UPDATE ban SET trangthai='cokhach' WHERE id_ban=:id")->execute([':id'=>$idBan]);
            }
            // Commit transaction (lưu tất cả thay đổi)
            $this->db->commit();
            return ['id' => $orderId, 'total' => $total];
        } catch (Throwable $e) {
            // Nếu có lỗi thì hoàn tác tất cả thay đổi rồi ném lỗi lên trên
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    // Cập nhật thông tin khách hàng của đơn hàng (nhân viên/admin chỉnh sửa)
    public function adminUpdate($id, $ho, $sdt, $dc, $ghichu) {
        // Chuẩn bị câu lệnh UPDATE
        $stm = $this->db->prepare("
            UPDATE donhang SET hoten_kh=:ho,sdt=:sdt,diachi=:dc,ghichu=:gc WHERE id_donhang=:id
        ");
        // Thực thi và trả về kết quả
        return $stm->execute([':ho'=>$ho,':sdt'=>$sdt,':dc'=>$dc,':gc'=>$ghichu,':id'=>$id]);
    }

    // Cập nhật tổng tiền của đơn hàng (sau khi thêm chi tiết đơn hàng)
    public function updateTongTien($id, $tong) {
        // Chuẩn bị câu lệnh UPDATE tổng tiền
        $stm = $this->db->prepare("
            UPDATE donhang SET tongtien=:t WHERE id_donhang=:id
        ");
        // Thực thi với tổng tiền và ID đơn hàng
        return $stm->execute([':t'=>$tong,':id'=>$id]);
    }

    // Chuyển trạng thái đơn hàng theo luồng hợp lệ và ghi nhận nhân viên xử lý
    // Đồng thời trả bàn về trạng thái trống khi đơn tại quán hoàn thành hoặc bị hủy
    public function capNhatTrangThai($id, $trangthaiMoi, $idNhanvien) {
        // Lấy đơn hàng hiện tại
        $don = $this->find($id);
        if (!$don) throw new RuntimeException('Đơn hàng không tồn tại');
        // Kiểm tra luồng chuyển trạng thái có hợp lệ không
        $choPhep = CHUYEN_TRANGTHAI[$don['trangthai']] ?? [];
        if (!in_array($trangthaiMoi, $choPhep, true)) {
            throw new RuntimeException('Không thể chuyển đơn từ "' . TRANGTHAI_DON[$don['trangthai']][0] . '" sang trạng thái này');
        }
        // Thực hiện trong transaction
        $this->db->beginTransaction();
        try {
            // Cập nhật trạng thái, nhân viên xử lý cuối và thời gian cập nhật
            $stm = $this->db->prepare("
                UPDATE donhang SET trangthai=:tt, id_nhanvien=:nv, ngaycapnhat=NOW() WHERE id_donhang=:id
            ");
            $stm->execute([':tt'=>$trangthaiMoi, ':nv'=>$idNhanvien, ':id'=>$id]);
            // Nếu đơn gắn với bàn và đã kết thúc (hoàn thành hoặc hủy) thì trả bàn về trống
            if ($don['id_ban'] && in_array($trangthaiMoi, ['hoanthanh','dahuy'], true)) {
                $this->db->prepare("UPDATE ban SET trangthai='trong' WHERE id_ban=:id")->execute([':id'=>$don['id_ban']]);
            }
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    // ===== Chỉnh sửa món trong đơn hàng (thêm, sửa số lượng, xóa) =====
    // Chỉ cho phép khi đơn còn ở trạng thái "Chờ xử lý" hoặc "Đang pha chế"

    // Khóa dòng đơn hàng (FOR UPDATE) và kiểm tra đơn còn được phép chỉnh sửa món hay không
    // Phải gọi bên trong transaction. Ném RuntimeException nếu không hợp lệ
    private function khoaDonDeSua($idDonhang) {
        $stm = $this->db->prepare("SELECT trangthai FROM donhang WHERE id_donhang=:id FOR UPDATE");
        $stm->execute([':id'=>$idDonhang]);
        $don = $stm->fetch();
        if (!$don) throw new RuntimeException('Đơn hàng không tồn tại');
        if (!in_array($don['trangthai'], ['cho', 'phache'], true)) {
            throw new RuntimeException('Đơn hàng đã kết thúc, không thể thay đổi món');
        }
    }

    // Tính lại tổng tiền của đơn hàng bằng tổng thành tiền các dòng chi tiết
    private function tinhLaiTongTien($idDonhang) {
        $stm = $this->db->prepare("SELECT COALESCE(SUM(thanhtien),0) FROM chitietdonhang WHERE id_donhang=:id");
        $stm->execute([':id'=>$idDonhang]);
        $tong = (float)$stm->fetchColumn();
        $this->updateTongTien($idDonhang, $tong);
        return $tong;
    }

    // Thêm một món vào đơn hàng đã tạo; nếu món đã có trong đơn thì cộng dồn số lượng
    public function themMon($idDonhang, $idDouong, $soluong) {
        $soluong = (int)$soluong;
        if ($soluong < 1 || $soluong > 99) throw new RuntimeException('Số lượng phải từ 1 đến 99');
        $this->db->beginTransaction();
        try {
            $this->khoaDonDeSua($idDonhang);
            // Món phải tồn tại và đang bán
            $drink = (new Douong($this->db))->find((int)$idDouong);
            if (!$drink || (int)$drink['trangthai'] !== 1) {
                throw new RuntimeException('Đồ uống không tồn tại hoặc đã ngừng bán');
            }
            // Kiểm tra món đã có trong đơn chưa
            $stm = $this->db->prepare("SELECT id_chitiet, soluong, dongia FROM chitietdonhang WHERE id_donhang=:dh AND id_douong=:du");
            $stm->execute([':dh'=>$idDonhang, ':du'=>$idDouong]);
            $dong = $stm->fetch();
            if ($dong) {
                // Đã có: cộng dồn số lượng, giữ nguyên đơn giá lúc đặt
                $moi = (int)$dong['soluong'] + $soluong;
                if ($moi > 99) throw new RuntimeException('Tổng số lượng một món tối đa là 99');
                $this->db->prepare("UPDATE chitietdonhang SET soluong=:sl, thanhtien=:tt WHERE id_chitiet=:id")
                    ->execute([':sl'=>$moi, ':tt'=>$moi * (float)$dong['dongia'], ':id'=>$dong['id_chitiet']]);
            } else {
                // Chưa có: thêm dòng mới với đơn giá hiện tại của đồ uống
                (new Chitietdonhang($this->db))->addItem($idDonhang, (int)$idDouong, $soluong, (float)$drink['gia']);
            }
            $tong = $this->tinhLaiTongTien($idDonhang);
            $this->db->commit();
            return $tong;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    // Đổi số lượng của một dòng chi tiết trong đơn hàng
    public function suaSoLuongMon($idDonhang, $idChitiet, $soluong) {
        $soluong = (int)$soluong;
        if ($soluong < 1 || $soluong > 99) throw new RuntimeException('Số lượng phải từ 1 đến 99 (muốn bỏ món hãy dùng nút Xóa)');
        $this->db->beginTransaction();
        try {
            $this->khoaDonDeSua($idDonhang);
            $stm = $this->db->prepare("SELECT dongia FROM chitietdonhang WHERE id_chitiet=:id AND id_donhang=:dh");
            $stm->execute([':id'=>$idChitiet, ':dh'=>$idDonhang]);
            $dong = $stm->fetch();
            if (!$dong) throw new RuntimeException('Không tìm thấy món trong đơn hàng');
            $this->db->prepare("UPDATE chitietdonhang SET soluong=:sl, thanhtien=:tt WHERE id_chitiet=:id")
                ->execute([':sl'=>$soluong, ':tt'=>$soluong * (float)$dong['dongia'], ':id'=>$idChitiet]);
            $tong = $this->tinhLaiTongTien($idDonhang);
            $this->db->commit();
            return $tong;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    // Xóa một dòng chi tiết khỏi đơn hàng (đơn phải còn ít nhất một món)
    public function xoaMon($idDonhang, $idChitiet) {
        $this->db->beginTransaction();
        try {
            $this->khoaDonDeSua($idDonhang);
            $stm = $this->db->prepare("SELECT COUNT(*) FROM chitietdonhang WHERE id_donhang=:dh");
            $stm->execute([':dh'=>$idDonhang]);
            if ((int)$stm->fetchColumn() <= 1) {
                throw new RuntimeException('Đơn hàng phải còn ít nhất một món. Nếu không cần đơn này, hãy chuyển sang trạng thái "Đã hủy"');
            }
            $del = $this->db->prepare("DELETE FROM chitietdonhang WHERE id_chitiet=:id AND id_donhang=:dh");
            $del->execute([':id'=>$idChitiet, ':dh'=>$idDonhang]);
            if ($del->rowCount() === 0) throw new RuntimeException('Không tìm thấy món trong đơn hàng');
            $tong = $this->tinhLaiTongTien($idDonhang);
            $this->db->commit();
            return $tong;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    // Xóa đơn hàng theo ID (chi tiết đơn tự xóa theo nhờ ON DELETE CASCADE)
    public function delete($id) {
        // Nếu đơn đang giữ bàn thì trả bàn về trống trước khi xóa
        $don = $this->find($id);
        if ($don && $don['id_ban'] && in_array($don['trangthai'], ['cho','phache'], true)) {
            $this->db->prepare("UPDATE ban SET trangthai='trong' WHERE id_ban=:id")->execute([':id'=>$don['id_ban']]);
        }
        // Chuẩn bị câu lệnh DELETE
        $stm = $this->db->prepare("DELETE FROM donhang WHERE id_donhang=:id");
        // Thực thi và trả về kết quả
        return $stm->execute([':id'=>$id]);
    }
}
