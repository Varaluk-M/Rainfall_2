<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>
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
    <html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diff Graph</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" integrity="sha384-IQsoLXl5PILFhosVNubq5LC7Qb9DXgDA9i+tQ8Zj3iwWAwPtgFTxbJ8NT4GN1R8p" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js" integrity="sha384-cVKIPhGWiC2Al4u+LWgxfKTRIcfu0JTxR+EQDz/bgldoEyl4H0zUF0QKbrJ0EcQF" crossorigin="anonymous"></script>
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
<a href="dashboard 2.php" class="w3-bar-item w3-button w3-padding"><i class="fa fa-bell fa-fw"></i>  Daily Report</a>
<a href="index.php" class="w3-bar-item w3-button w3-padding"><i class="fa fa-history fa-fw"></i>  Home</a>
<a href="#" class="w3-bar-item w3-button w3-padding"><i class="fa fa-cog fa-fw"></i>  Settings</a><br><br>
</div>
</nav>


<!-- Overlay effect when opening sidebar on small screens -->
<div class="w3-overlay w3-hide-large w3-animate-opacity" onclick="w3_close()" style="cursor:pointer" title="close side menu" id="myOverlay"></div>

<!-- !PAGE CONTENT! -->
<div class="w3-main" style="margin-left:330px;margin-top:15px;">




<!-- Header -->
<header class="w3-container" style="padding-top:22px">
<h1 class="w3-xxxlarge w3-text-black"><b> Rainfall Data</b> &nbsp;<i class="fa-solid fa-cloud-moon-rain"></i></h1>
<br><br>
</header>







 <!-- แผนที่ตั้งบ่อเหมือง -->
 <div class="container">
    <div class="row">
        <!-- Station Map Section -->
        <div class="col-md-8" style="margin-left: auto">
            <h5 class="text-black" style="font-size: 25px;">Station Map</h5>
            
            <?php 
            include('server.php');
            $sql = "SELECT * FROM location"; 
            $query = mysqli_query($conn, $sql);
            ?>

            <!-- Map Display -->
            <div id="map" style="width: 100%; height: 570px;"></div>
            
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
                    $latitude = $row['lat'];
                    $longitude = $row['long'];
                    $name = $row['name'];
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
        </div>
        

<!--###########################โค้ด####################################-->

<!-- ดึงข้อมูลจาก server -->
      
<?php include('server.php');
      
      $sql = "SELECT * FROM test WHERE DATE(published_at) = '$current_year1'ORDER BY published_at ASC LIMIT 24";
      $query = mysqli_query($conn,$sql);
      $num_rows = mysqli_num_rows($query);
      /*ตัวแปรตาราง*/
      $tbname = "tblData";
?>

<!-- search ตามวันที่ -->
    <!--<h5><b><span style="font-size: 30px;">Rainfall Data (Hongsa Power)</span></b></h5>-->

    <?php 

    if(@$_GET['date_search']){  
      $current_year1 = @$_GET['date_search'];
    }else{

      $current_year1 = date("Y-m-d");;
    } 
    ?>



<!--###########################โค้ดปริมาณน้ำฝนรายวัน####################################-->

<?php
$array_time = [];
$array_location = [];
$array_measure = [];
$array_date = [];
$av_measure = [];
$diff_array = [];
$nextMeasurement = null;

$labels = [];
$data = [];

while($result = mysqli_fetch_array($query, MYSQLI_ASSOC)) {
    $datetimeString = $result["published_at"];
    $date = substr($datetimeString, 0, 10);
    $time = substr($datetimeString, 11, 5);
    $starttime = date('H:i', strtotime('-1 hour', strtotime($datetimeString)));

    $array_time[] = $time;
    $array_location[] = $result["location"];
    $array_measure[] = $result["measure"];
    $array_date[] = $date;

    if ($nextMeasurement !== null) {
        $diff = $result["measure"] - $nextMeasurement;
        if ($result["measure"] == 0) {
            $diff = 0;
        }
        $diff_array[] = $diff;

        /*echo "<tr>";
        echo "  <td><div align='center'>" . $starttime . "-" . $time . "</div></td>";
        echo "  <td><div align='center'>" . $result["location"] . "</div></td>";
        echo "  <td><div align='center'>" . number_format($diff, 2) . "</div></td>";
        echo "  <td><div align='center'>" . $date . "</div></td>";
        echo "</tr>";*/

        $labels[] = $starttime . '-' . $time; 
        $data[] = $diff;
    }

    if ($result["measure"] != 0) {
        $nextMeasurement = $result["measure"];
    }
}

