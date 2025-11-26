<?php
// เปิดแสดงข้อผิดพลาดสำหรับการพัฒนา (ปิดใน Production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// เชื่อมต่อฐานข้อมูล
require_once("connect.php");
if ($mysqli->connect_error) {
    die("Database connection failed: " . $mysqli->connect_error);
}

// ดึงข้อมูลสถานีทั้งหมดจากฐานข้อมูล
$query_stations = $mysqli->prepare("SELECT station_code, station_name FROM basestation");
$query_stations->execute();
$stations = $query_stations->get_result()->fetch_all(MYSQLI_ASSOC);
// เก็บรายการสถานีทั้งหมดไว้สำหรับใช้ใน modal (ไม่ให้ตัวแปร $stations ถูกเขียนทับต่อมา)
$allStations = $stations;

// เตรียมข้อมูลสำหรับทุกสถานี
$stationData = [];

foreach ($stations as $station) {
    $station_code = $station['station_code'];
    $station_name = $station['station_name'];

    // ดึงข้อมูล Rainfall Data สำหรับแต่ละสถานี
    $query = $mysqli->prepare("SELECT date_record, measure FROM rainfalldata WHERE location = ?");
    $query->bind_param("s", $station_code);
    $query->execute();
    $result = $query->get_result();

    $array_year_month_day_measure = [];
    while ($row = $result->fetch_assoc()) {
        $date_temp = date_create($row["date_record"]);
        $year = date_format($date_temp, "Y");
        $month = date_format($date_temp, "m");
        $day = date_format($date_temp, "d");
        $array_year_month_day_measure[$year][(int)$month][(int)$day] = $row["measure"];
    }

    // ดึงข้อมูลสำหรับกราฟ 7 วันล่าสุด
    $endDate = date('Y-m-d');
    $startDate = date('Y-m-d', strtotime('-6 days'));
    $last7DaysRainfallData = [];
    
    $query = $mysqli->prepare("
    SELECT date_record, measure
    FROM rainfalldata
    WHERE location = ? 
    AND date_record BETWEEN ? AND ?
    AND no IN (
        SELECT MAX(no)
        FROM rainfalldata
        WHERE location = ?
        AND date_record BETWEEN ? AND ?
        GROUP BY date_record
    )
    ORDER BY date_record ASC
");

$query->bind_param("ssssss", $station_code, $startDate, $endDate, $station_code, $startDate, $endDate);
$query->execute();
$result = $query->get_result();

while ($row = $result->fetch_assoc()) {
    $last7DaysRainfallData[] = [
        "date" => $row["date_record"],
        "rainfall" => $row["measure"]
    ];
}

    

    // ดึงข้อมูลรายเดือน
    $currentYear = date('Y');
    $monthlyRainfallData = [];
    if (isset($array_year_month_day_measure[$currentYear])) {
        foreach ($array_year_month_day_measure[$currentYear] as $month => $measures) {
            $monthlyRainfallData[] = [
                "month" => (int)$month,
                "rainfall" => round(array_sum($measures), 2)
            ];
        }
    }

    // ดึงข้อมูลรายปีและเรียงปีจากน้อยไปมาก
    $yearlyRainfallData = [];
    foreach ($array_year_month_day_measure as $year => $months) {
        $totalYearlyRainfall = array_sum(array_map('array_sum', $months));
        $yearlyRainfallData[] = [
            "year" => (int)$year,
            "rainfall" => round($totalYearlyRainfall, 2)
        ];
    }
    usort($yearlyRainfallData, fn($a, $b) => $a['year'] <=> $b['year']);

    $stationData[] = [
        "station_code" => $station_code,
        "station_name" => $station_name,
        "last7DaysRainfall" => $last7DaysRainfallData,
        "monthlyRainfall" => $monthlyRainfallData,
        "yearlyRainfall" => $yearlyRainfallData
    ];
}


/****************************************************************************************************************************************/
// ✅ ใช้ station_code จากตาราง basestation โดยอัตโนมัติ
$station_codes = [];
$result = $mysqli->query("SELECT station_code FROM basestation");
while ($row = $result->fetch_assoc()) {
    $station_codes[] = $row['station_code'];
}

// สร้างเครื่องหมายคำถาม (?) สำหรับแต่ละสถานีใน `$station_codes`
$placeholders = implode(',', array_fill(0, count($station_codes), '?'));

// สร้าง SQL Query โดยใช้คำสั่ง IN
$query = $mysqli->prepare("
    SELECT location, 
           SUM(measure) AS total_rainfall, 
           COUNT(*) AS rain_days
    FROM rainfalldata r1
    WHERE location IN ($placeholders)
      AND MONTH(date_record) = MONTH(CURRENT_DATE()) 
      AND YEAR(date_record) = YEAR(CURRENT_DATE()) 
      AND measure > 0
      AND no = (
          SELECT MAX(no)
          FROM rainfalldata r2
          WHERE r2.location = r1.location 
            AND r2.date_record = r1.date_record
      )
    GROUP BY location
");

// สร้าง array ของพารามิเตอร์ที่ต้องการ bind
$params = $station_codes;
$types = str_repeat('s', count($params));
$query->bind_param($types, ...$params);
$query->execute();
$result = $query->get_result();

$stations = [];
while ($row = $result->fetch_assoc()) {
    $stations[] = [
        'station_code' => $row['location'],
        'totalRainfall' => $row['total_rainfall'] ?? 0,
        'rainDays' => $row['rain_days'] ?? 0,
        'totalDaysInMonth' => date('t')
    ];
}
$query->close();
$Accumulate =  json_encode($stations);
/****************************************************************ดึงข้อมูล rainfall มาเเสดงใน map ******************************************/

$MeasureDatabycode = [];
foreach ($station_codes as $location) {
    $query = "
        SELECT * 
        FROM rainfalldata 
        WHERE location = '$location' 
        AND DATE(date_record) = CURDATE() - INTERVAL 1 DAY 
        ORDER BY no DESC 
        LIMIT 1
    ";

    $result = mysqli_query($mysqli, $query);
    $row = mysqli_fetch_assoc($result);

    $measure = isset($row['measure']) ? $row['measure'] : 0; 
    $MeasureDatabycode[$location] = $measure;
}


/****************************************************************************************************************************************/
// ดึงข้อมูลจากตาราง location สำหรับแผนที่
$sql = "SELECT * FROM basestation";
$query = mysqli_query($mysqli, $sql);
if (!$query) {
    die("Error fetching location data: " . mysqli_error($mysqli));
}

$locationData = [];
while ($row = mysqli_fetch_assoc($query)) {
    if (is_numeric($row['lat']) && is_numeric($row['long'])) {
        $locationData[] = [
            'station_code' => $row['station_code'],
            'name' => $row['station_name'],
            'lat' => floatval($row['lat']),
            'long' => floatval($row['long']),
            'rainfall' => $MeasureDatabycode[$row['station_code']] ?? 0
        ];
    }
}

$locationDataJSON = json_encode($locationData, JSON_UNESCAPED_UNICODE);
if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error encoding JSON: " . json_last_error_msg());
}

$stationDataJSON = json_encode($stationData ?? [], JSON_UNESCAPED_UNICODE);
if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error encoding JSON: " . json_last_error_msg());
}
?>





<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rainfall Dashboard</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">
    <!-- CanvasJS -->
    <script src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>
    <!-- Leaflet JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
    <script type="text/javascript" src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">


    <style>
        body {
            margin: 0; height: 100vh; 
            display: flex; 
            flex-direction: column;
            font-family: Arial, sans-serif;
            background-color:rgb(44, 44, 44);
        }

        header {
            /*background:linear-gradient(to left,rgb(140, 195, 213), rgb(20, 163, 211));*/
            color: #ffffff;
            padding: 25px;
            text-align: left;
        }

        .container {
        max-width: 90%; /* เพิ่มขนาดความกว้างสูงสุดเป็น 95% ของหน้าจอ */
        margin: 20px auto; /* จัดกึ่งกลางหน้า */
        padding: 20px; /* เพิ่มพื้นที่ภายใน */
        
        }
        .container-full {
        display: flex;
        flex-direction: column;
        width: 100%;
        height: 100vh; /* เต็มความสูงหน้าจอ */
        margin: 0;
        padding: 0;
       
    }

    .row-full {
        flex: 1; /* ขยายแต่ละแถวให้เต็มที่ */
        display: flex;
        justify-content: space-between; /* จัดเนื้อหาภายในให้มีระยะ */
        align-items: center; /* จัดแนวตั้งให้อยู่กึ่งกลาง */
    }

    .station-container {
            flex: 1 1 45%; /* ให้แต่ละสถานีขยายขนาดตามพื้นที่จอ (45% ของความกว้าง) */
            margin: 10px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            background-color: white;
        }
        .highlight-blue {
        background: linear-gradient(to left, #cceeff, #0099cc);
        color: black;
        }

        .highlight-yellow {
            background: linear-gradient(to left, #ffdd66, #ffcc33);
            color: black;
        }

        .highlight-red {
            background: linear-gradient(to left, #ff9999, #cc0000);
            color: black;
        }
        .chart-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .chart-container {
            flex: 3;
            height: 300px;
            margin: 5px;
        }

        @media (max-width: 768px) {
            .chart-container {
                flex: 1 1 100%;
            }
        }

        #map {
        width: 100%;
        height: 35%;
        min-height: 250px; /* กำหนดความสูงขั้นต่ำ */
        border: 1px solid #ddd;
        border-radius: 8px;
        box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        }
                /* เทา: ไม่มีข้อมูล */
        .tooltip-gray {
            background: linear-gradient(to right, #d3d3d3, #b0b0b0);
            color: white;
        }

        /* ฟ้า: < 85 mm */
        .tooltip-blue {
            background: linear-gradient(to right, rgb(151, 219, 230), rgb(55, 173, 216));
            color: white;
        }

        /* เหลือง: 85 - 140 mm */
        .tooltip-yellow {
            background: linear-gradient(to right, rgb(249, 228, 112), rgb(250, 241, 65));
            color: black;
        }

        /* แดง: > 140 mm */
        .tooltip-red {
            background: linear-gradient(to right, rgb(250, 151, 151), rgb(239, 74, 74));
            color: white;
        }

        /* ปรับแต่ง Tooltip */
        .custom-tooltip {
            padding: 8px 10px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .rainfall-widget {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 20px auto;
        }

        .semi-circle {
            width: 100%;
            height: 100%;
            background: conic-gradient(rgb(117, 223, 219) var(--progress-angle),#e0f7fa 0);
            border-radius: 50%;
        }

        .rain-days {
            position: absolute;
            bottom: 20px;
            left: 10px;
            width: 40px;
            height: 40px;
            background:rgb(79, 179, 225);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }

        .total-days {
            position: absolute;
            bottom: 20px;
            right: 10px;
            width: 40px;
            height: 40px;
            background: #38bdf8;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }

        .rainfall-center {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }

        .rainfall-center svg {
            width: 80px;
            height: 60px;
            fill: #38bdf8;
        }

        .rainfall-center span {
            position: absolute;
            top: 150%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 18px;
            font-weight: bold;
            color: #000;
        }

        .mtd-label {
            margin-top: 10px;
            font-size: 20px;
            font-weight: bold;
            color: #4a5568;
        }
                .rain-emoji {
            margin-top: 10px;
            font-size: 24px;
            display: flex;
            align-items: center;
            animation: rain-animation 1.5s infinite;
        }

        .rain-drops {
            margin-left: 8px;
            animation: drop-animation 1s infinite;
        }

        @keyframes rain-animation {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(5px);
            }
        }

        @keyframes drop-animation {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        /* ทำให้แผนที่และ section เต็มความกว้าง */
        #map-section {
        width: 100%;
        margin: 0 auto;
        padding: 0;
        }

        #map-container {
        width: 100%;
        height: 700px;
        position: relative;
        }

        #map {
        width: 100%;
        height: 100%;
        border-radius: 10px;
        z-index: 0 !important; /* ✅ ทำให้แผนที่อยู่ล่างสุด */    
        }

        /* ปรับแถบวันที่ */
        .date-bar {
        text-align: center;
        padding: 20px;
        background: linear-gradient(to right, #6ec1e4, #2980b9);
        color: white;
        border-radius: 10px;
        margin: 10px auto;
        }

        .station-dashboard {
        display: flex;
        flex-direction: column;
        gap: 20px;
        margin-top: 120px; /* ✅ เว้นห่างจาก legend */
        z-index: 1;
        position: relative;
        }
            .map-legend {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-top: 20px;
        gap: 15px;
        flex-wrap: wrap;
        padding: 15px;
        border-radius: 12px;
        background: rgb(39, 39, 40);
        z-index: 2;
        position: relative;
        }

        .map-legend .legend-item {
            padding: 15px 20px;
            border-radius: 10px;
            font-weight: bold;
            font-size: 18px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        /* ปรับ sidebar ให้ลอยและซ้อนบน content ได้ */
        .sidebar {
        height: 100vh;
        width: 300px;
        position: fixed;
        top: 0;
        right: -300px;
        background-color: #f4f4f4;
        overflow-x: hidden;
        transition: right 0.3s ease;
        z-index: 10001 !important; /* ✅ สูงกว่าปุ่ม (9999) เพื่อให้ sidebar อยู่ด้านหน้า */
        padding-top: 60px;
        box-shadow: -2px 0 5px rgba(0, 0, 0, 0.2);
        }


        .sidebar a {
        padding: 15px 25px;
        text-decoration: none;
        font-size: 20px;
        color: #111;
        display: block;
        transition: 0.3s;
        }

        .sidebar a:hover {
        background-color: #ddd;
        }

        .sidebar .closebtn {
        position: absolute;
        top: 15px;
        right: 25px;
        font-size: 30px;
        cursor: pointer;
        }
        
        /* ✅ CSS สำหรับ Admin Dropdown */
        .sidebar a.admin-parent {
            background-color: #d0d0d0;
            font-weight: bold;
            cursor: pointer;
            position: relative;
        }

        .sidebar a.admin-parent:hover {
            background-color: #c0c0c0;
        }

        .sidebar #admin-submenu {
            background-color: #e8e8e8;
            padding-left: 30px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .sidebar #admin-submenu a {
            padding: 12px 25px;
            font-size: 16px;
            color: #333;
            display: block;
            border-left: 3px solid #1cccef;
            text-decoration: none;
            transition: 0.3s;
        }

        .sidebar #admin-submenu a:hover {
            background-color: #d0d0d0;
            padding-left: 35px;
        }
        
        .w3-modal-content {
        margin: auto;
        padding: 20px;
        background-color: #fff;
        border-radius: 8px;
        
        }
        #ottxtHint {
        overflow-x: auto;
        max-width: 100%;
        }
        .footer {
            text-align: center;
            padding: 15px;
            
            color: #ffffff;
            margin-top: 20px;
        }
        .w3-modal {
        z-index: 9999; /* ให้ modal อยู่หน้าสุด */
        background-color: rgba(0,0,0,0.3); /* เพิ่มพื้นหลังทึบ */
        }
        
        /* ✅ เพิ่ม CSS เฉพาะสำหรับ realTimeModal */
        #realTimeModal {
        z-index: 10003 !important;
        position: fixed !important;
        }
        
        #realTimeModal[style*="display: block"] {
        display: block !important;
        }
        
        #realTimeModal.w3-modal {
        background-color: rgba(0,0,0,0.5) !important;
        }
        
        #realTimeModal .w3-modal-content {
        z-index: 10004 !important;
        position: relative;
        margin: 1% auto;
        max-height: 97vh;
        overflow: hidden; /* ✅ ลบ scroll ออก */
        }
        
        /* ✅ ป้องกัน Leaflet map ซ้อนทับ */
        .leaflet-container {
        z-index: 0 !important;
        }
        
        .leaflet-pane {
        z-index: 0 !important;
        }
        
        .leaflet-top,
        .leaflet-bottom {
        z-index: 1 !important;
        }
        
        /* ✅ Comment หรือลบส่วนนี้ถ้าไม่ต้องการใช้แล้ว */
        /*
        #popup-chart {
        width: 100%;
        height: 100%;
        max-height: none;
        overflow: hidden;
        padding: 0;
        margin: 0;
        }
        */
        .modal {
        display: none; /* ซ่อนเริ่มต้น */
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.4); /* พื้นหลังโปร่ง */
        }

        .modal-content {
        background-color: #fefefe;
        margin: 10% auto;
        padding: 20px;
        border-radius: 10px;
        width: 300px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
        }

        .close {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
        }


    </style>
</head>
<body>
         

<header>
<div style="display: flex; align-items: center; justify-content: space-between;">
        <!-- กลุ่มซ้าย -->
        <div style="display: flex; align-items: center;">
            <img src="img\care.png" alt="Care Icon" style="height: 80px; vertical-align: middle;">
            <span style="border-left: 2px solid #4a5568; height: 80px; margin: 0 15px; display: inline-block; vertical-align: middle;"></span>
            <img src="img\hongsa.png" alt="Hongsa Icon" style="height: 70px; vertical-align: middle;">
        </div>

       
        <!-- ✅ ปุ่มเปิด Sidebar -->
        <div style="position: fixed; top: 20px; right: 20px; z-index: 10000;">
            <!-- ปุ่มเปิด Sidebar -->
                <button onclick="openSidebar()" style="
                    padding: 10px 20px;
                    font-size: 18px;
                    background-color:rgba(28, 204, 239, 0.96);
                    color: white;
                    border: none;
                    border-radius: 6px;
                    cursor: pointer;">
                    ☰ Menu
                </button>
        </div>

        </div>
