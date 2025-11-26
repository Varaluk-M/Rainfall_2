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
$station_codes = ["1", "2", "3"];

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
$types = str_repeat('s', count($params)); // กำหนดประเภทเป็น string ('s') สำหรับแต่ละค่าที่ส่งเข้าไป

// Bind พารามิเตอร์เข้าไปใน Query
$query->bind_param($types, ...$params);

// ดำเนินการ Query
$query->execute();
$result = $query->get_result();

// เก็บข้อมูลแต่ละสถานีใน array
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

// ตรวจสอบผลลัพธ์
$Accumulate =  json_encode($stations);
/****************************************************************ดึงข้อมูล rainfall มาเเสดงใน map ******************************************/




$MeasureDatabycode = []; // เก็บค่าการวัดตาม location
$locations = [1, 2, 3]; // รายการ location ที่ต้องการดึงข้อมูล เพิ่ม location ได้ 
foreach ($locations as $location) {
    $query = "
        SELECT * 
        FROM rainfalldata 
        WHERE location = '$location' 
        AND DATE(date_record) = CURDATE() - INTERVAL 1 DAY 
        ORDER BY no DESC 
        LIMIT 1
    ";

    $result = mysqli_query($mysqli, $query); // รัน SQL Query
    $row = mysqli_fetch_assoc($result); // ดึงข้อมูลแถวแรก

    // ตรวจสอบและเก็บข้อมูล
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

// เก็บข้อมูลพิกัดสถานีในรูปแบบ JSON
$locationData = [];
while ($row = mysqli_fetch_assoc($query)) {
    if (is_numeric($row['lat']) && is_numeric($row['long'])) {
        $locationData[] = [
            'name' => $row['station_name'],
            'lat' => floatval($row['lat']),
            'long' => floatval($row['long']),
            'rainfall' => $MeasureDatabycode[$row['station_code']]
        ];
    }
}


// แปลงข้อมูลเป็น JSON
$locationDataJSON = json_encode($locationData, JSON_UNESCAPED_UNICODE);
if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error encoding JSON: " . json_last_error_msg());
}

