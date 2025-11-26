<?php
// ✅ รับช่วงวันที่ที่เลือก
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// คำนวณวันที่เริ่มต้นและสิ้นสุด
$start = new DateTime($startDate);
$end = new DateTime($endDate);
$end->modify('+1 day');

// ดึงข้อมูลรายวันในช่วงเวลาที่เลือก
$query = $mysqli->prepare("
    SELECT location, DATE(date_record) AS date, measure
    FROM rainfalldata
    WHERE DATE(date_record) BETWEEN ? AND ?
    ORDER BY date_record, location
");
$query->bind_param("ss", $startDate, $endDate);
$query->execute();
$result = $query->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $date = $row['date'];
    $loc = $row['location'];
    $data[$date][$loc] = $row['measure'];
}

// สร้างตารางรายสัปดาห์
echo '<div id="tab" class="w3-responsive" style="margin-top: 20px;">';
echo '<h4 style="text-align: center; margin-bottom: 15px; font-weight: bold; color: #1976d2;">Weekly Report - ' . date('d M Y', strtotime($startDate)) . ' to ' . date('d M Y', strtotime($endDate)) . '</h4>';
echo '<table id="tblDatax" style="border: 2px solid #1976d2;">';

echo '<thead>';
// Header row 1: Date และ Station (merge row)
echo '<tr style="background: linear-gradient(to right, #1976d2, #1565c0); color: white;">';
echo '<th rowspan="2" style="border: 1px solid #0d47a1; padding: 12px; font-size: 16px; min-width: 150px;">Date</th>';
echo '<th colspan="' . count($stations) . '" style="border: 1px solid #0d47a1; padding: 10px; font-size: 15px; text-align: center;">Station</th>'; // ✅ เพิ่ม Heading "Station" เป็น merge row
echo '</tr>';

// Header row 2: Station names only (เหมือน yearly)
echo '<tr style="background: linear-gradient(to right, #42a5f5, #1e88e5); color: white;">';
$stationIndex = 0; // ✅ Reset index
foreach ($stations as $sname) {
    $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
    echo '<th class="' . $stationClass . '" style="border: 1px solid #0d47a1; padding: 8px; font-size: 13px; text-align: center; background: #e3f2fd; color: #1565c0; font-weight: bold;">';
    echo $sname; // ✅ แสดงแค่ชื่อสถานีเท่านั้น
    echo '</th>';
    $stationIndex++;
}
echo '</tr>';
echo '</thead>';

echo '<tbody>';
$currentDate = clone $start;
$interval = new DateInterval('P1D');

// แสดงเฉพาะวันที่ที่อยู่ในช่วงเวลา
while ($currentDate < $end) {
    $dateStr = $currentDate->format('Y-m-d');
    
    echo '<tr>';
    echo '<td style="background: #f5f5f5; border: 1px solid #ccc; padding: 8px; text-align: center; font-weight: bold; font-size: 13px;">' . $dateStr . '</td>';
    
    $stationIndex = 0; // ✅ Reset index
    foreach (array_keys($stations) as $scode) {
        $rain = isset($data[$dateStr][$scode]) ? number_format($data[$dateStr][$scode], 2) : '';
        $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
        echo '<td class="' . $stationClass . '" style="border: 1px solid #ccc; padding: 8px; text-align: center; font-size: 13px;">' . $rain . '</td>';
        $stationIndex++;
    }
    echo '</tr>';
    
    $currentDate->add($interval);
}

// Summary row
echo '<tr class="total-row" style="background: #fff59d;">';
echo '<td style="border: 2px solid #f57f17; padding: 10px; text-align: center; font-weight: bold; font-size: 15px; background: #ffeb3b;">Total</td>';
$stationIndex = 0; // ✅ Reset index
foreach (array_keys($stations) as $scode) {
    $weekTotal = 0;
    $currentDate2 = clone $start;
    while ($currentDate2 < $end) {
        $dateStr = $currentDate2->format('Y-m-d');
        if (isset($data[$dateStr][$scode])) {
            $weekTotal += $data[$dateStr][$scode];
        }
        $currentDate2->add($interval);
    }
    $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
    echo '<td class="' . $stationClass . '" style="border: 1px solid #f57f17; padding: 8px; text-align: center; font-weight: bold; font-size: 14px; background: #fff59d;">' . number_format($weekTotal, 2) . '</td>';
    $stationIndex++;
}
echo '</tr>';

echo '<tr class="rainy-row" style="background: #b2fab4;">';
echo '<td style="border: 2px solid #388e3c; padding: 10px; text-align: center; font-weight: bold; font-size: 15px; background: #c8e6c9;">Rainy Day</td>';
$stationIndex = 0; // ✅ Reset index
foreach (array_keys($stations) as $scode) {
    $rainyDays = 0;
    $currentDate3 = clone $start;
    while ($currentDate3 < $end) {
        $dateStr = $currentDate3->format('Y-m-d');
        if (isset($data[$dateStr][$scode]) && $data[$dateStr][$scode] > 0) {
            $rainyDays++;
        }
        $currentDate3->add($interval);
    }
    $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
    echo '<td class="' . $stationClass . '" style="border: 1px solid #388e3c; padding: 8px; text-align: center; font-weight: bold; font-size: 14px; background: #b2fab4;">' . $rainyDays . '</td>';
    $stationIndex++;
}
echo '</tr>';

echo '</tbody>';
echo '</table>';
echo '</div>';
?>