$filtered_diff_array = array_filter($diff_array, function($value) {
    return $value != 0;
});

if (count($filtered_diff_array) > 0) {
    $max_measure = max($filtered_diff_array);
    $min_measure = min($filtered_diff_array);
    $sum_measure = array_sum($filtered_diff_array);
    $av_measure = array_sum($filtered_diff_array) / count($filtered_diff_array);
} else {
    $max_measure = $min_measure = $sum_measure = $av_measure = 0;
}

/*echo "<tr><td colspan='4'><div align='center'>Average = " . number_format($av_measure,2) . ' '.'mm.'."</div></td></tr>";
echo "<tr><td colspan='4'><div align='center'>Maximum = " . number_format($max_measure,2) . ' '.'mm.'."</div></td></tr>";
echo "<tr><td colspan='4'><div align='center'>Minimum = " . number_format($min_measure,2) . ' '.'mm.'."</div></td></tr>";
echo "<tr><td colspan='4'><div align='center'>Summary = " . number_format($sum_measure,2) . ' '.'mm.'."</div></td></tr>";
*/
?>

<!--#########################################################################################################-->



<?php include('server.php');

$sql = "SELECT * FROM test WHERE DATE(published_at) = '$current_year1' AND measure !=0 ORDER BY published_at ASC LIMIT 24";
$query = mysqli_query($conn,$sql);
$num_rows = mysqli_num_rows($query);


    $array_time = [];
    $array_location = [];
    $array_measure = [];
    $array_date = [];
    $av_measure = [];
    $diff_array = [];
    $nextMeasurement = null; // ตัวแปรเก็บค่าการวัดก่อนหน้า
    $sevenAM = '07:00';
    $latestDiff = null; // ตัวแปรเก็บค่า sum ของ diff ทั้งหมด

while ($result = mysqli_fetch_array($query, MYSQLI_ASSOC)) {
// เเยกวันที่เเละเวลาออกจากกัน //
$datetimeString = $result["published_at"];
$date = substr($datetimeString, 0, 10); // Extract date (YYYY-MM-DD)
$time = substr($datetimeString, 11, 5);
$starttime = date('H:i', strtotime('-1 hour', strtotime($datetimeString)));

// ตรวจสอบว่าอยู่ในช่วงเวลา 7:00 ถึงเวลาปัจจุบันของวันนั้นหรือไม่
if ($time >= $sevenAM && ($date < date('Y-m-d') || ($date == date('Y-m-d') && $time <= date('H:i')))) {
  // คำนวณการลบ measurement รายชั่วโมง
  if ($nextMeasurement !== null) {
      $diff = $result["measure"] - $nextMeasurement; // เวลาปัจจุบันลบเวลาถัดไป
      $diff_array[] = $diff; // เพิ่ม diff ไปยัง diff_array
  }
  
  $nextMeasurement = $result["measure"]; // อัปเดตค่าการวัดก่อนหน้า
} elseif ($time < $sevenAM) {
  $nextMeasurement = $result["measure"]; // เก็บค่าเริ่มต้นของวันก่อนเวลา 7:00 AM
}
}

// คำนวณผลรวมของผลต่าง
if (!empty($diff_array)) {
$latestDiff = array_sum($diff_array); // เก็บค่า sum ของ diff ทั้งหมด
}

// แสดงผลรวมของ diff ทั้งหมด
if ($latestDiff !== null) {
//echo "<tr>";
//echo "  <td><div align='center'>" . $sevenAM . "-" . date('H:i') . "</div></td>";
//echo "  <td><div align='center'>" . number_format($latestDiff, 2) . "</div></td>";
//echo "</tr>";
}
?>
</table> 



