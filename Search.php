<?php
require_once("connect.php");

$year = isset($_GET['y']) ? intval($_GET['y']) : date('Y');
$reportType = isset($_GET['type']) ? $_GET['type'] : 'yearly';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : null;
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : null;

// ดึงสถานี
$query_station = $mysqli->query("SELECT station_code, station_name FROM basestation WHERE status = '1'");
$stations = [];
while ($row = $query_station->fetch_assoc()) {
    $stations[$row['station_code']] = $row['station_name'];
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
    padding: 8px;
    text-align: center;
    white-space: nowrap;
}

#tblDatax th {
    background: linear-gradient(to right, #1976d2, #1565c0);
    color: white;
    font-weight: bold;
    position: sticky;
    top: 0;
    z-index: 10;
    border: 1px solid #0d47a1;
}

#tblDatax thead tr:first-child th {
    background: linear-gradient(to right, #1976d2, #1565c0);
    font-size: 15px;
    padding: 12px;
}

#tblDatax thead tr:last-child th {
    background: #e3f2fd;
    color: #1565c0;
    font-size: 13px;
    padding: 10px;
}

/* ✅ สีสลับกันสำหรับแต่ละสถานี (โทนฟ้าพาสเทล) */
#tblDatax tbody td.station-0,
#tblDatax thead tr:last-child th.station-0 {
    background-color: rgba(230, 248, 255, 0.6) !important; /* Very light blue pastel */
}

#tblDatax tbody td.station-1,
#tblDatax thead tr:last-child th.station-1 {
    background-color: rgba(200, 230, 255, 0.6) !important; /* Light blue pastel */
}

#tblDatax tbody td.station-2,
#tblDatax thead tr:last-child th.station-2 {
    background-color: rgba(173, 216, 250, 0.6) !important; /* Pastel blue */
}

#tblDatax tbody td.station-3,
#tblDatax thead tr:last-child th.station-3 {
    background-color: rgba(175, 238, 238, 0.6) !important; /* Pale turquoise */
}

#tblDatax tbody tr:nth-child(even) {
    background-color: #f9f9f9;
}

#tblDatax tbody tr:hover {
    background-color: #e8f5e9;
    transition: background-color 0.2s;
}

#tblDatax tr.total-row td {
    background-color: #fff59d !important;
    font-weight: bold;
    border: 2px solid #f57f17;
    font-size: 14px;
}

#tblDatax tr.rainy-row td {
    background-color: #b2fab4 !important;
    font-weight: bold;
    border: 2px solid #388e3c;
    font-size: 14px;
}

#tblDatax td {
    font-size: 13px;
}

#tblDatax td[style*="fff9c4"] {
    background-color: #fff9c4 !important;
}
</style>
CSS;

// เรียกใช้ฟังก์ชันตามประเภท report
switch($reportType) {
    case 'daily':
        include 'Search_daily.php';
        break;
    case 'weekly':
        include 'Search_weekly.php';
        break;
    case 'monthly':
        include 'Search_monthly.php';
        break;
    case 'yearly':
    default:
        include 'Search_yearly.php';
        break;
    }
?>
