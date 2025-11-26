<?php

  session_start();
  require_once("connect.php");

  if(@$_SESSION["no"]){
  
      $strSQL = "SELECT * FROM member WHERE no = '".$_SESSION["no"]."'";
      $objQuery = $mysqli->query($strSQL);
      $objResult = mysqli_fetch_array($objQuery,MYSQLI_ASSOC);

      if($objResult){
        $username = $objResult["username"];
        $session_data = "'1'";
      }else{
        $username = "Guest";
        $session_data = "'0'";
      }
    
   }else{
     $username = "Guest";
     $session_data = "'0'";
   }



  $year_now = date('Y',strtotime("now"));
  $datetime_now = date('Y-m-d H:i:s',strtotime("now"));
  $date_now = date('Y-m-d',strtotime("now"));
  $datec2=date_create($date_now);

  $month_name = array("Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec","Total");

  $year_previous = $year_now-1;

?>



<?php
//initial station
$station_name_array = [];
$station_code_array = [];

$strSQL_station = "SELECT * FROM basestation WHERE status = '1'";
$objQuery_station = $mysqli->query($strSQL_station);

while($objResult_station = mysqli_fetch_array($objQuery_station,MYSQLI_ASSOC)){
  $station_name_array[] = $objResult_station["station_name"];
  $station_code_array[] = $objResult_station["station_code"];

  //$station_code = $objResult_station["station_code"];
  //${"variable_array$station_code"} = array(); //array station variable   out put : variable_array1 = array()

}

//out put station_name_array  [1] => Hongsa Camp  [2] => Coal Stockyard
?>

<!DOCTYPE html>
<html>
<head>
<title>Mining Rainfall Data</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<script src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>
<script type="text/javascript" src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>

<style>
html,body,h1,h2,h3,h4,h5 {font-family: "Raleway", sans-serif}
div.ex1 {
  background-color: lightblue;
  width: 100%;
  height: 450px;
  overflow: auto;
}

div.ex2 {
  background-color: lightblue;
  width: 100%;
  height: 100%;
  overflow: auto;
}

table, th, td {
  border: 1px solid black;
  border-collapse: collapse;
}



</style>
</head>
<body class="w3-light-grey">

<!-- Top container -->
<div class="w3-bar w3-top w3-blue-grey w3-large" style="z-index:4">
  <button class="w3-bar-item w3-button w3-hide-large w3-hover-none w3-hover-text-light-grey" onclick="w3_open();"><i class="fa fa-bars"></i>  Menu</button>
  <span class="w3-bar-item w3-right">Mining Rainfall Data</span>
</div>

<!-- Sidebar/menu -->
<nav class="w3-sidebar w3-collapse w3-white w3-animate-left" style="z-index:3;width:220px;" id="mySidebar"><br>
  <div class="w3-container">
    <h5>Dashboard</h5>
    <div class="w3-col s8 w3-bar">
      <span>Welcome, <strong><?php echo $username;  ?></strong></span><br>
    </div>
  </div>
  <div class="w3-bar-block">
    <a href="#" class="w3-bar-item w3-button w3-padding-16 w3-hide-large w3-dark-grey w3-hover-black" onclick="w3_close()" title="close menu"><i class="fa fa-remove fa-fw"></i>  Close Menu</a>
    <a href="#" class="w3-bar-item w3-button w3-padding w3-blue"><i class="fa fa-users fa-fw"></i>  Overview</a>
    <a href="#" onclick="show_model3();" class="w3-bar-item w3-button w3-padding"><i class="fa fa-eye fa-fw"></i>  Search / Export</a>

    <a href="#" onclick="show_model1(<?php echo $session_data;  ?>)" class="w3-bar-item w3-button w3-padding"><i class="fa fa-cog fa-fw"></i>  Add Data</a>
    <a href="" class="w3-bar-item w3-button w3-padding"><i class="fa fa-search"></i> Daily Report</a>
    <?php
      
      if(@$_SESSION["admin"] == "1"){
         echo '<a href="admin/admin.php" target="_blank" class="w3-bar-item w3-button w3-padding"><i class="fa fa-user-o"></i>  Admin</a>';
      }

      if($session_data == "'1'"){
         echo '<a href="logout.php" class="w3-bar-item w3-button w3-padding"><i class="fa fa-backward"></i>  Logout</a>';
      }

    ?>


    <br><br>
  </div>
