<?php
class Hospital {
  private $conn;
  private $table = 'hospitals';

  public $hospital_id;
  public $name;
  public $phone;
  public $email;
  public $address;
  public $lat;
  public $lng;
  public $capacity;

  public function __construct($db) {
    $this->conn = $db;
  }

  public function create() {
    $query = "INSERT INTO hospitals (name, phone, email, address, lat, lng, capacity) VALUES (:name, :phone, :email, :address, :lat, :lng, :capacity)";
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(":name", $this->name);
    $stmt->bindParam(":phone", $this->phone);
    $stmt->bindParam(":email", $this->email);
    $stmt->bindParam(":address", $this->address);
    $stmt->bindParam(":lat", $this->lat);
    $stmt->bindParam(":lng", $this->lng);
    $stmt->bindParam(":capacity", $this->capacity);
    return $stmt->execute();
  }

  public function readAll() {
    $query = "SELECT * FROM hospitals ORDER BY name ASC";
    $stmt = $this->conn->prepare($query);
    $stmt->execute();
    return $stmt;
  }

  public function nearest($lat, $lng, $limit = 3) {
    $driver = $this->conn->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
      $rows = $this->nearestInPhp($lat, $lng, $limit);
      return new class($rows) {
        private $rows;
        public function __construct($rows) { $this->rows = $rows; }
        public function fetchAll($mode = null) { return $this->rows; }
      };
    }
    $query = "SELECT hospital_id, name, phone, email, address, lat, lng, capacity,
      ( 6371000 * acos( cos( radians(:lat) ) * cos( radians(lat) ) * cos( radians(lng) - radians(:lng) ) + sin( radians(:lat) ) * sin( radians(lat) ) ) ) AS distance_m
      FROM hospitals
      ORDER BY distance_m ASC
      LIMIT :limit";
    $stmt = $this->conn->prepare($query);
    $stmt->bindValue(":lat", $lat);
    $stmt->bindValue(":lng", $lng);
    $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt;
  }

  private function nearestInPhp($lat, $lng, $limit = 3) {
    $stmt = $this->readAll();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $latR = deg2rad((float)$lat);
    $lngR = deg2rad((float)$lng);
    foreach ($rows as &$r) {
      $rLat = deg2rad((float)$r['lat']);
      $rLng = deg2rad((float)$r['lng']);
      $r['distance_m'] = 6371000 * acos(cos($latR) * cos($rLat) * cos($rLng - $lngR) + sin($latR) * sin($rLat));
    }
    usort($rows, fn($a, $b) => $a['distance_m'] <=> $b['distance_m']);
    return array_slice($rows, 0, $limit);
  }
}
?>
