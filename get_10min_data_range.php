<?php
header('Content-Type: application/json');
require_once("connect.php");

// ตรวจสอบพารามิเตอร์
$station_code = $_GET['station_code'] ?? '';
$time_range = $_GET['time_range'] ?? '24h'; // 24h, today, yesterday, 3d, 5d, 7d, 15d, monthly, yearly

if (!$station_code) {
    echo json_encode(["error" => "Missing station_code"]);
    exit;
}

// กำหนดช่วงเวลาตาม time_range
$now = new DateTime();
$start = clone $now;
$end = clone $now;

switch ($time_range) {
    case 'today':
        $start = new DateTime(date('Y-m-d 00:00:00'));
        $end = new DateTime(date('Y-m-d 23:59:59'));
        break;
    case 'yesterday':
        $start = new DateTime(date('Y-m-d 00:00:00', strtotime('-1 day')));
        $end = new DateTime(date('Y-m-d 23:59:59', strtotime('-1 day')));
        break;
    case '3d':
        $start = new DateTime(date('Y-m-d 07:00:00', strtotime('-3 days')));
        $end = new DateTime(date('Y-m-d 07:00:00'));
        break;
    case '5d':
        $start = new DateTime(date('Y-m-d 07:00:00', strtotime('-5 days')));
        $end = new DateTime(date('Y-m-d 07:00:00'));
        break;
    case '7d':
        $start = new DateTime(date('Y-m-d 07:00:00', strtotime('-7 days')));
        $end = new DateTime(date('Y-m-d 07:00:00'));
        break;
    case '15d':
        $start = new DateTime(date('Y-m-d 07:00:00', strtotime('-15 days')));
        $end = new DateTime(date('Y-m-d 07:00:00'));
        break;
    case 'monthly':
        $start = new DateTime(date('Y-m-01 00:00:00'));
        $end = new DateTime(date('Y-m-t 23:59:59'));
        break;
    case 'yearly':
        $start = new DateTime(date('Y-01-01 00:00:00'));
        $end = new DateTime(date('Y-12-31 23:59:59'));
        break;
    case '24h':
    default:
        $start = new DateTime(date('Y-m-d 07:00:00', strtotime('-1 day')));
        $end = new DateTime(date('Y-m-d 07:00:00'));
        break;
}

$startStr = $start->format('Y-m-d H:i:s');
$endStr = $end->format('Y-m-d H:i:s');

// ดึงข้อมูลจากฐานข้อมูล
$stmt = $mysqli->prepare("
    SELECT date_record, measure
    FROM auto_10min 
    WHERE location = ? 
    AND date_record >= ? AND date_record <= ?
    ORDER BY date_record ASC
");

if (!$stmt) {
    echo json_encode(["error" => "Prepare failed: " . $mysqli->error]);
    exit;
}

$stmt->bind_param("sss", $station_code, $startStr, $endStr);
$stmt->execute();
$result = $stmt->get_result();

$finalData = [];
while ($row = $result->fetch_assoc()) {
    $dateTime = new DateTime($row['date_record']);
    $finalData[] = [
        "time" => $dateTime->format('d-M H:i'),
        "datetime" => $dateTime->format('Y-m-d H:i:s'),
        "rainfall" => floatval($row['measure'])
    ];
}

echo json_encode($finalData, JSON_UNESCAPED_UNICODE);
?>