</nav>


<!-- Overlay effect when opening sidebar on small screens -->
<div class="w3-overlay w3-hide-large w3-animate-opacity" onclick="w3_close()" style="cursor:pointer" title="close side menu" id="myOverlay"></div>

<!-- !PAGE CONTENT! -->
<div class="w3-main" style="margin-left:220px;margin-top:43px;">

  <!-- Header -->
  <div class="w3-panel">
    <div class="w3-row-padding" style="margin:0 -16px">
      <div class="w3-third">
        <h5>Daily Status <?php echo date_format($datec2,"d-M-Y");  ?></h5>

        
          <iframe width="100%" height="225" src="https://embed.windy.com/embed2.html?lat=19.652&lon=101.309&detailLat=19.653&detailLon=101.346&width=600&height=225&zoom=10&level=surface&overlay=wind&product=ecmwf&menu=&message=&marker=&calendar=now&pressure=true&type=map&location=coordinates&detail=&metricWind=km%2Fh&metricTemp=%C2%B0C&radarRange=-1" frameborder="0"></iframe>


          <a class="weatherwidget-io" href="https://forecast7.com/en/19d70101d34/hongsa/" data-label_1="HONGSA" data-label_2="WEATHER" data-theme="original" >HONGSA WEATHER</a>
          <script>
          !function(d,s,id){var js,fjs=d.getElementsByTagName(s)[0];if(!d.getElementById(id)){js=d.createElement(s);js.id=id;js.src='https://weatherwidget.io/js/widget.min.js';fjs.parentNode.insertBefore(js,fjs);}}(document,'script','weatherwidget-io-js');
          </script>
        


      </div>

      <!--###########################################################-->

       <div class="w3-twothird">
        <h5>Last 50 Record Data</h5>
        <div class="ex1">
        <table class="w3-table w3-striped w3-white">
          <tr class="w3-blue">
            <th><center>Date</center></th>   
            <?php 
              foreach($station_name_array as $station_name){
                echo '<th><center>'.$station_name.' (mm.)</center></th>';
              }
            ?>

          </tr>
          <?php
              $strSQLA = "SELECT * FROM rainfalldata WHERE `date_record`>= DATE_SUB(CURDATE(),INTERVAL 300 DAY) GROUP BY DATE(date_record) ORDER BY date_record DESC limit 50";
              $objQueryA = $mysqli->query($strSQLA);
              while($objResultA = mysqli_fetch_array($objQueryA,MYSQLI_ASSOC)){

                   $dates=date_create($objResultA["date_record"]);
                   $dates2=date_format($dates,"Y-m-d");

                   $array_by_station = array();
 
                   $strSQLA2 = "SELECT measure,location FROM rainfalldata WHERE DATE(date_record) = '".$dates2."'";
                   $objQueryA2 = $mysqli->query($strSQLA2);
                   while($objResultA2 = mysqli_fetch_array($objQueryA2,MYSQLI_ASSOC)){

                        
                         foreach($station_code_array as $station_code){
                             if($objResultA2["location"] == $station_code){
                                  $array_by_station[$station_code]=$objResultA2["measure"]; 
                                  break;           
                             }          
                         }

                   }


                   $datec=date_create($objResultA["date_record"]);
                   echo '<tr><td><center>'.date_format($datec,"d-M-Y").'</center></td>';
                   foreach($station_code_array as $station_codeX){
                        
                      if(isset($array_by_station[$station_codeX])) {
                         echo '<td><center><i>'.$array_by_station[$station_codeX].'</i></center></td>';
                      }else{
                         echo '<td><center><i>-</i></center></td>';
                      }
         
                   
                   }

                   echo "</tr>";
                   unset($array_by_station);

              }

          ?>
         
        </table>
        </div>
      </div>

      <!--###########################################################-->

    </div>
  </div>
  <hr>
  <hr>
  
  <!-- ################################## -->

  <!--$station_name_array = [];
      $station_code_array = [];-->
    <?php
      $array_measure = array();
      $strSQLB = "SELECT * FROM rainfalldata WHERE YEAR(date_record) = '".$year_now."'";
      $objQueryB = $mysqli->query($strSQLB);
      while($objResultB = mysqli_fetch_array($objQueryB,MYSQLI_ASSOC)){
        
           $date_temp=date_create($objResultB["date_record"]);
           $date_day = date_format($date_temp,"d");
           $date_month = date_format($date_temp,"m");

            foreach($station_code_array as $value2){
              if($objResultB["location"] == $value2){
                 
                 //$key1 = (int)$date_month.(int)$date_day;
                 $array_measure[(int)$value2][(int)$date_month][(int)$date_day]=$objResultB["measure"];

              }
            }
      }

      $tbname = "'tblData'";
      $countcolspan = count($station_name_array);

      echo '<div class="w3-container">
              <h5> Rainfall Data Station (Hongsa) Year '.$year_now.'</h5>
              <h6> Depth (mm.)</h6>
              <button onclick="exportTableToExcel('.$tbname.')" class="w3-button w3-white w3-border w3-border-red w3-round-large">Export To Excel</button>
              <button class="w3-button w3-white w3-border w3-border-red w3-round-large" onclick="createPDF()">Export To PDF</button><br><br>
              <div class="ex2"><div id="tab"><table class="w3-table-all" id="tblData">';
      echo '<tr>
              <th></th>
              <th colspan="'.$countcolspan.'"><center>January</center></th>
              <th colspan="'.$countcolspan.'"><center>February</center></th>
              <th colspan="'.$countcolspan.'"><center>March</center></th>
              <th colspan="'.$countcolspan.'"><center>April</center></th>
              <th colspan="'.$countcolspan.'"><center>May</center></th>
              <th colspan="'.$countcolspan.'"><center>June</center></th>
              <th colspan="'.$countcolspan.'"><center>July</center></th>
              <th colspan="'.$countcolspan.'"><center>August</center></th>
              <th colspan="'.$countcolspan.'"><center>September</center></th>
              <th colspan="'.$countcolspan.'"><center>October</center></th>
              <th colspan="'.$countcolspan.'"><center>November</center></th>
              <th colspan="'.$countcolspan.'"><center>December</center></th>
            </tr>';

      echo '<tr><td><center>Date</center></td>';
      for($d=1;$d<=12;$d++){
        foreach($station_name_array as $vv){
          echo '<td>'.$vv.'</td>';
        }
      }
      echo '</tr>';
      for($r=1;$r<=31;$r++){
          echo "<tr>";
          echo "<td>".$r."</td>";
          for($c=1;$c<=12;$c++){
               $nm = 1;
               foreach($station_code_array as $vv2){
                   if($nm == "1"){
                      $tbcolor = 'class="w3-pale-yellow"';
                   }else{
                      $tbcolor = '';
                   }
                   if(isset($array_measure[(int)$vv2][(int)$c][(int)$r])){
                       echo '<td '.$tbcolor.'><center><b>'.$array_measure[(int)$vv2][(int)$c][(int)$r].'</b></center></td>';
                   }else{
                       echo '<td '.$tbcolor.'></td>';
                   }
                   $nm++;
               }
          }
          echo "</tr>";
      }

      //sum rain
      echo "<tr>";
      echo "<td><b>Total</b></td>";
      for($s=1;$s<=12;$s++){    
               foreach($station_code_array as $vv3){
                   if(isset($array_measure[(int)$vv3][(int)$s])){
                       echo '<td class="w3-yellow"><center><b>'.array_sum($array_measure[(int)$vv3][(int)$s]).'</b></center></td>';
                   }else{
                       echo '<td class="w3-yellow"><center><b>0.00</b></center></td>';
                   }
               }
      }
      echo "</tr>";

      //count rain
      echo "<tr>";
      echo "<td><b>Rainy day</b></td>";
      for($ct=1;$ct<=12;$ct++){
               foreach($station_code_array as $vv4){
                   if(isset($array_measure[(int)$vv4][(int)$ct])){
                       echo '<td class="w3-pale-green"><center><b>'.count($array_measure[(int)$vv4][(int)$ct]).'</b></center></td>';
                   }else{
                       echo '<td class="w3-pale-green"><center><b>0.00</b></center></td>';
                   }
               }
      }
      echo "</tr>";
      echo '</table></div></div></div>';  
  ?>
  <!-- ################################## -->




  <div class="w3-container">
    <h5>Summary Year <?php echo $year_now;  ?></h5>
    <table class="w3-table w3-striped w3-bordered w3-border w3-hoverable w3-white">
      <tr>
        <th class="w3-teal"><center>Location</center></th>
        <th class="w3-teal"><center>Total Depth(mm.)</center></th>
        <th class="w3-teal"><center>Rainy Day</center></th>
      </tr>

      <?php
         $nst = 0;
         $tempVar1 = array();
         foreach($station_code_array as $vv5){
              if(isset($array_measure[(int)$vv5])){
                   foreach($array_measure[(int)$vv5] as $key => $val){
                      foreach($array_measure[(int)$vv5][$key] as $key2 => $val2){
                          $tempVar1[] = $array_measure[(int)$vv5][$key][$key2];
                      }
                   }
                   echo '<tr><td>'.$station_name_array[$nst].'</td>';
                   echo '<td><center>'.array_sum($tempVar1).'</center></td>';
                   echo '<td><center>'.count($tempVar1).'</center></td></tr>';
              }
            $nst++;  
            unset($tempVar1);
         }
      ?>
      
    </table><br>
    <button class="w3-button w3-dark-grey">More Data  <i class="fa fa-arrow-right"></i></button>
  </div>
  <hr>