</header>
            <!-- ✅ วาง sidebar ไว้หลัง header -->
                <div id="mySidebar" class="sidebar">
                <!-- ✅ ปุ่ม Rainfall Data Real Time - ไม่ต้อง login -->
                <a href="javascript:void(0);" id="btnRainfallDataRealTime" onclick="showModal('realTimeModal'); setTimeout(function(){ closeSidebar(); }, 300); return false;" style="
                    background: linear-gradient(135deg, #1e88e5 0%, #1976d2 50%, #1565c0 100%);
                    color: white !important;
                    font-weight: bold;
                    text-align: center;
                    padding: 15px 25px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    box-shadow: 0 4px 15px rgba(30, 136, 229, 0.4);
                    margin-bottom: 10px;
                    display: block;
                    text-decoration: none;
                    border-radius: 0;">
                    🌧️ Rainfall Data Real Time
                </a>
                
                    <a href="#dashboard" onclick="closeSidebar()">Dashboard</a>
                    
                    <!-- ✅ Search/Export (ย้ายออกมาจาก Admin) -->
                    <a href="javascript:void(0);" onclick="openSearchExportModal(); closeSidebar();">Search/Export</a>
                
                <!-- ✅ Admin Module พร้อม Dropdown -->
                <a href="javascript:void(0);" onclick="toggleAdminSubmenu();" class="admin-parent">
                    🔐 Admin <span id="admin-arrow" style="float: right; margin-left: 10px;">▼</span>
                </a>
                
                <!-- ✅ Dropdown Submenu ของ Admin (ซ่อนไว้ตอนแรก) -->
                <div id="admin-submenu" style="display: none;">
                    <a href="javascript:void(0);" onclick="requireLoginThen(() => showModal('id02'));">Add rainfall data</a>
                    <a href="javascript:void(0);" onclick="requireLoginThen(() => showModal('add_station'));">Add station</a>
                    <a href="javascript:void(0);" onclick="requireLoginThen(() => { window.location.href = 'Edit_admin.php'; });">Manage Data</a>
                </div>
                    
                    <a href="index.php" onclick="closeSidebar()">📄 More Information</a>
                    <a href="javascript:void(0);" onclick="closeSidebar()">Close</a>
                </div>



<script>
    function openSidebar() {
        document.getElementById("mySidebar").style.right = "0";
    }
    
    // ✅ แสดง/ซ่อน input fields และ dropdowns ตามช่วงเวลาที่เลือก
    function toggleDateInputs() {
        const timeRange = document.getElementById('timeRange');
        const dateInputRow = document.getElementById('dateInputRow');
        const dateDropdownRow = document.getElementById('dateDropdownRow');
        
        if (!timeRange) {
            console.log('⚠️ Element not found: timeRange');
            return;
        }
        
        const range = timeRange.value;
        console.log('🔄 Toggling inputs for range:', range);
        
        // ✅ แสดง input fields สำหรับวันที่ (yesterday, 3d, 5d, 7d, 15d)
        if (range === 'yesterday' || range === '3d' || range === '5d' || range === '7d' || range === '15d') {
            if (dateInputRow) {
                dateInputRow.style.display = 'block';
                console.log('✅ Showing date input row');
                
                // ✅ ตั้งค่า default dates เสมอเมื่อเปลี่ยนช่วงเวลา (ใช้ id ที่ unique สำหรับ realTimeModal)
                const startDateInput = document.getElementById('realtime_start_date');
                const endDateInput = document.getElementById('realtime_end_date');
                
                if (startDateInput && endDateInput) {
                    // ✅ เสมอที่ผู้ใช้เปลี่ยนช่วงเวลา → ให้ recalculate วันที่ใหม่
                    const today = new Date();
                    // ✅ Default: endDate = วันปัจจุบัน (วันนี้)
                    const endDate = new Date(today);
                    
                    // ✅ ตั้งค่า start date ตาม time_range (ย้อนหลังจากวันปัจจุบัน)
                    let startDate = new Date(today);
                    
                    if (range === 'yesterday') {
                        // ✅ วานนี้: เริ่มเมื่อวาน ถึงเมื่อวาน (1 วัน)
                        startDate.setDate(today.getDate() - 1);
                        endDate.setDate(today.getDate() - 1);
                    } else if (range === '3d') {
                        // ✅ 3 วัน: ย้อนหลัง 3 วันนับจากวันปัจจุบัน (รวมวันนี้ = 3 วัน)
                        startDate.setDate(today.getDate() - 2); // วันนี้ - 2 = 3 วัน (วันนี้, เมื่อวาน, 2 วันก่อน)
                    } else if (range === '5d') {
                        // ✅ 5 วัน: ย้อนหลัง 5 วันนับจากวันปัจจุบัน
                        startDate.setDate(today.getDate() - 4); // วันนี้ - 4 = 5 วัน
                    } else if (range === '7d') {
                        // ✅ 7 วัน: ย้อนหลัง 7 วันนับจากวันปัจจุบัน
                        startDate.setDate(today.getDate() - 6); // วันนี้ - 6 = 7 วัน
                    } else if (range === '15d') {
                        // ✅ 15 วัน: ย้อนหลัง 15 วันนับจากวันปัจจุบัน
                        startDate.setDate(today.getDate() - 14); // วันนี้ - 14 = 15 วัน
                    }
                    
                    // ✅ ตั้งค่า input values ใหม่ตาม time_range ที่เลือก (ใช้ local date methods เพื่อหลีกเลี่ยงปัญหา timezone)
                    const startYear = startDate.getFullYear();
                    const startMonth = String(startDate.getMonth() + 1).padStart(2, '0');
                    const startDay = String(startDate.getDate()).padStart(2, '0');
                    startDateInput.value = `${startYear}-${startMonth}-${startDay}`;
                    
                    const endYear = endDate.getFullYear();
                    const endMonth = String(endDate.getMonth() + 1).padStart(2, '0');
                    const endDay = String(endDate.getDate()).padStart(2, '0');
                    endDateInput.value = `${endYear}-${endMonth}-${endDay}`;
                    
                    console.log('✅ Set default dates for', range, ':', startDateInput.value, 'to', endDateInput.value);
                }
            } else {
                console.error('❌ dateInputRow not found!');
            }
            // ✅ ซ่อน dropdown เดือน/ปี
            if (dateDropdownRow) {
                dateDropdownRow.style.display = 'none';
            }
        } 
        // ✅ แสดง dropdown เดือน/ปี (monthly, yearly)
        else if (range === 'monthly' || range === 'yearly') {
            if (dateDropdownRow) {
                dateDropdownRow.style.display = 'block';
                console.log('✅ Showing date dropdown row');
                
                // ✅ ใส่ค่า default เพื่อไม่ให้เด้งเตือน
                const ySel = document.getElementById('yearSelect');
                const mSel = document.getElementById('monthSelect');
                
                if (ySel && !ySel.value) {
                    ySel.value = new Date().getFullYear();
                }
                
                // ✅ สำหรับ yearly: ซ่อน dropdown เดือน
                if (range === 'yearly') {
                    const monthContainer = document.getElementById('monthSelectContainer');
                    const hintDiv = document.getElementById('dateDropdownHint');
                    if (monthContainer) {
                        monthContainer.style.display = 'none';
                    }
                    if (hintDiv) {
                        hintDiv.querySelector('p').textContent = '📅 เลือกปีที่ต้องการดูข้อมูล';
                    }
                    if (mSel) {
                        mSel.value = ''; // เคลียร์ค่าเดือน
                    }
                } else if (range === 'monthly') {
                    // ✅ สำหรับ monthly: แสดง dropdown เดือน
                    const monthContainer = document.getElementById('monthSelectContainer');
                    const hintDiv = document.getElementById('dateDropdownHint');
                    if (monthContainer) {
                        monthContainer.style.display = 'block';
                    }
                    if (hintDiv) {
                        hintDiv.querySelector('p').textContent = '📅 เลือกเดือนและปีที่ต้องการดูข้อมูล';
                    }
                    if (mSel && !mSel.value) {
                        mSel.value = new Date().getMonth() + 1;
                    }
                }
            } else {
                console.error('❌ dateDropdownRow not found!');
            }
            // ✅ ซ่อน input fields วันที่
            if (dateInputRow) {
                dateInputRow.style.display = 'none';
            }
        } 
        // ✅ ซ่อนทั้งหมด (24h, today)
        else {
            if (dateInputRow) {
                dateInputRow.style.display = 'none';
                console.log('❌ Hiding date input row');
            }
            if (dateDropdownRow) {
                dateDropdownRow.style.display = 'none';
                console.log('❌ Hiding date dropdown row');
            }
        }
    }
    
    // ✅ เรียกครั้งแรกตอนเปิด modal เพื่อ set สถานะให้ถูก
    function initDateInputs() {
        // ผูก event เปลี่ยนช่วงเวลาให้ toggle ทำงาน
        const timeRangeSel = document.getElementById('timeRange');
        if (timeRangeSel && !timeRangeSel._boundToggle) {
            timeRangeSel.addEventListener('change', toggleDateInputs);
            timeRangeSel._boundToggle = true; // flag กันผูกซ้ำ
        }
        
        // ✅ ผูก event listener สำหรับ input fields วันที่ (ใช้ id ที่ unique สำหรับ realTimeModal)
        const startDateInput = document.getElementById('realtime_start_date');
        const endDateInput = document.getElementById('realtime_end_date');
        if (startDateInput && !startDateInput._boundChange) {
            startDateInput.addEventListener('change', function() {
                console.log('📅 Start date changed:', this.value);
                // ✅ ทำเครื่องหมายว่าผู้ใช้ได้แก้ไขแล้ว
                this.dataset.userModified = 'true';
                // ✅ ถ้ามีสถานีและช่วงเวลาที่ต้องใช้วันที่แล้ว ให้โหลดกราฟอัตโนมัติ
                const station = document.getElementById('selectedStation')?.value;
                const range = document.getElementById('timeRange')?.value;
                const startDate = document.getElementById('realtime_start_date')?.value || '';
                const endDate = document.getElementById('realtime_end_date')?.value || '';
                if (station && startDate && endDate) {
                    console.log('🔄 Auto-reloading chart after start date change...');
                    loadRealTimeChart();
                }
            });
            startDateInput._boundChange = true;
        }
        if (endDateInput && !endDateInput._boundChange) {
            endDateInput.addEventListener('change', function() {
                console.log('📅 End date changed:', this.value);
                // ✅ ทำเครื่องหมายว่าผู้ใช้ได้แก้ไขแล้ว
                this.dataset.userModified = 'true';
                // ✅ ถ้ามีสถานีและช่วงเวลาที่ต้องใช้วันที่แล้ว ให้โหลดกราฟอัตโนมัติ
                const station = document.getElementById('selectedStation')?.value;
                const range = document.getElementById('timeRange')?.value;
                const startDate = document.getElementById('realtime_start_date')?.value || '';
                const endDate = document.getElementById('realtime_end_date')?.value || '';
                if (station && startDate && endDate) {
                    console.log('🔄 Auto-reloading chart after end date change...');
                    loadRealTimeChart();
                }
            });
            endDateInput._boundChange = true;
        }
        
        // ✅ ผูก event listener สำหรับ dropdown เดือนและปี
        const monthSelect = document.getElementById('monthSelect');
        const yearSelect = document.getElementById('yearSelect');
        if (monthSelect && !monthSelect._boundChange) {
            monthSelect.addEventListener('change', function() {
                console.log('📅 Month changed:', this.value);
                const station = document.getElementById('selectedStation')?.value;
                const range = document.getElementById('timeRange')?.value;
                const month = document.getElementById('monthSelect')?.value || '';
                const year = document.getElementById('yearSelect')?.value || '';
                if (station && range === 'monthly' && month && year) {
                    console.log('🔄 Auto-reloading chart after month change...');
                    loadRealTimeChart();
                }
            });
            monthSelect._boundChange = true;
        }
        if (yearSelect && !yearSelect._boundChange) {
            yearSelect.addEventListener('change', function() {
                console.log('📅 Year changed:', this.value);
                const station = document.getElementById('selectedStation')?.value;
                const range = document.getElementById('timeRange')?.value;
                const month = document.getElementById('monthSelect')?.value || '';
                const year = document.getElementById('yearSelect')?.value || '';
                if (station && (range === 'monthly' || range === 'yearly')) {
                    if (range === 'monthly' && month && year) {
                        console.log('🔄 Auto-reloading chart after year change (monthly)...');
                        loadRealTimeChart();
                    } else if (range === 'yearly' && year) {
                        console.log('🔄 Auto-reloading chart after year change (yearly)...');
                        loadRealTimeChart();
                    }
                }
            });
            yearSelect._boundChange = true;
        }
        
        // แสดง/ซ่อนตามค่าปัจจุบัน
        toggleDateInputs();
    }
                    
                            // ปิด modal Real Time
    function closeRealTimeModal(){
        const modal = document.getElementById('realTimeModal');
        if(modal) {
            modal.style.display = 'none';
            // ✅ Reset body overflow เพื่อให้สามารถ scroll ได้อีกครั้ง
            document.body.style.overflow = '';
            console.log('✅ Real Time Modal closed, body scroll restored');
        }
    }

    // โหลดกราฟ Real Time (เรียกข้อมูลจาก get_10min_data.php)
    function loadRealTimeChart(){
        const station = document.getElementById('selectedStation').value;
        const range = document.getElementById('timeRange').value;
        // ✅ ใช้ id ที่ unique สำหรับ realTimeModal เพื่อหลีกเลี่ยง duplicate IDs
        let startDate = document.getElementById('realtime_start_date')?.value || '';
        let endDate = document.getElementById('realtime_end_date')?.value || '';
        const month = document.getElementById('monthSelect')?.value || '';
        const year = document.getElementById('yearSelect')?.value || '';

        if(!station){
            alert('กรุณาเลือกสถานีก่อน');
            return;
        }

        // ✅ ตรวจสอบความถูกต้องของวันที่
        if (startDate && endDate && startDate > endDate) {
            alert('วันเริ่มต้นต้องไม่เกินวันสิ้นสุด');
            return;
        }

        // ✅ ถ้า range เป็น 3d, 5d, 7d, 15d หรือ yesterday และ user ไม่ได้เลือกวันที่
        // → ให้ตั้งค่า default dates อัตโนมัติ (ย้อนหลังตามจำนวนวัน)
        if (range === 'yesterday' || range === '3d' || range === '5d' || range === '7d' || range === '15d') {
            if (!startDate || !endDate) {
                // ✅ ตั้งค่า default dates อัตโนมัติ
                const startDateInput = document.getElementById('realtime_start_date');
                const endDateInput = document.getElementById('realtime_end_date');
                
                if (startDateInput && endDateInput) {
                    const today = new Date();
                    // ✅ Default: endDate = วันปัจจุบัน (วันนี้)
                    let calcEndDate = new Date(today);
                    
                    // ✅ ตั้งค่า start date ตาม time_range (ย้อนหลังจากวันปัจจุบัน)
                    let calcStartDate = new Date(today);
                    
                    if (range === 'yesterday') {
                        // ✅ วานนี้: เริ่มเมื่อวาน ถึงเมื่อวาน (1 วัน)
                        calcStartDate.setDate(today.getDate() - 1);
                        calcEndDate.setDate(today.getDate() - 1);
                    } else if (range === '3d') {
                        // ✅ 3 วัน: ย้อนหลัง 3 วันนับจากวันปัจจุบัน (รวมวันนี้ = 3 วัน)
                        calcStartDate.setDate(today.getDate() - 2); // วันนี้ - 2 = 3 วัน (วันนี้, เมื่อวาน, 2 วันก่อน)
                    } else if (range === '5d') {
                        // ✅ 5 วัน: ย้อนหลัง 5 วันนับจากวันปัจจุบัน
                        calcStartDate.setDate(today.getDate() - 4); // วันนี้ - 4 = 5 วัน
                    } else if (range === '7d') {
                        // ✅ 7 วัน: ย้อนหลัง 7 วันนับจากวันปัจจุบัน
                        calcStartDate.setDate(today.getDate() - 6); // วันนี้ - 6 = 7 วัน
                    } else if (range === '15d') {
                        // ✅ 15 วัน: ย้อนหลัง 15 วันนับจากวันปัจจุบัน
                        calcStartDate.setDate(today.getDate() - 14); // วันนี้ - 14 = 15 วัน
                    }
                    
                    // ✅ ตั้งค่า input values โดยใช้ local date methods
                    const startYear = calcStartDate.getFullYear();
                    const startMonth = String(calcStartDate.getMonth() + 1).padStart(2, '0');
                    const startDay = String(calcStartDate.getDate()).padStart(2, '0');
                    const formattedStartDate = `${startYear}-${startMonth}-${startDay}`;
                    
                    const endYear = calcEndDate.getFullYear();
                    const endMonth = String(calcEndDate.getMonth() + 1).padStart(2, '0');
                    const endDay = String(calcEndDate.getDate()).padStart(2, '0');
                    const formattedEndDate = `${endYear}-${endMonth}-${endDay}`;
                    
                    // ✅ กำหนดค่า input fields
                    startDateInput.value = formattedStartDate;
                    endDateInput.value = formattedEndDate;
                    
                    // ✅ อัปเดตตัวแปร local
                    startDate = formattedStartDate;
                    endDate = formattedEndDate;
                    
                    console.log('✅ Auto-set default dates for', range, ':', startDate, 'to', endDate);
                } else {
                    alert('เกิดข้อผิดพลาดในการตั้งค่าวันที่');
                    return;
                }
            } else {
                console.log('✅ User selected dates:', startDate, 'to', endDate);
            }
        }
        if (range === 'monthly') {
            if (!month || !year) {
                alert('กรุณาเลือกเดือนและปีก่อน');
                return;
            }
        }
        if (range === 'yearly') {
            if (!year) {
                alert('กรุณาเลือกปีก่อน');
                return;
            }
        }

        // ✅ ตรวจสอบว่าตัวแปร startDate/endDate ยังว่างหรือไม่ (ในกรณีที่เพิ่งตั้งค่า)
        // ✅ อ่านค่าจาก input fields ใหม่
        const finalStartDate = startDate || document.getElementById('realtime_start_date')?.value || '';
        const finalEndDate = endDate || document.getElementById('realtime_end_date')?.value || '';

        // ✅ สร้าง URL พร้อมพารามิเตอร์
        const params = new URLSearchParams();
        params.set('station_code', station);
        
        // ✅ จุดสำคัญ: ถ้ามี start_date/end_date → ใช้ "custom" แทน time_range เสมอ
        // ✅ แต่ไม่รวม monthly และ yearly เพราะใช้ logic เดิม (ใช้ month/year parameters)
        let effectiveRange = range;
        if (finalStartDate && finalEndDate && range !== 'monthly' && range !== 'yearly') {
            // ✅ สำหรับ 3d, 5d, 7d, 15d, yesterday → ใช้ custom range เมื่อมีวันที่
            effectiveRange = 'custom';
            params.set('start_date', finalStartDate);
            params.set('end_date', finalEndDate);
            console.log('✅ Using custom range with dates:', finalStartDate, 'to', finalEndDate);
            console.log('✅ Original range was:', range);
        } else {
            console.log('⚠️ No startDate/endDate provided or monthly/yearly mode, using range:', range);
        }
        params.set('time_range', effectiveRange);
        
        // ✅ เพิ่ม month และ year สำหรับ monthly (ไม่ส่ง start_date/end_date)
        if (range === 'monthly' && month && year) {
            params.set('month', month);
            params.set('year', year);
            // ✅ ลบ start_date และ end_date ออกถ้ามี (เพื่อป้องกันการใช้ custom range)
            params.delete('start_date');
            params.delete('end_date');
            console.log('✅ Monthly mode: month=' + month + ', year=' + year);
        }
        
        // ✅ เพิ่ม year สำหรับ yearly (ไม่ส่ง month และ start_date/end_date)
        if (range === 'yearly' && year) {
            params.set('year', year);
            // ✅ ลบ start_date และ end_date ออกถ้ามี (เพื่อป้องกันการใช้ custom range)
            params.delete('start_date');
            params.delete('end_date');
            // ✅ ไม่ส่ง month สำหรับ yearly
            console.log('✅ Yearly mode: year=' + year);
        }
        
        const url = `get_10min_data.php?${params.toString()}`;
        console.log('🔄 Loading chart with URL:', url);
        console.log('📅 Parameters:', {
            station: station,
            range: range,
            startDate: finalStartDate,
            endDate: finalEndDate,
            month: month,
            year: year
        });
        
        fetch(url)
            .then(res => {
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                return res.json();
            })
            .then(data => {
                console.log('📊 Received data:', data);
                
                // ✅ เก็บข้อมูล range เพื่อใช้ใน tooltip
                const rangeText = {
                    '24h': '24 ชั่วโมง',
                    'today': 'วันนี้',
                    'yesterday': 'วานนี้',
                    '3d': '3 วัน',
                    '5d': '5 วัน',
                    '7d': '7 วัน',
                    '15d': '15 วัน',
                    'custom': 'ช่วงที่เลือก'
                }[range] || range;

                // ✅ ถ้าเป็นช่วงวันที่ที่เลือกเอง (3d, 5d, 7d, 15d) และมี startDate และ endDate
                // ให้สร้าง dataPoints สำหรับทุกวันที่ในช่วงที่เลือก แม้วันไหนจะไม่มีข้อมูลก็ให้แสดงค่า 0
                let dataPoints = [];
                
                // ✅ อ่าน startDate และ endDate อีกครั้งจาก input fields เพื่อให้แน่ใจว่าได้ค่าล่าสุด (ใช้ id ที่ unique สำหรับ realTimeModal)
                // ✅ ใช้ค่าที่อ่านจาก input fields หรือค่าที่ส่งมา (กรณีที่เพิ่งตั้งค่า default)
                const currentStartDate = document.getElementById('realtime_start_date')?.value || finalStartDate || '';
                const currentEndDate = document.getElementById('realtime_end_date')?.value || finalEndDate || '';
                
                // ✅ ตรวจสอบว่าเป็น custom range หรือ range ที่มี startDate/endDate
                // ✅ ไม่รวม monthly และ yearly เพราะใช้ logic เดิม (ใช้ข้อมูลจาก PHP โดยตรง)
                const isCustomRange = (effectiveRange === 'custom') || 
                                     ((range === '3d' || range === '5d' || range === '7d' || range === '15d' || range === 'yesterday') && 
                                      currentStartDate && currentEndDate);
                
                // ✅ สำหรับ monthly และ yearly ให้ใช้ logic เดิมเสมอ (ไม่ใช้ custom range)
                const useOriginalLogic = (range === 'monthly' || range === 'yearly');
                
                if (isCustomRange && currentStartDate && currentEndDate && !useOriginalLogic) {
                    console.log('📅 Creating dataPoints for custom date range:', currentStartDate, 'to', currentEndDate);
                    
                    // ✅ สร้าง map ของข้อมูลที่มี
                    const dataMap = new Map();
                    if (Array.isArray(data) && data.length > 0) {
                        data.forEach(row => {
                            const dateKey = row.date || row.datetime?.split(' ')[0] || row.time?.split(' ')[0] || '';
                            if (dateKey) {
                                dataMap.set(dateKey, row);
                            }
                        });
                    }
                    
                    // ✅ สร้าง array ของทุกวันที่ในช่วงที่เลือก
                    // ✅ ใช้ input value โดยตรงเพื่อหลีกเลี่ยงปัญหา timezone ของ toISOString()
                    const startDateStr = currentStartDate; // YYYY-MM-DD format จาก input
                    const endDateStr = currentEndDate; // YYYY-MM-DD format จาก input
                    const allDates = [];
                    
                    // ✅ แยกวันที่เป็นปี เดือน วัน
                    const [startYear, startMonth, startDay] = startDateStr.split('-').map(Number);
                    const [endYear, endMonth, endDay] = endDateStr.split('-').map(Number);
                    
                    // ✅ สร้าง Date object ใน local timezone (ไม่ใช้ UTC)
                    const start = new Date(startYear, startMonth - 1, startDay);
                    const end = new Date(endYear, endMonth - 1, endDay);
                    
                    // ✅ สร้าง array ของทุกวันที่โดยใช้ local date methods
                    const currentDate = new Date(start);
                    while (currentDate <= end) {
                        // ✅ ใช้ local date methods เพื่อหลีกเลี่ยงปัญหา timezone
                        const year = currentDate.getFullYear();
                        const month = String(currentDate.getMonth() + 1).padStart(2, '0');
                        const day = String(currentDate.getDate()).padStart(2, '0');
                        const dateKey = `${year}-${month}-${day}`;
                        allDates.push(dateKey);
                        currentDate.setDate(currentDate.getDate() + 1);
                    }
                    
                    console.log('📅 All dates in range:', allDates);
                    
                    // ✅ สร้าง dataPoints สำหรับทุกวันที่
                    dataPoints = allDates.map(dateKey => {
                        const row = dataMap.get(dateKey);
                        
                        if (row) {
                            // ✅ มีข้อมูล
                            const dateStr = row.datetime || row.time || row.date || '';
                            let displayDate = '';
                            
                            if (row.datetime) {
                                try {
                                    const date = new Date(row.datetime);
                                    if (!isNaN(date.getTime())) {
                                        const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                                                       'July', 'August', 'September', 'October', 'November', 'December'];
                                        displayDate = `${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear() + 543}`;
                                    }
                                } catch (err) {
                                    displayDate = row.time || row.date || '';
                                }
                            } else {
                                displayDate = row.time || row.date || '';
                            }
                            
                            const rainfall = parseFloat(row.rainfall ?? row.measure ?? 0);
                            const accumulated = parseFloat(row.accumulated ?? 0);
                            
                            let tooltipText = `${displayDate}\n\n`;
                            tooltipText += `ปริมาณฝนรายวัน: ${rainfall.toFixed(2)}มม.\n`;
                            if (accumulated > 0) {
                                tooltipText += `\nปริมาณฝนสะสม${rangeText}: ${accumulated.toFixed(2)}มม.`;
                            }
                            
                            // ✅ สร้าง label จาก dateKey โดยใช้ local date methods เพื่อหลีกเลี่ยงปัญหา timezone
                            let labelDate = dateKey;
                            try {
                                const [year, month, day] = dateKey.split('-').map(Number);
                                const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                                labelDate = `${String(day).padStart(2, '0')}-${monthNames[month - 1]}-${year}`;
                            } catch (err) {
                                // ถ้าแปลงไม่ได้ ให้ใช้ dateKey ตรงๆ
                                labelDate = row.time || row.date || dateKey;
                            }
                            
                            return {
                                label: labelDate,
                                y: rainfall,
                                accumulated: accumulated,
                                datetime: row.datetime || dateKey + ' 07:00:00',
                                toolTipContent: tooltipText
                            };
                        } else {
                            // ✅ ไม่มีข้อมูล → แสดงค่า 0
                            try {
                                // ✅ แยกวันที่เป็นปี เดือน วัน เพื่อหลีกเลี่ยงปัญหา timezone
                                const [year, month, day] = dateKey.split('-').map(Number);
                                const date = new Date(year, month - 1, day); // ใช้ local timezone
                                
                                if (!isNaN(date.getTime())) {
                                    const months = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 
                                                   'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
                                    const displayDate = `${day} ${months[month - 1]} ${year + 543}`;
                                    
                                    // ✅ สร้าง label date โดยใช้ local date methods
                                    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                                    const labelDate = `${String(day).padStart(2, '0')}-${monthNames[month - 1]}-${year}`;
                                    
                                    const tooltipText = `${displayDate}\n\nปริมาณฝนรายวัน: 0.00มม.\n\nปริมาณฝนสะสม${rangeText}: 0.00มม.`;
                                    
                                    return {
                                        label: labelDate,
                                        y: 0,
                                        accumulated: 0,
                                        datetime: dateKey + ' 07:00:00',
                                        toolTipContent: tooltipText
                                    };
                                }
                            } catch (err) {
                                // ถ้าแปลงวันที่ไม่ได้ ให้ใช้ dateKey ตรงๆ
                                console.error('Error parsing date:', err);
                            }
                            
                            // ✅ Fallback: ใช้ dateKey โดยตรง
                            const [year, month, day] = dateKey.split('-');
                            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                            const labelDate = `${String(day).padStart(2, '0')}-${monthNames[parseInt(month) - 1]}-${year}`;
                            
                            return {
                                label: labelDate,
                                y: 0,
                                accumulated: 0,
                                datetime: dateKey + ' 07:00:00',
                                toolTipContent: `${dateKey}\n\nปริมาณฝนรายวัน: 0.00มม.\n\nปริมาณฝนสะสม${rangeText}: 0.00มม.`
                            };
                        }
                    });
                } else {
                    // ✅ สำหรับช่วงเวลาอื่นๆ ใช้ข้อมูลที่มี
                    // ✅ สำหรับ monthly และ yearly: ไม่ต้องตรวจสอบ data.length เพราะจะสร้าง dataPoints สำหรับทุกวัน/เดือน
                    if((!Array.isArray(data) || data.length === 0) && range !== 'monthly' && range !== 'yearly'){
                        // ✅ แสดงข้อความแทน alert
                        if (mainChartContainer) {
                            mainChartContainer.innerHTML = '<div style="text-align: center; padding: 50px; color: #999; font-size: 16px;">⚠️ ไม่พบข้อมูลสำหรับสถานีนี้ในช่วงเวลาที่เลือก<br><br>กรุณาลองเลือกสถานีอื่นหรือช่วงเวลาอื่น</div>';
                        }
                        if (overviewChartContainer) {
                            overviewChartContainer.innerHTML = '';
                        }
                        return;
                    }
                    
                    // ✅ สำหรับ yearly: แสดงเป็นรายเดือน (12 เดือน)
                    if (range === 'yearly') {
                        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                                           'July', 'August', 'September', 'October', 'November', 'December'];
                        const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                                                 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                        
                        // ✅ สร้าง map ของข้อมูลที่มี (key = month 1-12)
                        const dataMap = new Map();
                        if (Array.isArray(data) && data.length > 0) {
                            data.forEach(row => {
                                const month = row.month || parseInt(row.date?.split('-')[1]) || parseInt(row.datetime?.split('-')[1]);
                                if (month >= 1 && month <= 12) {
                                    dataMap.set(month, row);
                                }
                            });
                        }
                        
                        // ✅ สร้าง dataPoints สำหรับ 12 เดือน (มกราคม-ธันวาคม)
                        dataPoints = [];
                        for (let month = 1; month <= 12; month++) {
                            const row = dataMap.get(month);
                            const rainfall = row ? parseFloat(row.rainfall ?? 0) : 0;
                            const accumulated = row ? parseFloat(row.accumulated ?? 0) : 0;
                            
                            // ✅ สร้าง tooltip text
                            const selectedYear = year || new Date().getFullYear();
                            const tooltipText = `${monthNames[month - 1]} ${selectedYear}\n\n` +
                                              `ปริมาณฝนรายเดือน: ${rainfall.toFixed(2)}มม.\n\n` +
                                              `ปริมาณฝนสะสม: ${accumulated.toFixed(2)}มม.`;
                            
                            dataPoints.push({
                                label: monthNamesShort[month - 1],
                                y: rainfall,
                                accumulated: accumulated,
                                datetime: row?.datetime || `${selectedYear}-${String(month).padStart(2, '0')}-01 07:00:00`,
                                toolTipContent: tooltipText
                            });
                        }
                    } else if (range === 'monthly') {
                        // ✅ สำหรับ monthly: สร้าง dataPoints สำหรับทุกวันในเดือน (แสดง 0 ถ้าไม่มีข้อมูล)
                        const selectedMonth = parseInt(month) || new Date().getMonth() + 1;
                        const selectedYear = parseInt(year) || new Date().getFullYear();
                        
                        // ✅ หาจำนวนวันในเดือน
                        const daysInMonth = new Date(selectedYear, selectedMonth, 0).getDate();
                        
                        // ✅ สร้าง map ของข้อมูลที่มี (key = day 1-31)
                        const dataMap = new Map();
                        if (Array.isArray(data) && data.length > 0) {
                            data.forEach(row => {
                                const dateStr = row.date || row.datetime?.split(' ')[0] || '';
                                if (dateStr) {
                                    try {
                                        const [rowYear, rowMonth, rowDay] = dateStr.split('-').map(Number);
                                        if (rowYear === selectedYear && rowMonth === selectedMonth) {
                                            dataMap.set(rowDay, row);
                                        }
                                    } catch (err) {
                                        console.error('Error parsing date:', err);
                                    }
                                }
                            });
                        }
                        
                        // ✅ สร้าง dataPoints สำหรับทุกวันในเดือน (1 ถึง daysInMonth)
                        dataPoints = [];
                        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                                           'July', 'August', 'September', 'October', 'November', 'December'];
                        const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                                                 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                        
                        for (let day = 1; day <= daysInMonth; day++) {
                            const row = dataMap.get(day);
                            const rainfall = row ? parseFloat(row.rainfall ?? row.measure ?? 0) : 0;
                            const accumulated = row ? parseFloat(row.accumulated ?? 0) : 0;
                            
                            // ✅ สร้าง label date โดยใช้ local date methods
                            const dateKey = `${selectedYear}-${String(selectedMonth).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                            const labelDate = `${String(day).padStart(2, '0')}-${monthNamesShort[selectedMonth - 1]}-${selectedYear}`;
                            
                            // ✅ สร้าง tooltip text
                            const displayDate = `${day} ${monthNames[selectedMonth - 1]} ${selectedYear + 543}`;
                            const tooltipText = `${displayDate}\n\n` +
                                              `ปริมาณฝนรายวัน: ${rainfall.toFixed(2)}มม.\n\n` +
                                              `ปริมาณฝนสะสม: ${accumulated.toFixed(2)}มม.`;
                            
                            dataPoints.push({
                                label: labelDate,
                                y: rainfall,
                                accumulated: accumulated,
                                datetime: row?.datetime || `${dateKey} 07:00:00`,
                                toolTipContent: tooltipText
                            });
                        }
                    } else {
                        // ✅ สำหรับช่วงเวลาอื่นๆ สร้าง dataPoints พร้อม toolTipContent
                        dataPoints = data.map(row => {
                            const dateStr = row.datetime || row.time || row.date || '';
                            let displayDate = '';
                            
                            if (row.datetime) {
                                try {
                                    const date = new Date(row.datetime);
                                    if (!isNaN(date.getTime())) {
                                        const months = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 
                                                       'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
                                        displayDate = `${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear() + 543}`;
                                    }
                                } catch (err) {
                                    displayDate = row.time || row.date || '';
                                }
                            } else {
                                displayDate = row.time || row.date || '';
                            }
                            
                            const rainfall = parseFloat(row.rainfall ?? row.measure ?? 0);
                            const accumulated = parseFloat(row.accumulated ?? 0);
                            
                            // ✅ สร้าง tooltip text (ใช้ \n แทน <br/> สำหรับ CanvasJS)
                            let tooltipText = `${displayDate}\n\n`;
                            
                            if (range === '24h' || range === 'today' || range === 'yesterday') {
                                tooltipText += `ปริมาณฝนรายชั่วโมง: ${rainfall.toFixed(2)}มม.\n`;
                            } else {
                                tooltipText += `ปริมาณฝนรายวัน: ${rainfall.toFixed(2)}มม.\n`;
                            }
                            
                            if (accumulated > 0) {
                                tooltipText += `\nปริมาณฝนสะสม${rangeText}: ${accumulated.toFixed(2)}มม.`;
                            }
                            
                            return {
                                label: row.time || row.date || '',
                                y: rainfall,
                                accumulated: accumulated,
                                datetime: row.datetime || '',
                                toolTipContent: tooltipText
                            };
                        });
                    }
                }

                // ✅ หา station name จาก dropdown หรือ locationData
                const stationSelect = document.getElementById('selectedStation');
                let stationName = station; // default เป็น station code
                if (stationSelect) {
                    const selectedOption = stationSelect.options[stationSelect.selectedIndex];
                    if (selectedOption) {
                        // ✅ ดึงชื่อสถานีจาก text ของ option (format: "Station Name (code)")
                        const optionText = selectedOption.text;
                        const match = optionText.match(/^(.+?)\s*\(/); // หาชื่อก่อนวงเล็บ
                        if (match && match[1]) {
                            stationName = match[1].trim();
                        }
                    }
                }
                
                // Main chart
                const mainChart = new CanvasJS.Chart('mainChartContainer', {
                    animationEnabled: true,
                    theme: 'light2',
                    title: { 
                        text: `🌧️ Real Time Rainfall Data - ${stationName}`,
                        fontSize: 15
                    },
                    toolTip: {
                        enabled: true,
                        backgroundColor: 'rgba(255, 255, 255, 0.95)',
                        borderColor: '#007acc',
                        borderThickness: 2,
                        cornerRadius: 8,
                        fontColor: '#333',
                        fontSize: 13, // ✅ ลดขนาดตัวหนังสือ
                        fontFamily: 'Kanit, sans-serif'
                    },
                    axisX: { 
                        labelAngle: -45,
                        titleFontSize: 13, // ✅ ลดขนาดตัวหนังสือ
                        labelFontSize: 12, // ✅ ลดขนาดตัวหนังสือ
                        margin: 15 // ✅ เพิ่ม margin สำหรับ label
                    },
                    axisY: { 
                        title: 'Rainfall (mm)',
                        titleFontSize: 13, // ✅ ลดขนาดตัวหนังสือ
                        labelFontSize: 12 // ✅ ลดขนาดตัวหนังสือ
                    },
                    data: [
                        { 
                            type: 'column',
                            dataPoints: dataPoints.map((point, index) => {
                                // ✅ สร้างสีฟ้าพาสเทลไล่ระดับ (จากฟ้าพาสเทลอ่อน → ฟ้าพาสเทลเข้ม)
                                // ใช้สีไล่ระดับ: very light blue → light blue → pastel blue
                                const totalPoints = dataPoints.length;
                                const ratio = totalPoints > 1 ? index / (totalPoints - 1) : 0;
                                
                                // ✅ คำนวณสี RGB สำหรับสีฟ้าพาสเทลไล่ระดับ
                                // จาก very light blue (230, 248, 255) → light blue (200, 230, 255) → pastel blue (173, 216, 250)
                                const r = Math.round(230 - (57 * ratio)); // 230 → 173
                                const g = Math.round(248 - (32 * ratio)); // 248 → 216
                                const b = Math.round(255 - (5 * ratio));  // 255 → 250
                                
                                const pastelBlueColor = `rgb(${r}, ${g}, ${b})`;
                                return {
                                    ...point,
                                    color: pastelBlueColor
                                };
                            })
                        }
                    ]
                });

                mainChart.render();

                // Overview chart (smaller)
                const overviewChart = new CanvasJS.Chart('overviewChartContainer', {
                    animationEnabled: false,
                    theme: 'light2',
                    toolTip: {
                        enabled: true,
                        fontSize: 11 // ✅ ลดขนาดตัวหนังสือ
                    },
                    axisX: { 
                        labelAngle: -45,
                        labelFontSize: 11, // ✅ ลดขนาดตัวหนังสือ
                        margin: 15 // ✅ เพิ่ม margin สำหรับ label
                    },
                    axisY: { 
                        title: 'Rainfall (mm)',
                        titleFontSize: 12,
                        labelFontSize: 11
                    },
                    data: [{ 
                        type: 'area', 
                        dataPoints: dataPoints,
                        color: 'rgba(175, 238, 238, 0.6)', // ✅ สีฟ้าอมเขียวอ่อนพาสเทล (Pale Turquoise)
                        markerColor: 'rgba(175, 238, 238, 0.8)', // ✅ สี marker
                        lineColor: 'rgba(175, 238, 238, 1)' // ✅ สีเส้น
                    }]
                });
                overviewChart.render();
            })
            .catch(err => {
                console.error('❌ Error loading realtime data:', err);
                if (mainChartContainer) {
                    mainChartContainer.innerHTML = '<div style="text-align: center; padding: 50px; color: #f00; font-size: 16px;">เกิดข้อผิดพลาดในการโหลดข้อมูล: ' + err.message + '</div>';
                }
                if (overviewChartContainer) {
                    overviewChartContainer.innerHTML = '';
                }
            });
    }

    function closeSidebar() {
        document.getElementById("mySidebar").style.right = "-300px";
    }

    // ✅ ฟังก์ชันสำหรับ toggle Admin submenu
    function toggleAdminSubmenu() {
        const submenu = document.getElementById('admin-submenu');
        const arrow = document.getElementById('admin-arrow');
        
        if (!submenu || !arrow) {
            return;
        }
        
        if (submenu.style.display === 'none' || submenu.style.display === '') {
            submenu.style.display = 'block';
            submenu.classList.add('show');
            arrow.textContent = '▲';
        } else {
            submenu.style.display = 'none';
            submenu.classList.remove('show');
            arrow.textContent = '▼';
        }
    }

    function closeAllModals() {
        ['id02', 'add_station', 'id03'].forEach(id => {
            const modal = document.getElementById(id);
            if (modal) modal.style.display = 'none';
        });
        // ไม่ปิด realTimeModal ที่นี่ เพราะจะเปิดใหม่
        
        // ✅ ตรวจสอบว่ามี modal ไหนเปิดอยู่หรือไม่ ถ้าไม่มีให้ reset body overflow
        const allModals = ['id02', 'add_station', 'id03', 'realTimeModal', 'loginModal'];
        const hasOpenModal = allModals.some(id => {
            const modal = document.getElementById(id);
            return modal && modal.style.display === 'block';
        });
        
        if (!hasOpenModal) {
            // ✅ ถ้าไม่มี modal เปิดอยู่ ให้ reset body overflow
            document.body.style.overflow = '';
            console.log('✅ All modals closed, body scroll restored');
        }
    }

    function showModal(modalId) {
        // ✅ ปิด modal ทั้งหมดก่อน
        closeAllModals();
        
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'block';
            
            // ✅ กำหนด z-index สำหรับ realTimeModal ให้สูงสุด
            if (modalId === 'realTimeModal') {
                modal.style.zIndex = '10003';
                modal.style.position = 'fixed';
                modal.style.top = '0';
                modal.style.left = '0';
                modal.style.width = '100%';
                modal.style.height = '100%';
                
                // ✅ โหลดกราฟอัตโนมัติเมื่อเปิด modal
                setTimeout(function() {
                    autoLoadRealTimeChart();
                }, 200);
            } else {
                // ✅ Modal อื่นๆ ใช้ z-index ต่ำกว่า
                modal.style.zIndex = '10001';
            }
            
            // ✅ ป้องกัน body scroll
            document.body.style.overflow = 'hidden';
            
            console.log(`✅ Modal ${modalId} opened`);
        } else {
            console.error(`❌ Modal ${modalId} not found`);
        }
    }

                            // ✅ เพิ่มฟังก์ชันนี้ตรงนี้ (หลัง showModal, ก่อน openSearchExportModal)
                            window.testRealTimeModal = function() {
                                console.log('=== Testing Real Time Modal ===');
                                const modal = document.getElementById('realTimeModal');
        if (modal) {
                                    console.log('✅ Modal element found');
                                    console.log('Current display (computed):', window.getComputedStyle(modal).display);
                                    console.log('Current z-index (computed):', window.getComputedStyle(modal).zIndex);
                                    console.log('Inline style:', modal.getAttribute('style'));
                                    
                                    // เรียก showModal
                                    showModal('realTimeModal');
                                    
                                    // ตรวจสอบหลังจาก 100ms
                                    setTimeout(function() {
                                        console.log('After showModal - display (computed):', window.getComputedStyle(modal).display);
                                        console.log('After showModal - z-index (computed):', window.getComputedStyle(modal).zIndex);
                                        console.log('After showModal - inline style:', modal.getAttribute('style'));
                                        
                                        if (window.getComputedStyle(modal).display === 'none') {
                                            console.error('❌ Modal is still hidden!');
        } else {
                                            console.log('✅ Modal should be visible now');
        }
                                    }, 100);
                                } else {
                                    console.error('❌ Modal element not found!');
    }
                            };

    function openSearchExportModal() {
                                // ตรวจสอบว่ามี modal หรือไม่
        const modal = document.getElementById('id03');
        if (!modal) {
            alert('ไม่พบ modal id03');
            return;
        }

                                // ปิด modal อื่นก่อน
        closeAllModals();

                                // แสดง modal
        modal.style.display = 'block';
    }

    // ✅ ฟังก์ชันสำหรับโหลดกราฟอัตโนมัติเมื่อเปิด modal
    function autoLoadRealTimeChart() {
        const stationSelect = document.getElementById('selectedStation');
        const timeRangeSelect = document.getElementById('timeRange');
        
        if (!stationSelect || !timeRangeSelect) {
            console.log('⏳ Waiting for modal elements...');
            setTimeout(autoLoadRealTimeChart, 100);
            return;
        }
        
        // ✅ เรียก initDateInputs ก่อน
        initDateInputs();
        
        // ถ้ายังไม่ได้เลือกสถานี ให้เลือกสถานีแรกอัตโนมัติ
        if (!stationSelect.value || stationSelect.value === '') {
            const firstOption = stationSelect.options[1];
            if (firstOption && firstOption.value) {
                stationSelect.value = firstOption.value;
                console.log('✅ Auto-selected first station:', firstOption.value);
            } else {
                console.log('⚠️ No stations available');
                return;
            }
        }
        
        // ถ้ายังไม่ได้เลือกช่วงเวลา ให้ใช้ค่า default (24h)
        if (!timeRangeSelect.value || timeRangeSelect.value === '') {
            timeRangeSelect.value = '24h';
        }
        
        // ✅ เรียก toggleDateInputs อีกครั้งเพื่อให้แสดง/ซ่อน inputs ตาม range ที่เลือก
        toggleDateInputs();
        
        // โหลดกราฟทันที
        console.log('🔄 Auto-loading chart...');
        loadRealTimeChart();
    }
                    </script>












                    <script>
                            function requireLoginThen(callback) {
                                    const isAdmin = sessionStorage.getItem("isAdmin");
                                    console.log("🔒 isAdmin =", isAdmin);

                                    if (isAdmin === "true") {
                                        console.log("✅ Already logged in");
                                        callback();
                                    } else {
                                        console.log("⛔ Not logged in, showing loginModal");
                                        sessionStorage.setItem("afterLoginAction", callback.toString());
                                        showModal('loginModal');
                                    }
                                }
                                
                            // ✅ ฟังก์ชันสำหรับ login ด้วย AJAX
                            function login() {
                                const username = document.getElementById('login_username').value;
                                const password = document.getElementById('login_password').value;
                                
    if (!username || !password) {
                                    alert("กรุณากรอก Username และ Password");
        return;
    }

    const formData = new FormData();
                                formData.append('username', username);
                                formData.append('password', password);

                                fetch('login_check.php', {
                                    method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
                                    if (data.trim() === 'success') {
                                        // Login สำเร็จ
            sessionStorage.setItem("isAdmin", "true");
                                        
                                        // ปิด modal
                                        document.getElementById('loginModal').style.display = 'none';

            // เรียก callback ที่เก็บไว้
                                        const afterLogin = sessionStorage.getItem('afterLoginAction');
            if (afterLogin) {
                try {
                    const func = new Function('return ' + afterLogin)();
                                                func(); // เรียก callback (เช่น showModal('id02') หรือ showModal('add_station'))
                } catch (e) {
                                                console.error("Error running afterLoginAction:", e);
                }
                                            // ล้างค่า
                                            sessionStorage.removeItem('afterLoginAction');
            }
                                        
                                        // ล้าง form
                                        document.getElementById('login_username').value = '';
                                        document.getElementById('login_password').value = '';
        } else {
                                        alert("Username หรือ Password ไม่ถูกต้อง");
        }
    })
    .catch(error => {
                                    console.error("Error:", error);
                                    alert("เกิดข้อผิดพลาดในการ login");
                                });
                            }

                            // ✅ เพิ่ม event listener สำหรับ form submit (รองรับการกด Enter)
                            document.addEventListener('DOMContentLoaded', function() {
                                const loginForm = document.getElementById('loginForm');
                                if (loginForm) {
                                    loginForm.addEventListener('submit', function(e) {
                                        e.preventDefault(); // ป้องกัน form submit แบบปกติ
                                        login(); // เรียก function login()
    });
}
                            });
                    </script>


                            <script>
    window.onload = function () {
        const afterLogin = sessionStorage.getItem('afterLoginAction');

        if (afterLogin && sessionStorage.getItem("isAdmin") === "true") {
            try {
                const func = new Function('return ' + afterLogin)();
                func(); // เรียก callback ที่เก็บไว้
            } catch (e) {
                console.error("Error running afterLoginAction:", e);
            }

                                        // ล้างค่าไม่ให้รันซ้ำ
            sessionStorage.removeItem('afterLoginAction');
        }
    };
</script>




                                <!-- ✅ Modal Login -->
                                    <div id="loginModal" class="modal">
                                    <div class="modal-content">
                                        <span onclick="document.getElementById('loginModal').style.display='none'" class="close">&times;</span>
                                        <form id="loginForm">
                                        <h2>Admin Login</h2>
                                        <label for="username">Username</label>
                                        <input type="text" name="username" id="login_username" required>
                                        <label for="password">Password</label>
                                        <input type="password" name="password" id="login_password" required>
                                        <button type="button" onclick="login()">Login</button>
                                        </form>
                                    </div>
                                    </div>



                    
  <!------------------------------------------------------------------------------------------------------------------------------------------------------------------->


                    
                    
                  
<div class="container">
  <!-- วันที่ + แผนที่ -->
  <div id="map-section">
    <div id="date-bar" class="date-bar">
      <h3 id="yesterday-date"></h3>
    </div>
    <div id="map-container">
      <div id="map"></div>

      <!-- คำอธิบายเกณฑ์ -->
      <div class="map-legend">
                <div class="legend-item" style="background: linear-gradient(to right, rgb(191, 180, 208), rgb(151, 118, 196)); color: black;">
                    Criteria daily rainfall
                </div>
                <div class="legend-item" style="background: linear-gradient(to right, rgb(151, 219, 230), rgb(55, 173, 216)); color: black;">
                    &lt; 85 mm
                </div>
                <div class="legend-item" style="background: linear-gradient(to right, rgb(249, 228, 112), rgb(250, 241, 65)); color: black;">
                    85 - 140 mm
                </div>
                <div class="legend-item" style="background: linear-gradient(to right, rgb(250, 151, 151), rgb(239, 74, 74)); color: white;">
                    &gt; 140 mm
                </div>
        </div>

  </div>

  <div class="station-dashboard">
    <div id="dashboard"></div>
    <div class="footer">
        © V1/2024 Hongsa Power<br>
        Powered by Mine Geology
    </div>
</div>
<!------------------------------------------------เพิ่มเเถบวันที่บนแผนที่--------------------------------------------------------------------------------------------->

<script>

function displayYesterdayDate() {
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1); // ลด 1 วันจากวันที่ปัจจุบัน

    // แปลงวันที่เป็นรูปแบบที่ต้องการ (เช่น 11 Dec 2024)
    const options = { day: '2-digit', month: 'short', year: 'numeric' };
    const formattedDate = yesterday.toLocaleDateString('en-GB', options);

    // แสดงวันที่ใน #yesterday-date
    const yesterdayDateElement = document.getElementById('yesterday-date');
    yesterdayDateElement.textContent = `Rainfall Data On ${formattedDate}`;
    yesterdayDateElement.style.fontSize = '36px'; // ปรับขนาดตามต้องการ
    //yesterdayDateElement.style.fontWeight = 'bold'; // ตัวหนา (ถ้าต้องการ)
}

// เรียกฟังก์ชันเมื่อโหลดหน้าเสร็จ
document.addEventListener('DOMContentLoaded', displayYesterdayDate);



// ********************************************************รับข้อมูลพิกัดสถานีจาก PHP********************************************************************************//
 // รับข้อมูลจาก PHP
const locationData = <?php echo $locationDataJSON; ?>;

// กำหนดเลเยอร์แผนที่พื้นฐาน
const openStreetMapLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; OpenStreetMap contributors'
});

const esriOrthoLayer = L.tileLayer(
    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '&copy; <a href="https://www.esri.com/">Esri</a>',
        maxZoom: 18,
    }
);

// กำหนดแผนที่และเลเยอร์เริ่มต้น
const map = L.map('map', {
    center: [13.7563, 100.5018],
    zoom: 5,
    layers: [openStreetMapLayer], // กำหนด OpenStreetMap เป็นเลเยอร์เริ่มต้น
    scrollWheelZoom: false, // ✅ ปิดการ zoom ด้วย scroll wheel โดยปกติ
    doubleClickZoom: false // ✅ ปิดการ zoom ด้วย double click
});

// ✅ เปิดการ zoom ด้วย scroll wheel เฉพาะเมื่อกด Ctrl
let ctrlPressed = false;

// ✅ ตรวจสอบเมื่อกด Ctrl
document.addEventListener('keydown', function(e) {
    if (e.key === 'Control' || e.ctrlKey) {
        ctrlPressed = true;
        if (!map.scrollWheelZoom.enabled()) {
            map.scrollWheelZoom.enable();
        }
    }
});

// ✅ ตรวจสอบเมื่อปล่อย Ctrl
document.addEventListener('keyup', function(e) {
    if (e.key === 'Control' || !e.ctrlKey) {
        ctrlPressed = false;
        if (map.scrollWheelZoom.enabled()) {
            map.scrollWheelZoom.disable();
        }
    }
});

// ✅ ปิด scroll wheel zoom เมื่อเมาส์ออกจากแผนที่ (ถ้าไม่ได้กด Ctrl)
map.on('mouseout', function() {
    if (!ctrlPressed && map.scrollWheelZoom.enabled()) {
        map.scrollWheelZoom.disable();
    }
});

// เพิ่มตัวควบคุมสลับระหว่าง OpenStreetMap กับ Orthoimage
const baseMaps = {
    "OpenStreetMap": openStreetMapLayer,
    "Esri Orthoimage": esriOrthoLayer
};
L.control.layers(baseMaps).addTo(map);

const coordinates = [];

// ฟังก์ชันกำหนดคลาสสำหรับ Tooltip ตามปริมาณน้ำฝน
function getTooltipClass(rainfall) {
    if (rainfall === null) return "tooltip-gray";
    if (rainfall < 85) return "tooltip-blue";
    if (rainfall >= 85 && rainfall < 140) return "tooltip-yellow";
    return "tooltip-red";
}

// สร้าง Custom Icon สำหรับหมุดหรือธง
const flagIcon = L.icon({
    iconUrl: 'https://cdn-icons-png.flaticon.com/512/684/684908.png', // URL รูปธง (หรือไอคอนหมุด)
    iconSize: [30, 30],   // ขนาดของไอคอน [width, height]
    iconAnchor: [16, 20], // จุดยึดของไอคอน (อยู่ที่ฐานของไอคอน)
    popupAnchor: [0, 0]   // ตำแหน่งแสดง popup หรือ tooltip เมื่อเทียบกับไอคอน
});

// วนลูปตำแหน่งและเพิ่ม Marker พร้อม Tooltip
locationData.forEach(station => {
    const { name, lat, long, rainfall, station_code } = station; // ✅ ดึง station_code ด้วย

    if (lat && long) {
        const latLng = [lat, long];
        coordinates.push(latLng);

        const tooltipClass = getTooltipClass(rainfall);
        const icon = `<span style="font-size: 16px; margin-right: 5px;">🌧️</span>`;

        L.marker(latLng, { icon: flagIcon })
            .addTo(map)
            .bindTooltip(
                `
                <div class="custom-tooltip ${tooltipClass}">
                    ${icon} ${name} <br>
                    ${rainfall !== null ? rainfall + " mm" : "N/A"}
                </div>
                `,
                { permanent: true, direction: 'top' }
            )
            .on("click", () => {
                // ✅ เปิด modal "Rainfall Data Real Time" เมื่อคลิกหมุด
                showModal('realTimeModal');
                
                // ✅ เลือกสถานีอัตโนมัติตามที่คลิก
                setTimeout(() => {
                    const stationSelect = document.getElementById('selectedStation');
                    if (stationSelect) {
                        stationSelect.value = station.station_code;
                        console.log('✅ Auto-selected station:', station.station_code, 'from map marker');
                        
                        // ✅ แสดงข้อความให้ผู้ใช้เลือกช่วงเวลา
                        const mainChartContainer = document.getElementById('mainChartContainer');
                        if (mainChartContainer) {
                            mainChartContainer.innerHTML = '<div style="text-align: center; padding: 50px; color: #666; font-size: 16px;">📋 สถานีที่เลือก: ' + name + ' (' + station.station_code + ')<br><br>กรุณาเลือกช่วงเวลา แล้วกดปุ่ม "แสดง"</div>';
                        }
                    }
                }, 300);
            });
    }
}); // ✅ ปิด forEach ตรงนี้

// ✅ นอกลูป: ตั้งขอบเขตแผนที่ให้พอดีกับจุดที่มี
if (coordinates.length > 0) {
    const bounds = L.latLngBounds(coordinates);
    map.fitBounds(bounds);
}



/*************************************************************************************************************************************************************/
// ฟังก์ชันสำหรับกำหนดสีของกราฟตามค่าของน้ำฝน
function getRainfallColor(rainfall) {
    if (rainfall < 85) {
        return "highlight-blue"; // ฟ้า
    } else if (rainfall >= 85 && rainfall <= 140) {
        return "highlight-yellow"; // เหลือง
    } else {
        return "highlight-red"; // แดง
    }
}
// ************************************************************************************************************************************************************//

const date_tem = "Yesterday's Rainfall"; 

// รับข้อมูลจาก PHP สำหรับ Dashboard
const stationData = <?php echo $stationDataJSON; ?>;
const Accumulate = <?php echo $Accumulate; ?>; //ตัวแปร accumulated 

console.log(stationData);
console.log(Accumulate);



function getRainfallForYesterday(stationData) {
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1); // ลด 1 วันจากวันนี้
    const yesterdayDate = yesterday.toISOString().split('T')[0]; // แปลงวันที่เป็น YYYY-MM-DD

    // ค้นหาข้อมูลน้ำฝนของวันที่เมื่อวาน
    const foundData = stationData.last7DaysRainfall.find(data => {
        const dataDate = new Date(data.date).toISOString().split('T')[0]; // แปลง data.date เป็น YYYY-MM-DD
        return dataDate === yesterdayDate;
    });

    console.log(`Yesterday Date: ${yesterdayDate}`); // ตรวจสอบวันที่
    console.log('Found Data:', foundData); // ตรวจสอบข้อมูลที่พบ

    return foundData ? foundData.rainfall : 0; // ถ้าไม่พบข้อมูล ให้คืนค่า 0
}

// แสดงข้อมูลสถานีใน Dashboard
const dashboard = document.getElementById('dashboard');



//**********************************************เพิ่มไอคอนจำนวนวันฝนตกเเละ accumulated*****************************************************************************/

// Sample data for X and Y
const X = stationData ;

const Y = Accumulate;

// Iterate over array X and match station_code with Y, then add totalRainfall, rainDays, totalDaysInMonth from Y
X.forEach(station => {
    // Find the matching entry in Y based on station_code
    const match = Y.find(y => y.station_code === station.station_code);

    if (match) {
        // If a match is found, merge the data
        station.totalRainfall = match.totalRainfall;
        station.rainDays = match.rainDays;
        station.totalDaysInMonth = match.totalDaysInMonth;
    } else {
        // If no match is found, set default values
        station.totalRainfall = 0;
        station.rainDays = 0;
        station.totalDaysInMonth = '0';
    }
});

// Output the merged array X
console.log(X);


//*******************************************************************************************************************************************************************/
stationData.forEach(station => {
    const stationContainer = document.createElement('div');
    stationContainer.className = 'station-container';

    // ดึงข้อมูลน้ำฝนย้อนหลัง 1 วัน
    const yesterdayRainfall = getRainfallForYesterday(station);
    // สร้าง HTML สำหรับแสดงข้อมูล
    // สร้าง HTML สำหรับแสดงข้อมูล
    stationContainer.innerHTML = `
        <div 
            class="${getRainfallColor(yesterdayRainfall)}"
            style="display: flex; justify-content: space-between; align-items: center; padding: 5px; border-radius: 5px;">
            <h3 style="font-weight: bold;">${station.station_name}</h3>
            <h3>Rainfall: <span>${(yesterdayRainfall ?? 0).toFixed(2)} mm</span></h3>
        </div>
        
        <div class="chart-row">
            <div id="chart7Days-${station.station_code}" class="chart-container"></div>
            



           <div class="rainfall-widget" style="--progress-angle: calc(${station.rainDays} /${station.totalDaysInMonth}* 360deg);">
                    

                    <div class="semi-circle"></div>
                    <!-- Total Rainfall in Center -->
                    <div class="rainfall-center">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 50 50">
                            <path d="M25 0C25 0 10 18 10 30C10 40 18 50 25 50C32 50 40 40 40 30C40 18 25 0 25 0Z" />
                        </svg>
                        <span>${(station.totalRainfall ?? 0).toFixed(2)} mm</span>
                    </div>
                    <!-- MTD Label -->
                    <div class="mtd-label">MTD</div>
                    <div class="rain-emoji" style="display: flex; align-items: center;">
                    🌧️   
                        <span class="rain-days-value" style="text-align: center; font-size: 18px; color: #00695c; font-weight: bold;">
                            Rainy day:<br>
                            ${station.rainDays}<br>
                             days/month
                        </span>
                     </div>
                </div>
            <div id="chartMonthly-${station.station_code}" class="chart-container"></div>
            <div id="chartYearly-${station.station_code}" class="chart-container"></div>
        </div>
    `;

    dashboard.appendChild(stationContainer);




/************************************************************************************************************************************************************ */
// สร้างกราฟสำหรับข้อมูล 7 วัน
const uniqueDailyData = {};

// กำหนดวันที่ก่อนหน้า 1 วัน
const today = new Date();
today.setDate(today.getDate() - 1); // วันนี้ - 1 (เช่นวันที่ 10 ถ้าวันนี้เป็นวันที่ 11)

// สร้างตัวแปรสำหรับวันที่ทั้งหมดย้อนหลัง 7 วันจากวันก่อนหน้า
const last7Days = [];
for (let i = 0; i < 7; i++) {
    let date = new Date(today);
    date.setDate(today.getDate() - i); // ลดวันที่
    last7Days.push(date.toISOString().split('T')[0]); // เก็บวันที่ในรูปแบบ YYYY-MM-DD
}

// เติมข้อมูลจาก `station.last7DaysRainfall` และเช็คว่าแต่ละวันมีข้อมูลหรือไม่
station.last7DaysRainfall.forEach(data => {
    const dateKey = new Date(data.date).toISOString().split('T')[0];
    uniqueDailyData[dateKey] = parseFloat(data.rainfall); // เติมข้อมูลน้ำฝนตามวันที่
});

// เติมค่าด้วย 0 สำหรับวันที่ที่ไม่มีข้อมูล
last7Days.forEach(date => {
    if (!(date in uniqueDailyData)) {
        uniqueDailyData[date] = 0; // ถ้าไม่มีข้อมูลในวันที่นั้นให้เพิ่มเป็น 0
    }
});

// สร้าง DataPoints สำหรับกราฟ
const last7DaysDataPoints = last7Days.map((date, index) => {
    const rainfall = uniqueDailyData[date];
    // สร้างการไล่สีจากฟ้าพาสเทลอ่อนไปถึงฟ้า
    const color = `rgb(${Math.min(200 + (index * 8), 255)}, ${Math.min(225 + (index * 8), 255)}, 255)`;
    
    return {
        label: new Date(date).toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }),
        y: rainfall, // ใช้ค่าที่เก็บใน `uniqueDailyData`
        indexLabel: rainfall === 0 ? "0" : rainfall.toString(), // แสดงค่าเป็น 0 หรือค่าอื่นๆ
        indexLabelFontSize: 12,
        indexLabelPlacement: "outside",
        indexLabelOrientation: "vertical",
        color: color // กำหนดสี
    };
});

// เรียงลำดับ DataPoints ให้วันที่ล่าสุด (วันที่ 10) อยู่ขวาสุด
last7DaysDataPoints.reverse(); // การสลับลำดับ

console.log("Last 7 Days Data Points for station", station.station_code, last7DaysDataPoints);

// สร้างกราฟ
new CanvasJS.Chart(`chart7Days-${station.station_code}`, {
    theme: "light2",
    title: { text: "Weekly Rainfall" },
    axisX: { title: "Date", labelAngle: 180, labelFontSize: 12 },
    axisY: { title: "Rainfall (mm)" },
    data: [{
        type: "column",
        dataPoints: last7DaysDataPoints
    }]
}).render();


// **************************************กราฟรายเดือน*****************************************************************************************************

const monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
const totalMonthlyRainfall = station.monthlyRainfall.reduce((sum, data) => sum + data.rainfall, 0); // ผลรวมของน้ำฝนทั้งหมด
const averageMonthlyRainfall = totalMonthlyRainfall / station.monthlyRainfall.length; // ค่าเฉลี่ยของน้ำฝนทั้งหมดในเดือน
  
// สร้าง DataPoints สำหรับแต่ละเดือน
const monthlyDataPoints = monthNames.map((month, index) => {
    // ค้นหาว่ามีข้อมูลน้ำฝนสำหรับเดือนนั้นหรือไม่
    const data = station.monthlyRainfall.find(d => d.month - 1 === index);
    
    // ถ้ามีข้อมูลจะใช้ข้อมูลจาก `station.monthlyRainfall` หากไม่มีข้อมูลให้ใช้ค่า 0
    return {
        label: month,
        y: data ? data.rainfall : 0, // ใช้ 0 หากไม่มีข้อมูล
        indexLabel: data ? `${data.rainfall}` : "0", // แสดงค่าบนแท่งกราฟ หรือ 0 ถ้าไม่มีข้อมูล
        indexLabelFontSize: 10,
        indexLabelPlacement: "outside",
        indexLabelOrientation: "vertical", // ตั้งค่าตัวหนังสือให้เป็นแนวตั้ง
        color: data ? `rgb(${Math.min(200 + (data.rainfall / 15), 255)}, ${Math.min(230 + (data.rainfall / 20), 255)}, ${Math.min(255, 255 - (data.rainfall / 20))})` : "rgb(200, 230, 255)" // ไล่ระดับสีฟ้าอ่อน -> เข้ม
    };
});

// เพิ่มเส้นค่าเฉลี่ย (average) เป็นเส้นสีแดง
const averageLine = {
    type: "line", // ใช้ประเภทกราฟเป็น "line"
    showInLegend: true,
    name: "Monthly Average",
    dataPoints: monthNames.map(() => ({
        y: averageMonthlyRainfall, // ค่าเฉลี่ยของข้อมูลทุกเดือน
    })),
    color: "#FF6347", // สีเส้น
    markerSize: 0, // ปิดการแสดงสัญลักษณ์ที่จุด
    lineThickness: 2, // ความหนาของเส้น
};

new CanvasJS.Chart(`chartMonthly-${station.station_code}`, {
    theme: "light2",
    title: { text: "Monthly Rainfall" },
    axisY: { title: "Rainfall (mm)" },
    data: [
        {
            type: "column",
            dataPoints: monthlyDataPoints, // กราฟแท่งของน้ำฝน
        },
        averageLine // เส้นค่าเฉลี่ย
    ]
}).render();




// *****************************************************************************กราฟรายปี (แสดง label ปีเว้นปี)**************************************************
const totalYearlyRainfall = station.yearlyRainfall.reduce((sum, data) => sum + data.rainfall, 0); // ผลรวมของน้ำฝนทั้งหมด
const averageYearlyRainfall = totalYearlyRainfall / station.yearlyRainfall.length; // ค่าเฉลี่ยของน้ำฝนทั้งหมดในปี

// ฟังก์ชั่นสำหรับการคำนวณสีไล่ระดับจากฟ้าอ่อนไปฟ้าเข้ม
// ฟังก์ชั่นคำนวณสีไล่ระดับจากซ้ายไปขวา
// ฟังก์ชั่นคำนวณสีไล่ระดับจากฟ้าอ่อนไปฟ้าเข้ม
function getGradientColor(index, totalItems) {
    const ratio = index / totalItems; // คำนวณสัดส่วนของตำแหน่งของแต่ละปีในกราฟ

    // คำนวณสี RGB ในโทนสีฟ้า (จากฟ้าอ่อนไปฟ้าเข้ม)
    const r = Math.floor(120 + ratio * 55); // สีแดงจะค่อยๆ เพิ่มขึ้น (ทำให้โทนสีฟ้าค่อยๆ เพิ่มความเข้ม)
    const g = Math.floor(230 + ratio * 15); // สีเขียวจะเพิ่มขึ้นเล็กน้อย
    const b = Math.floor(255 - ratio * 80); // สีน้ำเงินจะเพิ่มขึ้นตามตำแหน่ง ทำให้สีเข้มขึ้นจากซ้ายไปขวา

    return `rgb(${r}, ${g}, ${b})`; // คืนค่ารหัสสี RGB
}

// สร้าง DataPoints สำหรับกราฟรายปี โดยไล่ระดับสีจากฟ้าอ่อนไปฟ้าเข้ม
const yearlyDataPoints = station.yearlyRainfall.map((data, index) => {
    // คำนวณสีไล่ระดับจากตำแหน่งของแท่งในกราฟ
    const color = getGradientColor(index, station.yearlyRainfall.length);

    return {
        label: data.year.toString(),
        y: data.rainfall,
        indexLabel: `${data.rainfall}`, // แสดงค่าบนแท่งกราฟ
        indexLabelFontSize: 10,
        indexLabelPlacement: "outside",
        color: color // ใช้สีที่คำนวณจากการไล่ระดับ
    };
});

// เพิ่มเส้นค่าเฉลี่ย (average) เป็นเส้นสีแดง
const averageYearlyLine = {
    type: "line", // ใช้ประเภทกราฟเป็น "line"
    showInLegend: true,
    name: "Yearly Average",
    dataPoints: station.yearlyRainfall.map(() => ({
        y: averageYearlyRainfall, // ค่าเฉลี่ยของข้อมูลทุกปี
    })),
    color: "#FF6347", // สีเส้น
    markerSize: 0, // ปิดการแสดงสัญลักษณ์ที่จุด
    lineThickness: 2, // ความหนาของเส้น
};

new CanvasJS.Chart(`chartYearly-${station.station_code}`, {
    theme: "light2",
    title: { text: "Yearly Rainfall" },
    axisY: { title: "Rainfall (mm)" },
    data: [
        {
            type: "column",
            dataPoints: yearlyDataPoints, // กราฟแท่งของน้ำฝน
            indexLabelOrientation: "vertical" // ทำให้ label แสดงในแนวตั้ง
        },
        averageYearlyLine // เส้นค่าเฉลี่ย
    ]
}).render();



});

</script>



<!----------------------------------------------------------------- Search & Export Modal ------------------------------------------------------------------------------------------------------>
<!-- Search & Export Modal -->
<div id="id03" class="w3-modal" style="display: none;">
  <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="width:100%; max-width: 1400px; border-radius: 12px; overflow: hidden;">
    
    <!-- Header -->
    <div class="w3-container w3-blue w3-padding">
      <span onclick="closemodal3();" class="w3-button w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      <h3 class="w3-center" style="margin: 10px 0;">Search/Export</h3>
    </div>

    <!-- Filter Section -->
    <div class="w3-container" style="padding: 15px;">
      <div class="w3-row-padding" style="margin-bottom: 15px;">
        <div class="w3-half">
          <label><b>ประเภทรายงาน (Report Type):</b></label>
          <select name="report_type" id="report_type" class="w3-select w3-border w3-round" required onchange="toggleDateInput();" style="margin-top: 5px;">
            <option value="" disabled selected>กรุณาเลือกประเภทของ Report</option>
            <option value="yearly">📅 รายปี (Yearly)</option>
            <option value="monthly">📆 รายเดือน (Monthly)</option>
            <option value="weekly">📊 รายสัปดาห์ (Weekly)</option>
            <option value="daily">📋 รายวัน (Daily)</option>
          </select>
        </div>
        <div class="w3-half" style="padding-left: 15px;">
          <label style="opacity: 0;">Search</label>
          <button onclick="search_data();" type="button" class="w3-button w3-green w3-round-large" style="width:100%; margin-top: 5px; padding: 10px;">
            🔎 Search
          </button>
        </div>
      </div>
      
      <!-- ✅ เพิ่ม Year Input สำหรับรายปี (ซ่อนไว้ตอนแรก) -->
      <div class="w3-row-padding" id="year_input_row" style="display: none; margin-bottom: 15px;">
        <div class="w3-half">
          <label><b>ปี (Year):</b></label>
          <select name="y" id="y" class="w3-select w3-border w3-round" style="margin-top: 5px;">
            <option value="0">== เลือกปี ==</option>
            <?php
                $year_now = date("Y");
                for($k=2008; $k<=$year_now; $k++){
                    echo '<option value="'.$k.'">'.$k.'</option>';
                }
            ?>
          </select>
        </div>
        <div class="w3-half" style="padding-left: 15px; padding-top: 25px;">
          <p style="color: #666; font-size: 12px; margin: 0;">📅 เลือกปีที่ต้องการดูข้อมูลรายปี</p>
        </div>
      </div>
      
      <!-- ✅ เพิ่ม Date Range Input สำหรับ Daily, Weekly และ Monthly -->
      <div class="w3-row-padding" id="date_input_row" style="display: none; margin-bottom: 15px;">
        <div class="w3-half">
          <label><b id="date_label">วันเริ่มต้น (Start Date):</b></label>
          <input type="date" id="start_date" class="w3-input w3-border w3-round" style="width: 100%; margin-top: 5px;">
        </div>
        <div class="w3-half" style="padding-left: 15px;">
          <label><b id="date_label2">วันสิ้นสุด (End Date):</b></label>
          <input type="date" id="end_date" class="w3-input w3-border w3-round" style="width: 100%; margin-top: 5px;">
        </div>
        <div class="w3-full" style="margin-top: 10px;">
          <p id="date_help" style="color: #666; font-size: 12px; margin: 0;"></p>
        </div>
      </div>
      
      <div class="w3-row-padding" style="margin-top: 15px; margin-bottom: 10px;">
        <div class="w3-container" style="text-align: center; padding: 10px;">
          <button onclick="exportTableToExcel('tblDatax', 'RainfallData')" type="button" class="w3-button w3-blue w3-round-large" style="margin-right:10px; padding: 10px 20px;">
            📁 Export Excel
          </button>
          <button onclick="createPDF();" type="button" class="w3-button w3-orange w3-round-large" style="padding: 10px 20px;">
            🖨️ Export PDF
          </button>
        </div>
      </div>

      <!-- Search Result -->
      <div id="ottxtHint" 
     class="w3-margin-top w3-padding-small w3-light-grey w3-round" 
     style="overflow-x: auto; max-height: 70vh;">
    </div>
    </div>

    <!-- Footer -->
    <div class="w3-container w3-light-grey" style="padding: 10px; border-top: 1px solid #ddd;">
      <button onclick="closemodal3();" type="button" class="w3-button w3-red w3-round-large" style="padding: 8px 20px;">Cancel</button>
    </div>
  </div>
</div>

  <!-- --------------------------------------------------------------------------Search Data------------------------------------------------------------------------------------------------------>
<script>

// ✅ ฟังก์ชันสำหรับแสดง/ซ่อน Date Input และ Year Input
function toggleDateInput() {
    const reportType = document.getElementById("report_type").value;
    const yearInputRow = document.getElementById("year_input_row");
    const dateInputRow = document.getElementById("date_input_row");
    const dateLabel = document.getElementById("date_label");
    const dateLabel2 = document.getElementById("date_label2");
    const dateHelp = document.getElementById("date_help");
    const startDate = document.getElementById("start_date");
    const endDate = document.getElementById("end_date");
    const yearSelect = document.getElementById("y");
    
    // ตรวจสอบว่ามี element หรือไม่
    if (!yearInputRow || !dateInputRow || !yearSelect) {
        console.error("ไม่พบ element ที่ต้องการ");
        return;
    }
    
    // ซ่อนทั้งหมดก่อน
    yearInputRow.style.display = 'none';
    dateInputRow.style.display = 'none';
    yearSelect.required = false;
    startDate.required = false;
    endDate.required = false;
    yearSelect.value = '0';
    startDate.value = '';
    endDate.value = '';
    
    if (reportType === 'yearly') {
        // แสดง Year Input สำหรับรายปี
        yearInputRow.style.display = 'block';
        yearSelect.required = true;
    } else if (reportType === 'daily' || reportType === 'weekly' || reportType === 'monthly') {
        // แสดง Date Range Input สำหรับรายวัน/รายสัปดาห์/รายเดือน
        dateInputRow.style.display = 'block';
        
        if (reportType === 'daily') {
            dateLabel.textContent = 'วันเริ่มต้น (Start Date):';
            dateLabel2.textContent = 'วันสิ้นสุด (End Date):';
            dateHelp.textContent = '📋 เลือกช่วงวันที่ที่ต้องการดูข้อมูลรายวัน';
            startDate.required = true;
            endDate.required = true;
        } else if (reportType === 'weekly') {
            dateLabel.textContent = 'วันเริ่มต้น (Start Date):';
            dateLabel2.textContent = 'วันสิ้นสุด (End Date):';
            dateHelp.textContent = '📊 เลือกช่วงวันที่ที่ต้องการดูข้อมูลรายสัปดาห์';
            startDate.required = true;
            endDate.required = true;
        } else if (reportType === 'monthly') {
            dateLabel.textContent = 'วันเริ่มต้น (Start Date):';
            dateLabel2.textContent = 'วันสิ้นสุด (End Date):';
            dateHelp.textContent = '📆 เลือกช่วงวันที่ที่ต้องการดูข้อมูลรายเดือน';
            startDate.required = true;
            endDate.required = true;
        }
    }
}

function search_data(){
  const reportType = document.getElementById("report_type").value;
  const y = document.getElementById("y").value;
  const startDate = document.getElementById("start_date").value;
  const endDate = document.getElementById("end_date").value;
  
  console.log("📌 Clicked Search Button. Report Type =", reportType, "Year =", y, "Start Date =", startDate, "End Date =", endDate);
  
  // ตรวจสอบตามประเภท report
  if (!reportType || reportType === '') {
    alert("กรุณาเลือกประเภทของ Report");
    return;
  }
  
  if (reportType === 'yearly') {
  if (y == "0") {
    alert("กรุณาเลือกปี");
    return;
    }
  } else if (reportType === 'daily' || reportType === 'monthly') {
    if (!startDate || !endDate) {
      alert("กรุณาเลือกวันเริ่มต้นและวันสิ้นสุด");
      return;
    }
    if (startDate > endDate) {
      alert("วันเริ่มต้นต้องไม่เกินวันสิ้นสุด");
      return;
    }
  }

  const xmlhttp = new XMLHttpRequest();
  xmlhttp.onreadystatechange = function() {
    if (this.readyState == 4) {
      console.log("📥 AJAX Done. Status:", this.status);
      if (this.status == 200) {
        document.getElementById("ottxtHint").innerHTML = this.responseText;
      } else {
        alert("❌ Error loading data");
      }
    }
  };
  
  // สร้าง URL พร้อม parameters
  let url = "Search.php?type=" + reportType;
  
  if (reportType === 'yearly') {
    url += "&y=" + y;
  } else {
    // สำหรับ daily, monthly ใช้ปีจาก start_date
    if (startDate) {
      const yearFromDate = new Date(startDate).getFullYear();
      url += "&y=" + yearFromDate;
    }
    if (startDate && endDate) {
      url += "&start_date=" + startDate + "&end_date=" + endDate;
    }
  }
  
  xmlhttp.open("GET", url, true);
  xmlhttp.send();
}




function closemodal3(){
  document.getElementById('id03').style.display = 'none';
  document.getElementById("ottxtHint").innerHTML = "";
}

function exportTableToExcel(tableID, filename = 'excel_data'){
  const tableSelect = document.getElementById(tableID);
  const dataType = 'application/vnd.ms-excel';
  const tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
  const downloadLink = document.createElement("a");
  document.body.appendChild(downloadLink);

  if(navigator.msSaveOrOpenBlob){
    const blob = new Blob(['\ufeff', tableHTML], { type: dataType });
    navigator.msSaveOrOpenBlob(blob, filename + '.xls');
  } else {
    downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
    downloadLink.download = filename + '.xls';
    downloadLink.click();
  }
}

function createPDF() {
  const table = document.getElementById('tblDatax');
  if (!table) {
    alert("ไม่พบข้อมูลตารางเพื่อพิมพ์ PDF");
    return;
  }
  const sTable = table.outerHTML;
  const style = `
    <style>
      @import url('https://fonts.googleapis.com/css2?family=Kanit&display=swap');
      body { font-family: 'Kanit', sans-serif; margin: 20px; }
      table { width: 100%; font-size: 16px; border-collapse: collapse; }
      th, td { border: 1px solid #666; padding: 6px; text-align: center; }
      h1 { text-align: center; font-size: 22px; margin-bottom: 20px; }
    </style>
  `;
  const win = window.open('', '', 'height=700,width=1200');
  win.document.write('<html><head><title>Rainfall Report</title>' + style + '</head><body>');
  win.document.write('<h1>Rainfall Report</h1>');
  win.document.write(sTable);
  win.document.write('</body></html>');
  win.document.close();
  win.print();
}


</script>




<!-- --------------------------------------------------------------------------Pop up 10 min on map------------------------------------------------------------------------------------------------------>
<script type="text/javascript">
function showRainfallChart(stationCode, stationName) {
    fetch(`get_10min_data.php?station_code=${stationCode}`)
        .then(response => response.json())
        .then(data => {
            if (!Array.isArray(data) || data.length === 0) {
                alert("ไม่มีข้อมูล 10 นาที");
                return;
            }

            const container = document.getElementById("popup-chart");
            container.innerHTML = "";

            // สร้าง div กราฟใหม่
            const chartDiv = document.createElement("div");
            chartDiv.id = "popup-chart-canvas";
            chartDiv.style.width = "200%";
            chartDiv.style.height = "100%";
            container.appendChild(chartDiv);

            // ✅ สร้าง dataPoints พร้อม toolTipContent (แบบ plain text)
            const dataPoints = data.map(row => {
                const dateStr = row.datetime || row.time || row.date || '';
                let displayDate = '';
                
                if (row.datetime) {
                    try {
                        const date = new Date(row.datetime);
                        if (!isNaN(date.getTime())) {
                            const months = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 
                                           'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
                            displayDate = `${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear() + 543}`;
                        }
                    } catch (err) {
                        displayDate = row.time || row.date || '';
                    }
                } else {
                    displayDate = row.time || row.date || '';
                }
                
                const rainfall = parseFloat(row.rainfall ?? row.measure ?? 0);
                const accumulated = parseFloat(row.accumulated ?? 0);
                
                // ✅ สร้าง tooltip text (ใช้ \n แทน <br/>)
                let tooltipText = `${displayDate}\n\n`;
                
                if (range === '24h' || range === 'today' || range === 'yesterday') {
                    tooltipText += `ปริมาณฝนรายชั่วโมง: ${rainfall.toFixed(2)}มม.\n`;
                } else {
                    tooltipText += `ปริมาณฝนรายวัน: ${rainfall.toFixed(2)}มม.\n`;
                }
                
                if (accumulated > 0) {
                    tooltipText += `\nปริมาณฝนสะสม${rangeText}: ${accumulated.toFixed(2)}มม.`;
                }
                
                return {
                    label: row.time || row.date || '',
                    y: rainfall,
                    accumulated: accumulated,
                    datetime: row.datetime || '',
                    toolTipContent: tooltipText
                };
            });

            const chart = new CanvasJS.Chart("popup-chart-canvas", {
                animationEnabled: true,
                theme: "light2",
                title: {
                    text: `🌧️ Rainfall (10 Minutes) - ${stationName}`,
                    fontSize: 24,
                    fontWeight: "bold",
                    padding: 10
                },
                axisX: {
                    title: "Time",
                    labelAngle: -45,
                    labelFontSize: 12,
                    interval: Math.ceil(dataPoints.length / 12),
                    intervalType: "number"
                },
                axisY: {
                    title: "Rainfall (mm)",
                    labelFontSize: 12
                },
                data: [{
                    type: "line",
                    lineColor: "#007acc",
                    markerColor: "#007acc",
                    markerSize: 4,
                    dataPoints: dataPoints
                }]
            });

            chart.render();
            document.getElementById("popup-modal").style.display = "block";
        })
        .catch(error => {
            console.error("เกิดข้อผิดพลาด:", error);
            alert("ไม่สามารถโหลดข้อมูลได้");
        });
}


</script>

<!------------------------------------------------------------------------ Popup Modal --------------------------------------------------------------------------------------->
<div id="popup-modal" class="w3-modal" style="display:none; z-index: 9999;">
  <div class="w3-modal-content w3-card-4" style="width: 90vw; max-width: 600px; height: 45vh; padding: 20px; border-radius: 10px; overflow-y: auto;">
    <span onclick="document.getElementById('popup-modal').style.display='none'" 
          class="w3-button w3-red w3-display-topright">&times;</span>
          <div id="popup-chart" style="width: 100%; height: 100%;"></div>

  </div>
</div>




<!-- Bootstrap JS Bundle (รวม Popper) -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
    <!-- Load jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <!-- Load Bootstrap -->
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <!-- 🚀 Modal Real Time - วางที่นี่! นอกทุก div เพื่อป้องกัน z-index stacking -->
    <!-- ✅ Modal กราฟฝน Real Time 10 นาที -->
    <div id="realTimeModal" class="w3-modal" style="display: none; z-index: 10003; position: fixed;">
    <div class="w3-modal-content" style="width: 95vw; max-width: 1200px; max-height: 97vh; border-radius: 12px; overflow: hidden; z-index: 10004; position: relative;">
        
        <!-- 🔵 แถบหัว modal แบบไล่สีฟ้าอ่อน -->
        <div class="w3-container w3-padding"
             style="
                background: linear-gradient(135deg, #b3e5fc 0%, #81d4fa 50%, #4fc3f7 100%);
                color: #004d6f;
             ">
             
            <span onclick="closeRealTimeModal();" 
                class="w3-button w3-hover-red w3-display-topright" 
                style="font-size: 28px; color:rgb(0, 1, 1); font-weight: bold;">
                &times;
            </span>
            
            <h3 class="w3-center" id="modalTitle" style="margin: 10px 0; color:#004d6f;">
                กราฟปริมาณน้ำฝนน้ำฝน (Real Time Rainfall Data)
            </h3>
        </div>

            
            <div class="w3-container" style="padding: 15px;">
                <!-- ✅ Controls -->
                <div class="w3-row-padding" style="margin-bottom: 15px;">
                    <div class="w3-third">
                        <label><b>ช่วงเวลา (Time Range):</b></label>
                        <select id="timeRange" class="w3-select w3-border w3-round" style="margin-top: 5px;" onchange="toggleDateInputs();">
                            <option value="24h">ฝน 24 ชั่วโมง</option>
                            <option value="today">ฝนวันนี้</option>
                            <option value="yesterday">ฝนวานนี้</option>
                            <option value="3d">ฝน 3 วัน</option>
                            <option value="5d">ฝน 5 วัน</option>
                            <option value="7d">ฝน 7 วัน</option>
                            <option value="15d">ฝน 15 วัน</option>
                            <option value="monthly">ฝนรายเดือน</option>
                            <option value="yearly">ฝนรายปี</option>
                        </select>
                    </div>
                    <div class="w3-third">
                        <label><b>สถานี (Station):</b></label>
                        <select id="selectedStation" class="w3-select w3-border w3-round" style="margin-top: 5px;">
                            <option value="">== เลือกสถานี ==</option>
                            <?php
                            if (!empty($allStations)) {
                                foreach ($allStations as $station) {
                                    echo '<option value="' . htmlspecialchars($station['station_code']) . '">' . 
                                         htmlspecialchars($station['station_name']) . ' (' . 
                                         htmlspecialchars($station['station_code']) . ')</option>';
                                }
                            } else {
                                echo '<option value="">ไม่มีข้อมูลสถานี</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="w3-third" style="padding-top: 25px;">
                        <button onclick="loadRealTimeChart();" class="w3-button w3-blue w3-round-large" style="width: 100%;">
                            แสดง (Show)
                        </button>
                    </div>
                </div>
                
                <!-- ✅ Input Fields สำหรับเลือกวันที่ (แสดงเมื่อเลือก yesterday, 3d, 5d, 7d, 15d) -->
                <div class="w3-row-padding" id="dateInputRow" style="margin-bottom: 15px; display: none;">
                    <div class="w3-half">
                        <label><b>วันที่เริ่มต้น (Start Date):</b></label>
                        <input type="date" id="realtime_start_date" class="w3-input w3-border w3-round" style="width: 100%; margin-top: 5px;">
                    </div>
                    <div class="w3-half" style="padding-left: 15px;">
                        <label><b>วันที่สิ้นสุด (End Date):</b></label>
                        <input type="date" id="realtime_end_date" class="w3-input w3-border w3-round" style="width: 100%; margin-top: 5px;">
                    </div>
                </div>
                
                <!-- ✅ Dropdown เดือนและปี (แสดงเมื่อเลือก monthly หรือ yearly) -->
                <div class="w3-row-padding" id="dateDropdownRow" style="margin-bottom: 15px; display: none;">
                    <div class="w3-third" id="monthSelectContainer">
                        <label><b>เดือน:</b></label>
                        <select id="monthSelect" class="w3-select w3-border w3-round" style="margin-top: 5px;">
                            <option value="">== เลือกเดือน ==</option>
                            <option value="1">มกราคม</option>
                            <option value="2">กุมภาพันธ์</option>
                            <option value="3">มีนาคม</option>
                            <option value="4">เมษายน</option>
                            <option value="5">พฤษภาคม</option>
                            <option value="6">มิถุนายน</option>
                            <option value="7">กรกฎาคม</option>
                            <option value="8">สิงหาคม</option>
                            <option value="9">กันยายน</option>
                            <option value="10">ตุลาคม</option>
                            <option value="11">พฤศจิกายน</option>
                            <option value="12">ธันวาคม</option>
                        </select>
                    </div>
                    <div class="w3-third">
                        <label><b>ปี:</b></label>
                        <select id="yearSelect" class="w3-select w3-border w3-round" style="margin-top: 5px;">
                            <option value="">== เลือกปี ==</option>
                            <?php
                            $year_now = date("Y");
                            for ($y = 2008; $y <= $year_now; $y++) {
                                $selected = ($y == $year_now) ? ' selected' : '';
                                echo '<option value="'.$y.'"'.$selected.'>'.$y.'</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="w3-third" id="dateDropdownHint" style="padding-top: 25px;">
                        <p style="color: #666; font-size: 12px; margin: 0;">📅 เลือกเดือนและปีที่ต้องการดูข้อมูล</p>
                    </div>
                </div>
                
                <!-- ✅ Main Chart -->
                <div id="mainChartContainer" style="height: 320px; width: 100%; margin-bottom: 8px; padding-bottom: 40px;"></div>
                
                <!-- ✅ Overview Chart -->
                <div id="overviewChartContainer" style="height: 220px; width: 100%; margin-bottom: 8px; padding-bottom: 35px;"></div>
                
                <!-- ✅ Legend -->
                <div style="text-align: center; margin-top: 8px;">
                    <span style="display: inline-block; margin: 0 10px;">
                        <span style="display: inline-block; width: 15px; height: 15px; background-color:rgba(175, 238, 238, 0.6); border-radius: 50%; margin-right: 5px;"></span>
                        ปริมาณฝนรายชั่วโมง
                    </span>
                </div>
                
                <!-- ✅ Instructions -->
                <div style="text-align: center; margin-top: 6px; color: #666; font-size: 11px;">
                    *สามารถซูมกราฟได้ โดยคลิกเมาส์ซ้ายค้างลากคลุมบนกราฟในช่วงเวลาที่ต้องการซูม
                </div>
            </div>
        </div>
    </div>
    
</body>
</html>



<!-- add data -->
<div id="id02" class="w3-modal" style="display:none;">
  <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="width: 90vw; max-width: 750px; border-radius: 12px; overflow: hidden;">

    <div class="w3-container w3-blue-grey">
      <span onclick="closemodal2();" class="w3-button w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      <h3 class="w3-center" style="padding: 15px 0;">Add Rainfall Data</h3>
    </div>

    <div class="w3-container" style="padding: 20px; background-color: #f9f9f9;">
      <div class="w3-row-padding w3-margin-bottom">
        <div class="w3-half">
          <label><b>🌧️ Rainfall (mm):</b></label>
          <input class="w3-input w3-border w3-round" type="number" name="measure" id="measure" required>
        </div>
        <div class="w3-half">
          <label><b>📅 Date:</b></label>
          <input class="w3-input w3-border w3-round" type="datetime-local" name="datein" id="datein">
        </div>
      </div>

      <div class="w3-row-padding w3-margin-bottom">
        <div class="w3-half">
          <label><b>📍 Location:</b></label>
          <select class="w3-select w3-border w3-round" name="place" id="place" required>
            <option value="">======= Select Station =======</option>
            <?php
              $strSQL_station = "SELECT * FROM basestation WHERE status = '1'";
              $objQuery_station = $mysqli->query($strSQL_station);
              while($objResult_station = mysqli_fetch_array($objQuery_station,MYSQLI_ASSOC)){
                echo '<option value="'.$objResult_station["station_code"].'">'.$objResult_station["station_name"].'</option>';
              }
            ?>
          </select>
        </div>
      </div>

      <div class="w3-row-padding w3-margin-top">
        <button onclick="add_data();" type="button" class="w3-button w3-block w3-round w3-green w3-hover-dark-green">
           Submit
        </button>
      </div>
    </div>

    <div class="w3-container w3-light-grey w3-padding w3-border-top">
      <button onclick="closemodal2();" type="button" class="w3-button w3-red w3-round"> Cancel</button>
    </div>

  </div>
</div>

<!-- add data -->

<script type="text/javascript">

   
  function add_data() {
         
        var measure = document.getElementById('measure').value;
        var datein = document.getElementById('datein').value;
        var place = document.getElementById('place').value;

        if(!measure || !datein || !place){
           alert("กรุณาใส่ข้อมูลให้ครบ");
           return;
        }
       
        var xmlhttp = new XMLHttpRequest();
        xmlhttp.onreadystatechange = function() {
          if (this.readyState == 4 && this.status == 200) {

            if(this.responseText == 1){
               alert("บันทึกสำเร็จ");
               window.location.reload();
            }else{
               alert("บันทึกผิดพลาด");
            } 
          }
        };
        xmlhttp.open("GET","add_new_data.php?measure="+measure+"&datein="+datein+"&place="+place,true);
        xmlhttp.send();
  }

  function closemodal2(){
     document.getElementById('id02').style.display='none';
     document.getElementById('measure').value = "";
     document.getElementById('datein').value = "";
     document.getElementById('place').value = "";
  }
</script>


<!--------------------------------------------------------------------------------------------------------------------------------------------------------------------!

------Add Station Modal -->
<div id="add_station" class="w3-modal" style="display:none;">
  <div class="w3-modal-content w3-card-4 w3-animate-zoom" 
       style="width: 90vw; max-width: 500px; border-radius: 16px; overflow: hidden; 
              background: linear-gradient(to bottom right, #e0f7fa, #b2ebf2); 
              box-shadow: 0 10px 25px rgba(0,0,0,0.2);">

    <div class="w3-container" style="background: linear-gradient(to right, #81d4fa, #4fc3f7); color: white;">
      <span onclick="closeaddstation();" 
            class="w3-button w3-hover-red w3-display-topright" 
            title="Close Modal" style="font-size: 24px;">&times;</span>
      <h3 class="w3-center" style="padding: 15px 0; font-weight: bold;">
        Add New Station
      </h3>
    </div>

    <div class="w3-container" style="padding: 24px;">
      <div class="w3-row-padding w3-margin-bottom">
        <label><b>ชื่อสถานี (Station Name):</b></label>
        <input class="w3-input w3-border w3-round-large" type="text" id="station_name" required>
      </div>

      <div class="w3-row-padding w3-margin-bottom">
        <div class="w3-half">
          <label><b>ละติจูด (Latitude):</b></label>
          <input class="w3-input w3-border w3-round-large" type="number" step="any" id="station_lat" required>
        </div>
        <div class="w3-half">
          <label><b>ลองจิจูด (Longitude):</b></label>
          <input class="w3-input w3-border w3-round-large" type="number" step="any" id="station_long" required>
        </div>
      </div>

      <div class="w3-row-padding w3-margin-bottom">
        <label><b>วันที่บันทึก (Date Record):</b></label>
        <input class="w3-input w3-border w3-round-large" type="datetime-local" id="station_date" required>
      </div>

      
      <div class="w3-row-padding" style="display: flex; justify-content: space-between; gap: 10px;">
        <button onclick="submit_station();" 
                type="button" 
                class="w3-button w3-green w3-round-large" 
                style="flex: 1; font-weight: bold;">
          ✅ Add Station
        </button>
        <button onclick="closeaddstation();" 
                type="button" 
                class="w3-button w3-red w3-round-large" 
                style="flex: 1;">
          ❌ Cancel
        </button>
      </div>
    </div>



<script>
  function openaddstation() {
    document.getElementById('add_station').style.display = 'block';
  }

  function closeaddstation() {
    document.getElementById('add_station').style.display = 'none';
    document.getElementById('station_name').value = "";
    document.getElementById('station_lat').value = "";
    document.getElementById('station_long').value = "";
    
  }

  function submit_station() {
  const name = document.getElementById('station_name').value.trim();
  const lat = document.getElementById('station_lat').value;
  const lng = document.getElementById('station_long').value;
  const date_record = document.getElementById('station_date').value;

  if (!name || !lat || !lng || !date_record) {
    alert("กรุณากรอกข้อมูลให้ครบ");
    return;
  }

  const xhr = new XMLHttpRequest();
  xhr.open("GET", `add_station.php?name=${encodeURIComponent(name)}&lat=${lat}&long=${lng}&date_record=${encodeURIComponent(date_record)}`, true);
  xhr.onload = function () {
    console.log("Response:", xhr.responseText); // debug เพิ่มเติม
    if (xhr.status === 200 && xhr.responseText.trim() === "1") {
      alert("เพิ่มสถานีสำเร็จ");
      window.location.reload();
    } else {
      alert("ไม่สามารถเพิ่มสถานีได้");
    }
  };
  xhr.send();
}
</script>



<?php
// เปิดแสดงข้อผิดพลาดสำหรับการพัฒนา (ปิดใน Production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// เชื่อมต่อฐานข้อมูล
require_once("connect.php");
if ($mysqli->connect_error) {
    die("Database connection failed: " . $mysqli->connect_error);
}

// ดึงข้อมูลสถานีทั้งหมดจากฐานข้อมูล
$query_stations = $mysqli->prepare("SELECT station_code, station_name FROM basestation");
$query_stations->execute();
$stations = $query_stations->get_result()->fetch_all(MYSQLI_ASSOC);
// เก็บรายการสถานีทั้งหมดไว้สำหรับใช้ใน modal (ไม่ให้ตัวแปร $stations ถูกเขียนทับต่อมา)
$allStations = $stations;

// เตรียมข้อมูลสำหรับทุกสถานี
$stationData = [];

foreach ($stations as $station) {
    $station_code = $station['station_code'];
    $station_name = $station['station_name'];

    // ดึงข้อมูล Rainfall Data สำหรับแต่ละสถานี
    $query = $mysqli->prepare("SELECT date_record, measure FROM rainfalldata WHERE location = ?");
    $query->bind_param("s", $station_code);
    $query->execute();
    $result = $query->get_result();

    $array_year_month_day_measure = [];
    while ($row = $result->fetch_assoc()) {
        $date_temp = date_create($row["date_record"]);
        $year = date_format($date_temp, "Y");
        $month = date_format($date_temp, "m");
        $day = date_format($date_temp, "d");
        $array_year_month_day_measure[$year][(int)$month][(int)$day] = $row["measure"];
    }

    // ดึงข้อมูลสำหรับกราฟ 7 วันล่าสุด
    $endDate = date('Y-m-d');
    $startDate = date('Y-m-d', strtotime('-6 days'));
    $last7DaysRainfallData = [];
    
    $query = $mysqli->prepare("
    SELECT date_record, measure
    FROM rainfalldata
    WHERE location = ? 
    AND date_record BETWEEN ? AND ?
    AND no IN (
        SELECT MAX(no)
        FROM rainfalldata
        WHERE location = ?
        AND date_record BETWEEN ? AND ?
        GROUP BY date_record
    )
    ORDER BY date_record ASC
");

$query->bind_param("ssssss", $station_code, $startDate, $endDate, $station_code, $startDate, $endDate);
$query->execute();
$result = $query->get_result();

while ($row = $result->fetch_assoc()) {
    $last7DaysRainfallData[] = [
        "date" => $row["date_record"],
        "rainfall" => $row["measure"]
    ];
}

    

    // ดึงข้อมูลรายเดือน
    $currentYear = date('Y');
    $monthlyRainfallData = [];
    if (isset($array_year_month_day_measure[$currentYear])) {
        foreach ($array_year_month_day_measure[$currentYear] as $month => $measures) {
            $monthlyRainfallData[] = [
                "month" => (int)$month,
                "rainfall" => round(array_sum($measures), 2)
            ];
        }
    }

    // ดึงข้อมูลรายปีและเรียงปีจากน้อยไปมาก
    $yearlyRainfallData = [];
    foreach ($array_year_month_day_measure as $year => $months) {
        $totalYearlyRainfall = array_sum(array_map('array_sum', $months));
        $yearlyRainfallData[] = [
            "year" => (int)$year,
            "rainfall" => round($totalYearlyRainfall, 2)
        ];
    }
    usort($yearlyRainfallData, fn($a, $b) => $a['year'] <=> $b['year']);

    $stationData[] = [
        "station_code" => $station_code,
        "station_name" => $station_name,
        "last7DaysRainfall" => $last7DaysRainfallData,
        "monthlyRainfall" => $monthlyRainfallData,
        "yearlyRainfall" => $yearlyRainfallData
    ];
}


/****************************************************************************************************************************************/
// ✅ ใช้ station_code จากตาราง basestation โดยอัตโนมัติ
$station_codes = [];
$result = $mysqli->query("SELECT station_code FROM basestation");
while ($row = $result->fetch_assoc()) {
    $station_codes[] = $row['station_code'];
}

// สร้างเครื่องหมายคำถาม (?) สำหรับแต่ละสถานีใน `$station_codes`
$placeholders = implode(',', array_fill(0, count($station_codes), '?'));

// สร้าง SQL Query โดยใช้คำสั่ง IN
$query = $mysqli->prepare("
    SELECT location, 
           SUM(measure) AS total_rainfall, 
           COUNT(*) AS rain_days
    FROM rainfalldata r1
    WHERE location IN ($placeholders)
      AND MONTH(date_record) = MONTH(CURRENT_DATE()) 
      AND YEAR(date_record) = YEAR(CURRENT_DATE()) 
      AND measure > 0
      AND no = (
          SELECT MAX(no)
          FROM rainfalldata r2
          WHERE r2.location = r1.location 
            AND r2.date_record = r1.date_record
      )
    GROUP BY location
");

// สร้าง array ของพารามิเตอร์ที่ต้องการ bind
$params = $station_codes;
$types = str_repeat('s', count($params));
$query->bind_param($types, ...$params);
$query->execute();
$result = $query->get_result();

$stations = [];
while ($row = $result->fetch_assoc()) {
    $stations[] = [
        'station_code' => $row['location'],
        'totalRainfall' => $row['total_rainfall'] ?? 0,
        'rainDays' => $row['rain_days'] ?? 0,
        'totalDaysInMonth' => date('t')
    ];
}
$query->close();
$Accumulate =  json_encode($stations);
/****************************************************************ดึงข้อมูล rainfall มาเเสดงใน map ******************************************/

$MeasureDatabycode = [];
foreach ($station_codes as $location) {
    $query = "
        SELECT * 
        FROM rainfalldata 
        WHERE location = '$location' 
        AND DATE(date_record) = CURDATE() - INTERVAL 1 DAY 
        ORDER BY no DESC 
        LIMIT 1
    ";

    $result = mysqli_query($mysqli, $query);
    $row = mysqli_fetch_assoc($result);

    $measure = isset($row['measure']) ? $row['measure'] : 0; 
    $MeasureDatabycode[$location] = $measure;
}


/****************************************************************************************************************************************/
// ดึงข้อมูลจากตาราง location สำหรับแผนที่
$sql = "SELECT * FROM basestation";
$query = mysqli_query($mysqli, $sql);
if (!$query) {
    die("Error fetching location data: " . mysqli_error($mysqli));
}

$locationData = [];
while ($row = mysqli_fetch_assoc($query)) {
    if (is_numeric($row['lat']) && is_numeric($row['long'])) {
        $locationData[] = [
            'station_code' => $row['station_code'],
            'name' => $row['station_name'],
            'lat' => floatval($row['lat']),
            'long' => floatval($row['long']),
            'rainfall' => $MeasureDatabycode[$row['station_code']] ?? 0
        ];
    }
}

$locationDataJSON = json_encode($locationData, JSON_UNESCAPED_UNICODE);
if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error encoding JSON: " . json_last_error_msg());
}

$stationDataJSON = json_encode($stationData ?? [], JSON_UNESCAPED_UNICODE);
if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error encoding JSON: " . json_last_error_msg());
}
?>





<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rainfall Dashboard</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">
    <!-- CanvasJS -->
    <script src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>
    <!-- Leaflet JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
    <script type="text/javascript" src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">


    <style>
        body {
            margin: 0; height: 100vh; 
            display: flex; 
            flex-direction: column;
            font-family: Arial, sans-serif;
            background-color:rgb(44, 44, 44);
        }

        header {
            /*background:linear-gradient(to left,rgb(140, 195, 213), rgb(20, 163, 211));*/
            color: #ffffff;
            padding: 25px;
            text-align: left;
        }

        .container {
        max-width: 90%; /* เพิ่มขนาดความกว้างสูงสุดเป็น 95% ของหน้าจอ */
        margin: 20px auto; /* จัดกึ่งกลางหน้า */
        padding: 20px; /* เพิ่มพื้นที่ภายใน */
        
        }
        .container-full {
        display: flex;
        flex-direction: column;
        width: 100%;
        height: 100vh; /* เต็มความสูงหน้าจอ */
        margin: 0;
        padding: 0;
       
    }

    .row-full {
        flex: 1; /* ขยายแต่ละแถวให้เต็มที่ */
        display: flex;
        justify-content: space-between; /* จัดเนื้อหาภายในให้มีระยะ */
        align-items: center; /* จัดแนวตั้งให้อยู่กึ่งกลาง */
    }

    .station-container {
            flex: 1 1 45%; /* ให้แต่ละสถานีขยายขนาดตามพื้นที่จอ (45% ของความกว้าง) */
            margin: 10px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            background-color: white;
        }
        .highlight-blue {
        background: linear-gradient(to left, #cceeff, #0099cc);
        color: black;
        }

        .highlight-yellow {
            background: linear-gradient(to left, #ffdd66, #ffcc33);
            color: black;
        }

        .highlight-red {
            background: linear-gradient(to left, #ff9999, #cc0000);
            color: black;
        }
        .chart-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .chart-container {
            flex: 3;
            height: 300px;
            margin: 5px;
        }

        @media (max-width: 768px) {
            .chart-container {
                flex: 1 1 100%;
            }
        }

        #map {
        width: 100%;
        height: 35%;
        min-height: 250px; /* กำหนดความสูงขั้นต่ำ */
        border: 1px solid #ddd;
        border-radius: 8px;
        box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        }
                /* เทา: ไม่มีข้อมูล */
        .tooltip-gray {
            background: linear-gradient(to right, #d3d3d3, #b0b0b0);
            color: white;
        }

        /* ฟ้า: < 85 mm */
        .tooltip-blue {
            background: linear-gradient(to right, rgb(151, 219, 230), rgb(55, 173, 216));
            color: white;
        }

        /* เหลือง: 85 - 140 mm */
        .tooltip-yellow {
            background: linear-gradient(to right, rgb(249, 228, 112), rgb(250, 241, 65));
            color: black;
        }

        /* แดง: > 140 mm */
        .tooltip-red {
            background: linear-gradient(to right, rgb(250, 151, 151), rgb(239, 74, 74));
            color: white;
        }

        /* ปรับแต่ง Tooltip */
        .custom-tooltip {
            padding: 8px 10px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }

        .rainfall-widget {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 20px auto;
        }

        .semi-circle {
            width: 100%;
            height: 100%;
            background: conic-gradient(rgb(117, 223, 219) var(--progress-angle),#e0f7fa 0);
            border-radius: 50%;
        }

        .rain-days {
            position: absolute;
            bottom: 20px;
            left: 10px;
            width: 40px;
            height: 40px;
            background:rgb(79, 179, 225);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }

        .total-days {
            position: absolute;
            bottom: 20px;
            right: 10px;
            width: 40px;
            height: 40px;
            background: #38bdf8;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }

        .rainfall-center {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }

        .rainfall-center svg {
            width: 80px;
            height: 60px;
            fill: #38bdf8;
        }

        .rainfall-center span {
            position: absolute;
            top: 150%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 18px;
            font-weight: bold;
            color: #000;
        }

        .mtd-label {
            margin-top: 10px;
            font-size: 20px;
            font-weight: bold;
            color: #4a5568;
        }
                .rain-emoji {
            margin-top: 10px;
            font-size: 24px;
            display: flex;
            align-items: center;
            animation: rain-animation 1.5s infinite;
        }

        .rain-drops {
            margin-left: 8px;
            animation: drop-animation 1s infinite;
        }

        @keyframes rain-animation {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(5px);
            }
        }

        @keyframes drop-animation {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        /* ทำให้แผนที่และ section เต็มความกว้าง */
        #map-section {
        width: 100%;
        margin: 0 auto;
        padding: 0;
        }

        #map-container {
        width: 100%;
        height: 700px;
        position: relative;
        }

        #map {
        width: 100%;
        height: 100%;
        border-radius: 10px;
        z-index: 0 !important; /* ✅ ทำให้แผนที่อยู่ล่างสุด */    
        }

        /* ปรับแถบวันที่ */
        .date-bar {
        text-align: center;
        padding: 20px;
        background: linear-gradient(to right, #6ec1e4, #2980b9);
        color: white;
        border-radius: 10px;
        margin: 10px auto;
        }

        .station-dashboard {
        display: flex;
        flex-direction: column;
        gap: 20px;
        margin-top: 120px; /* ✅ เว้นห่างจาก legend */
        z-index: 1;
        position: relative;
        }
            .map-legend {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-top: 20px;
        gap: 15px;
        flex-wrap: wrap;
        padding: 15px;
        border-radius: 12px;
        background: rgb(39, 39, 40);
        z-index: 2;
        position: relative;
        }

        .map-legend .legend-item {
            padding: 15px 20px;
            border-radius: 10px;
            font-weight: bold;
            font-size: 18px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        /* ปรับ sidebar ให้ลอยและซ้อนบน content ได้ */
        .sidebar {
        height: 100vh;
        width: 300px;
        position: fixed;
        top: 0;
        right: -300px;
        background-color: #f4f4f4;
        overflow-x: hidden;
        transition: right 0.3s ease;
        z-index: 10001 !important; /* ✅ สูงกว่าปุ่ม (9999) เพื่อให้ sidebar อยู่ด้านหน้า */
        padding-top: 60px;
        box-shadow: -2px 0 5px rgba(0, 0, 0, 0.2);
        }


        .sidebar a {
        padding: 15px 25px;
        text-decoration: none;
        font-size: 20px;
        color: #111;
        display: block;
        transition: 0.3s;
        }

        .sidebar a:hover {
        background-color: #ddd;
        }

        .sidebar .closebtn {
        position: absolute;
        top: 15px;
        right: 25px;
        font-size: 30px;
        cursor: pointer;
        }
        
        /* ✅ CSS สำหรับ Admin Dropdown */
        .sidebar a.admin-parent {
            background-color: #d0d0d0;
            font-weight: bold;
            cursor: pointer;
            position: relative;
        }

        .sidebar a.admin-parent:hover {
            background-color: #c0c0c0;
        }

        .sidebar #admin-submenu {
            background-color: #e8e8e8;
            padding-left: 30px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .sidebar #admin-submenu a {
            padding: 12px 25px;
            font-size: 16px;
            color: #333;
            display: block;
            border-left: 3px solid #1cccef;
            text-decoration: none;
            transition: 0.3s;
        }

        .sidebar #admin-submenu a:hover {
            background-color: #d0d0d0;
            padding-left: 35px;
        }
        
        .w3-modal-content {
        margin: auto;
        padding: 20px;
        background-color: #fff;
        border-radius: 8px;
        
        }
        #ottxtHint {
        overflow-x: auto;
        max-width: 100%;
        }
        .footer {
            text-align: center;
            padding: 15px;
            
            color: #ffffff;
            margin-top: 20px;
        }
        .w3-modal {
        z-index: 9999; /* ให้ modal อยู่หน้าสุด */
        background-color: rgba(0,0,0,0.3); /* เพิ่มพื้นหลังทึบ */
        }
        
        /* ✅ เพิ่ม CSS เฉพาะสำหรับ realTimeModal */
        #realTimeModal {
        z-index: 10003 !important;
        position: fixed !important;
        }
        
        #realTimeModal[style*="display: block"] {
        display: block !important;
        }
        
        #realTimeModal.w3-modal {
        background-color: rgba(0,0,0,0.5) !important;
        }
        
        #realTimeModal .w3-modal-content {
        z-index: 10004 !important;
        position: relative;
        margin: 1% auto;
        max-height: 97vh;
        overflow: hidden; /* ✅ ลบ scroll ออก */
        }
        
        /* ✅ ป้องกัน Leaflet map ซ้อนทับ */
        .leaflet-container {
        z-index: 0 !important;
        }
        
        .leaflet-pane {
        z-index: 0 !important;
        }
        
        .leaflet-top,
        .leaflet-bottom {
        z-index: 1 !important;
        }
        
        /* ✅ Comment หรือลบส่วนนี้ถ้าไม่ต้องการใช้แล้ว */
        /*
        #popup-chart {
        width: 100%;
        height: 100%;
        max-height: none;
        overflow: hidden;
        padding: 0;
        margin: 0;
        }
        */
        .modal {
        display: none; /* ซ่อนเริ่มต้น */
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.4); /* พื้นหลังโปร่ง */
        }

        .modal-content {
        background-color: #fefefe;
        margin: 10% auto;
        padding: 20px;
        border-radius: 10px;
        width: 300px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
        }

        .close {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
        }


    </style>
</head>
<body>
         

<header>
<div style="display: flex; align-items: center; justify-content: space-between;">
        <!-- กลุ่มซ้าย -->
        <div style="display: flex; align-items: center;">
            <img src="img\care.png" alt="Care Icon" style="height: 80px; vertical-align: middle;">
            <span style="border-left: 2px solid #4a5568; height: 80px; margin: 0 15px; display: inline-block; vertical-align: middle;"></span>
            <img src="img\hongsa.png" alt="Hongsa Icon" style="height: 70px; vertical-align: middle;">
        </div>

       
        <!-- ✅ ปุ่มเปิด Sidebar -->
        <div style="position: fixed; top: 20px; right: 20px; z-index: 10000;">
            <!-- ปุ่มเปิด Sidebar -->
                <button onclick="openSidebar()" style="
                    padding: 10px 20px;
                    font-size: 18px;
                    background-color:rgba(28, 204, 239, 0.96);
                    color: white;
                    border: none;
                    border-radius: 6px;
                    cursor: pointer;">
                    ☰ Menu
                </button>
        </div>

        </div>
</header>
            <!-- ✅ วาง sidebar ไว้หลัง header -->
                <div id="mySidebar" class="sidebar">
                <!-- ✅ ปุ่ม Rainfall Data Real Time - ไม่ต้อง login -->
                <a href="javascript:void(0);" id="btnRainfallDataRealTime" onclick="showModal('realTimeModal'); setTimeout(function(){ closeSidebar(); }, 300); return false;" style="
                    background: linear-gradient(135deg, #1e88e5 0%, #1976d2 50%, #1565c0 100%);
                    color: white !important;
                    font-weight: bold;
                    text-align: center;
                    padding: 15px 25px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    box-shadow: 0 4px 15px rgba(30, 136, 229, 0.4);
                    margin-bottom: 10px;
                    display: block;
                    text-decoration: none;
                    border-radius: 0;">
                    🌧️ Rainfall Data Real Time
                </a>
                
                    <a href="#dashboard" onclick="closeSidebar()">Dashboard</a>
                    
                    <!-- ✅ Search/Export (ย้ายออกมาจาก Admin) -->
                    <a href="javascript:void(0);" onclick="openSearchExportModal(); closeSidebar();">Search/Export</a>
                
                <!-- ✅ Admin Module พร้อม Dropdown -->
                <a href="javascript:void(0);" onclick="toggleAdminSubmenu();" class="admin-parent">
                    🔐 Admin <span id="admin-arrow" style="float: right; margin-left: 10px;">▼</span>
                </a>
                
                <!-- ✅ Dropdown Submenu ของ Admin (ซ่อนไว้ตอนแรก) -->
                <div id="admin-submenu" style="display: none;">
                    <a href="javascript:void(0);" onclick="requireLoginThen(() => showModal('id02'));">Add rainfall data</a>
                    <a href="javascript:void(0);" onclick="requireLoginThen(() => showModal('add_station'));">Add station</a>
                    <a href="javascript:void(0);" onclick="requireLoginThen(() => { window.location.href = 'Edit_admin.php'; });">Manage Data</a>
                </div>
                    
                    <a href="index.php" onclick="closeSidebar()">📄 More Information</a>
                    <a href="javascript:void(0);" onclick="closeSidebar()">Close</a>
                </div>



<script>
    function openSidebar() {
        document.getElementById("mySidebar").style.right = "0";
    }
    
    // ✅ แสดง/ซ่อน input fields และ dropdowns ตามช่วงเวลาที่เลือก
    function toggleDateInputs() {
        const timeRange = document.getElementById('timeRange');
        const dateInputRow = document.getElementById('dateInputRow');
        const dateDropdownRow = document.getElementById('dateDropdownRow');
        
        if (!timeRange) {
            console.log('⚠️ Element not found: timeRange');
            return;
        }
        
        const range = timeRange.value;
        console.log('🔄 Toggling inputs for range:', range);
        
        // ✅ แสดง input fields สำหรับวันที่ (yesterday, 3d, 5d, 7d, 15d)
        if (range === 'yesterday' || range === '3d' || range === '5d' || range === '7d' || range === '15d') {
            if (dateInputRow) {
                dateInputRow.style.display = 'block';
                console.log('✅ Showing date input row');
                
                // ✅ ตั้งค่า default dates เสมอเมื่อเปลี่ยนช่วงเวลา (ใช้ id ที่ unique สำหรับ realTimeModal)
                const startDateInput = document.getElementById('realtime_start_date');
                const endDateInput = document.getElementById('realtime_end_date');
                
                if (startDateInput && endDateInput) {
                    // ✅ เสมอที่ผู้ใช้เปลี่ยนช่วงเวลา → ให้ recalculate วันที่ใหม่
                    const today = new Date();
                    // ✅ Default: endDate = วันปัจจุบัน (วันนี้)
                    const endDate = new Date(today);
                    
                    // ✅ ตั้งค่า start date ตาม time_range (ย้อนหลังจากวันปัจจุบัน)
                    let startDate = new Date(today);
                    
                    if (range === 'yesterday') {
                        // ✅ วานนี้: เริ่มเมื่อวาน ถึงเมื่อวาน (1 วัน)
                        startDate.setDate(today.getDate() - 1);
                        endDate.setDate(today.getDate() - 1);
                    } else if (range === '3d') {
                        // ✅ 3 วัน: ย้อนหลัง 3 วันนับจากวันปัจจุบัน (รวมวันนี้ = 3 วัน)
                        startDate.setDate(today.getDate() - 2); // วันนี้ - 2 = 3 วัน (วันนี้, เมื่อวาน, 2 วันก่อน)
                    } else if (range === '5d') {
                        // ✅ 5 วัน: ย้อนหลัง 5 วันนับจากวันปัจจุบัน
                        startDate.setDate(today.getDate() - 4); // วันนี้ - 4 = 5 วัน
                    } else if (range === '7d') {
                        // ✅ 7 วัน: ย้อนหลัง 7 วันนับจากวันปัจจุบัน
                        startDate.setDate(today.getDate() - 6); // วันนี้ - 6 = 7 วัน
                    } else if (range === '15d') {
                        // ✅ 15 วัน: ย้อนหลัง 15 วันนับจากวันปัจจุบัน
                        startDate.setDate(today.getDate() - 14); // วันนี้ - 14 = 15 วัน
                    }
                    
                    // ✅ ตั้งค่า input values ใหม่ตาม time_range ที่เลือก (ใช้ local date methods เพื่อหลีกเลี่ยงปัญหา timezone)
                    const startYear = startDate.getFullYear();
                    const startMonth = String(startDate.getMonth() + 1).padStart(2, '0');
                    const startDay = String(startDate.getDate()).padStart(2, '0');
                    startDateInput.value = `${startYear}-${startMonth}-${startDay}`;
                    
                    const endYear = endDate.getFullYear();
                    const endMonth = String(endDate.getMonth() + 1).padStart(2, '0');
                    const endDay = String(endDate.getDate()).padStart(2, '0');
                    endDateInput.value = `${endYear}-${endMonth}-${endDay}`;
                    
                    console.log('✅ Set default dates for', range, ':', startDateInput.value, 'to', endDateInput.value);
                }
            } else {
                console.error('❌ dateInputRow not found!');
            }
            // ✅ ซ่อน dropdown เดือน/ปี
            if (dateDropdownRow) {
                dateDropdownRow.style.display = 'none';
            }
        } 
        // ✅ แสดง dropdown เดือน/ปี (monthly, yearly)
        else if (range === 'monthly' || range === 'yearly') {
            if (dateDropdownRow) {
                dateDropdownRow.style.display = 'block';
                console.log('✅ Showing date dropdown row');
                
                // ✅ ใส่ค่า default เพื่อไม่ให้เด้งเตือน
                const ySel = document.getElementById('yearSelect');
                const mSel = document.getElementById('monthSelect');
                
                if (ySel && !ySel.value) {
                    ySel.value = new Date().getFullYear();
                }
                
                // ✅ สำหรับ yearly: ซ่อน dropdown เดือน
                if (range === 'yearly') {
                    const monthContainer = document.getElementById('monthSelectContainer');
                    const hintDiv = document.getElementById('dateDropdownHint');
                    if (monthContainer) {
                        monthContainer.style.display = 'none';
                    }
                    if (hintDiv) {
                        hintDiv.querySelector('p').textContent = '📅 เลือกปีที่ต้องการดูข้อมูล';
                    }
                    if (mSel) {
                        mSel.value = ''; // เคลียร์ค่าเดือน
                    }
                } else if (range === 'monthly') {
                    // ✅ สำหรับ monthly: แสดง dropdown เดือน
                    const monthContainer = document.getElementById('monthSelectContainer');
                    const hintDiv = document.getElementById('dateDropdownHint');
                    if (monthContainer) {
                        monthContainer.style.display = 'block';
                    }
                    if (hintDiv) {
                        hintDiv.querySelector('p').textContent = '📅 เลือกเดือนและปีที่ต้องการดูข้อมูล';
                    }
                    if (mSel && !mSel.value) {
                        mSel.value = new Date().getMonth() + 1;
                    }
                }
            } else {
                console.error('❌ dateDropdownRow not found!');
            }
            // ✅ ซ่อน input fields วันที่
            if (dateInputRow) {
                dateInputRow.style.display = 'none';
            }
        } 
        // ✅ ซ่อนทั้งหมด (24h, today)
        else {
            if (dateInputRow) {
                dateInputRow.style.display = 'none';
                console.log('❌ Hiding date input row');
            }
            if (dateDropdownRow) {
                dateDropdownRow.style.display = 'none';
                console.log('❌ Hiding date dropdown row');
            }
        }
    }
    
    // ✅ เรียกครั้งแรกตอนเปิด modal เพื่อ set สถานะให้ถูก
    function initDateInputs() {
        // ผูก event เปลี่ยนช่วงเวลาให้ toggle ทำงาน
        const timeRangeSel = document.getElementById('timeRange');
        if (timeRangeSel && !timeRangeSel._boundToggle) {
            timeRangeSel.addEventListener('change', toggleDateInputs);
            timeRangeSel._boundToggle = true; // flag กันผูกซ้ำ
        }
        
        // ✅ ผูก event listener สำหรับ input fields วันที่ (ใช้ id ที่ unique สำหรับ realTimeModal)
        const startDateInput = document.getElementById('realtime_start_date');
        const endDateInput = document.getElementById('realtime_end_date');
        if (startDateInput && !startDateInput._boundChange) {
            startDateInput.addEventListener('change', function() {
                console.log('📅 Start date changed:', this.value);
                // ✅ ทำเครื่องหมายว่าผู้ใช้ได้แก้ไขแล้ว
                this.dataset.userModified = 'true';
                // ✅ ถ้ามีสถานีและช่วงเวลาที่ต้องใช้วันที่แล้ว ให้โหลดกราฟอัตโนมัติ
                const station = document.getElementById('selectedStation')?.value;
                const range = document.getElementById('timeRange')?.value;
                const startDate = document.getElementById('realtime_start_date')?.value || '';
                const endDate = document.getElementById('realtime_end_date')?.value || '';
                if (station && startDate && endDate) {
                    console.log('🔄 Auto-reloading chart after start date change...');
                    loadRealTimeChart();
                }
            });
            startDateInput._boundChange = true;
        }
        if (endDateInput && !endDateInput._boundChange) {
            endDateInput.addEventListener('change', function() {
                console.log('📅 End date changed:', this.value);
                // ✅ ทำเครื่องหมายว่าผู้ใช้ได้แก้ไขแล้ว
                this.dataset.userModified = 'true';
                // ✅ ถ้ามีสถานีและช่วงเวลาที่ต้องใช้วันที่แล้ว ให้โหลดกราฟอัตโนมัติ
                const station = document.getElementById('selectedStation')?.value;
                const range = document.getElementById('timeRange')?.value;
                const startDate = document.getElementById('realtime_start_date')?.value || '';
                const endDate = document.getElementById('realtime_end_date')?.value || '';
                if (station && startDate && endDate) {
                    console.log('🔄 Auto-reloading chart after end date change...');
                    loadRealTimeChart();
                }
            });
            endDateInput._boundChange = true;
        }
        
        // ✅ ผูก event listener สำหรับ dropdown เดือนและปี
        const monthSelect = document.getElementById('monthSelect');
        const yearSelect = document.getElementById('yearSelect');
        if (monthSelect && !monthSelect._boundChange) {
            monthSelect.addEventListener('change', function() {
                console.log('📅 Month changed:', this.value);
                const station = document.getElementById('selectedStation')?.value;
                const range = document.getElementById('timeRange')?.value;
                const month = document.getElementById('monthSelect')?.value || '';
                const year = document.getElementById('yearSelect')?.value || '';
                if (station && range === 'monthly' && month && year) {
                    console.log('🔄 Auto-reloading chart after month change...');
                    loadRealTimeChart();
                }
            });
            monthSelect._boundChange = true;
        }
        if (yearSelect && !yearSelect._boundChange) {
            yearSelect.addEventListener('change', function() {
                console.log('📅 Year changed:', this.value);
                const station = document.getElementById('selectedStation')?.value;
                const range = document.getElementById('timeRange')?.value;
                const month = document.getElementById('monthSelect')?.value || '';
                const year = document.getElementById('yearSelect')?.value || '';
                if (station && (range === 'monthly' || range === 'yearly')) {
                    if (range === 'monthly' && month && year) {
                        console.log('🔄 Auto-reloading chart after year change (monthly)...');
                        loadRealTimeChart();
                    } else if (range === 'yearly' && year) {
                        console.log('🔄 Auto-reloading chart after year change (yearly)...');
                        loadRealTimeChart();
                    }
                }
            });
            yearSelect._boundChange = true;
        }
        
        // แสดง/ซ่อนตามค่าปัจจุบัน
        toggleDateInputs();
    }
                    
                            // ปิด modal Real Time
    function closeRealTimeModal(){
        const modal = document.getElementById('realTimeModal');
        if(modal) {
            modal.style.display = 'none';
            // ✅ Reset body overflow เพื่อให้สามารถ scroll ได้อีกครั้ง
            document.body.style.overflow = '';
            console.log('✅ Real Time Modal closed, body scroll restored');
        }
    }

    // โหลดกราฟ Real Time (เรียกข้อมูลจาก get_10min_data.php)
    function loadRealTimeChart(){
        const station = document.getElementById('selectedStation').value;
        const range = document.getElementById('timeRange').value;
        // ✅ ใช้ id ที่ unique สำหรับ realTimeModal เพื่อหลีกเลี่ยง duplicate IDs
        let startDate = document.getElementById('realtime_start_date')?.value || '';
        let endDate = document.getElementById('realtime_end_date')?.value || '';
        const month = document.getElementById('monthSelect')?.value || '';
        const year = document.getElementById('yearSelect')?.value || '';

        if(!station){
            alert('กรุณาเลือกสถานีก่อน');
            return;
        }

        // ✅ ตรวจสอบความถูกต้องของวันที่
        if (startDate && endDate && startDate > endDate) {
            alert('วันเริ่มต้นต้องไม่เกินวันสิ้นสุด');
            return;
        }

        // ✅ ถ้า range เป็น 3d, 5d, 7d, 15d หรือ yesterday และ user ไม่ได้เลือกวันที่
        // → ให้ตั้งค่า default dates อัตโนมัติ (ย้อนหลังตามจำนวนวัน)
        if (range === 'yesterday' || range === '3d' || range === '5d' || range === '7d' || range === '15d') {
            if (!startDate || !endDate) {
                // ✅ ตั้งค่า default dates อัตโนมัติ
                const startDateInput = document.getElementById('realtime_start_date');
                const endDateInput = document.getElementById('realtime_end_date');
                
                if (startDateInput && endDateInput) {
                    const today = new Date();
                    // ✅ Default: endDate = วันปัจจุบัน (วันนี้)
                    let calcEndDate = new Date(today);
                    
                    // ✅ ตั้งค่า start date ตาม time_range (ย้อนหลังจากวันปัจจุบัน)
                    let calcStartDate = new Date(today);
                    
                    if (range === 'yesterday') {
                        // ✅ วานนี้: เริ่มเมื่อวาน ถึงเมื่อวาน (1 วัน)
                        calcStartDate.setDate(today.getDate() - 1);
                        calcEndDate.setDate(today.getDate() - 1);
                    } else if (range === '3d') {
                        // ✅ 3 วัน: ย้อนหลัง 3 วันนับจากวันปัจจุบัน (รวมวันนี้ = 3 วัน)
                        calcStartDate.setDate(today.getDate() - 2); // วันนี้ - 2 = 3 วัน (วันนี้, เมื่อวาน, 2 วันก่อน)
                    } else if (range === '5d') {
                        // ✅ 5 วัน: ย้อนหลัง 5 วันนับจากวันปัจจุบัน
                        calcStartDate.setDate(today.getDate() - 4); // วันนี้ - 4 = 5 วัน
                    } else if (range === '7d') {
                        // ✅ 7 วัน: ย้อนหลัง 7 วันนับจากวันปัจจุบัน
                        calcStartDate.setDate(today.getDate() - 6); // วันนี้ - 6 = 7 วัน
                    } else if (range === '15d') {
                        // ✅ 15 วัน: ย้อนหลัง 15 วันนับจากวันปัจจุบัน
                        calcStartDate.setDate(today.getDate() - 14); // วันนี้ - 14 = 15 วัน
                    }
                    
                    // ✅ ตั้งค่า input values โดยใช้ local date methods
                    const startYear = calcStartDate.getFullYear();
                    const startMonth = String(calcStartDate.getMonth() + 1).padStart(2, '0');
                    const startDay = String(calcStartDate.getDate()).padStart(2, '0');
                    const formattedStartDate = `${startYear}-${startMonth}-${startDay}`;
                    
                    const endYear = calcEndDate.getFullYear();
                    const endMonth = String(calcEndDate.getMonth() + 1).padStart(2, '0');
                    const endDay = String(calcEndDate.getDate()).padStart(2, '0');
                    const formattedEndDate = `${endYear}-${endMonth}-${endDay}`;
                    
                    // ✅ กำหนดค่า input fields
                    startDateInput.value = formattedStartDate;
                    endDateInput.value = formattedEndDate;
                    
                    // ✅ อัปเดตตัวแปร local
                    startDate = formattedStartDate;
                    endDate = formattedEndDate;
                    
                    console.log('✅ Auto-set default dates for', range, ':', startDate, 'to', endDate);
                } else {
                    alert('เกิดข้อผิดพลาดในการตั้งค่าวันที่');
                    return;
                }
            } else {
                console.log('✅ User selected dates:', startDate, 'to', endDate);
            }
        }
        if (range === 'monthly') {
            if (!month || !year) {
                alert('กรุณาเลือกเดือนและปีก่อน');
                return;
            }
        }
        if (range === 'yearly') {
            if (!year) {
                alert('กรุณาเลือกปีก่อน');
                return;
            }
        }

        // ✅ ตรวจสอบว่าตัวแปร startDate/endDate ยังว่างหรือไม่ (ในกรณีที่เพิ่งตั้งค่า)
        // ✅ อ่านค่าจาก input fields ใหม่
        const finalStartDate = startDate || document.getElementById('realtime_start_date')?.value || '';
        const finalEndDate = endDate || document.getElementById('realtime_end_date')?.value || '';

        // ✅ สร้าง URL พร้อมพารามิเตอร์
        const params = new URLSearchParams();
        params.set('station_code', station);
        
        // ✅ จุดสำคัญ: ถ้ามี start_date/end_date → ใช้ "custom" แทน time_range เสมอ
        // ✅ แต่ไม่รวม monthly และ yearly เพราะใช้ logic เดิม (ใช้ month/year parameters)
        let effectiveRange = range;
        if (finalStartDate && finalEndDate && range !== 'monthly' && range !== 'yearly') {
            // ✅ สำหรับ 3d, 5d, 7d, 15d, yesterday → ใช้ custom range เมื่อมีวันที่
            effectiveRange = 'custom';
            params.set('start_date', finalStartDate);
            params.set('end_date', finalEndDate);
            console.log('✅ Using custom range with dates:', finalStartDate, 'to', finalEndDate);
            console.log('✅ Original range was:', range);
        } else {
            console.log('⚠️ No startDate/endDate provided or monthly/yearly mode, using range:', range);
        }
        params.set('time_range', effectiveRange);
        
        // ✅ เพิ่ม month และ year สำหรับ monthly (ไม่ส่ง start_date/end_date)
        if (range === 'monthly' && month && year) {
            params.set('month', month);
            params.set('year', year);
            // ✅ ลบ start_date และ end_date ออกถ้ามี (เพื่อป้องกันการใช้ custom range)
            params.delete('start_date');
            params.delete('end_date');
            console.log('✅ Monthly mode: month=' + month + ', year=' + year);
        }
        
        // ✅ เพิ่ม year สำหรับ yearly (ไม่ส่ง month และ start_date/end_date)
        if (range === 'yearly' && year) {
            params.set('year', year);
            // ✅ ลบ start_date และ end_date ออกถ้ามี (เพื่อป้องกันการใช้ custom range)
            params.delete('start_date');
            params.delete('end_date');
            // ✅ ไม่ส่ง month สำหรับ yearly
            console.log('✅ Yearly mode: year=' + year);
        }
        
        const url = `get_10min_data.php?${params.toString()}`;
        console.log('🔄 Loading chart with URL:', url);
        console.log('📅 Parameters:', {
            station: station,
            range: range,
            startDate: finalStartDate,
            endDate: finalEndDate,
            month: month,
            year: year
        });
        
        fetch(url)
            .then(res => {
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                return res.json();
            })
            .then(data => {
                console.log('📊 Received data:', data);
                
                // ✅ เก็บข้อมูล range เพื่อใช้ใน tooltip
                const rangeText = {
                    '24h': '24 ชั่วโมง',
                    'today': 'วันนี้',
                    'yesterday': 'วานนี้',
                    '3d': '3 วัน',
                    '5d': '5 วัน',
                    '7d': '7 วัน',
                    '15d': '15 วัน',
                    'custom': 'ช่วงที่เลือก'
                }[range] || range;

                // ✅ ถ้าเป็นช่วงวันที่ที่เลือกเอง (3d, 5d, 7d, 15d) และมี startDate และ endDate
                // ให้สร้าง dataPoints สำหรับทุกวันที่ในช่วงที่เลือก แม้วันไหนจะไม่มีข้อมูลก็ให้แสดงค่า 0
                let dataPoints = [];
                
                // ✅ อ่าน startDate และ endDate อีกครั้งจาก input fields เพื่อให้แน่ใจว่าได้ค่าล่าสุด (ใช้ id ที่ unique สำหรับ realTimeModal)
                // ✅ ใช้ค่าที่อ่านจาก input fields หรือค่าที่ส่งมา (กรณีที่เพิ่งตั้งค่า default)
                const currentStartDate = document.getElementById('realtime_start_date')?.value || finalStartDate || '';
                const currentEndDate = document.getElementById('realtime_end_date')?.value || finalEndDate || '';
                
                // ✅ ตรวจสอบว่าเป็น custom range หรือ range ที่มี startDate/endDate
                // ✅ ไม่รวม monthly และ yearly เพราะใช้ logic เดิม (ใช้ข้อมูลจาก PHP โดยตรง)
                const isCustomRange = (effectiveRange === 'custom') || 
                                     ((range === '3d' || range === '5d' || range === '7d' || range === '15d' || range === 'yesterday') && 
                                      currentStartDate && currentEndDate);
                
                // ✅ สำหรับ monthly และ yearly ให้ใช้ logic เดิมเสมอ (ไม่ใช้ custom range)
                const useOriginalLogic = (range === 'monthly' || range === 'yearly');
                
                if (isCustomRange && currentStartDate && currentEndDate && !useOriginalLogic) {
                    console.log('📅 Creating dataPoints for custom date range:', currentStartDate, 'to', currentEndDate);
                    
                    // ✅ สร้าง map ของข้อมูลที่มี
                    const dataMap = new Map();
                    if (Array.isArray(data) && data.length > 0) {
                        data.forEach(row => {
                            const dateKey = row.date || row.datetime?.split(' ')[0] || row.time?.split(' ')[0] || '';
                            if (dateKey) {
                                dataMap.set(dateKey, row);
                            }
                        });
                    }
                    
                    // ✅ สร้าง array ของทุกวันที่ในช่วงที่เลือก
                    // ✅ ใช้ input value โดยตรงเพื่อหลีกเลี่ยงปัญหา timezone ของ toISOString()
                    const startDateStr = currentStartDate; // YYYY-MM-DD format จาก input
                    const endDateStr = currentEndDate; // YYYY-MM-DD format จาก input
                    const allDates = [];
                    
                    // ✅ แยกวันที่เป็นปี เดือน วัน
                    const [startYear, startMonth, startDay] = startDateStr.split('-').map(Number);
                    const [endYear, endMonth, endDay] = endDateStr.split('-').map(Number);
                    
                    // ✅ สร้าง Date object ใน local timezone (ไม่ใช้ UTC)
                    const start = new Date(startYear, startMonth - 1, startDay);
                    const end = new Date(endYear, endMonth - 1, endDay);
                    
                    // ✅ สร้าง array ของทุกวันที่โดยใช้ local date methods
                    const currentDate = new Date(start);
                    while (currentDate <= end) {
                        // ✅ ใช้ local date methods เพื่อหลีกเลี่ยงปัญหา timezone
                        const year = currentDate.getFullYear();
                        const month = String(currentDate.getMonth() + 1).padStart(2, '0');
                        const day = String(currentDate.getDate()).padStart(2, '0');
                        const dateKey = `${year}-${month}-${day}`;
                        allDates.push(dateKey);
                        currentDate.setDate(currentDate.getDate() + 1);
                    }
                    
                    console.log('📅 All dates in range:', allDates);
                    
                    // ✅ สร้าง dataPoints สำหรับทุกวันที่
                    dataPoints = allDates.map(dateKey => {
                        const row = dataMap.get(dateKey);
                        
                        if (row) {
                            // ✅ มีข้อมูล
                            const dateStr = row.datetime || row.time || row.date || '';
                            let displayDate = '';
                            
                            if (row.datetime) {
                                try {
                                    const date = new Date(row.datetime);
                                    if (!isNaN(date.getTime())) {
                                        const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                                                       'July', 'August', 'September', 'October', 'November', 'December'];
                                        displayDate = `${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear() + 543}`;
                                    }
                                } catch (err) {
                                    displayDate = row.time || row.date || '';
                                }
                            } else {
                                displayDate = row.time || row.date || '';
                            }
                            
                            const rainfall = parseFloat(row.rainfall ?? row.measure ?? 0);
                            const accumulated = parseFloat(row.accumulated ?? 0);
                            
                            let tooltipText = `${displayDate}\n\n`;
                            tooltipText += `ปริมาณฝนรายวัน: ${rainfall.toFixed(2)}มม.\n`;
                            if (accumulated > 0) {
                                tooltipText += `\nปริมาณฝนสะสม${rangeText}: ${accumulated.toFixed(2)}มม.`;
                            }
                            
                            // ✅ สร้าง label จาก dateKey โดยใช้ local date methods เพื่อหลีกเลี่ยงปัญหา timezone
                            let labelDate = dateKey;
                            try {
                                const [year, month, day] = dateKey.split('-').map(Number);
                                const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                                labelDate = `${String(day).padStart(2, '0')}-${monthNames[month - 1]}-${year}`;
                            } catch (err) {
                                // ถ้าแปลงไม่ได้ ให้ใช้ dateKey ตรงๆ
                                labelDate = row.time || row.date || dateKey;
                            }
                            
                            return {
                                label: labelDate,
                                y: rainfall,
                                accumulated: accumulated,
                                datetime: row.datetime || dateKey + ' 07:00:00',
                                toolTipContent: tooltipText
                            };
                        } else {
                            // ✅ ไม่มีข้อมูล → แสดงค่า 0
                            try {
                                // ✅ แยกวันที่เป็นปี เดือน วัน เพื่อหลีกเลี่ยงปัญหา timezone
                                const [year, month, day] = dateKey.split('-').map(Number);
                                const date = new Date(year, month - 1, day); // ใช้ local timezone
                                
                                if (!isNaN(date.getTime())) {
                                    const months = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 
                                                   'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
                                    const displayDate = `${day} ${months[month - 1]} ${year + 543}`;
                                    
                                    // ✅ สร้าง label date โดยใช้ local date methods
                                    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                                    const labelDate = `${String(day).padStart(2, '0')}-${monthNames[month - 1]}-${year}`;
                                    
                                    const tooltipText = `${displayDate}\n\nปริมาณฝนรายวัน: 0.00มม.\n\nปริมาณฝนสะสม${rangeText}: 0.00มม.`;
                                    
                                    return {
                                        label: labelDate,
                                        y: 0,
                                        accumulated: 0,
                                        datetime: dateKey + ' 07:00:00',
                                        toolTipContent: tooltipText
                                    };
                                }
                            } catch (err) {
                                // ถ้าแปลงวันที่ไม่ได้ ให้ใช้ dateKey ตรงๆ
                                console.error('Error parsing date:', err);
                            }
                            
                            // ✅ Fallback: ใช้ dateKey โดยตรง
                            const [year, month, day] = dateKey.split('-');
                            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                            const labelDate = `${String(day).padStart(2, '0')}-${monthNames[parseInt(month) - 1]}-${year}`;
                            
                            return {
                                label: labelDate,
                                y: 0,
                                accumulated: 0,
                                datetime: dateKey + ' 07:00:00',
                                toolTipContent: `${dateKey}\n\nปริมาณฝนรายวัน: 0.00มม.\n\nปริมาณฝนสะสม${rangeText}: 0.00มม.`
                            };
                        }
                    });
                } else {
                    // ✅ สำหรับช่วงเวลาอื่นๆ ใช้ข้อมูลที่มี
                    // ✅ สำหรับ monthly และ yearly: ไม่ต้องตรวจสอบ data.length เพราะจะสร้าง dataPoints สำหรับทุกวัน/เดือน
                    if((!Array.isArray(data) || data.length === 0) && range !== 'monthly' && range !== 'yearly'){
                        // ✅ แสดงข้อความแทน alert
                        if (mainChartContainer) {
                            mainChartContainer.innerHTML = '<div style="text-align: center; padding: 50px; color: #999; font-size: 16px;">⚠️ ไม่พบข้อมูลสำหรับสถานีนี้ในช่วงเวลาที่เลือก<br><br>กรุณาลองเลือกสถานีอื่นหรือช่วงเวลาอื่น</div>';
                        }
                        if (overviewChartContainer) {
                            overviewChartContainer.innerHTML = '';
                        }
                        return;
                    }
                    
                    // ✅ สำหรับ yearly: แสดงเป็นรายเดือน (12 เดือน)
                    if (range === 'yearly') {
                        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                                           'July', 'August', 'September', 'October', 'November', 'December'];
                        const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                                                 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                        
                        // ✅ สร้าง map ของข้อมูลที่มี (key = month 1-12)
                        const dataMap = new Map();
                        if (Array.isArray(data) && data.length > 0) {
                            data.forEach(row => {
                                const month = row.month || parseInt(row.date?.split('-')[1]) || parseInt(row.datetime?.split('-')[1]);
                                if (month >= 1 && month <= 12) {
                                    dataMap.set(month, row);
                                }
                            });
                        }
                        
                        // ✅ สร้าง dataPoints สำหรับ 12 เดือน (มกราคม-ธันวาคม)
                        dataPoints = [];
                        for (let month = 1; month <= 12; month++) {
                            const row = dataMap.get(month);
                            const rainfall = row ? parseFloat(row.rainfall ?? 0) : 0;
                            const accumulated = row ? parseFloat(row.accumulated ?? 0) : 0;
                            
                            // ✅ สร้าง tooltip text
                            const selectedYear = year || new Date().getFullYear();
                            const tooltipText = `${monthNames[month - 1]} ${selectedYear}\n\n` +
                                              `ปริมาณฝนรายเดือน: ${rainfall.toFixed(2)}มม.\n\n` +
                                              `ปริมาณฝนสะสม: ${accumulated.toFixed(2)}มม.`;
                            
                            dataPoints.push({
                                label: monthNamesShort[month - 1],
                                y: rainfall,
                                accumulated: accumulated,
                                datetime: row?.datetime || `${selectedYear}-${String(month).padStart(2, '0')}-01 07:00:00`,
                                toolTipContent: tooltipText
                            });
                        }
                    } else if (range === 'monthly') {
                        // ✅ สำหรับ monthly: สร้าง dataPoints สำหรับทุกวันในเดือน (แสดง 0 ถ้าไม่มีข้อมูล)
                        const selectedMonth = parseInt(month) || new Date().getMonth() + 1;
                        const selectedYear = parseInt(year) || new Date().getFullYear();
                        
                        // ✅ หาจำนวนวันในเดือน
                        const daysInMonth = new Date(selectedYear, selectedMonth, 0).getDate();
                        
                        // ✅ สร้าง map ของข้อมูลที่มี (key = day 1-31)
                        const dataMap = new Map();
                        if (Array.isArray(data) && data.length > 0) {
                            data.forEach(row => {
                                const dateStr = row.date || row.datetime?.split(' ')[0] || '';
                                if (dateStr) {
                                    try {
                                        const [rowYear, rowMonth, rowDay] = dateStr.split('-').map(Number);
                                        if (rowYear === selectedYear && rowMonth === selectedMonth) {
                                            dataMap.set(rowDay, row);
                                        }
                                    } catch (err) {
                                        console.error('Error parsing date:', err);
                                    }
                                }
                            });
                        }
                        
                        // ✅ สร้าง dataPoints สำหรับทุกวันในเดือน (1 ถึง daysInMonth)
                        dataPoints = [];
                        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                                           'July', 'August', 'September', 'October', 'November', 'December'];
                        const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                                                 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                        
                        for (let day = 1; day <= daysInMonth; day++) {
                            const row = dataMap.get(day);
                            const rainfall = row ? parseFloat(row.rainfall ?? row.measure ?? 0) : 0;
                            const accumulated = row ? parseFloat(row.accumulated ?? 0) : 0;
                            
                            // ✅ สร้าง label date โดยใช้ local date methods
                            const dateKey = `${selectedYear}-${String(selectedMonth).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                            const labelDate = `${String(day).padStart(2, '0')}-${monthNamesShort[selectedMonth - 1]}-${selectedYear}`;
                            
                            // ✅ สร้าง tooltip text
                            const displayDate = `${day} ${monthNames[selectedMonth - 1]} ${selectedYear + 543}`;
                            const tooltipText = `${displayDate}\n\n` +
                                              `ปริมาณฝนรายวัน: ${rainfall.toFixed(2)}มม.\n\n` +
                                              `ปริมาณฝนสะสม: ${accumulated.toFixed(2)}มม.`;
                            
                            dataPoints.push({
                                label: labelDate,
                                y: rainfall,
                                accumulated: accumulated,
                                datetime: row?.datetime || `${dateKey} 07:00:00`,
                                toolTipContent: tooltipText
                            });
                        }
                    } else {
                        // ✅ สำหรับช่วงเวลาอื่นๆ สร้าง dataPoints พร้อม toolTipContent
                        dataPoints = data.map(row => {
                            const dateStr = row.datetime || row.time || row.date || '';
                            let displayDate = '';
                            
                            if (row.datetime) {
                                try {
                                    const date = new Date(row.datetime);
                                    if (!isNaN(date.getTime())) {
                                        const months = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 
                                                       'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
                                        displayDate = `${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear() + 543}`;
                                    }
                                } catch (err) {
                                    displayDate = row.time || row.date || '';
                                }
                            } else {
                                displayDate = row.time || row.date || '';
                            }
                            
                            const rainfall = parseFloat(row.rainfall ?? row.measure ?? 0);
                            const accumulated = parseFloat(row.accumulated ?? 0);
                            
                            // ✅ สร้าง tooltip text (ใช้ \n แทน <br/> สำหรับ CanvasJS)
                            let tooltipText = `${displayDate}\n\n`;
                            
                            if (range === '24h' || range === 'today' || range === 'yesterday') {
                                tooltipText += `ปริมาณฝนรายชั่วโมง: ${rainfall.toFixed(2)}มม.\n`;
                            } else {
                                tooltipText += `ปริมาณฝนรายวัน: ${rainfall.toFixed(2)}มม.\n`;
                            }
                            
                            if (accumulated > 0) {
                                tooltipText += `\nปริมาณฝนสะสม${rangeText}: ${accumulated.toFixed(2)}มม.`;
                            }
                            
                            return {
                                label: row.time || row.date || '',
                                y: rainfall,
                                accumulated: accumulated,
                                datetime: row.datetime || '',
                                toolTipContent: tooltipText
                            };
                        });
                    }
                }

                // ✅ หา station name จาก dropdown หรือ locationData
                const stationSelect = document.getElementById('selectedStation');
                let stationName = station; // default เป็น station code
                if (stationSelect) {
                    const selectedOption = stationSelect.options[stationSelect.selectedIndex];
                    if (selectedOption) {
                        // ✅ ดึงชื่อสถานีจาก text ของ option (format: "Station Name (code)")
                        const optionText = selectedOption.text;
                        const match = optionText.match(/^(.+?)\s*\(/); // หาชื่อก่อนวงเล็บ
                        if (match && match[1]) {
                            stationName = match[1].trim();
                        }
                    }
                }
                
                // Main chart
                const mainChart = new CanvasJS.Chart('mainChartContainer', {
                    animationEnabled: true,
                    theme: 'light2',
                    title: { 
                        text: `🌧️ Real Time Rainfall Data - ${stationName}`,
                        fontSize: 15
                    },
                    toolTip: {
                        enabled: true,
                        backgroundColor: 'rgba(255, 255, 255, 0.95)',
                        borderColor: '#007acc',
                        borderThickness: 2,
                        cornerRadius: 8,
                        fontColor: '#333',
                        fontSize: 13, // ✅ ลดขนาดตัวหนังสือ
                        fontFamily: 'Kanit, sans-serif'
                    },
                    axisX: { 
                        labelAngle: -45,
                        titleFontSize: 13, // ✅ ลดขนาดตัวหนังสือ
                        labelFontSize: 12, // ✅ ลดขนาดตัวหนังสือ
                        margin: 15 // ✅ เพิ่ม margin สำหรับ label
                    },
                    axisY: { 
                        title: 'Rainfall (mm)',
                        titleFontSize: 13, // ✅ ลดขนาดตัวหนังสือ
                        labelFontSize: 12 // ✅ ลดขนาดตัวหนังสือ
                    },
                    data: [
                        { 
                            type: 'column',
                            dataPoints: dataPoints.map((point, index) => {
                                // ✅ สร้างสีฟ้าพาสเทลไล่ระดับ (จากฟ้าพาสเทลอ่อน → ฟ้าพาสเทลเข้ม)
                                // ใช้สีไล่ระดับ: very light blue → light blue → pastel blue
                                const totalPoints = dataPoints.length;
                                const ratio = totalPoints > 1 ? index / (totalPoints - 1) : 0;
                                
                                // ✅ คำนวณสี RGB สำหรับสีฟ้าพาสเทลไล่ระดับ
                                // จาก very light blue (230, 248, 255) → light blue (200, 230, 255) → pastel blue (173, 216, 250)
                                const r = Math.round(230 - (57 * ratio)); // 230 → 173
                                const g = Math.round(248 - (32 * ratio)); // 248 → 216
                                const b = Math.round(255 - (5 * ratio));  // 255 → 250
                                
                                const pastelBlueColor = `rgb(${r}, ${g}, ${b})`;
                                return {
                                    ...point,
                                    color: pastelBlueColor
                                };
                            })
                        }
                    ]
                });

                mainChart.render();

                // Overview chart (smaller)
                const overviewChart = new CanvasJS.Chart('overviewChartContainer', {
                    animationEnabled: false,
                    theme: 'light2',
                    toolTip: {
                        enabled: true,
                        fontSize: 11 // ✅ ลดขนาดตัวหนังสือ
                    },
                    axisX: { 
                        labelAngle: -45,
                        labelFontSize: 11, // ✅ ลดขนาดตัวหนังสือ
                        margin: 15 // ✅ เพิ่ม margin สำหรับ label
                    },
                    axisY: { 
                        title: 'Rainfall (mm)',
                        titleFontSize: 12,
                        labelFontSize: 11
                    },
                    data: [{ 
                        type: 'area', 
                        dataPoints: dataPoints,
                        color: 'rgba(175, 238, 238, 0.6)', // ✅ สีฟ้าอมเขียวอ่อนพาสเทล (Pale Turquoise)
                        markerColor: 'rgba(175, 238, 238, 0.8)', // ✅ สี marker
                        lineColor: 'rgba(175, 238, 238, 1)' // ✅ สีเส้น
                    }]
                });
                overviewChart.render();
            })
            .catch(err => {
                console.error('❌ Error loading realtime data:', err);
                if (mainChartContainer) {
                    mainChartContainer.innerHTML = '<div style="text-align: center; padding: 50px; color: #f00; font-size: 16px;">เกิดข้อผิดพลาดในการโหลดข้อมูล: ' + err.message + '</div>';
                }
                if (overviewChartContainer) {
                    overviewChartContainer.innerHTML = '';
                }
            });
    }

    function closeSidebar() {
        document.getElementById("mySidebar").style.right = "-300px";
    }

    // ✅ ฟังก์ชันสำหรับ toggle Admin submenu
    function toggleAdminSubmenu() {
        const submenu = document.getElementById('admin-submenu');
        const arrow = document.getElementById('admin-arrow');
        
        if (!submenu || !arrow) {
            return;
        }
        
        if (submenu.style.display === 'none' || submenu.style.display === '') {
            submenu.style.display = 'block';
            submenu.classList.add('show');
            arrow.textContent = '▲';
        } else {
            submenu.style.display = 'none';
            submenu.classList.remove('show');
            arrow.textContent = '▼';
        }
    }

    function closeAllModals() {
        ['id02', 'add_station', 'id03'].forEach(id => {
            const modal = document.getElementById(id);
            if (modal) modal.style.display = 'none';
        });
        // ไม่ปิด realTimeModal ที่นี่ เพราะจะเปิดใหม่
        
        // ✅ ตรวจสอบว่ามี modal ไหนเปิดอยู่หรือไม่ ถ้าไม่มีให้ reset body overflow
        const allModals = ['id02', 'add_station', 'id03', 'realTimeModal', 'loginModal'];
        const hasOpenModal = allModals.some(id => {
            const modal = document.getElementById(id);
            return modal && modal.style.display === 'block';
        });
        
        if (!hasOpenModal) {
            // ✅ ถ้าไม่มี modal เปิดอยู่ ให้ reset body overflow
            document.body.style.overflow = '';
            console.log('✅ All modals closed, body scroll restored');
        }
    }

    function showModal(modalId) {
        // ✅ ปิด modal ทั้งหมดก่อน
        closeAllModals();
        
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'block';
            
            // ✅ กำหนด z-index สำหรับ realTimeModal ให้สูงสุด
            if (modalId === 'realTimeModal') {
                modal.style.zIndex = '10003';
                modal.style.position = 'fixed';
                modal.style.top = '0';
                modal.style.left = '0';
                modal.style.width = '100%';
                modal.style.height = '100%';
                
                // ✅ โหลดกราฟอัตโนมัติเมื่อเปิด modal
                setTimeout(function() {
                    autoLoadRealTimeChart();
                }, 200);
            } else {
                // ✅ Modal อื่นๆ ใช้ z-index ต่ำกว่า
                modal.style.zIndex = '10001';
            }
            
            // ✅ ป้องกัน body scroll
            document.body.style.overflow = 'hidden';
            
            console.log(`✅ Modal ${modalId} opened`);
        } else {
            console.error(`❌ Modal ${modalId} not found`);
        }
    }

                            // ✅ เพิ่มฟังก์ชันนี้ตรงนี้ (หลัง showModal, ก่อน openSearchExportModal)
                            window.testRealTimeModal = function() {
                                console.log('=== Testing Real Time Modal ===');
                                const modal = document.getElementById('realTimeModal');
        if (modal) {
                                    console.log('✅ Modal element found');
                                    console.log('Current display (computed):', window.getComputedStyle(modal).display);
                                    console.log('Current z-index (computed):', window.getComputedStyle(modal).zIndex);
                                    console.log('Inline style:', modal.getAttribute('style'));
                                    
                                    // เรียก showModal
                                    showModal('realTimeModal');
                                    
                                    // ตรวจสอบหลังจาก 100ms
                                    setTimeout(function() {
                                        console.log('After showModal - display (computed):', window.getComputedStyle(modal).display);
                                        console.log('After showModal - z-index (computed):', window.getComputedStyle(modal).zIndex);
                                        console.log('After showModal - inline style:', modal.getAttribute('style'));
                                        
                                        if (window.getComputedStyle(modal).display === 'none') {
                                            console.error('❌ Modal is still hidden!');
        } else {
                                            console.log('✅ Modal should be visible now');
        }
                                    }, 100);
                                } else {
                                    console.error('❌ Modal element not found!');
    }
                            };

    function openSearchExportModal() {
                                // ตรวจสอบว่ามี modal หรือไม่
        const modal = document.getElementById('id03');
        if (!modal) {
            alert('ไม่พบ modal id03');
            return;
        }

                                // ปิด modal อื่นก่อน
        closeAllModals();

                                // แสดง modal
        modal.style.display = 'block';
    }

    // ✅ ฟังก์ชันสำหรับโหลดกราฟอัตโนมัติเมื่อเปิด modal
    function autoLoadRealTimeChart() {
        const stationSelect = document.getElementById('selectedStation');
        const timeRangeSelect = document.getElementById('timeRange');
        
        if (!stationSelect || !timeRangeSelect) {
            console.log('⏳ Waiting for modal elements...');
            setTimeout(autoLoadRealTimeChart, 100);
            return;
        }
        
        // ✅ เรียก initDateInputs ก่อน
        initDateInputs();
        
        // ถ้ายังไม่ได้เลือกสถานี ให้เลือกสถานีแรกอัตโนมัติ
        if (!stationSelect.value || stationSelect.value === '') {
            const firstOption = stationSelect.options[1];
            if (firstOption && firstOption.value) {
                stationSelect.value = firstOption.value;
                console.log('✅ Auto-selected first station:', firstOption.value);
            } else {
                console.log('⚠️ No stations available');
                return;
            }
        }
        
        // ถ้ายังไม่ได้เลือกช่วงเวลา ให้ใช้ค่า default (24h)
        if (!timeRangeSelect.value || timeRangeSelect.value === '') {
            timeRangeSelect.value = '24h';
        }
        
        // ✅ เรียก toggleDateInputs อีกครั้งเพื่อให้แสดง/ซ่อน inputs ตาม range ที่เลือก
        toggleDateInputs();
        
        // โหลดกราฟทันที
        console.log('🔄 Auto-loading chart...');
        loadRealTimeChart();
    }
                    </script>












                    <script>
                            function requireLoginThen(callback) {
                                    const isAdmin = sessionStorage.getItem("isAdmin");
                                    console.log("🔒 isAdmin =", isAdmin);

                                    if (isAdmin === "true") {
                                        console.log("✅ Already logged in");
                                        callback();
                                    } else {
                                        console.log("⛔ Not logged in, showing loginModal");
                                        sessionStorage.setItem("afterLoginAction", callback.toString());
                                        showModal('loginModal');
                                    }
                                }
                                
                            // ✅ ฟังก์ชันสำหรับ login ด้วย AJAX
                            function login() {
                                const username = document.getElementById('login_username').value;
                                const password = document.getElementById('login_password').value;
                                
    if (!username || !password) {
                                    alert("กรุณากรอก Username และ Password");
        return;
    }

    const formData = new FormData();
                                formData.append('username', username);
                                formData.append('password', password);

                                fetch('login_check.php', {
                                    method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
                                    if (data.trim() === 'success') {
                                        // Login สำเร็จ
            sessionStorage.setItem("isAdmin", "true");
                                        
                                        // ปิด modal
                                        document.getElementById('loginModal').style.display = 'none';

            // เรียก callback ที่เก็บไว้
                                        const afterLogin = sessionStorage.getItem('afterLoginAction');
            if (afterLogin) {
                try {
                    const func = new Function('return ' + afterLogin)();
                                                func(); // เรียก callback (เช่น showModal('id02') หรือ showModal('add_station'))
                } catch (e) {
                                                console.error("Error running afterLoginAction:", e);
                }
                                            // ล้างค่า
                                            sessionStorage.removeItem('afterLoginAction');
            }
                                        
                                        // ล้าง form
                                        document.getElementById('login_username').value = '';
                                        document.getElementById('login_password').value = '';
        } else {
                                        alert("Username หรือ Password ไม่ถูกต้อง");
        }
    })
    .catch(error => {
                                    console.error("Error:", error);
                                    alert("เกิดข้อผิดพลาดในการ login");
                                });
                            }

                            // ✅ เพิ่ม event listener สำหรับ form submit (รองรับการกด Enter)
                            document.addEventListener('DOMContentLoaded', function() {
                                const loginForm = document.getElementById('loginForm');
                                if (loginForm) {
                                    loginForm.addEventListener('submit', function(e) {
                                        e.preventDefault(); // ป้องกัน form submit แบบปกติ
                                        login(); // เรียก function login()
    });
}
                            });
                    </script>


                            <script>
    window.onload = function () {
        const afterLogin = sessionStorage.getItem('afterLoginAction');

        if (afterLogin && sessionStorage.getItem("isAdmin") === "true") {
            try {
                const func = new Function('return ' + afterLogin)();
                func(); // เรียก callback ที่เก็บไว้
            } catch (e) {
                console.error("Error running afterLoginAction:", e);
            }

                                        // ล้างค่าไม่ให้รันซ้ำ
            sessionStorage.removeItem('afterLoginAction');
        }
    };
