<?php
// includes/Database.php
// Lớp quản lý kết nối MySQLi tập trung theo mẫu thiết kế Singleton

require_once __DIR__ . '/db_config.php';

/**
 * Lớp Wrapper câu lệnh Prepared Statements cho MySQLi
 */
class MysqliStmtWrapper {
    private $mysqli;
    private $sql;
    public $result = null;

    public function __construct(mysqli $mysqli, $sql) {
        $this->mysqli = $mysqli;
        $this->sql = $sql;
    }

    public function execute($params = []) {
        $query = $this->sql;
        if (!empty($params) && is_array($params)) {
            // Sắp xếp các key theo độ dài giảm dần để tránh replace nhầm tiền tố
            uksort($params, function($a, $b) {
                return strlen($b) - strlen($a);
            });

            foreach ($params as $key => $val) {
                $paramName = ltrim($key, ':');
                if ($val === null) {
                    $rep = 'NULL';
                } elseif (is_int($val) || is_float($val)) {
                    $rep = $val;
                } elseif (is_bool($val)) {
                    $rep = $val ? '1' : '0';
                } else {
                    $rep = "'" . $this->mysqli->real_escape_string((string)$val) . "'";
                }

                $query = preg_replace('/:' . preg_quote($paramName, '/') . '\b/', $rep, $query);
            }
        }

        // Thực thi trực tiếp qua hàm query gốc của mysqli
        $res = $this->mysqli->rawQuery($query);
        if ($res === false) {
            error_log("MySQLi Query Error: " . $this->mysqli->error . " | SQL: " . $query);
            return false;
        }

        if ($res instanceof mysqli_result) {
            $this->result = $res;
        } else {
            $this->result = null;
        }
        return true;
    }

    public function fetchAll() {
        if (!$this->result instanceof mysqli_result) {
            return [];
        }
        return $this->result->fetch_all(MYSQLI_ASSOC);
    }

    public function fetch() {
        if (!$this->result instanceof mysqli_result) {
            return false;
        }
        $row = $this->result->fetch_assoc();
        return $row !== null ? $row : false;
    }

    public function fetchColumn($colIndex = 0) {
        if (!$this->result instanceof mysqli_result) {
            return false;
        }
        $row = $this->result->fetch_row();
        return ($row && isset($row[$colIndex])) ? $row[$colIndex] : false;
    }

    public function rowCount() {
        if ($this->result instanceof mysqli_result) {
            return $this->result->num_rows;
        }
        return $this->mysqli->affected_rows;
    }
}

/**
 * Lớp kết nối mở rộng từ mysqli
 */
class MysqliDb extends mysqli {
    private $inTx = false;

    public function __construct($host, $user, $pass, $db, $port = 3306) {
        @parent::__construct($host, $user, $pass, $db, $port);
        if (!$this->connect_error) {
            $this->set_charset("utf8mb4");
        }
    }

    // Hàm thực thi truy vấn gốc (native mysqli query)
    public function rawQuery($query, $resultmode = MYSQLI_STORE_RESULT) {
        return parent::query($query, $resultmode);
    }

    public function beginTransaction() {
        $this->inTx = true;
        return $this->begin_transaction();
    }

    public function commit($flags = 0, $name = null) {
        $this->inTx = false;
        return parent::commit($flags, $name);
    }

    public function rollBack($flags = 0, $name = null) {
        $this->inTx = false;
        return parent::rollback($flags, $name);
    }

    public function inTransaction() {
        return $this->inTx;
    }

    public function lastInsertId() {
        return $this->insert_id;
    }

    // Tạo câu lệnh prepare
    public function prepare($query) {
        return new MysqliStmtWrapper($this, $query);
    }

    // Truy vấn trực tiếp trả về đối tượng Wrapper tương thích fetch()/fetchAll()
    public function query($query, $resultmode = MYSQLI_STORE_RESULT) {
        $stmt = new MysqliStmtWrapper($this, $query);
        $stmt->execute();
        return $stmt;
    }
}

/**
 * Singleton Database quản lý kết nối MySQLi tập trung
 */
class Database {
    private static $instance = null;
    private $mysqli;

    private function __construct($host, $user, $pass, $db) {
        $this->mysqli = new MysqliDb($host, $user, $pass, $db);
        if ($this->mysqli->connect_error) {
            error_log("Kết nối MySQLi thất bại: " . $this->mysqli->connect_error);
        }
    }

    public static function getInstance() {
        global $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME;
        if (self::$instance === null) {
            self::$instance = new Database($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
        }
        return self::$instance;
    }

    // Phương thức chính trả về kết nối MySQLi
    public function mysqli() {
        return $this->mysqli;
    }

    // Tương thích ngược nếu còn nơi nào gọi pdo()
    public function pdo() {
        return $this->mysqli;
    }
}
