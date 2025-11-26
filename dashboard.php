<!DOCTYPE html>
<html>
<head>
<title>Rainfall Data</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
<link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
<style>
html,body,h1,h2,h3,h4,h5 {font-family: "Raleway", sans-serif}
</style>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>
    <meta charset="UTF-8">
    <title>Measurement Graph</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
</head>
<body class="w3-light-grey">






<!-- แสดงข้อมูลที่ user เลือก -->


      
          <?php 

          if(@$_GET['date_search']){  
            $current_year1 = @$_GET['date_search'];
            
          }else{

            $current_year1 = date("Y-m-d");;
            
          } 
          ?>





<!-- Top container -->
<div class="w3-bar w3-black w3-large" style="z-index:2">
  <!-- <button class="w3-bar-item w3-button w3-hide-large w3-hover-none w3-hover-text-light-grey" onclick="w3_open();"><i class="fa fa-bars"></i>  Menu</button> -->
  <span class="w3-bar-item w3-right">Rainfall Data Report (Mine Engineering)</span>
</div>

<!-- Sidebar/menu -->
<nav class="w3-sidebar w3-collapse w3-top w3-grey w3-animate-left" style="z-index:3;width:300px;" id="mySidebar"><br>
<div class="w3-container w3-row">
  <div class="w3-col s4">
    <img src="img/admin.jpg" class="w3-circle w3-margin-right" style="width:80px">
  </div>
  <div class="w3-col s8 w3-bar">
    <span><b>Welcome</b></strong></span><br>
    <a href="#" class="w3-bar-item w3-button"><i class="fa fa-envelope"></i></a>
    <a href="#" class="w3-bar-item w3-button"><i class="fa fa-user"></i></a>
    <a href="#" class="w3-bar-item w3-button"><i class="fa fa-cog"></i></a>
  </div>
</div>

<hr>
<div class="w3-container">
<h5>Dashboard</h5>
</div>
  <div class="w3-bar-block">
    <a href="#" class="w3-bar-item w3-button w3-padding-16 w3-hide-large w3-dark-grey w3-hover-black" onclick="w3_close()" title="close menu"><i class="fa fa-remove fa-fw"></i>  Close Menu</a>
    <a href="index.php" class="w3-bar-item w3-button w3-padding"><i class="fa fa-history fa-fw"></i>  Home</a>
    <a href="#" class="w3-bar-item w3-button w3-padding"><i class="fa fa-cog fa-fw"></i>  Settings</a><br><br>
  </div>
</nav>


<!-- Overlay effect when opening sidebar on small screens -->
<div class="w3-overlay w3-hide-large w3-animate-opacity" onclick="w3_close()" style="cursor:pointer" title="close side menu" id="myOverlay"></div>

