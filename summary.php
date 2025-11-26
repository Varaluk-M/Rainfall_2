<?php
error_reporting(0);
require_once("connect.php");

$year_now = date('Y',strtotime("now"));
$datetime_now = date('Y-m-d H:i:s',strtotime("now"));
$date_now = date('Y-m-d',strtotime("now"));


$month_name = array("Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec","Total");
$year_previous = $year_now-1;



$station_code_get = @$_GET['station'];
if(!$station_code_get or $station_code_get==""){
	echo("<script type='text/javascript'>alert('Error'); window.location = 'index.php';</script>"); 
	exit();
}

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

<div class="w3-row w3-container">



<?php

//-----GET station
//initial station
/*
$station_name_array = [];
$station_code_array = [];

$strSQL_station = "SELECT * FROM basestation WHERE status = '1'";
$objQuery_station = $mysqli->query($strSQL_station);

while($objResult_station = mysqli_fetch_array($objQuery_station,MYSQLI_ASSOC)){
  $station_name_array[] = $objResult_station["station_name"];
  $station_code_array[] = $objResult_station["station_code"];
}
*/
//-----GET station


//------GET Data measure
$array_year_month_day_measure = array();  //[2020][9][14][36.8]
$strSQLc = "SELECT date_record,measure,location FROM rainfalldata WHERE location ='".$station_code_get."'";
$objQueryc = $mysqli->query($strSQLc);
while($objResultc = mysqli_fetch_array($objQueryc,MYSQLI_ASSOC)){
              
      $date_temp2=date_create($objResultc["date_record"]);
      $date_day2 = date_format($date_temp2,"d");
      $date_month2 = date_format($date_temp2,"m");
      $date_year2 = date_format($date_temp2,"Y");

      $array_all_date_year[] = (int)$date_year2;
      $array_all_date_month[] = (int)$date_month2;
      $array_all_date_day[] = (int)$date_day2;
      $array_all_measure[] = $objResultc["measure"];
      $array_all_location[] = $objResultc["location"];
      $array_year_month_day_measure[$date_year2][(int)$date_month2][(int)$date_day2] = $objResultc["measure"];

}
//------GET Data measure

//======================= Header ========================
$strSQL_station = "SELECT station_name FROM basestation WHERE station_code = '".$station_code_get."'";
$objQuery_station = $mysqli->query($strSQL_station);
$objResult_station = mysqli_fetch_array($objQuery_station,MYSQLI_ASSOC);
$StationName = $objResult_station['station_name'];

echo ' <div class="w3-container">
       <div class="w3-panel w3-orange w3-round-xlarge">
       <p><h2>'.$StationName.'</h2></p>
       </div></div>
     ';
//======================= Header ========================

//======================================Summary rainfall data===================================
$SetArray_datasummary = array();
$SetArray_datasummary_graph11 = array();
$SetArray_year_month_measure = array();
$tempVar1 = array();

for($b1=0;$b1<count($array_all_measure);$b1++){
   if($array_all_location[$b1]==$station_code_get){//Check station
   	   $SetArray_datasummary[$array_all_date_year[$b1]][] = $array_all_measure[$b1]; //[2020][measure]
       $SetArray_year_month_measure[$array_all_date_year[$b1]][$array_all_date_month[$b1]][] = $array_all_measure[$b1];
       $SetArray_datasummary_graph11[$array_all_date_year[$b1]][] = $array_all_measure[$b1]; //[2020][measure]

   }
}
echo '<div class="w3-container"><h5><b>Summary rainfall data to '.$year_now.'</b></h5><div class="ex2"><table class="w3-table-all">';
echo '<tr><th><center>Year</center></th>';
foreach($SetArray_datasummary as $key => $val){
   echo '<th><center>'.$key.'</center></th>';
}
echo '<th><center>Average to '.$year_previous.'</center></th>';
echo '</tr>';
echo '<tr><td class="w3-white"><center>Rainfall (mm.)</center></td>';
foreach($SetArray_datasummary as $key => $val){
     echo '<td><center>'.round(array_sum($SetArray_datasummary[$key])).'</center></td>'; 
}
$SetArray_datasummaryX = $SetArray_datasummary;
unset($SetArray_datasummary[$year_now]);
$tempVar2 = array(); 
$tempVar3 = array(); //sum every year
$tempVar4 = array(); //count every year
foreach($SetArray_datasummary as $key => $val){
    foreach($SetArray_datasummary[$key] as $val2){
        $tempVar2[] = $val2;
    }
 $tempVar3[] = array_sum($tempVar2);
 $tempVar4[] = count($tempVar2);
 unset($tempVar2);
}
echo '<td><center>'.round(array_sum($tempVar3)/count($tempVar4)).'</center></td></tr>';