</script>




                                <!-- ✅ Modal Login -->
                                    <div id="loginModal" class="modal">
                                    <div class="modal-content">
                                        <span onclick="document.getElementById('loginModal').style.display='none'" class="close">&times;</span>
                                        <form id="loginForm">
                                        <h2>Admin Login</h2>
                                        <label for="username">Username</label>
                                        <input type="text" name="username" id="login_username" required>
                                        <label for="password">Password</label>
                                        <input type="password" name="password" id="login_password" required>
                                        <button type="button" onclick="login()">Login</button>
                                        </form>
                                    </div>
                                    </div>



                    
  <!------------------------------------------------------------------------------------------------------------------------------------------------------------------->


                    
                    
                  
<div class="container">
  <!-- วันที่ + แผนที่ -->
  <div id="map-section">
    <div id="date-bar" class="date-bar">
      <h3 id="yesterday-date"></h3>
    </div>
    <div id="map-container">
      <div id="map"></div>

      <!-- คำอธิบายเกณฑ์ -->
      <div class="map-legend">
                <div class="legend-item" style="background: linear-gradient(to right, rgb(191, 180, 208), rgb(151, 118, 196)); color: black;">
                    Criteria daily rainfall
                </div>
                <div class="legend-item" style="background: linear-gradient(to right, rgb(151, 219, 230), rgb(55, 173, 216)); color: black;">
                    &lt; 85 mm
                </div>
                <div class="legend-item" style="background: linear-gradient(to right, rgb(249, 228, 112), rgb(250, 241, 65)); color: black;">
                    85 - 140 mm
                </div>
                <div class="legend-item" style="background: linear-gradient(to right, rgb(250, 151, 151), rgb(239, 74, 74)); color: white;">
                    &gt; 140 mm
                </div>
        </div>

  </div>

  <div class="station-dashboard">
    <div id="dashboard"></div>
    <div class="footer">
        © V1/2024 Hongsa Power<br>
        Powered by Mine Geology
    </div>
