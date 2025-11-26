<?php
// ✅ รับ month และ year
$month = isset($_GET['month']) ? intval($_GET['month']) : date('m');
$year = isset($_GET['y']) ? intval($_GET['y']) : date('Y');
$station_code = isset($_GET['station_code']) ? $_GET['station_code'] : '';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : null;
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : null;

// ✅ ถ้ามี station_code ให้แสดงกราฟ
if ($station_code) {
    echo '<div id="monthlyChartContainer" style="height: 500px; margin: 20px 0;"></div>';
    echo '<div id="monthlyOverviewChartContainer" style="height: 200px; margin: 20px 0;"></div>';
    
    echo '<script src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>';
    echo '<script>';
    echo 'fetch(`get_10min_data.php?station_code=' . $station_code . '&time_range=monthly&month=' . $month . '&year=' . $year . '`)';
    echo '.then(res => res.json())';
    echo '.then(data => {';
    echo '    const months = ["มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน", "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม", "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"];';
    echo '    const dataPoints = data.map(row => ({';
    echo '        label: new Date(row.date).toLocaleDateString("th-TH", { day: "2-digit", month: "short" }),';
    echo '        y: parseFloat(row.rainfall || 0),';
    echo '        accumulated: parseFloat(row.accumulated || 0),';
    echo '        datetime: row.datetime || "",';
    echo '        toolTipContent: `${new Date(row.date).toLocaleDateString("th-TH", { day: "numeric", month: "long", year: "numeric" })}\\nปริมาณฝนรายวัน: ${parseFloat(row.rainfall || 0).toFixed(2)}มม.\\nปริมาณฝนสะสม: ${parseFloat(row.accumulated || 0).toFixed(2)}มม.`';
    echo '    }));';
    echo '    ';
    echo '    const accumulatedDataPoints = data.map(row => ({';
    echo '        label: new Date(row.date).toLocaleDateString("th-TH", { day: "2-digit", month: "short" }),';
    echo '        y: parseFloat(row.accumulated || 0)';
    echo '    }));';
    echo '    ';
    echo '    const mainChart = new CanvasJS.Chart("monthlyChartContainer", {';
    echo '        animationEnabled: true,';
    echo '        theme: "light2",';
    echo '        title: { text: `กราฟปริมาณน้ำฝน - ${months[' . ($month - 1) . ']} ${' . $year . '}` },';
    echo '        toolTip: { enabled: true },';
    echo '        axisX: { labelAngle: -45 },';
    echo '        axisY: { title: "ปริมาณฝน (มม.)" },';
    echo '        data: [';
    echo '            { type: "column", name: "ปริมาณฝน", dataPoints: dataPoints, color: "#007acc" },';
    echo '            { type: "line", name: "ปริมาณฝนสะสม", dataPoints: accumulatedDataPoints, color: "#000000", markerType: "square" }';
    echo '        ]';
    echo '    });';
    echo '    mainChart.render();';
    echo '})';
    echo '.catch(err => console.error("Error:", err));';
    echo '</script>';
}

// ✅ ดึงข้อมูลจาก database rainfalldata
$data = [];
$monthsInRange = [];

if ($startDate && $endDate) {
    // ✅ ถ้ามี startDate และ endDate ให้ดึงข้อมูลในช่วงเวลานั้น
    // ✅ ใช้ MAX(no) เพื่อเลือก record ล่าสุดสำหรับแต่ละวันและ location เพื่อหลีกเลี่ยงข้อมูลซ้ำซ้อน
    $query = $mysqli->prepare("
        SELECT location, MONTH(date_record) AS month, SUM(measure) AS total, COUNT(DISTINCT DATE(date_record)) AS days
        FROM rainfalldata r1
        WHERE DATE(date_record) BETWEEN ? AND ?
        AND no = (
            SELECT MAX(no)
            FROM rainfalldata r2
            WHERE r2.location = r1.location 
            AND DATE(r2.date_record) = DATE(r1.date_record)
        )
        GROUP BY location, MONTH(date_record)
        ORDER BY month, location
    ");
    $query->bind_param("ss", $startDate, $endDate);
    $query->execute();
    $result = $query->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $m = (int)$row['month'];
        $loc = $row['location'];
        $data[$m][$loc] = [
            'total' => floatval($row['total']),
            'days' => (int)$row['days']
        ];
    }
    
    // ✅ คำนวณ monthsInRange จาก startDate และ endDate
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $current = clone $start;
    while ($current <= $end) {
        $m = (int)$current->format('m');
        if (!in_array($m, $monthsInRange)) {
            $monthsInRange[] = $m;
        }
        $current->modify('+1 month');
        $current->setDate($current->format('Y'), $current->format('m'), 1);
    }
} else {
    // ✅ ถ้าไม่มี startDate และ endDate ให้ดึงข้อมูลทั้งปี
    // ✅ ใช้ MAX(no) เพื่อเลือก record ล่าสุดสำหรับแต่ละวันและ location เพื่อหลีกเลี่ยงข้อมูลซ้ำซ้อน
    $query = $mysqli->prepare("
        SELECT location, MONTH(date_record) AS month, SUM(measure) AS total, COUNT(DISTINCT DATE(date_record)) AS days
        FROM rainfalldata r1
        WHERE YEAR(date_record) = ?
        AND no = (
            SELECT MAX(no)
            FROM rainfalldata r2
            WHERE r2.location = r1.location 
            AND DATE(r2.date_record) = DATE(r1.date_record)
        )
        GROUP BY location, MONTH(date_record)
        ORDER BY month, location
    ");
    $query->bind_param("i", $year);
    $query->execute();
    $result = $query->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $m = (int)$row['month'];
        $loc = $row['location'];
        $data[$m][$loc] = [
            'total' => floatval($row['total']),
            'days' => (int)$row['days']
        ];
    }
    
    // ✅ ถ้ามี month ที่ระบุ ให้แสดงเฉพาะเดือนนั้น
    if ($month) {
        $monthsInRange = [$month];
    } else {
        // ✅ ถ้าไม่มี month ให้แสดงทั้ง 12 เดือน
        $monthsInRange = range(1, 12);
    }
}

