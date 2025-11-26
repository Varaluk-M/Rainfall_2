<?php
// ✅ รับ year
$year = isset($_GET['y']) ? intval($_GET['y']) : date('Y');
$station_code = isset($_GET['station_code']) ? $_GET['station_code'] : '';

// ✅ ถ้ามี station_code ให้แสดงกราฟ
if ($station_code) {
    echo '<div id="yearlyChartContainer" style="height: 500px; margin: 20px 0;"></div>';
    echo '<div id="yearlyOverviewChartContainer" style="height: 200px; margin: 20px 0;"></div>';
    
    echo '<script src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>';
    echo '<script>';
    echo 'fetch(`get_10min_data.php?station_code=' . $station_code . '&time_range=yearly&year=' . $year . '`)';
    echo '.then(res => res.json())';
    echo '.then(data => {';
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
    echo '    const mainChart = new CanvasJS.Chart("yearlyChartContainer", {';
    echo '        animationEnabled: true,';
    echo '        theme: "light2",';
    echo '        title: { text: `กราฟปริมาณน้ำฝน - ปี ${' . $year . '}` },';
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
// ✅ ใช้ MAX(no) เพื่อเลือก record ล่าสุดสำหรับแต่ละวันและ location เพื่อหลีกเลี่ยงข้อมูลซ้ำซ้อน
$query = $mysqli->prepare("
    SELECT location, DATE(date_record) AS date, measure
    FROM rainfalldata r1
    WHERE YEAR(date_record) = ?
    AND no = (
        SELECT MAX(no)
        FROM rainfalldata r2
        WHERE r2.location = r1.location 
        AND DATE(r2.date_record) = DATE(r1.date_record)
    )
    ORDER BY date_record
");
$query->bind_param("i", $year);
$query->execute();
$result = $query->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $date = $row['date'];
    $loc = $row['location'];
    $val = $row['measure'];
    $data[$date][$loc] = $val;
}

// CSS
echo <<<CSS
<style>
#tab {
    overflow-x: auto;
    width: 100%;
    margin: 20px 0;
}

#tblDatax {
    width: 100%;
    min-width: 1600px;
    border-collapse: collapse;
    font-size: 14px;
    table-layout: auto;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    background: white;
}

#tblDatax th, #tblDatax td {
    border: 1px solid #ccc;
    padding: 6px;
    text-align: center;
    white-space: nowrap;
}

#tblDatax th {
    background-color: #e0f7fa;
    font-weight: bold;
    position: sticky;
    top: 0;
    z-index: 1;
}

#tblDatax tr.total-row td {
    background-color: #fff59d;
    font-weight: bold;
}

#tblDatax tr.rainy-row td {
    background-color: #b2fab4;
    font-weight: bold;
}

#tblDatax td[style*="fff9c4"] {
    background-color: #fff9c4 !important;
}
</style>
CSS;

// ✅ แสดงตาราง
echo '<div id="tab" class="w3-responsive" style="margin-top: 20px;">';
echo '<h4 style="text-align: center; margin-bottom: 15px; font-weight: bold; color: #1976d2;">Yearly Report - Year ' . $year . '</h4>';
echo '<table id="tblDatax">';

echo '<thead><tr><th rowspan="2">Date</th>';
foreach (range(1, 12) as $m) {
    echo '<th colspan="' . count($stations) . '">' . date("F", mktime(0,0,0,$m,10)) . '</th>';
}
echo '</tr><tr>';
for ($m = 1; $m <= 12; $m++) {
    $stationIndex = 0; // ✅ Reset index สำหรับแต่ละเดือน
    foreach ($stations as $sname) {
        $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
        echo '<th class="' . $stationClass . '">' . $sname . '</th>';
        $stationIndex++;
    }
}
echo '</tr></thead><tbody>';

// ✅ แสดงข้อมูลรายวัน (1-31)
for ($d = 1; $d <= 31; $d++) {
    echo '<tr>';
    echo "<td>$d</td>";
    for ($m = 1; $m <= 12; $m++) {
        $stationIndex = 0; // ✅ Reset index สำหรับแต่ละเดือน
        foreach (array_keys($stations) as $scode) {
            $dayStr = "$year-" . str_pad($m, 2, '0', STR_PAD_LEFT) . "-" . str_pad($d, 2, '0', STR_PAD_LEFT);
            $rain = isset($data[$dayStr][$scode]) ? number_format($data[$dayStr][$scode], 2) : '';
            $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
            echo "<td class=\"$stationClass\">$rain</td>";
            $stationIndex++;
        }
    }
    echo '</tr>';
}

// ✅ Summary - คำนวณ Total และ Rainy Days
$totals = $rainy_days = [];
foreach (range(1, 12) as $m) {
    foreach (array_keys($stations) as $scode) {
        $totals[$m][$scode] = 0;
        $rainy_days[$m][$scode] = 0;
    }
}
foreach ($data as $date => $locations) {
    $m = (int)substr($date, 5, 2);
    foreach ($locations as $scode => $val) {
        $totals[$m][$scode] += $val;
        if ($val > 0) $rainy_days[$m][$scode]++;
    }
}

// ✅ Total row
echo '<tr class="total-row"><td>Total</td>';
for ($m = 1; $m <= 12; $m++) {
    $stationIndex = 0; // ✅ Reset index สำหรับแต่ละเดือน
    foreach (array_keys($stations) as $scode) {
        $total = isset($totals[$m][$scode]) ? number_format($totals[$m][$scode], 2) : '0.00';
        $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
        echo "<td class=\"$stationClass\">$total</td>";
        $stationIndex++;
    }
}
echo '</tr>';

// ✅ Rainy day row
echo '<tr class="rainy-row"><td>Rainy Day</td>';
for ($m = 1; $m <= 12; $m++) {
    $stationIndex = 0; // ✅ Reset index สำหรับแต่ละเดือน
    foreach (array_keys($stations) as $scode) {
        $rainy = $rainy_days[$m][$scode] ?? 0;
        $stationClass = 'station-' . ($stationIndex % 4); // ✅ สลับสีทุก 4 สถานี
        echo "<td class=\"$stationClass\">$rainy</td>";
        $stationIndex++;
    }
}
echo '</tr>';

echo '</tbody></table>';
echo '</div>';
?>
