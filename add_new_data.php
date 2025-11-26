<?php
  session_start();
  require_once("connect.php");
  
  $datetime_now = date('Y-m-d H:i:s',strtotime("now"));
  
        /*if(!$_SESSION["no"]){
          
          echo '<script type="text/javascript">alert("Error 107");window.location = "add_new_data.php";</script>';
            exit();
          
        }*/


       $measure = mysqli_real_escape_string($mysqli,@$_GET['measure']);
       $datein = mysqli_real_escape_string($mysqli,@$_GET['datein']);
       $place = mysqli_real_escape_string($mysqli,@$_GET['place']);
       $username = isset($_SESSION['username']) ? $_SESSION['username'] : 'guest';

       if($place == "1"){
         $measure = $measure / 32.4 ;
         $measure = number_format((float)$measure, 2, '.', '');
       }else{
         $measure = number_format((float)$measure, 2, '.', '');
       }

       $strSQLfrm6 = "INSERT INTO rainfalldata (measure,location,user,date_record,date_create) VALUES ('".$measure."','".$place."','". $username."','".$datein."','".$datetime_now."')";
       $objQueryfrm6 = $mysqli->query($strSQLfrm6);

       if($objQueryfrm6){
             echo '1';
       }else{
             echo '0';
             exit();
       }


      
      

session_write_close();
mysqli_close($mysqli);
?>