<div class="w3-container">
 <div class="w3-row-padding w3-margin-top">
  <?php
        $ista = 0 ;
        foreach($station_name_array as $vv6){
           
           echo '<div class="w3-third">
                  <div class="w3-card-4" style="width:100%">
                    <center><h3><b>'.$vv6.'</b></h3></center>
                    <center><img src="img/rainfallstation.png" alt="Alps" style="width:80%" class="w3-round"></center>
                    <div class="w3-container w3-center">
                      <p><a href="summary.php?station='.$station_code_array[$ista].'" target="_blank"><button class="w3-button w3-white w3-border w3-border-red w3-round-large">+ Summary</button></a></p>
                    </div>
                  </div>
                 </div>
           '; 

         $ista++;   
        }
  ?>
 </div>
</div>

  <br>


  <!-- Footer -->
  <footer class="w3-container w3-padding-16 w3-grey">
    <h4>Mining Rainfall Data</h4>
    <p><a href="">V2.0 Y2023 </a></p>
  </footer>

  <!-- End page content -->
</div>






<!-- login -->
<div id="id01" class="w3-modal">
    <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="max-width:1000px">

      <div class="w3-center"><br>
        <span onclick="closemodal1();" class="w3-button w3-xlarge w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      </div>
       <div class="w3-row-padding">
            <div class="w3-half">
              <label><b>Username:</b></label>
              <input class="w3-input w3-border" type="text"  name="username" id="username" required>
            </div>
            <div class="w3-half">
              <label><b>Password:</b></label><br>
              <input class="w3-input w3-border" type="password"  name="password" id="password" required>
            </div>
        </div> 
        <hr>
        <div class="w3-row-padding">
          <button onclick="login();" type="button" class="w3-button w3-green">Login</button>
        </div> 
      <hr>
      <div class="w3-container w3-border-top w3-padding-16 w3-light-grey">
        <button onclick="closemodal1();" type="button" class="w3-button w3-red">Cancel</button>
      </div>

    </div>
  </div>
