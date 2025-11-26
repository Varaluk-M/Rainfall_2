<hr>
<div id="chartContainer7" style="height: 370px; width: 100%;"></div>
<?php


//$ar_maxmonth_hs[$b][$b2] = array_sum($tempmax_hs);//HS  2008 01
//$ar_maxmonth_csy[$b][$b2] = array_sum($tempmax_csy);//Stock


//AVG รายเดือน ถึงปีก่อนหน้า
$dataPoints1_graph7 = array();
for($b=1;$b<=12;$b++){
  $dataPoints1_graph7[] = array("y" => $ar_sum_hsx[$b], "label" => $month_name[$b-1] ,"indexLabel"=> strval($ar_sum_hsx[$b])." mm.", "indexLabelFontColor"=> "orangered") ;
}
//AVG รายเดือน ถึงปีก่อนหน้า


//sum รายเดือน Y2021 
$dataPoints2_graph7 = array();
for($b=1;$b<=12;$b++){
  $dataPoints2_graph7[] = array("y" => $ar_maxmonth_hs[$year_previous-1][$b], "label" => $month_name[$b-1] ,"indexLabel"=> strval(round($ar_maxmonth_hs[$year_previous-1][$b]))."mm.", "indexLabelFontColor"=> "purple") ;
}
//sum รายเดือน Y2021

//sum รายเดือน Y2022 
$dataPoints3_graph7 = array();
for($b=1;$b<=12;$b++){
  $dataPoints3_graph7[] = array("y" => $ar_maxmonth_hs[$year_previous][$b], "label" => $month_name[$b-1] ,"indexLabel"=> strval(round($ar_maxmonth_hs[$year_previous][$b]))."mm.", "indexLabelFontColor"=> "green") ;
}
//sum รายเดือน Y2022

//sum รายเดือน Y2023 
$dataPoints4_graph7 = array();
for($b=1;$b<=12;$b++){
  if(isset($ar_maxmonth_hs[$year_now][$b])){
     $dataPoints4_graph7[] = array("y" => $ar_maxmonth_hs[$year_now][$b], "label" => $month_name[$b-1] ,"indexLabel"=> strval(round($ar_maxmonth_hs[$year_now][$b]))."mm.", "indexLabelFontColor"=> "blue") ;
  }
}
//sum รายเดือน Y2023


$title1_graph7 = "Monthly rainfall ".$year_now." compare to Montlhy rainfall ".$year_previous -1 ." & ".$year_previous." and average monthly rainfall ".$minyear."-".$year_previous." at ".$StationName." updated ".$date_title1x;


//------ Create Table for Export Chart Data-----//
 echo '<table id="7" style="display:none"><tr><td>'.$title1_graph7.'</td><td> Data1</td><td> Data2</td><td> Data3</td><td> Data4</td></tr>';
 for($x=0;$x<=count($dataPoints1_graph7)-1;$x++){
    echo '<tr><td>'.@$dataPoints1_graph7[$x]["label"].'</td><td>'.@$dataPoints1_graph7[$x]["y"].'</td><td>'.@$dataPoints2_graph7[$x]["y"].'</td><td>'.@$dataPoints3_graph7[$x]["y"].'</td><td>'.@$dataPoints4_graph7[$x]["y"].'</td></tr>';
 }
 echo '</table>'

//------ Create Table for Export Chart Data-----//

?>

<script>
//window.onload = function() {
var chart7 = new CanvasJS.Chart("chartContainer7", {
  animationEnabled: true,
  dataPointWidth: 25,
  title:{
    text: "<?php echo $title1_graph7;   ?>",
    fontFamily: "tahoma",
    fontSize: 18
  },
  exportFileName: "Chart7",  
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
    interval: 50,
  },
  toolTip: {
    shared: true
  },
  data: [
  {
    type: "column",
    showInLegend: true,
    legendText: "Montlhly Rainfall <?php echo $year_previous-1;   ?>",
    name: "Montlhly Rainfall <?php echo $year_previous-1;  ?>",
    toolTipContent: "<span style=\"color:purple\">{name}</span>: {y} mm",
    color: "rgba(153, 51, 255)",
    dataPoints: <?php echo json_encode($dataPoints2_graph7, JSON_NUMERIC_CHECK); ?>
  },
  {
    type: "column",
    showInLegend: true,
    legendText: "Montlhly Rainfall <?php echo $year_previous;   ?>",
    name: "Montlhly Rainfall <?php echo $year_previous;  ?>",
    color: "rgba(153, 204, 0)",
    toolTipContent: "<span style=\"color:green\">{name}</span>: {y} mm",
    dataPoints: <?php echo json_encode($dataPoints3_graph7, JSON_NUMERIC_CHECK); ?>
  },
  {
    type: "column",
    showInLegend: true,
    legendText: "Montlhly Rainfall <?php echo $year_now;   ?>",
    name: "Montlhly Rainfall  <?php echo $year_now;  ?>",
    color: "rgba(51, 102, 255)",
    toolTipContent: "<span style=\"color:blue\">{name}</span>: {y} mm",
    dataPoints: <?php echo json_encode($dataPoints4_graph7, JSON_NUMERIC_CHECK); ?>
  },
  {
    type: "line",
    showInLegend: true,
    legendText: "Average monthly rainfall <?php echo $minyear;   ?> - <?php echo $year_previous;   ?>",
    color: "rgba(255,0,0)",
    name: "Average monthly rainfall <?php echo $minyear;   ?>-<?php echo $year_previous;   ?>",
    toolTipContent: "<b>{label}</b><br><span style=\"color:red\">{name}</span>: {y} mm",
    dataPoints: <?php echo json_encode($dataPoints1_graph7, JSON_NUMERIC_CHECK); ?>
  }]
});
chart7.render();
 
//}
</script>        