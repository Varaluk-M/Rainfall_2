<hr>
<div id="chartContainer1" style="height: 370px; width: 100%;"></div>
<?php

$array_key = array();
$ar_sum_hs = array();
foreach($SetArray_datasummary_graph11 as $key => $val){
      $ar_sum_hs[$key] = round(array_sum($SetArray_datasummary_graph11[$key]));
      $array_key[] = $key;
}

$dataPoints1_graph1 = array();
foreach($ar_sum_hs as $key => $val){
  $dataPoints1_graph1[] = array("y" => $ar_sum_hs[$key], "label" => $key ,"indexLabel"=> strval($ar_sum_hs[$key])." mm.") ;
}


//AVG
$ar_sum_hs_new = array();
foreach($ar_sum_hs as $key => $val){

  $ar_sum_hs_new[] = $ar_sum_hs[$key];

    if($key >= $year_previous){
      break;
    }
}



$dataPoints2_graph1 = array();
for($b=min($array_key);$b<=$year_previous;$b++){

  if($b == $year_previous){
    $labels = "AVG.= ".strval(round(array_sum($ar_sum_hs_new)/count($ar_sum_hs_new)));
  }else{
    $labels = "";
  }

  $dataPoints2_graph1[] = array("y" => round(array_sum($ar_sum_hs_new)/count($ar_sum_hs_new)), "label" => $b ,"indexLabel"=> $labels,"indexLabelFontColor" => "orangered" );
}



$strSQLtitle1 = "SELECT date_record,location FROM rainfalldata WHERE location='".$station_code_get."' ORDER BY date_record DESC limit 1";
$objQuerytitle1 = $mysqli->query($strSQLtitle1);
$objResulttitle1 = mysqli_fetch_array($objQuerytitle1,MYSQLI_ASSOC);
$date_title1 = date_create($objResulttitle1["date_record"]);
$date_title1x = date_format($date_title1,"d-M-Y");
$title1_graph1 = "Yearly Rainfall data ".min($array_key)." - ".$year_now." ".$StationName." updated ".$date_title1x;



//------ Create Table for Export Chart Data-----//
 echo '<table id="1" style="display:none"><tr><td>'.$title1_graph1.'</td><td> Data1</td><td> Data2</td></tr>';
 for($x=0;$x<=count($dataPoints1_graph1)-1;$x++){
    echo '<tr><td>'.@$dataPoints1_graph1[$x]["label"].'</td><td>'.@$dataPoints1_graph1[$x]["y"].'</td><td>'.@$dataPoints2_graph1[$x]["y"].'</td></tr>';
 }
 echo '</table>'

//------ Create Table for Export Chart Data-----//


?>

<script>
//window.onload = function() {
var chart = new CanvasJS.Chart("chartContainer1", {
  animationEnabled: true,
  dataPointWidth: 25,
  title:{
    text: "<?php echo $title1_graph1;   ?>",
    fontFamily: "tahoma",
    fontSize: 18
  },
  exportFileName: "Chart1",  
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
    fontSize: 5 ,
    interval: 500,
  },
  toolTip: {
    shared: true
  },
  data: [{
    type: "column",
    showInLegend: true,
    legendText: "Yearly rainfall <?php echo min($array_key);  ?>-<?php echo $year_now;   ?>",
    name: "Yearly <?php echo min($array_key);  ?>-<?php echo $year_now;   ?>",
    toolTipContent: "<b>{label}</b><br><span style=\"color:#4F81BC\">{name}</span>: {y} mm",
    dataPoints: <?php echo json_encode($dataPoints1_graph1, JSON_NUMERIC_CHECK); ?>
  },
  {
    type: "line",
    showInLegend: true,
    legendText: "Average rainfall <?php echo min($array_key);  ?>-<?php echo $year_previous;   ?>",
    name: "Average <?php echo min($array_key);  ?>-<?php echo $year_previous;   ?>",
    toolTipContent: "<span style=\"color:#C0504E\">{name}</span>: {y} mm",
    markerType: "none",
    lineThickness: 4,
    indexLabelFontSize: 14,
    dataPoints: <?php echo json_encode($dataPoints2_graph1, JSON_NUMERIC_CHECK); ?>
  }]
});

chart.render();
 
//}
</script>



         