<!-- login -->

<script type="text/javascript">

    function show_model1(x){
      if(x==1){
         document.getElementById('id02').style.display='block';
      }else{
         document.getElementById('id01').style.display='block';
      }
    }


  function login() {
         
        var username = document.getElementById('username').value;
        var password = document.getElementById('password').value;
       
        var xmlhttp = new XMLHttpRequest();
        xmlhttp.onreadystatechange = function() {
          if (this.readyState == 4 && this.status == 200) {

            if(this.responseText == 1){
               window.location.reload();
            }else{
               alert("Username หรือ Password ไม่ถูกต้อง");
            } 
          }
        };
        xmlhttp.open("GET","check_login.php?username="+username+"&password="+password,true);
        xmlhttp.send();
  }

  function closemodal1(){
     document.getElementById('id01').style.display='none';
  }
</script>



<!-- add data -->
<div id="id02" class="w3-modal">
    <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="max-width:1000px">

      <div class="w3-center"><br>
        <span onclick="closemodal2();" class="w3-button w3-xlarge w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      </div>
       <div class="w3-row-padding">
            <div class="w3-half">
              <label><b>ค่าที่วัดได้:</b></label>
              <input class="w3-input w3-border" type="number"  name="measure" id="measure" required>
            </div>
            <div class="w3-half">
              <label><b>วันที่:</b></label><br>
              <input class="w3-input w3-border" type="datetime-local"  name="datein" id="datein" max="<?php echo $date_now; ?>T00:00" required>
            </div>
        </div> 
        <hr>
        <div class="w3-row-padding">
            <div class="w3-half">
              <label><b>สถานที่:</b></label>
              <select name="place" id="place" required>
                <option value="">====== เลือกสถานที่ =======</option>
                <?php
                  $strSQL_station = "SELECT * FROM basestation WHERE status = '1'";
                  $objQuery_station = $mysqli->query($strSQL_station);
                  while($objResult_station = mysqli_fetch_array($objQuery_station,MYSQLI_ASSOC)){
                    echo '<option value="'.$objResult_station["station_code"].'">'.$objResult_station["station_name"].'</option>';
                  }
                ?>
              </select>
            </div>
            <div class="w3-half">
            </div>
        </div> 
        <hr>
        <div class="w3-row-padding">
          <button onclick="add_data();" type="button" class="w3-button w3-green" style="width:100%">Add</button>
        </div> 
      <hr>
      <div class="w3-container w3-border-top w3-padding-16 w3-light-grey">
        <button onclick="closemodal2();" type="button" class="w3-button w3-red">Cancel</button>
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
        xmlhttp.open("GET","add_data.php?measure="+measure+"&datein="+datein+"&place="+place,true);
        xmlhttp.send();
  }

  function closemodal2(){
     document.getElementById('id02').style.display='none';
     document.getElementById('measure').value = "";
     document.getElementById('datein').value = "";
     document.getElementById('place').value = "";
  }