echo '<tr><td class="w3-white"><center>Rainy Day</center></td>';
foreach($SetArray_datasummaryX as $key => $val){
     echo '<td><center>'.count($SetArray_datasummaryX[$key]).'</center></td>'; 
}

unset($SetArray_datasummaryX[$year_now]);
$tempVarX2 = array(); 
foreach($SetArray_datasummaryX as $key => $val){
 $tempVarX2[] = count($SetArray_datasummaryX[$key]);
}


echo '<td><center>'.round(array_sum($tempVarX2)/count($tempVarX2)).'</center></td></tr></table></div></div>';
//======================================Summary rainfall data===================================

//======================================Average monthly rainfall data===================================
$tempVar5 = array(); //sum
$tempVar55 = array(); //count
$tempVar9 = array(); //max >= 10 mm
$tempVar111 = array(); //max >= 10 mm
$tempMonthlyForGraph33 = array();

foreach($SetArray_year_month_measure as $key_year => $val){
    foreach($SetArray_year_month_measure[$key_year] as $key_month => $val2){
        foreach($SetArray_year_month_measure[$key_year][$key_month] as $val3){
            $tempVar5[$key_year][$key_month] = array_sum($SetArray_year_month_measure[$key_year][$key_month]);
            $tempVar55[$key_year][$key_month] = count($SetArray_year_month_measure[$key_year][$key_month]);
            $tempMonthlyForGraph33[$key_month][] = $val3;

            if($val3 >= 10){ //max >= 10 mm
                $tempVar111[] = $val3;
            }
            if(isset($tempVar111)){
               $tempVar9[$key_year][$key_month] = count($tempVar111);
            }
            
        } 



        unset($tempVar111); 
    }
}
//จัดเรียงเป็นเดือน 12 เดือน
$tempVar6 = array(); //sum
$tempVar66 = array(); //count
$tempVar99 = array(); //count >= 10 mm

$a=1;
foreach($tempVar5 as $key => $val){
    if($a>=count($tempVar5)){
        break;
    }
    for($i=1;$i<=12;$i++){//12 เดือน

       //sum
       if(isset($tempVar5[$key][$i])){
         $tempVar6[$i][] = $tempVar5[$key][$i];
       }else{
         $tempVar6[$i][] = 0 ;
       }

       //count
       if(isset($tempVar55[$key][$i])){
         $tempVar66[$i][] = $tempVar55[$key][$i];
       }else{
         $tempVar66[$i][] = 0 ;
       }

       //count >= 10 mm
       
       if(isset($tempVar9[$key][$i])){
         $tempVar99[$i][] = $tempVar9[$key][$i];
       }else{
         $tempVar99[$i][] = 0 ;
       }
       

    }
    $a++;
}  