// แปลงข้อมูล Station Data เป็น JSON
$stationDataJSON = json_encode($stationData, JSON_UNESCAPED_UNICODE);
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

    <style>
        body {
            margin: 0; height: 100vh; 
            display: flex; 
            flex-direction: column;
            font-family: Arial, sans-serif;
            background-color:rgb(255, 255, 255);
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


        .footer {
            text-align: center;
            padding: 15px;
            background:linear-gradient(to left,rgb(208, 213, 214), rgb(39, 39, 40));
            color: #ffffff;
            margin-top: 20px;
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
        <!-- แถบค้นหา -->
        <form action="#" method="get" style="display: flex; align-items: center;">
            <input type="date" name="search_date" value="<?php echo isset($_GET['search_date']) ? $_GET['search_date'] : date('Y-m-d'); ?>" style="padding: 5px; font-size: 16px; border: 1px solid #ccc; border-radius: 5px;">
            <button type="submit" style="margin-left: 5px; padding: 5px 10px; background-color: #4a5568; color: white; border: none; border-radius: 5px; cursor: pointer;">Search</button>
        </form>
    </div>
</header>










<div class="container">
    <div class="row">
        <!-- Station Map -->
        <div class="col-md-4">
        <div id="date-bar" style="
                text-align: center; 
                margin: 10px 0; 
                padding: 15px; 
                background: linear-gradient(to right, #6ec1e4, #2980b9); 
                color: white; 
                border-radius: 10px;">
    <h3 id="yesterday-date"></h3>
</div>
<div style="background-color: rgba(226, 234, 234, 0.98); padding: 20px; border-radius: 10px;">
    <div id="map" style="width: 100%; height: 500px; border: 1px solid #ccc; border-radius: 10px;"></div>

    <!-- แถบคำอธิบาย Criteria -->
    <div style="display: flex; justify-content: center; align-items: center; margin-top: 15px; gap: 3px;">
        <div style="background: linear-gradient(to right,rgb(191, 180, 208),rgb(151, 118, 196)); color: black; padding: 5px 12px; border-radius: 8px; font-weight: bold; text-align: center; display: flex; align-items: center; justify-content: center;">
            Criteria daily rainfall
        </div>
        <div style="background:linear-gradient(to right,rgb(151, 219, 230),rgb(55, 173, 216)); color: black; padding: 5px 12px; border-radius: 8px; text-align: center; display: flex; align-items: center; justify-content: center;">
            &lt; 85 mm
        </div>
        <div style="background:linear-gradient(to right,rgb(249, 228, 112),rgb(250, 241, 65)); color: black; padding: 5px 12px; border-radius: 8px; text-align: center; display: flex; align-items: center; justify-content: center;">
            85 - 140 mm
        </div>
        <div style="background:linear-gradient(to right,rgb(250, 151, 151),rgb(239, 74, 74)); color: black; padding: 5px 12px; border-radius: 8px; text-align: center; display: flex; align-items: center; justify-content: center;">
            &gt; 140 mm
        </div>
    </div>
</div>


    </div>

        <!-- Rainfall Dashboard -->
        <div class="col-md-8">
            <h3 class="mb-4"></h3>
            <div id="dashboard"></div>
        </div>
    </div>
</div>

<div class="footer">
    © V1/2024 Hongsa Power <br>
    Powered by Mine Geology
</div>
<!------------------------------------------------เพิ่มเเถบวันที่บนแผนที่--------------------------------------------------------------------------------------------->

<script>

function displayDateFromQuery() {
    const urlParams = new URLSearchParams(window.location.search);
    const searchDate = urlParams.get('search_date');

    let displayDate;

    if (searchDate) {
        // ถ้ามีค่าจาก GET แปลงเป็นวันที่ในรูปแบบที่ต้องการ
        const date = new Date(searchDate);
        const options = { day: '2-digit', month: 'short', year: 'numeric' };
        displayDate = date.toLocaleDateString('en-GB', options);
    } else {
        // ถ้าไม่มีค่าจาก GET ให้ใช้วันที่เมื่อวานเป็นค่าเริ่มต้น
        const yesterday = new Date();
        yesterday.setDate(yesterday.getDate() - 1);
        const options = { day: '2-digit', month: 'short', year: 'numeric' };
        displayDate = yesterday.toLocaleDateString('en-GB', options);
    }

    // แสดงวันที่ใน #yesterday-date
    const yesterdayDateElement = document.getElementById('yesterday-date');
    yesterdayDateElement.textContent = `Rainfall Data On ${displayDate}`;
}

// เรียกฟังก์ชันเมื่อโหลดหน้าเสร็จ
document.addEventListener('DOMContentLoaded', displayDateFromQuery);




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
    layers: [openStreetMapLayer] // กำหนด OpenStreetMap เป็นเลเยอร์เริ่มต้น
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
    const { name, lat, long, rainfall } = station;

    if (lat && long) {
        const latLng = [lat, long];
        coordinates.push(latLng);

        const tooltipClass = getTooltipClass(rainfall);
        const icon = `<span style="font-size: 16px; margin-right: 5px;">🌧️</span>`;

        // เพิ่ม Marker ที่เป็นหมุดหรือธง
        L.marker(latLng, { icon: flagIcon }) // ใช้ไอคอนที่สร้าง
            .addTo(map)
            .bindTooltip(
                `
                <div class="custom-tooltip ${tooltipClass}">
                    ${icon} ${name} <br>
                    ${rainfall !== null ? rainfall + " mm" : "N/A"}
                </div>
                `,
                { permanent: true, direction: 'top' }
            );
    }
});

// ตั้งค่าขอบเขตของแผนที่ให้พอดีกับตำแหน่งที่มีข้อมูล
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

// รับค่าจาก URL สำหรับวันที่ค้นหา (search_date)
const urlParams = new URLSearchParams(window.location.search);
const selectedDate = urlParams.get('search_date') || new Date().toISOString().split('T')[0]; // ถ้าไม่มีค่าให้ใช้วันที่ปัจจุบัน

console.log('Selected Date:', selectedDate); // ตรวจสอบวันที่ที่เลือกจาก URL

// ฟังก์ชันเพื่อค้นหาน้ำฝนตามวันที่ที่เลือก
function getRainfallForDate(stationData, selectedDate) {
    // แปลงวันที่ที่เลือกเป็นรูปแบบ YYYY-MM-DD
    const selectedDateFormatted = new Date(selectedDate).toISOString().split('T')[0];

    // ค้นหาข้อมูลน้ำฝนของวันที่ที่เลือก
    const foundData = stationData.last7DaysRainfall.find(data => {
        const dataDate = new Date(data.date).toISOString().split('T')[0];
        return dataDate === selectedDateFormatted;
    });

    console.log(`Selected Date: ${selectedDateFormatted}`); // ตรวจสอบวันที่
    console.log('Found Data:', foundData); // ตรวจสอบข้อมูลที่พบ

    return foundData ? foundData.rainfall : 0; // ถ้าไม่พบข้อมูลให้คืนค่า 0
}

// สมมติว่า X คือ stationData และ Y คือ Accumulate
const X = stationData;
const Y = Accumulate;

// เชื่อมข้อมูลจาก X และ Y โดยใช้ station_code
X.forEach(station => {
    // ค้นหาคู่ที่ตรงกันจาก Y โดยใช้ station_code
    const match = Y.find(y => y.station_code === station.station_code);

    if (match) {
        // หากพบการจับคู่ จะรวมข้อมูล
        station.totalRainfall = match.totalRainfall;
        station.rainDays = match.rainDays;
        station.totalDaysInMonth = match.totalDaysInMonth;
    } else {
        // หากไม่พบการจับคู่ กำหนดค่าเริ่มต้น
        station.totalRainfall = 0;
        station.rainDays = 0;
        station.totalDaysInMonth = '0';
    }
});

// แสดงข้อมูลสถานีใน Dashboard
const dashboard = document.getElementById('dashboard');

X.forEach(station => {
    const stationContainer = document.createElement('div');
    stationContainer.className = 'station-container';

    // ดึงข้อมูลน้ำฝนตามวันที่ที่เลือก
    const selectedDateRainfall = getRainfallForDate(station, selectedDate);

    // สร้าง HTML สำหรับแสดงข้อมูล
    stationContainer.innerHTML = `
        <div 
            class="${getRainfallColor(selectedDateRainfall)}"
            style="display: flex; justify-content: space-between; align-items: center; padding: 5px; border-radius: 5px;">
            <h3 style="font-weight: bold;">${station.station_name}</h3>
            <h3>Rainfall on ${selectedDate}: <span>${selectedDateRainfall} mm</span></h3>
        </div>
        
        <div class="chart-row">
            <div id="chart7Days-${station.station_code}" class="chart-container"></div>
            
            <div class="rainfall-widget" style="--progress-angle: calc(${station.rainDays} / ${station.totalDaysInMonth} * 360deg);">
                <div class="semi-circle"></div>
                <div class="rainfall-center">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 50 50">
                        <path d="M25 0C25 0 10 18 10 30C10 40 18 50 25 50C32 50 40 40 40 30C40 18 25 0 25 0Z" />
                    </svg>
                    <span>${station.totalRainfall} mm</span>
                </div>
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
});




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





</script>

<!-- Bootstrap JS Bundle (รวม Popper) -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
    <!-- Load jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <!-- Load Bootstrap -->
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
</body>
</html>