</script>





<!-- Search -->
<div id="id03" class="w3-modal">
    <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="width:100%">

      <div class="w3-center"><br>
        <span onclick="closemodal3();" class="w3-button w3-xlarge w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      </div>
        <div class="w3-row-padding">
            <div class="w3-half">
              <label><b>Year:</b></label>
              <select name="y" id="y" required>
                <option value="0">====== เลือกปี =======</option>
                <?php
                   for($k=2008;$k<=$year_now;$k++){
                     echo '<option value="'.$k.'">'.$k.'</option>';
                   }
                ?>
              </select>
            </div>
            <div class="w3-half">
            </div>
        </div>
        <hr>
        <div class="w3-row-padding">
          <button onclick="search_data();" type="button" class="w3-button w3-green" style="width:30%">Search</button><br>
          <button onclick="exportTableToExcelx('tblDatax')" type="button" class="w3-button w3-blue" style="width:30%">Export</button>
        </div> 

        <div id="ottxtHint"></div>

      <hr>
      <div class="w3-container w3-border-top w3-padding-16 w3-light-grey">
        <button onclick="closemodal3();" type="button" class="w3-button w3-red">Cancel</button>
      </div>

    </div>
  </div>
<!-- Search -->

<script type="text/javascript">
  function show_model3(){
     document.getElementById('id03').style.display='block';
  }

  function search_data(){
     
     var yourSelect = document.getElementById( "y" );
     var y = yourSelect.options[yourSelect.selectedIndex].value;
     
     if(y=="0"){
       alert("กรุณาเลือกปี");
       return;
     }

     var xmlhttp = new XMLHttpRequest();
        xmlhttp.onreadystatechange = function() {
          if (this.readyState == 4 && this.status == 200) {
            document.getElementById("ottxtHint").innerHTML = this.responseText;
          }
        };
      xmlhttp.open("GET","script_search.php?y="+y,true);
      xmlhttp.send();

  }


  function closemodal3(){
     document.getElementById('id03').style.display='none';
     document.getElementById("ottxtHint").innerHTML = "";
  }
</script>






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