<!-- !PAGE CONTENT! -->
<div class="w3-main" style="margin-left:300px;margin-top:15px;">

  <!-- Header -->
  <header class="w3-container" style="padding-top:22px">
  <h1 class="w3-xxxlarge w3-text-black"><b> Rainfall Data</b> &nbsp;<i class="fa-solid fa-cloud-moon-rain"></i></h1>

  </header>


  <div class="w3-panel">
    <div class="w3-row-padding" style="margin:0 -16px">
      <div class="w3-third">
          <!-- แผนที่ตั้งบ่อเหมือง -->
          <h5 class="w3-text-black" style="font-size: 20px;"> Station Map </h5>
          <!--<img src="img/rain.png" style="width:100%" alt="Google Regional Map">-->

          <?php include('server.php');
            // Your database query
            $sql = "SELECT * FROM location"; 
            $query = mysqli_query($conn, $sql);
          ?>

          <!-- HTML and JavaScript for the map -->
          <div id="map" style="width: 100%; height: 500px;"></div>
      </div>

      
      <script>
          // Initialize the map with a default view
          var map = L.map('map').setView([0, 0], 2); // Default view, adjust as needed

          L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}.png', {
            maxZoom: 15,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
          }).addTo(map);

          // Array to store marker coordinates
          var coordinates = [];

          <?php
          // Loop through the results and add markers
          while ($row = mysqli_fetch_assoc($query)) {
            // Get latitude, longitude, and name from the database
            $latitude = $row['lat'];
            $longitude = $row['long'];
            $name = $row['name']; // Ensure the 'name' column exists in your database

            // Output JavaScript to add a marker for each location
          ?>
            var latLng = [<?php echo $latitude; ?>, <?php echo $longitude; ?>];
            coordinates.push(latLng);

            L.marker(latLng)
                .addTo(map)
                .bindTooltip(
                    'Name: <?php echo addslashes($name); ?><br>Latitude: <?php echo $latitude; ?><br>Longitude: <?php echo $longitude; ?>',
                    { permanent: true, direction: 'top' }
                );
          <?php
          }
          ?>

          // Fit map to bounds
          if (coordinates.length > 0) {
              var bounds = L.latLngBounds(coordinates);
              map.fitBounds(bounds);
          }
      </script>

      <!-- ดึงข้อมูลจาก server -->
      <?php 
      $sql = "SELECT * FROM test WHERE DATE(published_at) = '$current_year1' ORDER BY published_at ASC LIMIT 24";
      $query = mysqli_query($conn,$sql);
      $num_rows = mysqli_num_rows($query);
      /*ตัวแปรตาราง*/
      $tbname = "tblData";
      ?>


      <!-- search ตามวันที่ -->
      <div class="w3-twothird">
          <h4><b><span style="font-size: 30px;">Rainfall Data (Hongsa Power)</span></b></h4>
          <div class="search-container">  <!-- เพิ่ม div container สำหรับ Flexbox -->
              <form id="form" action="Dashboard.php" method="get" target="iframe_target" >
                <label for="date_search"><b>Date:</b></label> 
                <input name="date_search" type="date" id="date_search" value="<?php echo isset($_GET["date_search"]) ? $_GET["date_search"] : ''; ?>">
                <input type="submit" value="Search" id="search" style="background-color: #ADD8E6;color:black; padding: 6px 18px; border: none; border-radius: 8px; font-size: 18px; cursor: pointer;"> 
                <!-- export to excel -->
                </form>
          </div>
          <br>
              <button onclick="exportTableToExcel('<?php echo $tbname; ?>')" id="export_excel" style="background-color: #B2D8B2; color:black; padding: 6px 18px; border: none; border-radius: 8px; font-size: 18px; cursor: pointer;">Export To Excel</button>  
              <button onclick="scrollToChart();" id="viewChartButton" style="background-color: #FFC0CB; color:black; padding: 6px 18px; border: none; border-radius: 8px; font-size: 18px; cursor: pointer;">View Chart</button>

              <br>
    
    
    <!-- ข้อมูลตาราง -->

    <br>  
    <table class="w3-table w3-striped w3-bordered w3-border w3-hoverable w3-white" border="1" id="tblData">
        <tr>
          <th colspan="4" style="text-align: center; font-size: 25px;">Rainfall data report</th>
        </tr>
        <tr>
          <th width="65"> <div align="center">Time</div></th>
          <th width="50"> <div align="center">Location</div></th>
          <th width="98"> <div align="center">Maesurement <br/>(mm.)</div></th>
          <th width="65"> <div align="center">Date</div></th>
        </tr>
        <?php
        $array_time = [];
        $array_location = [];
        $array_measure = [];
        $array_date = [];
        $diff_array = [];
        $nextMeasurement = null; // ตัวแปรเก็บค่าการวัดก่อนหน้า
        $previousTime = null; // ตัวแปรเก็บเวลาของข้อมูลก่อนหน้า

        $accumulatedMeasure = 0; // ตัวแปรสะสมค่าในกรณีที่ค่าเป็น 0 หลายครั้ง
        $waitingForNextNonZero = false; // ตัวแปรสำหรับตรวจสอบว่ากำลังรอค่าที่ไม่ใช่ 0 หรือไม่
        $lastNonZeroMeasure = null; // ตัวแปรเก็บค่าการวัดที่ไม่ใช่ 0 ล่าสุด
        $lastNonZeroTime = null; // ตัวแปรเก็บเวลาของการวัดที่ไม่ใช่ 0 ล่าสุด
        $lastNonZeroDate = null; // ตัวแปรเก็บวันที่ของการวัดที่ไม่ใช่ 0 ล่าสุด

        while($result = mysqli_fetch_array($query, MYSQLI_ASSOC)) {
            // เเยกวันที่เเละเวลาออกจากกัน
            $datetimeString = $result["published_at"];
            $date = substr($datetimeString, 0, 10); // Extract date (YYYY-MM-DD)
            $time = substr($datetimeString, 11, 5);

            // ตรวจสอบว่า previousTime มีค่าอยู่หรือไม่ (ใช้สำหรับกรณีนี้เป็นแถวแรก)
            if ($previousTime !== null) {
                // ตรวจสอบว่ามีช่วงเวลาที่ขาดหายไปหรือไม่ (เวลาปัจจุบันควรมากกว่า previousTime มากกว่า 1 ชั่วโมง)
                while (strtotime($time) > strtotime('+1 hour', strtotime($previousTime))) {
                    // เพิ่มเวลาที่ขาดหายไปทีละ 1 ชั่วโมง
                    $previousTime = date('H:i', strtotime('+1 hour', strtotime($previousTime)));
                    $starttime = date('H:i', strtotime('-1 hour', strtotime($previousTime)));

                    // แสดงแถวสำหรับเวลาที่ขาดหายไป
                    echo "<tr>";
                    echo " <td><div align='center'>" . $starttime . "-" . $previousTime . "</div></td>";
                    echo " <td><div align='center'>" . $result["location"] . "</div></td>";
                    echo " <td><div align='center'>0.00</div></td>"; // ค่า measurement เป็น 0 เพราะข้อมูลขาดหายไป
                    echo " <td><div align='center'>" . $date . "</div></td>";
                    echo "</tr>";
                }
            }

            // อัปเดตเวลาของข้อมูลก่อนหน้า
            $previousTime = $time;
            $starttime = date('H:i', strtotime('-1 hour', strtotime($time)));
            // คำนวณ measurement
            if ($nextMeasurement !== null) {
                if ($result["measure"] == 0) {
                    // ถ้า measure เป็น 0 ให้สะสมค่า accumulatedMeasure
                    //$accumulatedMeasure += $nextMeasurement;
                    //$waitingForNextNonZero = true;
                    $diff = 0;
                } else {
                    // ถ้า measure ไม่เป็น 0
                    if ($waitingForNextNonZero) {
                        // ถ้ากำลังรอค่าที่ไม่ใช่ 0 ให้นำ accumulatedMeasure มาลบจากค่าปัจจุบัน
                        $diff = ($accumulatedMeasure + $result["measure"]) - $nextMeasurement;
                        // รีเซ็ตค่า accumulatedMeasure หลังจากการคำนวณ
                        $accumulatedMeasure = 0;
                        $waitingForNextNonZero = false;
                    } else {
                        // คำนวณการลบ measurement ตามปกติ
                        $diff = $result["measure"] - $nextMeasurement;
                    }
                    // อัปเดตค่าการวัดล่าสุดที่ไม่ใช่ 0
                    $lastNonZeroMeasure = $result["measure"];
                    $lastNonZeroTime = $time;
                    $lastNonZeroDate = $date;
                }
                $diff_array[] = $diff;

                // ข้อมูลตาราง
                echo "<tr>";
                echo " <td><div align='center'>" . $starttime . "-" . $time . "</div></td>";
                echo " <td><div align='center'>" . $result["location"] . "</div></td>";
                echo " <td><div align='center'>" . number_format($diff, 2) . "</div></td>";
                echo " <td><div align='center'>" . $date . "</div></td>";
                echo "</tr>";
            }

            // อัปเดตค่าการวัดก่อนหน้า
            $nextMeasurement = $result["measure"];
        }

        // หลังจาก loop เสร็จสิ้น, ถ้า accumulatedMeasure ไม่เป็น 0 แสดงข้อมูลสุดท้ายของวันก่อนหน้า
        if ($accumulatedMeasure > 0) {
            $diff = $lastNonZeroMeasure - $accumulatedMeasure;
            echo "<tr>";
            echo " <td><div align='center'>" . $lastNonZeroTime . "-" . date('H:i', strtotime('+1 hour', strtotime($lastNonZeroTime))) . "</div></td>";
            echo " <td><div align='center'>" . $result["location"] . "</div></td>";
            echo " <td><div align='center'>" . number_format($diff, 2) . "</div></td>";
            echo " <td><div align='center'>" . $lastNonZeroDate . "</div></td>";
            echo "</tr>"; 
        }


    //<!--###############################แสดง row ของข้อมูล average ต่างๆ #############################################-->
 
    // Filter out zero values from $diff_array
        $filtered_diff_array = array_filter($diff_array, function($value) {
         return $value != 0;
        });
        
    
    //หาค่า max min summary
        if (count($filtered_diff_array) > 0) {
          $max_measure = max($filtered_diff_array);
          $min_measure = min($filtered_diff_array);
          $sum_measure = array_sum($filtered_diff_array);
        } else {
          $max_measure = 0;
          $min_measure = 0;
          $sum_measure = 0;
          $av_measure = 0;
        }
      
          // Calculate and Display Average Hourly Difference
        try {
          if (count($filtered_diff_array) > 0) {
            $av_measure = array_sum($filtered_diff_array) / count($filtered_diff_array);
          } else {
            $av_measure = 0;
          }
        } catch (DivisionByZeroError $e) {
          $av_measure = 0;
        }

        // Display the average measurement
        echo "<tr>";
        echo "<td colspan='4'><div align='center'>Average = " . number_format($av_measure,2) . ' '.'mm.'."</div></td>";
        echo "</tr>";

        // Display the maximum
        echo "<tr>";
        echo "<td colspan='4'><div align='center'>Maximum = " . number_format($max_measure,2) . ' '.'mm.'."</div></td>";
        echo "</tr>";

        // Display the minimum
        echo "<tr>";
        echo "<td colspan='4'><div align='center'>Minimum = " . number_format($min_measure,2) . ' '.'mm.'."</div></td>";
        echo "</tr>";

        // Display the  summary
        echo "<tr>";
        echo "<td colspan='4'><div align='center'>Summary = " . number_format($sum_measure,2) . ' '.'mm.'."</div></td>";
        echo "</tr>";
    ?>
    </table> 
    </div>         
  </div>