echo '<div class="w3-container"><h5><b>Average monthly rainfall data to '.$year_previous.'</b></h5><div class="ex2"><table class="w3-table-all">';
echo '<tr><th><center>Month</center></th>';
foreach ($month_name as $value) {
    echo '<th><center>'.$value.'</center></th>';
}
echo '</tr>';
echo '<tr><td class="w3-white"><center>Avg. Rainfall (mm.)</center></td>';
$tempVar7 = array();
for($b=1;$b<=12;$b++){
    $tempVar7[] = round(array_sum($tempVar6[$b])/count($tempVar6[$b]));
    echo '<td><center>'.round(array_sum($tempVar6[$b])/count($tempVar6[$b])).'</center></td>';
}
echo '<td><center>'.array_sum($tempVar7).'</center></td>';
echo '</tr>';
echo '<tr><td class="w3-white"><center>Rainy day (day)</center></td>';
$tempVar8 = array();
for($b=1;$b<=12;$b++){
    $tempVar8[] = round(array_sum($tempVar66[$b])/count($tempVar66[$b]));
    echo '<td><center>'.round(array_sum($tempVar66[$b])/count($tempVar66[$b])).'</center></td>';
}
echo '<td class="w3-white"><center>'.array_sum($tempVar8).'</center></td>';
echo '</tr></table></div></div>';


//======================================Average monthly rainfall data===================================


//======================================Max. Rainfall >= 10 mm. in month===================================

$temp10mm = array();
foreach($tempVar9 as $key_year => $val){
  for($b=1;$b<=12;$b++){

     if(isset($tempVar9[$key_year][$b])){
       $temp10mm[$b][] = $tempVar9[$key_year][$b];
     }
     
  }
}


echo '<div class="w3-container"><h5><b>Max. Rainfall >= 10 mm. in month (to '.$year_previous.')</b></h5><div class="ex2"><table class="w3-table-all">';
echo '<tr><th><center>Month</center></th>';
foreach ($month_name as $value) {
    echo '<th><center>'.$value.'</center></th>';
}
echo '</tr>';
echo '<tr><td class="w3-white"><center>Rainy day (day)</center></td>';
$tempVar11 = array();
for($b=1;$b<=12;$b++){
    //$tempVar11[] = round(array_sum($tempVar99[$b])/count($tempVar99[$b]));
    //echo '<td><center>'.round(array_sum($tempVar99[$b])/count($tempVar99[$b])).'</center></td>';
    
    $tempVar11[] = max($temp10mm[$b]);
    

    echo '<td><center>'.max($temp10mm[$b]).'</center></td>';

}
echo '<td><center>'.array_sum($tempVar11).'</center></td>';
echo '</tr></table></div></div>';

//======================================Max. Rainfall >= 10 mm. in month===================================


