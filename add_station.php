<?php
session_start(); // เรียกใช้ session

// ตรวจสอบ session ก่อน หากต้องการบังคับ login ในอนาคต
/*
if (!isset($_SESSION["no"])) {
    echo '<script type="text/javascript">alert("Error 107");window.location = "add_station.php";</script>';
    exit();
}
*/

require_once("connect.php");

$name = $_GET['name'] ?? '';
$lat = $_GET['lat'] ?? '';
$long = $_GET['long'] ?? '';

// ใช้ชื่อผู้ใช้จาก session หากมี ไม่เช่นนั้นให้ใช้ guest
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'guest';
$date_record = date("Y-m-d H:i:s");

// ตรวจสอบข้อมูลก่อน insert
if ($name && is_numeric($lat) && is_numeric($long)) {
    // หาค่า station_code ถัดไป
    $result = $mysqli->query("SELECT MAX(station_code) AS max_code FROM basestation");
    $row = $result->fetch_assoc();
    $next_code = intval($row['max_code']) + 1;

    $stmt = $mysqli->prepare("
        INSERT INTO basestation (station_name, station_code, lat, `long`, date_record, record_by, status)
        VALUES (?, ?, ?, ?, ?, ?, 1)
    ");
    $stmt->bind_param("siddss", $name, $next_code, $lat, $long, $date_record, $username);

    if ($stmt->execute()) {
        echo "1";
    } else {
        echo "0";
    }

    $stmt->close();
} else {
    echo "0"; // ข้อมูลไม่ครบหรือ lat/long ไม่ถูกต้อง
}
?>