</div>
              <!-- Chart -->
              <canvas id="measurementChart"></canvas>
              <?php require_once('chart_daily.php');?>

      <!-- เลื่อนมาหากราฟ -->
        <script>
          function scrollToChart() {
    setTimeout(function() {
      document.getElementById('measurementChart').scrollIntoView({ behavior: 'smooth' });
    }, 10); // หน่วงเวลา 100 มิลลิวินาที
  }
        </script>


      </div>
    </div>
</div>
  

ฺ<br>
<!-- Footer -->
<footer class="w3-container w3-padding-20 w3-light-grey">
  <h3><div align="right">MINE ENGINEERING</div></h3>
  <p><div align="right">Powered by VRM Ver 1.00</a></p></div>
</footer>

  <!-- End page content -->
</div>

<script>
// Get the Sidebar
var mySidebar = document.getElementById("mySidebar");

// Get the DIV with overlay effect
var overlayBg = document.getElementById("myOverlay");

// Toggle between showing and hiding the sidebar, and add overlay effect
function w3_open() {
  if (mySidebar.style.display === 'block') {
    mySidebar.style.display = 'none';
    overlayBg.style.display = "none";
  } else {
    mySidebar.style.display = 'block';
    overlayBg.style.display = "block";
  }
}

// Close the sidebar with the close button
function w3_close() {
  mySidebar.style.display = "none";
  overlayBg.style.display = "none";
}
</script>



<!--java script การ export หน้าเป็นไฟล์ excel-->
<script>
function exportTableToExcel(tableID, filename = '') {
    var downloadLink;
    var dataType = 'application/vnd.ms-excel';
    var tableSelect = document.getElementById(tableID);
    var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');

    // Specify file name
    filename = filename ? filename + '.xls' : 'excel_data.xls';

    // Create download link element
    downloadLink = document.createElement("a");

    document.body.appendChild(downloadLink);

    if (navigator.msSaveOrOpenBlob) {
        var blob = new Blob(['\ufeff', tableHTML], { type: dataType });
        navigator.msSaveOrOpenBlob(blob, filename);
    } else {
        // Create a link to the file
        downloadLink.href = 'data:' + dataType + ', ' + tableHTML;

        // Setting the file name
        downloadLink.download = filename;

        // Triggering the function
        downloadLink.click();
    }
}
</script>


</body>
</html>











