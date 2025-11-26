<?php
// ✅ รับช่วงวันที่ที่เลือก
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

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

// หาเดือนทั้งหมดในช่วงเวลา
$start = new DateTime($startDate);
$end = new DateTime($endDate);
$end->modify('+1 day');

$months = [];
$allDates = []; // เก็บวันที่ทั้งหมดในช่วงเวลา
$current = clone $start;
while ($current < $end) {
    $dateStr = $current->format('Y-m-d');
    $monthKey = $current->format('Y-m');
    $day = (int)$current->format('d');
    
    if (!isset($months[$monthKey])) {
        $months[$monthKey] = [
            'name' => $current->format('F'),
            'year' => $current->format('Y'),
            'days' => []
        ];
    }
    $months[$monthKey]['days'][] = $day;
    $allDates[] = $dateStr;
    $current->modify('+1 day');
}

// สร้างตารางรายวันแบบช่วงเวลา
echo '<div id="tab" class="w3-responsive" style="margin-top: 20px;">';
echo '<h4 style="text-align: center; margin-bottom: 15px; font-weight: bold; color: #1976d2;">Daily Report - ' . date('d M Y', strtotime($startDate)) . ' to ' . date('d M Y', strtotime($endDate)) . '</h4>';
echo '<table id="tblDatax" style="border: 2px solid #1976d2;">';

// Header row 1: Month names
echo '<thead>';
echo '<tr style="background: linear-gradient(to right, #1976d2, #1565c0); color: white;">';
echo '<th rowspan="2" style="background: #1976d2; border: 1px solid #0d47a1; padding: 12px; font-size: 16px; min-width: 60px;">Date</th>';
foreach ($months as $monthKey => $monthInfo) {
    $colspan = count($stations);
    echo '<th colspan="' . $colspan . '" style="border: 1px solid #0d47a1; padding: 10px; font-size: 15px; text-align: center;">' . $monthInfo['name'] . '</th>';
}
echo '</tr>';

// Header row 2: Station names only (เหมือน yearly)
echo '<tr style="background: linear-gradient(to right, #42a5f5, #1e88e5); color: white;">';
foreach ($months as $monthKey => $monthInfo) {
    $stationIndex = 0; // ✅ Reset index สำหรับแต่ละเดือน
    foreach ($stations as $sname) {
        $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
        echo '<th class="' . $stationClass . '" style="border: 1px solid #0d47a1; padding: 8px; font-size: 13px; text-align: center; background: #e3f2fd; color: #1565c0; font-weight: bold;">';
        echo $sname; // ✅ แสดงแค่ชื่อสถานีเท่านั้น
        echo '</th>';
        $stationIndex++;
    }
}
echo '</tr>';
echo '</thead>';

// Data rows - แสดงเฉพาะวันที่ที่อยู่ในช่วงเวลา
echo '<tbody>';
foreach ($months as $monthKey => $monthInfo) {
    $year = $monthInfo['year'];
    $monthNum = date('m', strtotime($monthKey . '-01'));
    
    // แสดงเฉพาะวันที่ที่อยู่ในช่วงเวลา
    foreach ($monthInfo['days'] as $d) {
        $dayStr = sprintf("%04d-%02d-%02d", $year, $monthNum, $d);
        
        // ตรวจสอบว่าวันที่อยู่ในช่วงเวลาหรือไม่
        if ($dayStr >= $startDate && $dayStr <= $endDate) {
            echo '<tr>';
            echo '<td style="background: #f5f5f5; border: 1px solid #ccc; padding: 8px; text-align: center; font-weight: bold; font-size: 14px;">' . $d . '</td>';
            
            // แสดงข้อมูลสำหรับเดือนนี้เท่านั้น
            $stationIndex = 0; // ✅ Reset index สำหรับแต่ละเดือน
            foreach (array_keys($stations) as $scode) {
                $rain = isset($data[$dayStr][$scode]) ? number_format($data[$dayStr][$scode], 2) : '';
                $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
                echo '<td class="' . $stationClass . '" style="border: 1px solid #ccc; padding: 6px; text-align: center; font-size: 13px;">' . $rain . '</td>';
                $stationIndex++;
            }
            
            // ถ้ามีหลายเดือน ให้แสดงค่าว่างสำหรับเดือนอื่น
            $monthCount = count($months);
            if ($monthCount > 1) {
                for ($i = 1; $i < $monthCount; $i++) {
                    $stationIndex = 0; // ✅ Reset index สำหรับแต่ละเดือน
                    foreach (array_keys($stations) as $scode) {
                        $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
                        echo '<td class="' . $stationClass . '" style="border: 1px solid #ccc; padding: 6px; text-align: center; font-size: 13px;"></td>';
                        $stationIndex++;
                    }
                }
            }
            
            echo '</tr>';
        }
    }
}

// Total row
echo '<tr class="total-row" style="background: #fff59d;">';
echo '<td style="border: 2px solid #f57f17; padding: 10px; text-align: center; font-weight: bold; font-size: 15px; background: #ffeb3b;">Total</td>';
foreach ($months as $monthKey => $monthInfo) {
    $year = $monthInfo['year'];
    $monthNum = date('m', strtotime($monthKey . '-01'));
    
    $stationIndex = 0; // ✅ Reset index สำหรับแต่ละเดือน
    foreach (array_keys($stations) as $scode) {
        $monthTotal = 0;
        foreach ($monthInfo['days'] as $d) {
            $dayStr = sprintf("%04d-%02d-%02d", $year, $monthNum, $d);
            if ($dayStr >= $startDate && $dayStr <= $endDate && isset($data[$dayStr][$scode])) {
                $monthTotal += $data[$dayStr][$scode];
            }
        }
        $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
        echo '<td class="' . $stationClass . '" style="border: 1px solid #f57f17; padding: 8px; text-align: center; font-weight: bold; font-size: 14px; background: #fff59d;">' . number_format($monthTotal, 2) . '</td>';
        $stationIndex++;
    }
}
echo '</tr>';

// Rainy day row
echo '<tr class="rainy-row" style="background: #b2fab4;">';
echo '<td style="border: 2px solid #388e3c; padding: 10px; text-align: center; font-weight: bold; font-size: 15px; background: #c8e6c9;">Rainy day</td>';
foreach ($months as $monthKey => $monthInfo) {
    $year = $monthInfo['year'];
    $monthNum = date('m', strtotime($monthKey . '-01'));
    
    $stationIndex = 0; // ✅ Reset index สำหรับแต่ละเดือน
    foreach (array_keys($stations) as $scode) {
        $rainyDays = 0;
        foreach ($monthInfo['days'] as $d) {
            $dayStr = sprintf("%04d-%02d-%02d", $year, $monthNum, $d);
            if ($dayStr >= $startDate && $dayStr <= $endDate && isset($data[$dayStr][$scode]) && $data[$dayStr][$scode] > 0) {
                $rainyDays++;
            }
        }
        $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
        echo '<td class="' . $stationClass . '" style="border: 1px solid #388e3c; padding: 8px; text-align: center; font-weight: bold; font-size: 14px; background: #b2fab4;">' . $rainyDays . '</td>';
        $stationIndex++;
    }
}
echo '</tr>';

echo '</tbody>';
echo '</table>';
echo '</div>';
?>