</div>
<!------------------------------------------------เพิ่มเเถบวันที่บนแผนที่--------------------------------------------------------------------------------------------->

<script>

function displayYesterdayDate() {
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1); // ลด 1 วันจากวันที่ปัจจุบัน

    // แปลงวันที่เป็นรูปแบบที่ต้องการ (เช่น 11 Dec 2024)
    const options = { day: '2-digit', month: 'short', year: 'numeric' };
    const formattedDate = yesterday.toLocaleDateString('en-GB', options);

    // แสดงวันที่ใน #yesterday-date
    const yesterdayDateElement = document.getElementById('yesterday-date');
    yesterdayDateElement.textContent = `Rainfall Data On ${formattedDate}`;
    yesterdayDateElement.style.fontSize = '36px'; // ปรับขนาดตามต้องการ
    //yesterdayDateElement.style.fontWeight = 'bold'; // ตัวหนา (ถ้าต้องการ)
}

// เรียกฟังก์ชันเมื่อโหลดหน้าเสร็จ
document.addEventListener('DOMContentLoaded', displayYesterdayDate);



// ********************************************************รับข้อมูลพิกัดสถานีจาก PHP********************************************************************************//
 // รับข้อมูลจาก PHP
const locationData = <?php echo $locationDataJSON; ?>;

