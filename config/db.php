<?php
require_once __DIR__ . '/load-env.php';

$db_host = '127.0.0.1';
$db_name = 'accident_alert_db';
$db_user = 'root';
$db_pass = '';
$use_sqlite = true;  // Use SQLite by default - no MySQL password needed
if (file_exists(__DIR__ . '/db.local.php')) {
  require __DIR__ . '/db.local.php';
}

class Database {
  private $conn;

  public function getConnection() {
    if ($this->conn) return $this->conn;
    global $use_sqlite;
    try {
      if (!empty($use_sqlite)) {
        $dbPath = dirname(__DIR__) . '/data/accident_alert.db';
        $dir = dirname($dbPath);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $this->conn = new PDO("sqlite:$dbPath");
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        require_once __DIR__ . '/init-sqlite.php';
        init_sqlite_tables($this->conn);
      } else {
        global $db_host, $db_name, $db_user, $db_pass;
        $host = getenv('DB_HOST') ?: ($db_host ?? '127.0.0.1');
        $name = getenv('DB_NAME') ?: ($db_name ?? 'accident_alert_db');
        $user = getenv('DB_USER') ?: ($db_user ?? 'root');
        $pass = getenv('DB_PASS') ?: ($db_pass ?? '');
        $this->conn = new PDO("mysql:host=$host;dbname=$name", $user, $pass);
        $this->conn->exec("set names utf8");
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
      }
    } catch (PDOException $e) {
      echo json_encode(["error" => "Connection failed: " . $e->getMessage()]);
      exit;
    }
    return $this->conn;
  }
}
?>