//========================= MaxPerDay  ==============================
        function CalMaxPerDay($new_array_year_month_day_measure_fnc,$StartMax,$EndMax){
            $year_fnc = array_keys($new_array_year_month_day_measure_fnc);
            sort($year_fnc);
            $temp_measure = array();
            $temp_year = array();
            $temp_month = array();
            foreach ($year_fnc as $year) { //Year
                for($month=1;$month<=12;$month++){ //Month
                    if(isset($new_array_year_month_day_measure_fnc[$year][$month])){
                       foreach ($new_array_year_month_day_measure_fnc[$year][$month] as $value) {
                           $temp_measure[] = $value; //เอา measure มาเรียงตั้งแต่ปีแรก วันไหนไม่มีค่าจะ = 0
                           $temp_year[] = $year;
                           $temp_month[] = $month;
                       }
                    }
                }
            }
            $MaxPerDay = array();
            $temp_sum_measure_by_step = array();
            $temp_sum_measure_by_step_keyquater = array(); //เก็บ key Quater
            for($i=$StartMax;$i<=$EndMax;$i++){
                for($x=0;$x<count($temp_measure);$x++){ // all data measure
                    $temp_measure_instep = array();
                    for($y=$i-1;$y >= 0;$y--){
                        if(isset($temp_measure[$x+$y])){
                           $temp_measure_instep[] = $temp_measure[$x+$y];
                        }
                    }
                    $temp_sum_measure_by_step[] = array_sum($temp_measure_instep);
                    if($temp_month[$x] >= 1 AND $temp_month[$x] <= 3){ //Q1
                       $temp_sum_measure_by_step_keyquater[1][] = array_sum($temp_measure_instep);
                    }elseif($temp_month[$x] >= 4 AND $temp_month[$x] <= 6){ //Q2
                       $temp_sum_measure_by_step_keyquater[2][] = array_sum($temp_measure_instep);
                    }elseif($temp_month[$x] >= 7 AND $temp_month[$x] <= 9){ //Q3
                       $temp_sum_measure_by_step_keyquater[3][] = array_sum($temp_measure_instep);
                    }else{ //Q4
                       $temp_sum_measure_by_step_keyquater[4][] = array_sum($temp_measure_instep);
                    }
                    unset($temp_measure_instep);
                }
                $MaxPerDay["MaxDay"][$i] = max($temp_sum_measure_by_step); 
                foreach($temp_sum_measure_by_step_keyquater as $key => $value){
                    $MaxPerDay["Q"][$key][$i] = max($temp_sum_measure_by_step_keyquater[$key]);   //["Q"][quarter][daystep]
                }
            }
            return $MaxPerDay;
        }
        date_default_timezone_set("Asia/Bangkok");
        //จัดเรียงข้อมูลให้ครบวัน
        $new_array_year_month_day_measure = array();
        foreach ($array_year_month_day_measure as $key_year => $value1) {
            foreach ($array_year_month_day_measure[$key_year] as $key_month => $value2) {
                foreach ($array_year_month_day_measure[$key_year][$key_month] as $key_day => $value3) {
                    $d=cal_days_in_month(CAL_GREGORIAN,$key_month,$key_year); //ดึงจำนวนวันในปีนั้น เดือนนั้น
                    for ($i=1; $i <= $d; $i++) { 
                        if(isset($array_year_month_day_measure[$key_year][$key_month][$i])){
                            $new_array_year_month_day_measure[$key_year][$key_month][$i] = $array_year_month_day_measure[$key_year][$key_month][$i];
                        }else{
                            $new_array_year_month_day_measure[$key_year][$key_month][$i] = 0;
                        }
                    }
                }
            }
        }
        
        $result_maxperday = CalMaxPerDay($new_array_year_month_day_measure,1,10);

        echo '<div class="w3-container"><h5><b>Maxday rainfall</b></h5><table class="w3-table-all">';
        echo '<tr><th><center>Maxday</center></th>';
        foreach ($result_maxperday["MaxDay"] as $key => $value) {
            echo '<th><center>Max'.$key.'day</center></th>';
        }
        echo '</tr>';
        echo '<tr><th><center>Rainfall(mm.)</center></th>';
        foreach($result_maxperday["MaxDay"] as $key => $value){
             echo '<th><center>'.$value.'</center></th>';
        }
        echo '</tr></table></div>';

        //Quarter
        echo '<div class="w3-container"><h5><b>Maxday quaterly rainfall</b></h5><table class="w3-table-all">';
        echo '<tr><th><center>Maxday</center></th>';
        foreach ($result_maxperday["MaxDay"] as $key => $value) {
            echo '<th><center>Max'.$key.'day</center></th>';
        }
        echo '</tr>';
        
        for($i=1;$i<=4;$i++){
            echo '<tr>';
            echo '<th><center>Q'.$i.' (mm.)</center></th>';
            foreach($result_maxperday["Q"][$i] as $value){
              echo '<th><center>'.$value.'</center></th>';
            }
            echo '</tr>';
        }
        echo '</tr></table></div>';



//========================= MaxPerDay  ==============================



 require_once('graph11.php');  //Yearly Rainfall data 
 require_once('graph33.php');  //Monthly rainfall 2023 compare to max monthly in year 20xx and average monthly rainfall 
 require_once('graph55.php');  //Acc. Rainfall 2023 compare to Acc.
 require_once('graph77.php');   //Monthly rainfall 2023 compare to Montlhy rainfall 2021 & 2022 

?>


</div>

</body>
</html>

         