// กำหนดเลเยอร์แผนที่พื้นฐาน
const openStreetMapLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; OpenStreetMap contributors'
});

const esriOrthoLayer = L.tileLayer(
    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '&copy; <a href="https://www.esri.com/">Esri</a>',
        maxZoom: 18,
    }
);

// กำหนดแผนที่และเลเยอร์เริ่มต้น
const map = L.map('map', {
    center: [13.7563, 100.5018],
    zoom: 5,
    layers: [openStreetMapLayer], // กำหนด OpenStreetMap เป็นเลเยอร์เริ่มต้น
    scrollWheelZoom: false, // ✅ ปิดการ zoom ด้วย scroll wheel โดยปกติ
    doubleClickZoom: false // ✅ ปิดการ zoom ด้วย double click
});

// ✅ เปิดการ zoom ด้วย scroll wheel เฉพาะเมื่อกด Ctrl
let ctrlPressed = false;

// ✅ ตรวจสอบเมื่อกด Ctrl
document.addEventListener('keydown', function(e) {
    if (e.key === 'Control' || e.ctrlKey) {
        ctrlPressed = true;
        if (!map.scrollWheelZoom.enabled()) {
            map.scrollWheelZoom.enable();
        }
    }
});

// ✅ ตรวจสอบเมื่อปล่อย Ctrl
document.addEventListener('keyup', function(e) {
    if (e.key === 'Control' || !e.ctrlKey) {
        ctrlPressed = false;
        if (map.scrollWheelZoom.enabled()) {
            map.scrollWheelZoom.disable();
        }
    }
});

