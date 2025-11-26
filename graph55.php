<hr>
<div id="chartContainer5" style="height: 370px; width: 100%;"></div>
<?php


//$ar_maxmonth_hs[$b][$b2] = array_sum($tempmax_hs);//HS  2008 01


//สร้างตาราง Acc
$acc_array_temp_hs = array();
for($r=$minyear;$r<=$year_now;$r++){

   $acc_hs = 0 ;
   $acc_csy = 0 ;
   for($p=1;$p<=12;$p++){
      
      //HS
      if(isset($ar_maxmonth_hs[$r][$p])){
       $acc_hs = $ar_maxmonth_hs[$r][$p]+$acc_hs;
       $acc_array_temp_hs[$r][$p] = $acc_hs;
     }

   }
}

//print_r($acc_array_temp_csy);
//exit();
//สร้างตาราง Acc


//Average Acc ถึงปีก่อนหน้านี้
$avg_acc_hs = array();
$avg_acc_csy = array();
for($b=1;$b<=12;$b++){
  
  //HS
  $temp_avg_acc_hs = array();
  for($b1=$minyear;$b1<=$year_previous;$b1++){
    if(isset($acc_array_temp_hs[$b1][$b])){
       $temp_avg_acc_hs[] = $acc_array_temp_hs[$b1][$b];
    }
  }
  $avg_acc_hs[$b] = round(array_sum($temp_avg_acc_hs)/count($temp_avg_acc_hs));
  unset($temp_avg_acc_hs);
}
//Average Acc ถึงปีก่อนหน้านี้


//Average Acc ถึงปีก่อนหน้านี้
$dataPoints3_graph5 = array();
for($b=1;$b<=12;$b++){

  if($b == 12){
    $labels = "AVG.= ".strval($avg_acc_hs[$b]);
  }else{
    $labels = "";
  }

  $dataPoints3_graph5[] = array("y" => $avg_acc_hs[$b], "label" => $month_name[$b-1] ,"indexLabel"=> $labels, "indexLabelFontColor"=> "orangered") ;
}
//Average Acc ถึงปีก่อนหน้านี้


//ACC Y ก่อนหน้า
$dataPoints1_graph5 = array();
for($b=1;$b<=12;$b++){
  $dataPoints1_graph5[] = array("y" => $acc_array_temp_hs[$year_previous][$b], "label" => $month_name[$b-1] ,"indexLabel"=> strval($acc_array_temp_hs[$year_previous][$b])." mm.", "indexLabelFontColor"=> "green") ;
}
//ACC Y ก่อนหน้า

//ACC ปีนี้
$dataPoints2_graph5 = array();
for($b=1;$b<=12;$b++){
  if(isset($acc_array_temp_hs[$year_now][$b])){
     $dataPoints2_graph5[] = array("y" => $acc_array_temp_hs[$year_now][$b], "label" => $month_name[$b-1] ,"indexLabel"=> strval($acc_array_temp_hs[$year_now][$b])." mm.", "indexLabelFontColor"=> "blue") ;
  }
  
}

//ACC ปีนี้


$title1_graph5 = "Acc. Rainfall ".$year_now." compare to Acc. rainfall ".$year_previous." and Average rainfall ".$minyear."-".$year_previous." at ".$StationName." Updated ".$date_title1x;


//------ Create Table for Export Chart Data-----//
 echo '<table id="5" style="display:none"><tr><td>'.$title1_graph5.'</td><td> Data1</td><td> Data2</td><td> Data3</td></tr>';
 for($x=0;$x<=count($dataPoints1_graph5)-1;$x++){
    echo '<tr><td>'.@$dataPoints1_graph5[$x]["label"].'</td><td>'.@$dataPoints1_graph5[$x]["y"].'</td><td>'.@$dataPoints2_graph5[$x]["y"].'</td><td>'.@$dataPoints3_graph5[$x]["y"].'</td></tr>';
 }
 echo '</table>'

//------ Create Table for Export Chart Data-----//

?>

<script>
//window.onload = function() {
var chart5 = new CanvasJS.Chart("chartContainer5", {
  animationEnabled: true,
  dataPointWidth: 25,
  title:{
    text: "<?php echo $title1_graph5;   ?>",
    fontFamily: "tahoma",
    fontSize: 18
  },
  exportFileName: "Chart5",  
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
    legendText: "Acc. Rainfall <?php echo $year_previous;   ?>",
    name: "Acc rainfall <?php echo $year_previous;  ?>",
    toolTipContent: "<span style=\"color:green\">{name}</span>: {y} mm",
    color: "rgba(153, 204, 0)",
    dataPoints: <?php echo json_encode($dataPoints1_graph5, JSON_NUMERIC_CHECK); ?>
  },
  {
    type: "column",
    showInLegend: true,
    legendText: "Acc. Rainfall <?php echo $year_now;   ?>",
    name: "Acc rainfall  <?php echo $year_now;  ?>",
    color: "rgba(0,0,255)",
    toolTipContent: "<span style=\"color:blue\">{name}</span>: {y} mm",
    dataPoints: <?php echo json_encode($dataPoints2_graph5, JSON_NUMERIC_CHECK); ?>
  },
  {
    type: "line",
    showInLegend: true,
    legendText: "Average Cum Rainfall <?php echo $minyear;   ?> - <?php echo $year_previous;   ?>",
    color: "rgba(255,0,0)",
    name: "Average Cum Rainfall <?php echo $minyear;   ?>-<?php echo $year_previous;   ?>",
    toolTipContent: "<b>{label}</b><br><span style=\"color:red\">{name}</span>: {y} mm",
    dataPoints: <?php echo json_encode($dataPoints3_graph5, JSON_NUMERIC_CHECK); ?>
  }]
});
chart5.render();
 
//}
</script>        