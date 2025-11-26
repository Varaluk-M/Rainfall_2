
<?php 

if(@$_GET['date_search']) {  
    $current_year1 = @$_GET['date_search'];
} else {
    $current_year1 = date("Y-m-d");
} 
?>

<?php 
include ('server.php');

$sql = "SELECT * FROM test WHERE DATE(published_at) = '$current_year1' ORDER BY published_at ASC LIMIT 24";
$query = mysqli_query($conn,$sql);
$num_rows = mysqli_num_rows($query);

$array_time = [];
$array_location = [];
$array_measure = [];
$array_date = [];
$diff_array = [];
$datapoint2 = []; // เพิ่มเพื่อเก็บข้อมูลที่นำไปแสดงในกราฟ
$nextMeasurement = null;
$previousTime = null;
$accumulatedMeasure = 0;
$waitingForNextNonZero = false;
$lastNonZeroMeasure = null;
$lastNonZeroTime = null;
$lastNonZeroDate = null;

while($result = mysqli_fetch_array($query, MYSQLI_ASSOC)) {
    // แยกวันที่และเวลาออกจากกัน
    $datetimeString = $result["published_at"];
    $date = substr($datetimeString, 0, 10); // Extract date (YYYY-MM-DD)
    $time = substr($datetimeString, 11, 5);

    // ตรวจสอบว่ามีช่วงเวลาที่ขาดหายไปหรือไม่ (เวลาปัจจุบันควรมากกว่า previousTime มากกว่า 1 ชั่วโมง)
    if ($previousTime !== null) {
        while (strtotime($time) > strtotime('+1 hour', strtotime($previousTime))) {
            $previousTime = date('H:i', strtotime('+1 hour', strtotime($previousTime)));
            $starttime = date('H:i', strtotime('-1 hour', strtotime($previousTime)));
            //echo "<tr>";
            //echo " <td><div align='center'>" . $starttime . "-" . $previousTime . "</div></td>";
            //echo " <td><div align='center'>" . $result["location"] . "</div></td>";
            //echo " <td><div align='center'>0.00</div></td>"; // ค่า measurement เป็น 0 เพราะข้อมูลขาดหายไป
            //echo " <td><div align='center'>" . $date . "</div></td>";
            //echo "</tr>";
        }
    }

    // อัปเดตเวลาของข้อมูลก่อนหน้า
    $previousTime = $time;
    $starttime = date('H:i', strtotime('-1 hour', strtotime($time)));

    // คำนวณ measurement
    if ($nextMeasurement !== null) {
        if ($result["measure"] == 0) {
            $diff = 0;
        } else {
            if ($waitingForNextNonZero) {
                $diff = ($accumulatedMeasure + $result["measure"]) - $nextMeasurement;
                $accumulatedMeasure = 0;
                $waitingForNextNonZero = false;
            } else {
                $diff = $result["measure"] - $nextMeasurement;
            }
            $lastNonZeroMeasure = $result["measure"];
            $lastNonZeroTime = $time;
            $lastNonZeroDate = $date;
        }
        $diff_array[] = $diff;

        // ข้อมูลตาราง
        //echo "<tr>";
        //echo " <td><div align='center'>" . $starttime . "-" . $time . "</div></td>";
        //echo " <td><div align='center'>" . $result["location"] . "</div></td>";
        //echo " <td><div align='center'>" . number_format($diff, 2) . "</div></td>";
        //echo " <td><div align='center'>" . $date . "</div></td>";
        //echo "</tr>";
    }

    // อัปเดตค่าการวัดก่อนหน้า
    $nextMeasurement = $result["measure"];

    // เพิ่มค่าลงใน datapoint2 สำหรับกราฟ
    $datapoint2[] = array("label" => $time, "y" => $diff);
}

// หลังจาก loop เสร็จสิ้น, ถ้า accumulatedMeasure ไม่เป็น 0 แสดงข้อมูลสุดท้ายของวันก่อนหน้า
if ($accumulatedMeasure > 0) {
    $diff = $lastNonZeroMeasure - $accumulatedMeasure;
    //echo "<tr>";
    //cho " <td><div align='center'>" . $lastNonZeroTime . "-" . date('H:i', strtotime('+1 hour', strtotime($lastNonZeroTime))) . "</div></td>";
    //echo " <td><div align='center'>" . $result["location"] . "</div></td>";
    //echo " <td><div align='center'>" . number_format($diff, 2) . "</div></td>";
    //cho " <td><div align='center'>" . $lastNonZeroDate . "</div></td>";
    //echo "</tr>";
}

?>

<script>
window.onload = function () {
    var chart1 = new CanvasJS.Chart("chartContainer1", {
        animationEnabled: true,
        title:{
            text: "Rainfall Measurement"
        },
        axisX: {
            title: "Time",
            valueFormatString: "HH:mm"
        },
        axisY: {
            title: "Measurement (mm)",
            suffix: " mm"
        },
        legend:{
            cursor: "pointer",
            fontSize: 16,
            itemclick: toggleDataSeries
        },
        toolTip:{
            shared: true
        },
        data: [{
            name: "Measurement (mm)",
            type: "spline",
            yValueFormatString: "#0.00 mm",
            showInLegend: true,
            dataPoints: <?php echo json_encode($datapoint2, JSON_NUMERIC_CHECK); ?>
        }]
    });
    chart1.render();

    function toggleDataSeries(e){
        if (typeof(e.dataSeries.visible) === "undefined" || e.dataSeries.visible) {
            e.dataSeries.visible = false;
        } else {
            e.dataSeries.visible = true;
        }
        chart1.render();
    }
}
</script>

<div id="chartContainer1" style="height: 300px; width: 100%;"></div>
<script src="https://cdn.canvasjs.com/canvasjs.min.js"></script>

