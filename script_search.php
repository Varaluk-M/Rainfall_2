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


      /*############################*/
      /* ป้องกัน หากใส่ปีน้อยกว่าเท่ากับ 2013 บางฟังชั่นจะไม่ทำงานเพราะข้อมูลมีตั้งแต่ 2013 ขึ้นไปใน Coal stock yard*/
      if($year <= 2013){
        exit();
      }
      /*############################*/
      

  // get all data for summary 

        $array_all_date_year = array();
        $array_all_date_month = array();
        $array_all_date_day = array();
        $array_all_measure = array();
        $array_all_location = array();

        $strSQLc = "SELECT date_record,measure,location FROM rainfalldata WHERE YEAR(date_record) BETWEEN '2008' AND  '".$year."'";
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

        }
    
  // get all data for summary 

mysqli_close($mysqli);

?>

<!-- Summary rainfall data -->
   <?php

     $year_now = $year;
     $year_previous = $year - 1 ;
     $month_name = array("Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec","Total");

     $ar_sum_hs =array();
     $ar_count_hs = array();

     $ar_sum_csy =array();
     $ar_count_csy = array();

     $ar_avg_to_prevoius_HS = array();
     $ar_avg_to_prevoius_CSY = array();
     $ar_avg_to_prevoius_HS_C = array();
     $ar_avg_to_prevoius_CSY_C = array();

     for($b=2008;$b<=$year_now;$b++){
 
         $tempHScamp_measure1 = array();
         $tempCoalstock_measure1 = array();
         
          //yearly
         for($b1=0;$b1<count($array_all_date_year);$b1++){
             
             if(($b==$array_all_date_year[$b1]) && $array_all_location[$b1]=="1"){//HScamp
                $tempHScamp_measure1[] = $array_all_measure[$b1];
             }elseif(($b==$array_all_date_year[$b1]) && $array_all_location[$b1]=="2"){//Coalstock
                $tempCoalstock_measure1[] =  $array_all_measure[$b1];
             }
         }
         
         $ar_sum_hs[$b] = round(array_sum($tempHScamp_measure1));
         $ar_count_hs[$b] = count($tempHScamp_measure1);

         $ar_sum_csy[$b] = round(array_sum($tempCoalstock_measure1));
         $ar_count_csy[$b] = count($tempCoalstock_measure1);

         //avg to previous year
         if($b < $year_now){
           $ar_avg_to_prevoius_HS[] = round(array_sum($tempHScamp_measure1));
           $ar_avg_to_prevoius_HS_C[] = count($tempHScamp_measure1);
           
           if($b >= 2013){
             $ar_avg_to_prevoius_CSY[] = round(array_sum($tempCoalstock_measure1));
             $ar_avg_to_prevoius_CSY_C[] = count($tempCoalstock_measure1);
           }
         }
         //avg to previous year

         unset($tempHScamp_measure1);
         unset($tempCoalstock_measure1);
     }
  
     echo '<div class="w3-container"><h5>Summary rainfall data</h5><div class="ex2"><table class="w3-table-all w3-tiny">';
     echo '<tr><th><center>Year</center></th>';
     for($b=2008;$b<=$year_now;$b++){
        echo '<th><center>'.$b.'</center></th>';
     }
     echo '<th><center>Average to '.$year_previous.'</center></th>';
     echo '</tr>';

     //-----------------------
     echo '<tr><td colspan="18" class="w3-white"><b>Hongsa Camp 2008 - '.$year_now.'</b></td></tr>';
     echo '<tr><td class="w3-white"><center>Rainfall (mm.)</center></td>';
     for($b=2008;$b<=$year_now;$b++){
        echo '<td><center>'.$ar_sum_hs[$b].'</center></td>';
     }
     echo '<td><center>'.round(array_sum($ar_avg_to_prevoius_HS)/count($ar_avg_to_prevoius_HS)).'</center></td>';
     echo '</tr>';
     echo '<tr><td class="w3-white"><center>Rainy day (day)</center></td>';
     for($b=2008;$b<=$year_now;$b++){
        echo '<td class="w3-white"><center>'.$ar_count_hs[$b].'</center></td>';
     }
     echo '<td class="w3-white"><center>'.round(array_sum($ar_avg_to_prevoius_HS_C)/count($ar_avg_to_prevoius_HS_C)).'</center></td>';
     echo '</tr>';
     //------------------------

     //-----------------------
     echo '<tr><td colspan="18" class="w3-white"><b>Coal Stockyard 2013  - '.$year_now.'</b></td></tr>';
     echo '<tr><td class="w3-white"><center>Rainfall (mm.)</center></td>';
     for($b=2008;$b<=$year_now;$b++){
        echo '<td class="w3-white"><center>'.$ar_sum_csy[$b].'</center></td>';
     }
     echo '<td class="w3-white"><center>'.round(array_sum($ar_avg_to_prevoius_CSY)/count($ar_avg_to_prevoius_CSY)).'</center></td>';
     echo '</tr>';
     echo '<tr><td class="w3-white"><center>Rainy day (day)</center></td>';
     for($b=2008;$b<=$year_now;$b++){
        echo '<td><center>'.$ar_count_csy[$b].'</center></td>';
     }
     echo '<td class="w3-white"><center>'.round(array_sum($ar_avg_to_prevoius_CSY_C)/count($ar_avg_to_prevoius_CSY_C)).'</center></td>';
     echo '</tr>';
     //------------------------



     echo '</div></table></div>';
   ?>

  <!-- Summary rainfall data -->
   <hr>

    <!-- Average monthly rainfall data -->
   <?php

  

     //-----หาจำนวนครั้งในแต่ละปี ในแต่ละเดือน
     $ar_x = array();
     $ar_y = array();
     
     $ar_xmore10 = array();
     $ar_ymore10 = array();


     for($b=2008;$b<=$year_previous;$b++){

        for($b2=1;$b2<=12;$b2++){//แต่ละเดือน

           $tempHScamp_measure1y = array();
           $tempCoalstock_measure1y = array();

           $maxmore10HS = array();
           $maxmore10Coalstock = array();

           for($b1=0;$b1<count($array_all_date_year);$b1++){
                    
                 if(($b==$array_all_date_year[$b1]) && $array_all_location[$b1]=="1" && $array_all_date_month[$b1]==$b2){//HScamp
                    $tempHScamp_measure1y[] = 1;
                    if($array_all_measure[$b1] >= 10){ //more10mm
                        $maxmore10HS[] = $array_all_measure[$b1];
                    }

                    
                 }elseif(($b==$array_all_date_year[$b1]) && $array_all_location[$b1]=="2" && $array_all_date_month[$b1]==$b2 && $b >= 2013){//Coalstock
                    $tempCoalstock_measure1y[] =  1;
                    if($array_all_measure[$b1] >= 10){ //more10mm
                        $maxmore10Coalstock[] = $array_all_measure[$b1];
                    }

                 }

           }

          
          $ar_x[$b][$b2] = count($tempHScamp_measure1y);//HS
          $ar_y[$b][$b2] = count($tempCoalstock_measure1y);//Stock


          $ar_xmore10[$b][$b2] = count($maxmore10HS); //more10HS
          $ar_ymore10[$b][$b2] = count($maxmore10Coalstock); //more10stock


          unset($maxmore10HS);
          unset($maxmore10Coalstock);

          unset($tempHScamp_measure1y);
          unset($tempCoalstock_measure1y);

       }
          
     }


     
     $s_mouth = array();
     $s_mouth2 = array();

     for($bx=1;$bx<=12;$bx++){
       $arx = array();
       for($b=2008;$b<=$year_previous;$b++){
          $arx[] = $ar_x[$b][$bx];
       }
       $s_mouth[$bx]=round(array_sum($arx)/count($arx));
       unset($arx);

       $arx2 = array();
       for($b=2013;$b<=$year_previous;$b++){
          $arx2[] = $ar_y[$b][$bx];
       }
       $s_mouth2[$bx]=round(array_sum($arx2)/count($arx2));
       unset($arx2);
     }
     
     //print_r($s_mouth);
    //-----หาจำนวนครั้งในแต่ละปี ในแต่ละเดือน
     
     $ar_sum_hsx =array();
     $ar_count_hsx = array();

     $ar_sum_csyx =array();
     $ar_count_csyx = array();

     for($b=1;$b<=12;$b++){
 
         $tempHScamp_measure1x = array();
         $tempCoalstock_measure1x = array();

          //monthly
         for($b1=0;$b1<count($array_all_date_month);$b1++){
             
             if(($b==$array_all_date_month[$b1]) && $array_all_location[$b1]=="1" && $array_all_date_year[$b1] <= $year_previous){//HScamp นับปีย้อนหลัง 1 ปี
                $tempHScamp_measure1x[] = $array_all_measure[$b1];

             }elseif(($b==$array_all_date_month[$b1]) && $array_all_location[$b1]=="2" && $array_all_date_year[$b1] <= $year_previous){//Coalstock นับปีย้อนหลัง 1 ปี
                $tempCoalstock_measure1x[] =  $array_all_measure[$b1];

             }
         }


        
         
         $ar_sum_hsx[$b] = round(array_sum($tempHScamp_measure1x)/($year_previous-2008));

         $ar_sum_csyx[$b] = round(array_sum($tempCoalstock_measure1x)/($year_previous-2013));
         
         unset($tempHScamp_measure1x);
         unset($tempCoalstock_measure1x);

     }

     
     echo '<div class="w3-container"><h5>Average monthly rainfall data</h5><div class="ex2"><table class="w3-table-all w3-tiny">';
     echo '<tr><th><center>Month</center></th>';
     foreach ($month_name as $value) {
       echo '<th><center>'.$value.'</center></th>';
     }
     echo '</tr>';

     //-----------------------
     echo '<tr><td colspan="14" class="w3-white"><b>Hongsa Camp 2008 - '.$year_previous.'</b></td></tr>';
     echo '<tr><td class="w3-white"><center>Rainfall (mm.)</center></td>';
     for($b=1;$b<=12;$b++){
        echo '<td><center>'.$ar_sum_hsx[$b].'</center></td>';
     }
     echo '<td><center>'.array_sum($ar_sum_hsx).'</center></td>';
     echo '</tr>';
     echo '<tr><td class="w3-white"><center>Rainy day (day)</center></td>';
     for($b=1;$b<=12;$b++){
        echo '<td class="w3-white"><center>'.$s_mouth[$b].'</center></td>';
     }
     echo '<td class="w3-white"><center>'.array_sum($s_mouth).'</center></td>';
     echo '</tr>';
     //------------------------

     //-----------------------
     echo '<tr><td colspan="14" class="w3-white"><b>Coal Stockyard 2013  - '.$year_previous.'</b></td></tr>';
     echo '<tr><td class="w3-white"><center>Rainfall (mm.)</center></td>';
     for($b=1;$b<=12;$b++){
        echo '<td class="w3-white"><center>'.$ar_sum_csyx[$b].'</center></td>';
     }
     echo '<td class="w3-white"><center>'.array_sum($ar_sum_csyx).'</center></td>';
     echo '</tr>';
     echo '<tr><td class="w3-white"><center>Rainy day (day)</center></td>';
     for($b=1;$b<=12;$b++){
        echo '<td class="w3-white"><center>'.$s_mouth2[$b].'</center></td>';
     }
     echo '<td class="w3-white"><center>'.array_sum($s_mouth2).'</center></td>';
     echo '</tr>';
     //------------------------
     echo '</div></table></div>';

   ?>
  <!-- Average monthly rainfall data -->

  <!-- Max. Rainfall >= 10 mm. in month -->
   <?php
       
    //print_r($ar_xmore10);

     $s_mouth_more10 = array();
     $s_mouth2_more10 = array();

     
     for($bx=1;$bx<=12;$bx++){
       $arx_tem1 = array();
       for($b=2008;$b<=$year_previous;$b++){  //HS camp
          if($ar_xmore10[$b][$bx] > 0){
            $arx_tem1[] = $ar_xmore10[$b][$bx];
          }
       }
       
       if(count($arx_tem1) > 0){
        $s_mouth_more10[$bx]=max($arx_tem1);
       }else{
        $s_mouth_more10[$bx]=0;
       }

       unset($arx_tem1);

       $arx2_tem1 = array();
       for($b=2013;$b<=$year_previous;$b++){ // Coal Stock
          if($ar_ymore10[$b][$bx] > 0){
            $arx2_tem1[] = $ar_ymore10[$b][$bx];
          }
       }



       if(count($arx2_tem1) > 0){
        $s_mouth2_more10[$bx]=max($arx2_tem1);
       }else{
        $s_mouth2_more10[$bx]=0;
       }
       unset($arx2_tem1);
     }

     //echo "<br>";
     //print_r($s_mouth_more10);


     echo '<div class="w3-container"><h5>Max. Rainfall >= 10 mm. in month</h5><div class="ex2"><table class="w3-table-all w3-tiny">';
     echo '<tr><th><center>Month</center></th>';
     foreach ($month_name as $value) {
       echo '<th><center>'.$value.'</center></th>';
     }
     echo '</tr>';
     //-----------------------
     echo '<tr><td colspan="14" class="w3-white"><b>Hongsa Camp 2008 - '.$year_previous.'</b></td></tr>';
     echo '<tr><td class="w3-white"><center>Rainy day (day)</center></td>';
     for($b=1;$b<=12;$b++){
        echo '<td><center>'.$s_mouth_more10[$b].'</center></td>';
     }
     echo '<td><center>'.array_sum($s_mouth_more10).'</center></td>';
     echo '</tr>';
     //------------------------

    //-----------------------
     echo '<tr><td colspan="14" class="w3-white"><b>Coal Stockyard 2013  - '.$year_previous.'</b></td></tr>';
     echo '<tr><td class="w3-white"><center>Rainy day (day)</center></td>';
     for($b=1;$b<=12;$b++){
        echo '<td class="w3-white"><center>'.$s_mouth2_more10[$b].'</center></td>';
     }
     echo '<td><center>'.array_sum($s_mouth2_more10).'</center></td>';
     echo '</tr>';
     //------------------------
     echo '</div></table></div>';

     

   ?>

  <!-- Max. Rainfall >= 10 mm. in month -->