// ✅ ปิด scroll wheel zoom เมื่อเมาส์ออกจากแผนที่ (ถ้าไม่ได้กด Ctrl)
map.on('mouseout', function() {
    if (!ctrlPressed && map.scrollWheelZoom.enabled()) {
        map.scrollWheelZoom.disable();
    }
});

// เพิ่มตัวควบคุมสลับระหว่าง OpenStreetMap กับ Orthoimage
const baseMaps = {
    "OpenStreetMap": openStreetMapLayer,
    "Esri Orthoimage": esriOrthoLayer
};
L.control.layers(baseMaps).addTo(map);

const coordinates = [];

// ฟังก์ชันกำหนดคลาสสำหรับ Tooltip ตามปริมาณน้ำฝน
function getTooltipClass(rainfall) {
    if (rainfall === null) return "tooltip-gray";
    if (rainfall < 85) return "tooltip-blue";
    if (rainfall >= 85 && rainfall < 140) return "tooltip-yellow";
    return "tooltip-red";
}

// สร้าง Custom Icon สำหรับหมุดหรือธง
const flagIcon = L.icon({
    iconUrl: 'https://cdn-icons-png.flaticon.com/512/684/684908.png', // URL รูปธง (หรือไอคอนหมุด)
    iconSize: [30, 30],   // ขนาดของไอคอน [width, height]
    iconAnchor: [16, 20], // จุดยึดของไอคอน (อยู่ที่ฐานของไอคอน)
    popupAnchor: [0, 0]   // ตำแหน่งแสดง popup หรือ tooltip เมื่อเทียบกับไอคอน
});

