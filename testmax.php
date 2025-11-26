<?php
	
	require_once("connect.php");

	    $year_now = date('Y',strtotime("now"));
	
        $array_all_date_year = array();
        $array_all_date_month = array();
        $array_all_date_day = array();
        $array_all_measure = array();
        $array_all_location = array();

        $strSQLc = "SELECT date_record,measure,location FROM rainfalldata";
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


        //สร้างตารางเรียงใหม่
       
        $tempHScamp_measure_sort = array();
        $tempCoalstock_measure_sort = array();

        for($b=2008;$b<=$year_now;$b++){ //year
	        for($b2=1;$b2<=12;$b2++){ //month
                for($b3=1;$b3<=31;$b3++){ //day

			         for($b1=0;$b1<count($array_all_date_year);$b1++){
			             
			             if(($b==$array_all_date_year[$b1]) && $array_all_location[$b1]=="1" && $array_all_date_month[$b1]==$b2 && $array_all_date_day[$b1]==$b3){//HScamp
			                $tempHScamp_measure_sort[$b][$b2][$b3] = $array_all_measure[$b1];


			             }elseif(($b==$array_all_date_year[$b1]) && $array_all_location[$b1]=="2" && $array_all_date_month[$b1]==$b2 && $array_all_date_day[$b1]==$b3){//Coalstock
			                $tempCoalstock_measure_sort[$b][$b2][$b3] =  $array_all_measure[$b1];


			             }
			         }

		        }
		    }
       }

       //print_r($tempHScamp_measure_sort);

       //หา Maxperday

        $munth_day = [
		    1 => 31,
		    2 => 28,
		    3 => 31,
		    4 => 30,
		    5 => 31,
		    6 => 30,
		    7 => 31,
		    8 => 31,
		    9 => 30,
		    10 => 31,
		    11 => 30,
		    12 => 31
		];
        
        $max_year_month_hs = array();

        for($m=1;$m<=10;$m++){ //max step

         	for($b=2008;$b<=$year_now;$b++){ //year
         	//for($b=2008;$b<=2008;$b++){ //year

                for($b2=1;$b2<=12;$b2++){ //month
	            //for($b2=7;$b2<=7;$b2++){ //month
                     
                    $temp_sum_day_hs = array();
                   
                    for($b4=1;$b4<=$munth_day[$b2];$b4++){ //day

                    	$tempday_max_hs = array();
                    	
                        //-------------------------
	                    for($b3=$b4;$b3 < $m+$b4;$b3++){ //maxday step


				           if(isset($tempHScamp_measure_sort[$b][$b2][$b3])){ //HScamp

                               $tempday_max_hs[] = $tempHScamp_measure_sort[$b][$b2][$b3];
				           }

				         
			            }
			            //------------------------


                       //--เก็บตก HScamp รอยต่อระหว่างเดือน วันที่ 1-4 max สุด max10 จะถึงวันที่ 4

			           $tempday_max_hsx = array();
			           if($m >= 2 && $b2 >=2 && $b4 <= ($m-1)){ //maxstep จะทำที่เดือนมากกว่า เดือน 2 ขึ้นไป เพราะถ้าเดือน 1 $munth_day[$b2-1]=0จะขึ้น Error
			           	  
			           	  for($k=0;$k< $m-$b4;$k++){
			           	  	 $lastkey_month = $munth_day[$b2-1]-$k;


			           	  	 if(isset($tempHScamp_measure_sort[$b][$b2-1][$lastkey_month])){ //HScamp ค่าย้อนหลัง
                               $tempday_max_hsx[] = $tempHScamp_measure_sort[$b][$b2-1][$lastkey_month];
				             }

			           	  }

                          //ค่าของวันมันเอง
                          for($i=1;$i <= $b4;$i++){ 
				           	  if(isset($tempHScamp_measure_sort[$b][$b2][$i])){ //HScamp

	                               $tempday_max_hsx[] = $tempHScamp_measure_sort[$b][$b2][$i];
					          }
				          }

			           	  //$a3=array_merge($tempday_max_hs,$tempday_max_hsx);
			           	  //print_r($tempday_max_hsx);

                          if(count($tempday_max_hsx) > 0){
			            	$temp_sum_day_hs[$b4] = array_sum($tempday_max_hsx);
			              }

			              unset($tempday_max_hsx);
			              //unset($a3);

			            }
			            
				       //--เก็บตก HScamp รอยต่อระหว่างเดือน วันที่ 1-4 max สุด max5 จะถึงวันที่ 4



			            if(count($tempday_max_hs) > 0){
			            	$temp_sum_day_hs[$b4+$m-1] = array_sum($tempday_max_hs);
			            }

                       unset($tempday_max_hs);
			        }


                    //print_r($temp_sum_day_hs);

                    if(count($temp_sum_day_hs)>0){
			            $max_year_month_hs[$m][$b][$b2]=max($temp_sum_day_hs);
			        }

			        unset($temp_sum_day_hs);

		        } 

            }


            

        }


        print_r($max_year_month_hs);  //ถ้าจะสรุปเป็น Quater ให้ใช้ Array นี้

        echo "<br>===================================================<br>";
        //print_r($tempday_max_hs);

        //=====================================================================final max
        $final_max = array();
        for($p=1;$p<=10;$p++){  //max 1-10
             for($b=2008;$b<=$year_now;$b++){//year

             	$temp_final_max = array();

                 for($b2=1;$b2<=12;$b2++){//month
                    if(isset($max_year_month_hs[$p][$b][$b2])){
                        $temp_final_max[] = $max_year_month_hs[$p][$b][$b2];
                    }
                 }
                if(count($temp_final_max) > 0){
                   $final_max[$p][$b] = max($temp_final_max);
                }
                
                unset($temp_final_max);
             } 
        }

        print_r($final_max);
        
        $final_max2 = array();
        for($p=1;$p<=10;$p++){
           $final_max2[$p] = max($final_max[$p]);
        }

        echo "<br>===================================================<br>";
        print_r($final_max2);
        echo json_encode($final_max2); //เอาอันนี้เขียนใน Text file
        //=====================================================================final max


        //=====================================================================Quarter




        //=====================================================================Quarter

      //หา Maxperday
 
?>
