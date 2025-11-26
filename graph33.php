<hr>
<div id="chartContainer3" style="height: 370px; width: 100%;"></div>
<?php

//$tempMonthlyForGraph33   => [month][measure]
/*
echo '<pre>';
print_r($tempMonthlyForGraph33);
echo '</pre>';
*/
//Max รายเดือน
//Sum รายเดือน ของปี 2023 ปัจจุบัน

$minyear = min($array_all_date_year);
$ar_sum_hsx = array();
foreach($tempMonthlyForGraph33 as $key => $val){
  foreach($tempMonthlyForGraph33[$key] as $key2 => $val2){
    $ar_sum_hsx[$key] = round(array_sum($tempMonthlyForGraph33[$key])/($year_previous-$minyear));
  }
}

//AVG รายเดือน ถึงปีก่อนหน้า
$dataPoints1_graph3 = array();
for($b=1;$b<=12;$b++){
  $dataPoints1_graph3[] = array("y" => $ar_sum_hsx[$b], "label" => $month_name[$b-1] ,"indexLabel"=> strval($ar_sum_hsx[$b])." mm.", "indexLabelFontColor"=> "orangered") ;
}

//SetArray_year_month_measure[year][month][measure]
//Sum รายเดือน ของปี 2023 ปัจจุบัน  
for($s=1;$s<=12;$s++){
   //hscamp
   if(isset($SetArray_year_month_measure[$year_now][$s])){
       $dataPoints3_graph3[] = array("y" => round(array_sum($SetArray_year_month_measure[$year_now][$s])), "label" => $month_name[$s-1],"indexLabel"=> strval(round(array_sum($SetArray_year_month_measure[$year_now][$s])))." mm.", "indexLabelFontColor"=> "blue");
   }else{
       $dataPoints3_graph3[] = array("y" => 0, "label" => $month_name[$s-1]);
   }

}

//Sum รายเดือน ของปี 2023 ปัจจุบัน

$ar_maxmonth_hs = array();
foreach($SetArray_year_month_measure as $key_year => $val){
    foreach($SetArray_year_month_measure[$key_year] as $key_month => $val2){
        foreach($SetArray_year_month_measure[$key_year][$key_month] as $val3){
            $ar_maxmonth_hs[$key_year][$key_month] = array_sum($SetArray_year_month_measure[$key_year][$key_month]); 
        } 
    }
}

//find max
$ar_mm_value = array();

for($n=1;$n<=12;$n++){

    $tem_mm_v = array();

    for($m=$minyear;$m<=$year_now;$m++){
         if(isset($ar_maxmonth_hs[$m][$n])){
             $tem_mm_v[$m] = $ar_maxmonth_hs[$m][$n];
         }
    }
          
    $kk = array_search(max($tem_mm_v), $tem_mm_v);
    $ar_mm_value[$n][$kk] = max($tem_mm_v);

    unset($tem_mm_v);

}
//find max

$dataPoints2_graph3 = array();
for($b=1;$b<=12;$b++){
  
  for($b1=$minyear;$b1<=$year_now;$b1++){
    if(isset($ar_mm_value[$b][$b1])){
        $label = $b1;
        $valuex = round($ar_mm_value[$b][$b1]);
        break;
    }
  }

  $labels = strval($label);
  $dataPoints2_graph3[] = array("y" => round($valuex), "label" => $labels,"indexLabel"=> strval($label)." / ".$valuex, "indexLabelFontColor"=> "green");
}

//Max รายเดือน ถึงปีปัจจุบัน ------------------------------------

$title1_graph3 = "Monthly rainfall ".$year_now." compare to max monthly in year 20xx and average monthly rainfall 2008-".$year_previous." at ".$StationName." updated ".$date_title1x;



//------ Create Table for Export Chart Data-----//
 echo '<table id="3" style="display:none"><tr><td>'.$title1_graph3.'</td><td> Data1</td><td> Data2</td><td> Data3</td></tr>';
 for($x=0;$x<=count($dataPoints1_graph3)-1;$x++){
    echo '<tr><td>'.@$dataPoints1_graph3[$x]["label"].'</td><td>'.@$dataPoints1_graph3[$x]["y"].'</td><td>'.@$dataPoints2_graph3[$x]["y"].'</td><td>'.@$dataPoints3_graph3[$x]["y"].'</td></tr>';
 }
 echo '</table>'

//------ Create Table for Export Chart Data-----//

?>

<script>
//window.onload = function() {
var chart3 = new CanvasJS.Chart("chartContainer3", {
  animationEnabled: true,
  dataPointWidth: 25,
  title:{
    text: "<?php echo $title1_graph3;   ?>",
    fontFamily: "tahoma",
    fontSize: 18
  },
  exportFileName: "Chart3",  
  exportEnabled: true,
  legend:{
       horizontalAlign: "center", // "center" , "right"
       verticalAlign: "bottom",  // "top" , "bottom"
       fontSize: 15
  },
  axisX: {
    interval: 1
  },
  axisY:{
    title: "Depth (mm)",
    fontSize: 5,
    interval: 200,
  },
  toolTip: {
    shared: true
  },
  data: [
  {
    type: "column",
    showInLegend: true,
    legendText: "Max monthly in year 20xx",
    name: "Max monthly <?php echo $minyear;  ?>-<?php echo $year_now;  ?>",
    toolTipContent: "<span style=\"color:green\">{name}</span>: {y} mm",
    color: "rgba(153, 204, 0)",
    dataPoints: <?php echo json_encode($dataPoints2_graph3, JSON_NUMERIC_CHECK); ?>
  },
  {
    type: "column",
    showInLegend: true,
    legendText: "Rainfall <?php echo $year_now;  ?>",
    name: "Rainfall <?php echo $year_now;  ?>",
    color: "rgba(0,0,255)",
    toolTipContent: "<span style=\"color:blue\">{name}</span>: {y} mm",
    dataPoints: <?php echo json_encode($dataPoints3_graph3, JSON_NUMERIC_CHECK); ?>
  },
  {
    type: "line",
    showInLegend: true,
    legendText: "Average monthly rainfall <?php echo $minyear;  ?>-<?php echo $year_previous;   ?>",
    color: "rgba(255,0,0)",
    name: "Average monthly rainfall <?php echo $minyear;  ?>-<?php echo $year_previous;   ?>",
    toolTipContent: "<b>{label}</b><br><span style=\"color:red\">{name}</span>: {y} mm",
    dataPoints: <?php echo json_encode($dataPoints1_graph3, JSON_NUMERIC_CHECK); ?>
  }]
});
chart3.render();
 
//}
</script>        