// ✅ แสดงตาราง (ถ้าต้องการ)
echo '<div id="tab" class="w3-responsive" style="margin-top: 20px;">';
if ($startDate && $endDate) {
    echo '<h4 style="text-align: center; margin-bottom: 15px; font-weight: bold; color: #1976d2;">Monthly Report - ' . date('d M Y', strtotime($startDate)) . ' to ' . date('d M Y', strtotime($endDate)) . '</h4>';
} else {
    echo '<h4 style="text-align: center; margin-bottom: 15px; font-weight: bold; color: #1976d2;">Monthly Report - Year ' . $year . '</h4>';
}
echo '<table id="tblDatax" style="border: 2px solid #1976d2;">';

echo '<thead>';
// Header row 1: Month และ Station (merge row)
echo '<tr style="background: linear-gradient(to right, #1976d2, #1565c0); color: white;">';
echo '<th rowspan="2" style="border: 1px solid #0d47a1; padding: 12px; font-size: 16px; min-width: 120px;">Month</th>';
echo '<th colspan="' . count($stations) . '" style="border: 1px solid #0d47a1; padding: 10px; font-size: 15px; text-align: center;">Station</th>'; // ✅ เพิ่ม Heading "Station" เป็น merge row
echo '</tr>';

// Header row 2: Station names only (เหมือน yearly) - แต่ละสถานีมี 1 column เท่านั้น
echo '<tr style="background: linear-gradient(to right, #42a5f5, #1e88e5); color: white;">';
$stationIndex = 0; // ✅ Reset index
foreach ($stations as $sname) {
    $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
    echo '<th class="' . $stationClass . '" style="border: 1px solid #0d47a1; padding: 8px; background: #e3f2fd; color: #1565c0; font-weight: bold; font-size: 13px;">' . $sname . '</th>';
    $stationIndex++;
}
echo '</tr>';
echo '</thead>';

echo '<tbody>';
$monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
               'July', 'August', 'September', 'October', 'November', 'December'];

// ✅ แสดงเฉพาะเดือนที่อยู่ในช่วงเวลา
foreach ($monthsInRange as $m) {
    echo '<tr>';
    echo '<td style="background: #f5f5f5; border: 1px solid #ccc; padding: 10px; text-align: center; font-weight: bold; font-size: 14px;">' . $monthNames[$m-1] . '</td>';
    $stationIndex = 0; // ✅ Reset index
    foreach (array_keys($stations) as $scode) {
        $total = isset($data[$m][$scode]['total']) ? number_format($data[$m][$scode]['total'], 2) : '0.00';
        $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
        echo '<td class="' . $stationClass . '" style="border: 1px solid #ccc; padding: 8px; text-align: center; font-size: 13px;">' . $total . '</td>';
        $stationIndex++;
    }
    echo '</tr>';
}

// Summary row - คำนวณเฉพาะเดือนที่เลือก (Total Vol เท่านั้น)
echo '<tr class="total-row" style="background: #fff59d;">';
echo '<td style="border: 2px solid #f57f17; padding: 10px; text-align: center; font-weight: bold; font-size: 15px; background: #ffeb3b;">Total</td>';
$stationIndex = 0; // ✅ Reset index
foreach (array_keys($stations) as $scode) {
    $yearTotal = 0;
    foreach ($monthsInRange as $m) {
        if (isset($data[$m][$scode])) {
            $yearTotal += $data[$m][$scode]['total'];
        }
    }
    $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
    echo '<td class="' . $stationClass . '" style="border: 1px solid #f57f17; padding: 8px; text-align: center; font-weight: bold; font-size: 14px; background: #fff59d;">' . number_format($yearTotal, 2) . '</td>';
    $stationIndex++;
}
echo '</tr>';

// ✅ Rainy Day row - แสดงเป็น row แยกต่างหาก (เหมือน yearly)
echo '<tr class="rainy-row" style="background: #b2fab4;">';
echo '<td style="border: 2px solid #388e3c; padding: 10px; text-align: center; font-weight: bold; font-size: 15px; background: #c8e6c9;">Rainy Day</td>';
$stationIndex = 0; // ✅ Reset index
foreach (array_keys($stations) as $scode) {
    $yearDays = 0;
    foreach ($monthsInRange as $m) {
        if (isset($data[$m][$scode])) {
            $yearDays += $data[$m][$scode]['days'];
        }
    }
    $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
    echo '<td class="' . $stationClass . '" style="border: 1px solid #388e3c; padding: 8px; text-align: center; font-weight: bold; font-size: 14px; background: #b2fab4;">' . $yearDays . '</td>';
    $stationIndex++;
}
echo '</tr>';

echo '</tbody>';
echo '</table>';
echo '</div>';
?>