<script type="text/javascript">
  var tablesToExcel = (function () {
    var uri = 'data:application/vnd.ms-excel;base64,'
    , template = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets>'
    , templateend = '</x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head>'
    , body = '<body>'
    , tablevar = '<table>{table'
    , tablevarend = '}</table>'
    , bodyend = '</body></html>'
    , worksheet = '<x:ExcelWorksheet><x:Name>'
    , worksheetend = '</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet>'
    , worksheetvar = '{worksheet'
    , worksheetvarend = '}'
    , base64 = function (s) { return window.btoa(unescape(encodeURIComponent(s))) }
    , format = function (s, c) { return s.replace(/{(\w+)}/g, function (m, p) { return c[p]; }) }
    , wstemplate = ''
    , tabletemplate = '';

    return function (table, name, filename) {
        var tables = table;

        for (var i = 0; i < tables.length; ++i) {
            wstemplate += worksheet + worksheetvar + i + worksheetvarend + worksheetend;
            tabletemplate += tablevar + i + tablevarend;
        }

        var allTemplate = template + wstemplate + templateend;
        var allWorksheet = body + tabletemplate + bodyend;
        var allOfIt = allTemplate + allWorksheet;

        var ctx = {};
        for (var j = 0; j < tables.length; ++j) {
            ctx['worksheet' + j] = name[j];
        }

        for (var k = 0; k < tables.length; ++k) {
            var exceltable;
            if (!tables[k].nodeType) exceltable = document.getElementById(tables[k]);
            ctx['table' + k] = exceltable.innerHTML;
        }

        //document.getElementById("dlink").href = uri + base64(format(template, ctx));
        //document.getElementById("dlink").download = filename;
        //document.getElementById("dlink").click();

        window.location.href = uri + base64(format(allOfIt, ctx));

    }
})();
</script>


<script type="text/javascript">
 function exportTableToExcel(tableID, filename = ''){
    var downloadLink;
    var dataType = 'application/vnd.ms-excel';
    var tableSelect = document.getElementById(tableID);
    var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
    
    // Specify file name
    filename = filename?filename+'.xls':'excel_data.xls';
    
    // Create download link element
    downloadLink = document.createElement("a");
    
    document.body.appendChild(downloadLink);
    
    if(navigator.msSaveOrOpenBlob){
        var blob = new Blob(['\ufeff', tableHTML], {
            type: dataType
        });
        navigator.msSaveOrOpenBlob( blob, filename);
    }else{
        // Create a link to the file
        downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
    
        // Setting the file name
        downloadLink.download = filename;
        
        //triggering the function
        downloadLink.click();
    }
}
</script>

<script type="text/javascript">
 function exportTableToExcelx(tableIDx, filename = ''){
    var downloadLink;
    var dataType = 'application/vnd.ms-excel';
    var tableSelect = document.getElementById(tableIDx);
    var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
    
    // Specify file name
    filename = filename?filename+'.xls':'excel_data.xls';
    
    // Create download link element
    downloadLink = document.createElement("a");
    
    document.body.appendChild(downloadLink);
    
    if(navigator.msSaveOrOpenBlob){
        var blob = new Blob(['\ufeff', tableHTML], {
            type: dataType
        });
        navigator.msSaveOrOpenBlob( blob, filename);
    }else{
        // Create a link to the file
        downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
    
        // Setting the file name
        downloadLink.download = filename;
        
        //triggering the function
        downloadLink.click();
    }
}
</script>



<script>
    function createPDF() {
        var sTable = document.getElementById('tab').innerHTML;

        var style = "<style>";
        style = style + "table {width: 100%;font: 17px Calibri;}";
        style = style + "table, th, td {border: solid 1px #DDD; border-collapse: collapse;";
        style = style + "padding: 2px 3px;text-align: center;}";
        style = style + "</style>";

        // CREATE A WINDOW OBJECT.
        var win = window.open('', '', 'height=700,width=1200');

        win.document.write('<html><head>');
        win.document.write('<title>Rainfall Data <?php echo $year_now;  ?></title>');   // <title> FOR PDF HEADER.
        win.document.write(style);          // ADD STYLE INSIDE THE HEAD TAG.
        win.document.write('</head>');
        win.document.write('<body>');
        win.document.write(sTable);         // THE TABLE CONTENTS INSIDE THE BODY TAG.
        win.document.write('</body></html>');

        win.document.close();   // CLOSE THE CURRENT WINDOW.

        win.print();    // PRINT THE CONTENTS.
    }
</script>





</body>
</html>
