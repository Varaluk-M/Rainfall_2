<?php

  session_start();
  require_once("connect.php");

  $year = $_GET['y'];

  $array_yearly_table = array();
  $array_yearly_table_summary_hscamp = array();
  $array_yearly_table_summary_coalstock = array();
  $array_yearly_summary_hscamp = array();
  $array_yearly_summary_coalstock = array();

  $strSQLB = "SELECT * FROM rainfalldata WHERE YEAR(date_record) = '".$year."'";
  $objQueryB = $mysqli->query($strSQLB);
  while($objResultB = mysqli_fetch_array($objQueryB,MYSQLI_ASSOC)){
    
     $date_temp=date_create($objResultB["date_record"]);
     $date_day = date_format($date_temp,"d");
     $date_month = date_format($date_temp,"m");

     if($objResultB["location"]=="1"){

         $key1 = (int)$date_month.(int)$date_day."1";
         $array_yearly_table[(int)$key1] = $objResultB["measure"];

         //summary
         $array_yearly_table_summary_hscamp[(int)$date_month][]=$objResultB["measure"];
         $array_yearly_summary_hscamp[] = $objResultB["measure"];

     }else{
         
         $key1 = (int)$date_month.(int)$date_day."2";
         $array_yearly_table[(int)$key1] = $objResultB["measure"];

         //summary
         $array_yearly_table_summary_coalstock[(int)$date_month][]=$objResultB["measure"];
         $array_yearly_summary_coalstock[] = $objResultB["measure"];
         

     }

  }


  echo '<div class="w3-container">
              <h5> Rainfall Data Station (Hongsa) Year '.$year.'</h5>
              <h6> Depth (mm.)</h6>
              <div class="ex2"><table class="w3-table-all w3-tiny" id="tblDatax">';

      echo '<tr>
              <th></th>
              <th colspan="2"><center>January</center></th>
              <th colspan="2"><center>February</center></th>
              <th colspan="2"><center>March</center></th>
              <th colspan="2"><center>April</center></th>
              <th colspan="2"><center>May</center></th>
              <th colspan="2"><center>June</center></th>
              <th colspan="2"><center>July</center></th>
              <th colspan="2"><center>August</center></th>
              <th colspan="2"><center>September</center></th>
              <th colspan="2"><center>October</center></th>
              <th colspan="2"><center>November</center></th>
              <th colspan="2"><center>December</center></th>
            </tr>';
      echo '<tr>
              <td><center>Date</center></td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
              <td class="w3-pale-yellow">Hongsa Camp</td>
              <td>Coal Stockyard</td>
            </tr>';
      
      for($r=1;$r<=31;$r++){

          echo "<tr>";
          echo "<td>".$r."</td>";
          for($c=1;$c<=12;$c++){
               $keyfind_hscamp = $c.$r."1";
               $keyfind_coalstock = $c.$r."2";

               //hscamp
               if(isset($array_yearly_table[(int)$keyfind_hscamp])){
                   echo '<td class="w3-pale-yellow"><center><b>'.$array_yearly_table[(int)$keyfind_hscamp].'</b></center></td>';
               }else{
                   echo '<td class="w3-pale-yellow"></td>';
               }

               //coalstock
               if(isset($array_yearly_table[(int)$keyfind_coalstock])){
                   echo '<td><center><b>'.$array_yearly_table[(int)$keyfind_coalstock].'</b></center></td>';
               }else{
                   echo "<td></td>";
               }
          }

          echo "</tr>";
      }

      
      //sum rain
      echo "<tr>";
      echo "<td><b>Total</b></td>";
      for($s=1;$s<=12;$s++){
               //hscamp
               if(isset($array_yearly_table_summary_hscamp[$s])){
                   echo '<td class="w3-yellow"><center><b>'.array_sum($array_yearly_table_summary_hscamp[$s]).'</b></center></td>';
               }else{
                   echo '<td class="w3-yellow"><center><b>0.00</b></center></td>';
               }

               //coalstock
               if(isset($array_yearly_table_summary_coalstock[$s])){
                   echo '<td class="w3-yellow"><center><b>'.array_sum($array_yearly_table_summary_coalstock[$s]).'</b></center></td>';
               }else{
                   echo '<td class="w3-yellow"><center><b>0.00</b></center></td>';
               }
      }
      echo "</tr>";

      //count rain
      echo "<tr>";
      echo "<td><b>Rainy day</b></td>";
      for($ct=1;$ct<=12;$ct++){
              //hscamp
               if(isset($array_yearly_table_summary_hscamp[$ct])){
                   echo '<td class="w3-pale-green"><center><b>'.count($array_yearly_table_summary_hscamp[$ct]).'</b></center></td>';
               }else{
                   echo '<td class="w3-pale-green"><center><b>0</b></center></td>';
               }

               //coalstock
               if(isset($array_yearly_table_summary_coalstock[$ct])){
                   echo '<td class="w3-pale-green"><center><b>'.count($array_yearly_table_summary_coalstock[$ct]).'</b></center></td>';
               }else{
                   echo '<td class="w3-pale-green"><center><b>0</b></center></td>';
               }
      }
      echo "</tr>";
      echo '</table></div></div>';

mysqli_close($mysqli);

?>