// วนลูปตำแหน่งและเพิ่ม Marker พร้อม Tooltip
locationData.forEach(station => {
    const { name, lat, long, rainfall, station_code } = station; // ✅ ดึง station_code ด้วย

    if (lat && long) {
        const latLng = [lat, long];
        coordinates.push(latLng);

        const tooltipClass = getTooltipClass(rainfall);
        const icon = `<span style="font-size: 16px; margin-right: 5px;">🌧️</span>`;

        L.marker(latLng, { icon: flagIcon })
            .addTo(map)
            .bindTooltip(
                `
                <div class="custom-tooltip ${tooltipClass}">
                    ${icon} ${name} <br>
                    ${rainfall !== null ? rainfall + " mm" : "N/A"}
                </div>
                `,
                { permanent: true, direction: 'top' }
            )
            .on("click", () => {
                // ✅ เปิด modal "Rainfall Data Real Time" เมื่อคลิกหมุด
                showModal('realTimeModal');
                
                // ✅ เลือกสถานีอัตโนมัติตามที่คลิก
                setTimeout(() => {
                    const stationSelect = document.getElementById('selectedStation');
                    if (stationSelect) {
                        stationSelect.value = station.station_code;
                        console.log('✅ Auto-selected station:', station.station_code, 'from map marker');
                        
                        // ✅ แสดงข้อความให้ผู้ใช้เลือกช่วงเวลา
                        const mainChartContainer = document.getElementById('mainChartContainer');
                        if (mainChartContainer) {
                            mainChartContainer.innerHTML = '<div style="text-align: center; padding: 50px; color: #666; font-size: 16px;">📋 สถานีที่เลือก: ' + name + ' (' + station.station_code + ')<br><br>กรุณาเลือกช่วงเวลา แล้วกดปุ่ม "แสดง"</div>';
                        }
                    }
                }, 300);
            });
    }
}); // ✅ ปิด forEach ตรงนี้

// ✅ นอกลูป: ตั้งขอบเขตแผนที่ให้พอดีกับจุดที่มี
if (coordinates.length > 0) {
    const bounds = L.latLngBounds(coordinates);
    map.fitBounds(bounds);
}



/*************************************************************************************************************************************************************/
// ฟังก์ชันสำหรับกำหนดสีของกราฟตามค่าของน้ำฝน
function getRainfallColor(rainfall) {
    if (rainfall < 85) {
        return "highlight-blue"; // ฟ้า
    } else if (rainfall >= 85 && rainfall <= 140) {
        return "highlight-yellow"; // เหลือง
    } else {
        return "highlight-red"; // แดง
    }
}
// ************************************************************************************************************************************************************//

const date_tem = "Yesterday's Rainfall"; 

// รับข้อมูลจาก PHP สำหรับ Dashboard
const stationData = <?php echo $stationDataJSON; ?>;
const Accumulate = <?php echo $Accumulate; ?>; //ตัวแปร accumulated 

console.log(stationData);
console.log(Accumulate);



function getRainfallForYesterday(stationData) {
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1); // ลด 1 วันจากวันนี้
    const yesterdayDate = yesterday.toISOString().split('T')[0]; // แปลงวันที่เป็น YYYY-MM-DD

    // ค้นหาข้อมูลน้ำฝนของวันที่เมื่อวาน
    const foundData = stationData.last7DaysRainfall.find(data => {
        const dataDate = new Date(data.date).toISOString().split('T')[0]; // แปลง data.date เป็น YYYY-MM-DD
        return dataDate === yesterdayDate;
    });

    console.log(`Yesterday Date: ${yesterdayDate}`); // ตรวจสอบวันที่
    console.log('Found Data:', foundData); // ตรวจสอบข้อมูลที่พบ

    return foundData ? foundData.rainfall : 0; // ถ้าไม่พบข้อมูล ให้คืนค่า 0
}

// แสดงข้อมูลสถานีใน Dashboard
const dashboard = document.getElementById('dashboard');



//**********************************************เพิ่มไอคอนจำนวนวันฝนตกเเละ accumulated*****************************************************************************/

// Sample data for X and Y
const X = stationData ;

const Y = Accumulate;

// Iterate over array X and match station_code with Y, then add totalRainfall, rainDays, totalDaysInMonth from Y
X.forEach(station => {
    // Find the matching entry in Y based on station_code
    const match = Y.find(y => y.station_code === station.station_code);

    if (match) {
        // If a match is found, merge the data
        station.totalRainfall = match.totalRainfall;
        station.rainDays = match.rainDays;
        station.totalDaysInMonth = match.totalDaysInMonth;
    } else {
        // If no match is found, set default values
        station.totalRainfall = 0;
        station.rainDays = 0;
        station.totalDaysInMonth = '0';
    }
});

// Output the merged array X
console.log(X);


//*******************************************************************************************************************************************************************/
stationData.forEach(station => {
    const stationContainer = document.createElement('div');
    stationContainer.className = 'station-container';

    // ดึงข้อมูลน้ำฝนย้อนหลัง 1 วัน
    const yesterdayRainfall = getRainfallForYesterday(station);
    // สร้าง HTML สำหรับแสดงข้อมูล
    // สร้าง HTML สำหรับแสดงข้อมูล
    stationContainer.innerHTML = `
        <div 
            class="${getRainfallColor(yesterdayRainfall)}"
            style="display: flex; justify-content: space-between; align-items: center; padding: 5px; border-radius: 5px;">
            <h3 style="font-weight: bold;">${station.station_name}</h3>
            <h3>Rainfall: <span>${(yesterdayRainfall ?? 0).toFixed(2)} mm</span></h3>
        </div>
        
        <div class="chart-row">
            <div id="chart7Days-${station.station_code}" class="chart-container"></div>
            



           <div class="rainfall-widget" style="--progress-angle: calc(${station.rainDays} /${station.totalDaysInMonth}* 360deg);">
                    

                    <div class="semi-circle"></div>
                    <!-- Total Rainfall in Center -->
                    <div class="rainfall-center">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 50 50">
                            <path d="M25 0C25 0 10 18 10 30C10 40 18 50 25 50C32 50 40 40 40 30C40 18 25 0 25 0Z" />
                        </svg>
                        <span>${(station.totalRainfall ?? 0).toFixed(2)} mm</span>
                    </div>
                    <!-- MTD Label -->
                    <div class="mtd-label">MTD</div>
                    <div class="rain-emoji" style="display: flex; align-items: center;">
                    🌧️   
                        <span class="rain-days-value" style="text-align: center; font-size: 18px; color: #00695c; font-weight: bold;">
                            Rainy day:<br>
                            ${station.rainDays}<br>
                             days/month
                        </span>
                     </div>
                </div>
            <div id="chartMonthly-${station.station_code}" class="chart-container"></div>
            <div id="chartYearly-${station.station_code}" class="chart-container"></div>
        </div>
    `;

    dashboard.appendChild(stationContainer);




/************************************************************************************************************************************************************ */
// สร้างกราฟสำหรับข้อมูล 7 วัน
const uniqueDailyData = {};

// กำหนดวันที่ก่อนหน้า 1 วัน
const today = new Date();
today.setDate(today.getDate() - 1); // วันนี้ - 1 (เช่นวันที่ 10 ถ้าวันนี้เป็นวันที่ 11)

// สร้างตัวแปรสำหรับวันที่ทั้งหมดย้อนหลัง 7 วันจากวันก่อนหน้า
const last7Days = [];
for (let i = 0; i < 7; i++) {
    let date = new Date(today);
    date.setDate(today.getDate() - i); // ลดวันที่
    last7Days.push(date.toISOString().split('T')[0]); // เก็บวันที่ในรูปแบบ YYYY-MM-DD
}

// เติมข้อมูลจาก `station.last7DaysRainfall` และเช็คว่าแต่ละวันมีข้อมูลหรือไม่
station.last7DaysRainfall.forEach(data => {
    const dateKey = new Date(data.date).toISOString().split('T')[0];
    uniqueDailyData[dateKey] = parseFloat(data.rainfall); // เติมข้อมูลน้ำฝนตามวันที่
});

// เติมค่าด้วย 0 สำหรับวันที่ที่ไม่มีข้อมูล
last7Days.forEach(date => {
    if (!(date in uniqueDailyData)) {
        uniqueDailyData[date] = 0; // ถ้าไม่มีข้อมูลในวันที่นั้นให้เพิ่มเป็น 0
    }
});

// สร้าง DataPoints สำหรับกราฟ
const last7DaysDataPoints = last7Days.map((date, index) => {
    const rainfall = uniqueDailyData[date];
    // สร้างการไล่สีจากฟ้าพาสเทลอ่อนไปถึงฟ้า
    const color = `rgb(${Math.min(200 + (index * 8), 255)}, ${Math.min(225 + (index * 8), 255)}, 255)`;
    
    return {
        label: new Date(date).toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }),
        y: rainfall, // ใช้ค่าที่เก็บใน `uniqueDailyData`
        indexLabel: rainfall === 0 ? "0" : rainfall.toString(), // แสดงค่าเป็น 0 หรือค่าอื่นๆ
        indexLabelFontSize: 12,
        indexLabelPlacement: "outside",
        indexLabelOrientation: "vertical",
        color: color // กำหนดสี
    };
});

// เรียงลำดับ DataPoints ให้วันที่ล่าสุด (วันที่ 10) อยู่ขวาสุด
last7DaysDataPoints.reverse(); // การสลับลำดับ

console.log("Last 7 Days Data Points for station", station.station_code, last7DaysDataPoints);

// สร้างกราฟ
new CanvasJS.Chart(`chart7Days-${station.station_code}`, {
    theme: "light2",
    title: { text: "Weekly Rainfall" },
    axisX: { title: "Date", labelAngle: 180, labelFontSize: 12 },
    axisY: { title: "Rainfall (mm)" },
    data: [{
        type: "column",
        dataPoints: last7DaysDataPoints
    }]
}).render();


// **************************************กราฟรายเดือน*****************************************************************************************************

const monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
const totalMonthlyRainfall = station.monthlyRainfall.reduce((sum, data) => sum + data.rainfall, 0); // ผลรวมของน้ำฝนทั้งหมด
const averageMonthlyRainfall = totalMonthlyRainfall / station.monthlyRainfall.length; // ค่าเฉลี่ยของน้ำฝนทั้งหมดในเดือน
  
// สร้าง DataPoints สำหรับแต่ละเดือน
const monthlyDataPoints = monthNames.map((month, index) => {
    // ค้นหาว่ามีข้อมูลน้ำฝนสำหรับเดือนนั้นหรือไม่
    const data = station.monthlyRainfall.find(d => d.month - 1 === index);
    
    // ถ้ามีข้อมูลจะใช้ข้อมูลจาก `station.monthlyRainfall` หากไม่มีข้อมูลให้ใช้ค่า 0
    return {
        label: month,
        y: data ? data.rainfall : 0, // ใช้ 0 หากไม่มีข้อมูล
        indexLabel: data ? `${data.rainfall}` : "0", // แสดงค่าบนแท่งกราฟ หรือ 0 ถ้าไม่มีข้อมูล
        indexLabelFontSize: 10,
        indexLabelPlacement: "outside",
        indexLabelOrientation: "vertical", // ตั้งค่าตัวหนังสือให้เป็นแนวตั้ง
        color: data ? `rgb(${Math.min(200 + (data.rainfall / 15), 255)}, ${Math.min(230 + (data.rainfall / 20), 255)}, ${Math.min(255, 255 - (data.rainfall / 20))})` : "rgb(200, 230, 255)" // ไล่ระดับสีฟ้าอ่อน -> เข้ม
    };
});

// เพิ่มเส้นค่าเฉลี่ย (average) เป็นเส้นสีแดง
const averageLine = {
    type: "line", // ใช้ประเภทกราฟเป็น "line"
    showInLegend: true,
    name: "Monthly Average",
    dataPoints: monthNames.map(() => ({
        y: averageMonthlyRainfall, // ค่าเฉลี่ยของข้อมูลทุกเดือน
    })),
    color: "#FF6347", // สีเส้น
    markerSize: 0, // ปิดการแสดงสัญลักษณ์ที่จุด
    lineThickness: 2, // ความหนาของเส้น
};

new CanvasJS.Chart(`chartMonthly-${station.station_code}`, {
    theme: "light2",
    title: { text: "Monthly Rainfall" },
    axisY: { title: "Rainfall (mm)" },
    data: [
        {
            type: "column",
            dataPoints: monthlyDataPoints, // กราฟแท่งของน้ำฝน
        },
        averageLine // เส้นค่าเฉลี่ย
    ]
}).render();




// *****************************************************************************กราฟรายปี (แสดง label ปีเว้นปี)**************************************************
const totalYearlyRainfall = station.yearlyRainfall.reduce((sum, data) => sum + data.rainfall, 0); // ผลรวมของน้ำฝนทั้งหมด
const averageYearlyRainfall = totalYearlyRainfall / station.yearlyRainfall.length; // ค่าเฉลี่ยของน้ำฝนทั้งหมดในปี

// ฟังก์ชั่นสำหรับการคำนวณสีไล่ระดับจากฟ้าอ่อนไปฟ้าเข้ม
// ฟังก์ชั่นคำนวณสีไล่ระดับจากซ้ายไปขวา
// ฟังก์ชั่นคำนวณสีไล่ระดับจากฟ้าอ่อนไปฟ้าเข้ม
function getGradientColor(index, totalItems) {
    const ratio = index / totalItems; // คำนวณสัดส่วนของตำแหน่งของแต่ละปีในกราฟ

    // คำนวณสี RGB ในโทนสีฟ้า (จากฟ้าอ่อนไปฟ้าเข้ม)
    const r = Math.floor(120 + ratio * 55); // สีแดงจะค่อยๆ เพิ่มขึ้น (ทำให้โทนสีฟ้าค่อยๆ เพิ่มความเข้ม)
    const g = Math.floor(230 + ratio * 15); // สีเขียวจะเพิ่มขึ้นเล็กน้อย
    const b = Math.floor(255 - ratio * 80); // สีน้ำเงินจะเพิ่มขึ้นตามตำแหน่ง ทำให้สีเข้มขึ้นจากซ้ายไปขวา

    return `rgb(${r}, ${g}, ${b})`; // คืนค่ารหัสสี RGB
}

// สร้าง DataPoints สำหรับกราฟรายปี โดยไล่ระดับสีจากฟ้าอ่อนไปฟ้าเข้ม
const yearlyDataPoints = station.yearlyRainfall.map((data, index) => {
    // คำนวณสีไล่ระดับจากตำแหน่งของแท่งในกราฟ
    const color = getGradientColor(index, station.yearlyRainfall.length);

    return {
        label: data.year.toString(),
        y: data.rainfall,
        indexLabel: `${data.rainfall}`, // แสดงค่าบนแท่งกราฟ
        indexLabelFontSize: 10,
        indexLabelPlacement: "outside",
        color: color // ใช้สีที่คำนวณจากการไล่ระดับ
    };
});