<!--#########################################################################################################-->


  <!-- Data Display Section -->
        <?php
                    // Fetching the current date
            $date_now = date('Y-m-d', strtotime("now"));
        ?>


  <div class="col-md-4">
    <h3 class="card-title"><b>Date:</b> <?php echo $date_now; ?></h3>
    
    <!-- First Card -->
    <div class="card mb-3" style="background-color: #D8BFD8; color: #000000; padding: 20px; border-radius: 10px;">
        <div class="card-body">
            <div class="d-flex align-items-center">
                <i class="fas fa-clock" style="font-size: 40px; margin-right: 10px;"></i>
                <h4><?php echo "Time: " . $sevenAM . " A.M. - Present"; ?></h4>
            </div>
            <hr>
            <h4 class="text-right">
                <?php echo "Accumulated Rainfall: " . number_format($latestDiff, 2) . " mm."; ?>
            </h4>
                    </div>
                </div>
            </div>
        </div>
    </div>





<br><br>


<div class="row">
    <!-- Column with 12-span width -->
    <div class="col-sm-12" style="text-align: center; margin: 25px 0;">
        <!-- Header -->
        <h3 style="background-color: #AEC6CF; color: #000000; padding: 10px; border-radius: 0px;"><b>Station Data</b></h3>
        
        <!-- Nested row for Image and Feeds Sections -->
        <div class="row">
            <!-- Image Section -->
            <div class="col-sm-4">
                <?php
                // PHP code to display image
                echo '<img src="img/rainfallstation.png" alt="Description of image" width="450" height="350" style="display: block; margin: 15 auto;">';
                ?>
            </div>
          
            <!-- Feeds Section -->
            <div class="col-sm-8" style="margin-top: 30px;">
                <!-- Add margin-top to move the table down -->
                <h5></h5>
                <table class="w3-table w3-striped w3-white">
                    <style>
                        .w3-table td {
                            font-size: 20px;
                        }
                        .w3-table i {
                            font-size: 20px;
                        }
                    </style>
                    <tr>
                        <td><i class="fa fa-bell w3-text-orange w3-large"></i></td>
                        <td>Start measuring</td>
                        <td><i>07.00 A.M. (Everyday)</i></td>
                    </tr>
                    <tr>
                        <td><i class="fa fa-bookmark w3-text-blue w3-large"></i></td>
                        <td>Device information</td>
                        <td><i>เครื่องวัดน้ำฝน Tipping Bucket ยี่ห้อ RIKA รุ่น RK400-1 ขนาด 0.2 มม.</i></td>
                    </tr>
                    <tr>
                        <td><i class="fa fa-flag w3-text-red w3-large"></i></td>
                        <td>Location</td>
                        <td><i>Hongsa, Xayaboury province, Laos</i></td>
                    </tr>
                    <tr>
                        <td><i class="fa fa-mountain w3-text-grey w3-large"></i></td>
                        <td>Geographic location.</td>
                        <td><i> Latitude: 19.6978 <br> Longitute: 101.2772</i></td>  
                    </tr>
                    <tr>
                        <td><i class="fa fa-lightbulb w3-text-green w3-large"></i></td>
                        <td>Status</td>
                        <td><i style="color: green;"><b>online</b></i></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
<hr>




<!--#########################################################################################################-->
<div class="w3-container">
    <br>
    <h3 style="text-align: center;">Daily Accumulate Rainfall</h3>
    <br><br>
    <!--แสดงกราฟปริมาณน้ำฝนรายวัน-->
<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    #dailyChart {
        width:  auto; /* Full width of the parent container */
        height: auto; /* Adjust height automatically */
        max-width: 100%; /* Maximum width restriction */
    }
</style>



<!-- Canvas for Chart -->
<canvas id="dailyChart"></canvas>

<script>
    const labels = <?php echo json_encode($labels); ?>;
    const data = <?php echo json_encode($data); ?>;

    const ctx = document.getElementById('dailyChart').getContext('2d');
    const dailyChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Measurement Difference (mm)',
                data: data,
                borderColor: 'rgba(75, 192, 192, 1)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                borderWidth: 1
                
            }]
        },
        options: {
            scales: {
                x: {
                    beginAtZero: true
                },
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>
<br>
<div style="text-align: right;">
    <button class="w3-button w3-dark-grey">More Data  <i class="fa fa-arrow-right"></i></button>
</div>
    

        </div>
    </div>
</div>
  
<br><br><br><br><br><br><br>

    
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
</div>
</body>
</html>