// เพิ่มเส้นค่าเฉลี่ย (average) เป็นเส้นสีแดง
const averageYearlyLine = {
    type: "line", // ใช้ประเภทกราฟเป็น "line"
    showInLegend: true,
    name: "Yearly Average",
    dataPoints: station.yearlyRainfall.map(() => ({
        y: averageYearlyRainfall, // ค่าเฉลี่ยของข้อมูลทุกปี
    })),
    color: "#FF6347", // สีเส้น
    markerSize: 0, // ปิดการแสดงสัญลักษณ์ที่จุด
    lineThickness: 2, // ความหนาของเส้น
};

new CanvasJS.Chart(`chartYearly-${station.station_code}`, {
    theme: "light2",
    title: { text: "Yearly Rainfall" },
    axisY: { title: "Rainfall (mm)" },
    data: [
        {
            type: "column",
            dataPoints: yearlyDataPoints, // กราฟแท่งของน้ำฝน
            indexLabelOrientation: "vertical" // ทำให้ label แสดงในแนวตั้ง
        },
        averageYearlyLine // เส้นค่าเฉลี่ย
    ]
}).render();



});

</script>



<!----------------------------------------------------------------- Search & Export Modal ------------------------------------------------------------------------------------------------------>
<!-- Search & Export Modal -->
<div id="id03" class="w3-modal" style="display: none;">
  <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="width:100%; max-width: 1400px; border-radius: 12px; overflow: hidden;">
    
    <!-- Header -->
    <div class="w3-container w3-blue w3-padding">
      <span onclick="closemodal3();" class="w3-button w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      <h3 class="w3-center" style="margin: 10px 0;">Search/Export</h3>
    </div>

    <!-- Filter Section -->
    <div class="w3-container" style="padding: 15px;">
      <div class="w3-row-padding" style="margin-bottom: 15px;">
        <div class="w3-half">
          <label><b>ประเภทรายงาน (Report Type):</b></label>
          <select name="report_type" id="report_type" class="w3-select w3-border w3-round" required onchange="toggleDateInput();" style="margin-top: 5px;">
            <option value="" disabled selected>กรุณาเลือกประเภทของ Report</option>
            <option value="yearly">📅 รายปี (Yearly)</option>
            <option value="monthly">📆 รายเดือน (Monthly)</option>
            <option value="weekly">📊 รายสัปดาห์ (Weekly)</option>
            <option value="daily">📋 รายวัน (Daily)</option>
          </select>
        </div>
        <div class="w3-half" style="padding-left: 15px;">
          <label style="opacity: 0;">Search</label>
          <button onclick="search_data();" type="button" class="w3-button w3-green w3-round-large" style="width:100%; margin-top: 5px; padding: 10px;">
            🔎 Search
          </button>
        </div>
      </div>
      
      <!-- ✅ เพิ่ม Year Input สำหรับรายปี (ซ่อนไว้ตอนแรก) -->
      <div class="w3-row-padding" id="year_input_row" style="display: none; margin-bottom: 15px;">
        <div class="w3-half">
          <label><b>ปี (Year):</b></label>
          <select name="y" id="y" class="w3-select w3-border w3-round" style="margin-top: 5px;">
            <option value="0">== เลือกปี ==</option>
            <?php
                $year_now = date("Y");
                for($k=2008; $k<=$year_now; $k++){
                    echo '<option value="'.$k.'">'.$k.'</option>';
                }
            ?>
          </select>
        </div>
        <div class="w3-half" style="padding-left: 15px; padding-top: 25px;">
          <p style="color: #666; font-size: 12px; margin: 0;">📅 เลือกปีที่ต้องการดูข้อมูลรายปี</p>
        </div>
      </div>
      
      <!-- ✅ เพิ่ม Date Range Input สำหรับ Daily, Weekly และ Monthly -->
      <div class="w3-row-padding" id="date_input_row" style="display: none; margin-bottom: 15px;">
        <div class="w3-half">
          <label><b id="date_label">วันเริ่มต้น (Start Date):</b></label>
          <input type="date" id="start_date" class="w3-input w3-border w3-round" style="width: 100%; margin-top: 5px;">
        </div>
        <div class="w3-half" style="padding-left: 15px;">
          <label><b id="date_label2">วันสิ้นสุด (End Date):</b></label>
          <input type="date" id="end_date" class="w3-input w3-border w3-round" style="width: 100%; margin-top: 5px;">
        </div>
        <div class="w3-full" style="margin-top: 10px;">
          <p id="date_help" style="color: #666; font-size: 12px; margin: 0;"></p>
        </div>
      </div>
      
      <div class="w3-row-padding" style="margin-top: 15px; margin-bottom: 10px;">
        <div class="w3-container" style="text-align: center; padding: 10px;">
          <button onclick="exportTableToExcel('tblDatax', 'RainfallData')" type="button" class="w3-button w3-blue w3-round-large" style="margin-right:10px; padding: 10px 20px;">
            📁 Export Excel
          </button>
          <button onclick="createPDF();" type="button" class="w3-button w3-orange w3-round-large" style="padding: 10px 20px;">
            🖨️ Export PDF
          </button>
        </div>
      </div>

      <!-- Search Result -->
      <div id="ottxtHint" 
     class="w3-margin-top w3-padding-small w3-light-grey w3-round" 
     style="overflow-x: auto; max-height: 70vh;">
    </div>
    </div>

    <!-- Footer -->
    <div class="w3-container w3-light-grey" style="padding: 10px; border-top: 1px solid #ddd;">
      <button onclick="closemodal3();" type="button" class="w3-button w3-red w3-round-large" style="padding: 8px 20px;">Cancel</button>
    </div>
  </div>
</div>

  <!-- --------------------------------------------------------------------------Search Data------------------------------------------------------------------------------------------------------>
<script>

// ✅ ฟังก์ชันสำหรับแสดง/ซ่อน Date Input และ Year Input
function toggleDateInput() {
    const reportType = document.getElementById("report_type").value;
    const yearInputRow = document.getElementById("year_input_row");
    const dateInputRow = document.getElementById("date_input_row");
    const dateLabel = document.getElementById("date_label");
    const dateLabel2 = document.getElementById("date_label2");
    const dateHelp = document.getElementById("date_help");
    const startDate = document.getElementById("start_date");
    const endDate = document.getElementById("end_date");
    const yearSelect = document.getElementById("y");
    
    // ตรวจสอบว่ามี element หรือไม่
    if (!yearInputRow || !dateInputRow || !yearSelect) {
        console.error("ไม่พบ element ที่ต้องการ");
        return;
    }
    
    // ซ่อนทั้งหมดก่อน
    yearInputRow.style.display = 'none';
    dateInputRow.style.display = 'none';
    yearSelect.required = false;
    startDate.required = false;
    endDate.required = false;
    yearSelect.value = '0';
    startDate.value = '';
    endDate.value = '';
    
    if (reportType === 'yearly') {
        // แสดง Year Input สำหรับรายปี
        yearInputRow.style.display = 'block';
        yearSelect.required = true;
    } else if (reportType === 'daily' || reportType === 'weekly' || reportType === 'monthly') {
        // แสดง Date Range Input สำหรับรายวัน/รายสัปดาห์/รายเดือน
        dateInputRow.style.display = 'block';
        
        if (reportType === 'daily') {
            dateLabel.textContent = 'วันเริ่มต้น (Start Date):';
            dateLabel2.textContent = 'วันสิ้นสุด (End Date):';
            dateHelp.textContent = '📋 เลือกช่วงวันที่ที่ต้องการดูข้อมูลรายวัน';
            startDate.required = true;
            endDate.required = true;
        } else if (reportType === 'weekly') {
            dateLabel.textContent = 'วันเริ่มต้น (Start Date):';
            dateLabel2.textContent = 'วันสิ้นสุด (End Date):';
            dateHelp.textContent = '📊 เลือกช่วงวันที่ที่ต้องการดูข้อมูลรายสัปดาห์';
            startDate.required = true;
            endDate.required = true;
        } else if (reportType === 'monthly') {
            dateLabel.textContent = 'วันเริ่มต้น (Start Date):';
            dateLabel2.textContent = 'วันสิ้นสุด (End Date):';
            dateHelp.textContent = '📆 เลือกช่วงวันที่ที่ต้องการดูข้อมูลรายเดือน';
            startDate.required = true;
            endDate.required = true;
        }
    }
}

function search_data(){
  const reportType = document.getElementById("report_type").value;
  const y = document.getElementById("y").value;
  const startDate = document.getElementById("start_date").value;
  const endDate = document.getElementById("end_date").value;
  
  console.log("📌 Clicked Search Button. Report Type =", reportType, "Year =", y, "Start Date =", startDate, "End Date =", endDate);
  
  // ตรวจสอบตามประเภท report
  if (!reportType || reportType === '') {
    alert("กรุณาเลือกประเภทของ Report");
    return;
  }
  
  if (reportType === 'yearly') {
  if (y == "0") {
    alert("กรุณาเลือกปี");
    return;
    }
  } else if (reportType === 'daily' || reportType === 'monthly') {
    if (!startDate || !endDate) {
      alert("กรุณาเลือกวันเริ่มต้นและวันสิ้นสุด");
      return;
    }
    if (startDate > endDate) {
      alert("วันเริ่มต้นต้องไม่เกินวันสิ้นสุด");
      return;
    }
  }

  const xmlhttp = new XMLHttpRequest();
  xmlhttp.onreadystatechange = function() {
    if (this.readyState == 4) {
      console.log("📥 AJAX Done. Status:", this.status);
      if (this.status == 200) {
        document.getElementById("ottxtHint").innerHTML = this.responseText;
      } else {
        alert("❌ Error loading data");
      }
    }
  };
  
  // สร้าง URL พร้อม parameters
  let url = "Search.php?type=" + reportType;
  
  if (reportType === 'yearly') {
    url += "&y=" + y;
  } else {
    // สำหรับ daily, monthly ใช้ปีจาก start_date
    if (startDate) {
      const yearFromDate = new Date(startDate).getFullYear();
      url += "&y=" + yearFromDate;
    }
    if (startDate && endDate) {
      url += "&start_date=" + startDate + "&end_date=" + endDate;
    }
  }
  
  xmlhttp.open("GET", url, true);
  xmlhttp.send();
}




function closemodal3(){
  document.getElementById('id03').style.display = 'none';
  document.getElementById("ottxtHint").innerHTML = "";
}

function exportTableToExcel(tableID, filename = 'excel_data'){
  const tableSelect = document.getElementById(tableID);
  const dataType = 'application/vnd.ms-excel';
  const tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
  const downloadLink = document.createElement("a");
  document.body.appendChild(downloadLink);

  if(navigator.msSaveOrOpenBlob){
    const blob = new Blob(['\ufeff', tableHTML], { type: dataType });
    navigator.msSaveOrOpenBlob(blob, filename + '.xls');
  } else {
    downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
    downloadLink.download = filename + '.xls';
    downloadLink.click();
  }
}

function createPDF() {
  const table = document.getElementById('tblDatax');
  if (!table) {
    alert("ไม่พบข้อมูลตารางเพื่อพิมพ์ PDF");
    return;
  }
  const sTable = table.outerHTML;
  const style = `
    <style>
      @import url('https://fonts.googleapis.com/css2?family=Kanit&display=swap');
      body { font-family: 'Kanit', sans-serif; margin: 20px; }
      table { width: 100%; font-size: 16px; border-collapse: collapse; }
      th, td { border: 1px solid #666; padding: 6px; text-align: center; }
      h1 { text-align: center; font-size: 22px; margin-bottom: 20px; }
    </style>
  `;
  const win = window.open('', '', 'height=700,width=1200');
  win.document.write('<html><head><title>Rainfall Report</title>' + style + '</head><body>');
  win.document.write('<h1>Rainfall Report</h1>');
  win.document.write(sTable);
  win.document.write('</body></html>');
  win.document.close();
  win.print();
}


</script>




<!-- --------------------------------------------------------------------------Pop up 10 min on map------------------------------------------------------------------------------------------------------>
<script type="text/javascript">
function showRainfallChart(stationCode, stationName) {
    fetch(`get_10min_data.php?station_code=${stationCode}`)
        .then(response => response.json())
        .then(data => {
            if (!Array.isArray(data) || data.length === 0) {
                alert("ไม่มีข้อมูล 10 นาที");
                return;
            }

            const container = document.getElementById("popup-chart");
            container.innerHTML = "";

            // สร้าง div กราฟใหม่
            const chartDiv = document.createElement("div");
            chartDiv.id = "popup-chart-canvas";
            chartDiv.style.width = "200%";
            chartDiv.style.height = "100%";
            container.appendChild(chartDiv);

            // ✅ สร้าง dataPoints พร้อม toolTipContent (แบบ plain text)
            const dataPoints = data.map(row => {
                const dateStr = row.datetime || row.time || row.date || '';
                let displayDate = '';
                
                if (row.datetime) {
                    try {
                        const date = new Date(row.datetime);
                        if (!isNaN(date.getTime())) {
                            const months = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 
                                           'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
                            displayDate = `${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear() + 543}`;
                        }
                    } catch (err) {
                        displayDate = row.time || row.date || '';
                    }
                } else {
                    displayDate = row.time || row.date || '';
                }
                
                const rainfall = parseFloat(row.rainfall ?? row.measure ?? 0);
                const accumulated = parseFloat(row.accumulated ?? 0);
                
                // ✅ สร้าง tooltip text (ใช้ \n แทน <br/>)
                let tooltipText = `${displayDate}\n\n`;
                
                if (range === '24h' || range === 'today' || range === 'yesterday') {
                    tooltipText += `ปริมาณฝนรายชั่วโมง: ${rainfall.toFixed(2)}มม.\n`;
                } else {
                    tooltipText += `ปริมาณฝนรายวัน: ${rainfall.toFixed(2)}มม.\n`;
                }
                
                if (accumulated > 0) {
                    tooltipText += `\nปริมาณฝนสะสม${rangeText}: ${accumulated.toFixed(2)}มม.`;
                }
                
                return {
                    label: row.time || row.date || '',
                    y: rainfall,
                    accumulated: accumulated,
                    datetime: row.datetime || '',
                    toolTipContent: tooltipText
                };
            });

            const chart = new CanvasJS.Chart("popup-chart-canvas", {
                animationEnabled: true,
                theme: "light2",
                title: {
                    text: `🌧️ Rainfall (10 Minutes) - ${stationName}`,
                    fontSize: 24,
                    fontWeight: "bold",
                    padding: 10
                },
                axisX: {
                    title: "Time",
                    labelAngle: -45,
                    labelFontSize: 12,
                    interval: Math.ceil(dataPoints.length / 12),
                    intervalType: "number"
                },
                axisY: {
                    title: "Rainfall (mm)",
                    labelFontSize: 12
                },
                data: [{
                    type: "line",
                    lineColor: "#007acc",
                    markerColor: "#007acc",
                    markerSize: 4,
                    dataPoints: dataPoints
                }]
            });

            chart.render();
            document.getElementById("popup-modal").style.display = "block";
        })
        .catch(error => {
            console.error("เกิดข้อผิดพลาด:", error);
            alert("ไม่สามารถโหลดข้อมูลได้");
        });
}


</script>

<!------------------------------------------------------------------------ Popup Modal --------------------------------------------------------------------------------------->
<div id="popup-modal" class="w3-modal" style="display:none; z-index: 9999;">
  <div class="w3-modal-content w3-card-4" style="width: 90vw; max-width: 600px; height: 45vh; padding: 20px; border-radius: 10px; overflow-y: auto;">
    <span onclick="document.getElementById('popup-modal').style.display='none'" 
          class="w3-button w3-red w3-display-topright">&times;</span>
          <div id="popup-chart" style="width: 100%; height: 100%;"></div>

  </div>
</div>




<!-- Bootstrap JS Bundle (รวม Popper) -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
    <!-- Load jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <!-- Load Bootstrap -->
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <!-- 🚀 Modal Real Time - วางที่นี่! นอกทุก div เพื่อป้องกัน z-index stacking -->
    <!-- ✅ Modal กราฟฝน Real Time 10 นาที -->
    <div id="realTimeModal" class="w3-modal" style="display: none; z-index: 10003; position: fixed;">
    <div class="w3-modal-content" style="width: 95vw; max-width: 1200px; max-height: 97vh; border-radius: 12px; overflow: hidden; z-index: 10004; position: relative;">
        
        <!-- 🔵 แถบหัว modal แบบไล่สีฟ้าอ่อน -->
        <div class="w3-container w3-padding"
             style="
                background: linear-gradient(135deg, #b3e5fc 0%, #81d4fa 50%, #4fc3f7 100%);
                color: #004d6f;
             ">
             
            <span onclick="closeRealTimeModal();" 
                class="w3-button w3-hover-red w3-display-topright" 
                style="font-size: 28px; color:rgb(0, 1, 1); font-weight: bold;">
                &times;
            </span>
            
            <h3 class="w3-center" id="modalTitle" style="margin: 10px 0; color:#004d6f;">
                กราฟปริมาณน้ำฝนน้ำฝน (Real Time Rainfall Data)
            </h3>
        </div>

            
            <div class="w3-container" style="padding: 20px;">
                <!-- ✅ Controls -->
                <div class="w3-row-padding" style="margin-bottom: 10px;">
                    <div class="w3-third">
                        <label><b>ช่วงเวลา (Time Range):</b></label>
                        <select id="timeRange" class="w3-select w3-border w3-round" style="margin-top: 5px;" onchange="toggleDateInputs();">
                            <option value="24h">ฝน 24 ชั่วโมง</option>
                            <option value="today">ฝนวันนี้</option>
                            <option value="yesterday">ฝนวานนี้</option>
                            <option value="3d">ฝน 3 วัน</option>
                            <option value="5d">ฝน 5 วัน</option>
                            <option value="7d">ฝน 7 วัน</option>
                            <option value="15d">ฝน 15 วัน</option>
                            <option value="monthly">ฝนรายเดือน</option>
                            <option value="yearly">ฝนรายปี</option>
                        </select>
                    </div>
                    <div class="w3-third">
                        <label><b>สถานี (Station):</b></label>
                        <select id="selectedStation" class="w3-select w3-border w3-round" style="margin-top: 5px;">
                            <option value="">== เลือกสถานี ==</option>
                            <?php
                            if (!empty($allStations)) {
                                foreach ($allStations as $station) {
                                    echo '<option value="' . htmlspecialchars($station['station_code']) . '">' . 
                                         htmlspecialchars($station['station_name']) . ' (' . 
                                         htmlspecialchars($station['station_code']) . ')</option>';
                                }
                            } else {
                                echo '<option value="">ไม่มีข้อมูลสถานี</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="w3-third" style="padding-top: 40px;">
                        <button onclick="loadRealTimeChart();" class="w3-button w3-blue w3-round-large" style="width: 100%;">
                            แสดง (Show)
                        </button>
                    </div>
                </div>
                
                <!-- ✅ Input Fields สำหรับเลือกวันที่ (แสดงเมื่อเลือก yesterday, 3d, 5d, 7d, 15d) -->
                <div class="w3-row-padding" id="dateInputRow" style="margin-bottom: 15px; display: none;">
                    <div class="w3-half">
                        <label><b>วันที่เริ่มต้น (Start Date):</b></label>
                        <input type="date" id="realtime_start_date" class="w3-input w3-border w3-round" style="width: 100%; margin-top: 5px;">
                    </div>
                    <div class="w3-half" style="padding-left: 15px;">
                        <label><b>วันที่สิ้นสุด (End Date):</b></label>
                        <input type="date" id="realtime_end_date" class="w3-input w3-border w3-round" style="width: 100%; margin-top: 5px;">
                    </div>
                </div>
                
                <!-- ✅ Dropdown เดือนและปี (แสดงเมื่อเลือก monthly หรือ yearly) -->
                <div class="w3-row-padding" id="dateDropdownRow" style="margin-bottom: 15px; display: none;">
                    <div class="w3-third" id="monthSelectContainer">
                        <label><b>เดือน:</b></label>
                        <select id="monthSelect" class="w3-select w3-border w3-round" style="margin-top: 5px;">
                            <option value="">== เลือกเดือน ==</option>
                            <option value="1">มกราคม</option>
                            <option value="2">กุมภาพันธ์</option>
                            <option value="3">มีนาคม</option>
                            <option value="4">เมษายน</option>
                            <option value="5">พฤษภาคม</option>
                            <option value="6">มิถุนายน</option>
                            <option value="7">กรกฎาคม</option>
                            <option value="8">สิงหาคม</option>
                            <option value="9">กันยายน</option>
                            <option value="10">ตุลาคม</option>
                            <option value="11">พฤศจิกายน</option>
                            <option value="12">ธันวาคม</option>
                        </select>
                    </div>
                    <div class="w3-third">
                        <label><b>ปี:</b></label>
                        <select id="yearSelect" class="w3-select w3-border w3-round" style="margin-top: 5px;">
                            <option value="">== เลือกปี ==</option>
                            <?php
                            $year_now = date("Y");
                            for ($y = 2008; $y <= $year_now; $y++) {
                                $selected = ($y == $year_now) ? ' selected' : '';
                                echo '<option value="'.$y.'"'.$selected.'>'.$y.'</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="w3-third" id="dateDropdownHint" style="padding-top: 25px;">
                        <p style="color: #666; font-size: 12px; margin: 0;">📅 เลือกเดือนและปีที่ต้องการดูข้อมูล</p>
                    </div>
                </div>
                
                <!-- ✅ Main Chart -->
                <div id="mainChartContainer" style="height: 220px; width: 100%; margin-bottom: 8px; padding-bottom: 40px;"></div>
                
                <!-- ✅ Overview Chart -->
                <div id="overviewChartContainer" style="height: 220px; width: 100%; margin-bottom: 8px; padding-bottom: 35px;"></div>
                
                <!-- ✅ Legend -->
                <div style="text-align: center; margin-top: 20px;">
                    <span style="display: inline-block; margin: 0 10px;">
                        <span style="display: inline-block; width: 15px; height: 15px; background-color:rgba(175, 238, 238, 0.6); border-radius: 50%; margin-right: 5px;"></span>
                        ปริมาณฝนรายชั่วโมง
                    </span>
                </div>
                
                <!-- ✅ Instructions -->
                <div style="text-align: center; margin-top: 6px; color: #666; font-size: 11px;">
                    *สามารถซูมกราฟได้ โดยคลิกเมาส์ซ้ายค้างลากคลุมบนกราฟในช่วงเวลาที่ต้องการซูม
                </div>
            </div>
        </div>
    </div>
    
</body>
</html>



<!-- add data -->
<div id="id02" class="w3-modal" style="display:none;">
  <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="width: 90vw; max-width: 750px; border-radius: 12px; overflow: hidden;">

    <div class="w3-container w3-blue-grey">
      <span onclick="closemodal2();" class="w3-button w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      <h3 class="w3-center" style="padding: 15px 0;">Add Rainfall Data</h3>
    </div>

    <div class="w3-container" style="padding: 20px; background-color: #f9f9f9;">
      <div class="w3-row-padding w3-margin-bottom">
        <div class="w3-half">
          <label><b>🌧️ Rainfall (mm):</b></label>
          <input class="w3-input w3-border w3-round" type="number" name="measure" id="measure" required>
        </div>
        <div class="w3-half">
          <label><b>📅 Date:</b></label>
          <input class="w3-input w3-border w3-round" type="datetime-local" name="datein" id="datein">
        </div>
      </div>

      <div class="w3-row-padding w3-margin-bottom">
        <div class="w3-half">
          <label><b>📍 Location:</b></label>
          <select class="w3-select w3-border w3-round" name="place" id="place" required>
            <option value="">======= Select Station =======</option>
            <?php
              $strSQL_station = "SELECT * FROM basestation WHERE status = '1'";
              $objQuery_station = $mysqli->query($strSQL_station);
              while($objResult_station = mysqli_fetch_array($objQuery_station,MYSQLI_ASSOC)){
                echo '<option value="'.$objResult_station["station_code"].'">'.$objResult_station["station_name"].'</option>';
              }
            ?>
          </select>
        </div>
      </div>

      <div class="w3-row-padding w3-margin-top">
        <button onclick="add_data();" type="button" class="w3-button w3-block w3-round w3-green w3-hover-dark-green">
           Submit
        </button>
      </div>
    </div>

    <div class="w3-container w3-light-grey w3-padding w3-border-top">
      <button onclick="closemodal2();" type="button" class="w3-button w3-red w3-round"> Cancel</button>
    </div>

  </div>
</div>

<!-- add data -->

<script type="text/javascript">

   
  function add_data() {
         
        var measure = document.getElementById('measure').value;
        var datein = document.getElementById('datein').value;
        var place = document.getElementById('place').value;

        if(!measure || !datein || !place){
           alert("กรุณาใส่ข้อมูลให้ครบ");
           return;
        }
       
        var xmlhttp = new XMLHttpRequest();
        xmlhttp.onreadystatechange = function() {
          if (this.readyState == 4 && this.status == 200) {

            if(this.responseText == 1){
               alert("บันทึกสำเร็จ");
               window.location.reload();
            }else{
               alert("บันทึกผิดพลาด");
            } 
          }
        };
        xmlhttp.open("GET","add_new_data.php?measure="+measure+"&datein="+datein+"&place="+place,true);
        xmlhttp.send();
  }

  function closemodal2(){
     document.getElementById('id02').style.display='none';
     document.getElementById('measure').value = "";
     document.getElementById('datein').value = "";
     document.getElementById('place').value = "";
  }
</script>


<!--------------------------------------------------------------------------------------------------------------------------------------------------------------------!

------Add Station Modal -->
<div id="add_station" class="w3-modal" style="display:none;">
  <div class="w3-modal-content w3-card-4 w3-animate-zoom" 
       style="width: 90vw; max-width: 500px; border-radius: 16px; overflow: hidden; 
              background: linear-gradient(to bottom right, #e0f7fa, #b2ebf2); 
              box-shadow: 0 10px 25px rgba(0,0,0,0.2);">

    <div class="w3-container" style="background: linear-gradient(to right, #81d4fa, #4fc3f7); color: white;">
      <span onclick="closeaddstation();" 
            class="w3-button w3-hover-red w3-display-topright" 
            title="Close Modal" style="font-size: 24px;">&times;</span>
      <h3 class="w3-center" style="padding: 15px 0; font-weight: bold;">
        Add New Station
      </h3>
    </div>

    <div class="w3-container" style="padding: 24px;">
      <div class="w3-row-padding w3-margin-bottom">
        <label><b>ชื่อสถานี (Station Name):</b></label>
        <input class="w3-input w3-border w3-round-large" type="text" id="station_name" required>
      </div>

      <div class="w3-row-padding w3-margin-bottom">
        <div class="w3-half">
          <label><b>ละติจูด (Latitude):</b></label>
          <input class="w3-input w3-border w3-round-large" type="number" step="any" id="station_lat" required>
        </div>
        <div class="w3-half">
          <label><b>ลองจิจูด (Longitude):</b></label>
          <input class="w3-input w3-border w3-round-large" type="number" step="any" id="station_long" required>
        </div>
      </div>

      <div class="w3-row-padding w3-margin-bottom">
        <label><b>วันที่บันทึก (Date Record):</b></label>
        <input class="w3-input w3-border w3-round-large" type="datetime-local" id="station_date" required>
      </div>

      
      <div class="w3-row-padding" style="display: flex; justify-content: space-between; gap: 10px;">
        <button onclick="submit_station();" 
                type="button" 
                class="w3-button w3-green w3-round-large" 
                style="flex: 1; font-weight: bold;">
          ✅ Add Station
        </button>
        <button onclick="closeaddstation();" 
                type="button" 
                class="w3-button w3-red w3-round-large" 
                style="flex: 1;">
          ❌ Cancel
        </button>
      </div>
    </div>



<script>
  function openaddstation() {
    document.getElementById('add_station').style.display = 'block';
  }

  function closeaddstation() {
    document.getElementById('add_station').style.display = 'none';
    document.getElementById('station_name').value = "";
    document.getElementById('station_lat').value = "";
    document.getElementById('station_long').value = "";
    
  }

  function submit_station() {
  const name = document.getElementById('station_name').value.trim();
  const lat = document.getElementById('station_lat').value;
  const lng = document.getElementById('station_long').value;
  const date_record = document.getElementById('station_date').value;

  if (!name || !lat || !lng || !date_record) {
    alert("กรุณากรอกข้อมูลให้ครบ");
    return;
  }

  const xhr = new XMLHttpRequest();
  xhr.open("GET", `add_station.php?name=${encodeURIComponent(name)}&lat=${lat}&long=${lng}&date_record=${encodeURIComponent(date_record)}`, true);
  xhr.onload = function () {
    console.log("Response:", xhr.responseText); // debug เพิ่มเติม
    if (xhr.status === 200 && xhr.responseText.trim() === "1") {
      alert("เพิ่มสถานีสำเร็จ");
      window.location.reload();
    } else {
      alert("ไม่สามารถเพิ่มสถานีได้");
    }
  };
  xhr.send();
}
</script>



