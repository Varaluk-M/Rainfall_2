<?php

  session_start();
  require_once("../connect.php");
  
  $mydatenow = date('Y-m-d',strtotime("now"));
  
  date_default_timezone_set("Asia/Bangkok");
  
  if(!$_SESSION["no"]){
    
    echo '<script type="text/javascript">alert("Error 107");window.location = "index.php";</script>';
    exit();
    
   }

   $no = mysqli_real_escape_string($mysqli,$_GET['q']);

       $strSQL = "SELECT * FROM rainfalldata WHERE no = '".$no."'";
       $objQuery = $mysqli->query($strSQL);
       $objResult = mysqli_fetch_array($objQuery,MYSQLI_ASSOC);

       if($objResult["location"]=="1"){
           $ws = "<option value='1'>Hongsa Camp</option>";
       }else{
           $ws = "<option value='2'>Coal Stockyard</option>";
       }


       //all user 

         $user_select = '<select name="user" id="user" required>';
         $user_select .= '<option value="'.$objResult["user"].'">'.$objResult["user"].'</option>';
         $strSQLx = "SELECT * FROM member";
         $objQueryx = $mysqli->query($strSQLx);
         while($objResultx = mysqli_fetch_array($objQueryx,MYSQLI_ASSOC)){
             $user_select .= '<option value="'.$objResultx["username"].'">'.$objResultx["username"].'</option>';
         }
         $user_select .='</select>';
       //all user 


       echo '
       <form class="w3-container" action="admin_action.php" method="POST" name="frm2" id="frm2" enctype="multipart/form-data">
        <input type="hidden" name="type" value="10">
        <input type="hidden" name="no" value="'.$no.'">
        <div class="w3-section">
          <label><h3> >>>> แก้ไข ข้อมูล</h3></label>
            <div class="w3-row-padding">
            <div class="w3-half">
              <label><b>วันที่</b></label>
              <input class="w3-input w3-border" type="datetime-local"  name="datein" id="datein" value="'.$objResult["date_record"].'" required>
            </div>
            <div class="w3-half">
              <label><b>ปริมาณน้ำฝน</b></label><br>
              <input class="w3-input w3-border" type="text" name="measure" id="measure" value="'.$objResult["measure"].'"  required>
            </div>
          </div>
            <br>
           <div class="w3-row-padding">
            <div class="w3-half">
              <label><b>Location</b></label>
              <select name="location" id="location" required>
                '.$ws.'
                <option value="1">Hongsa Camp</option>
                <option value="2">Coal Stockyard</option>
              </select>
            </div>
            <div class="w3-half">
              <label><b>User</b></label><br>
              
                '.$user_select.'
              
            </div>
          </div>
          <br>
          <br>
          <button class="w3-button w3-block w3-indigo w3-section w3-padding" type="submit">แก้ไข</button> 
        </div>
      </form>';


    




  mysqli_close($mysqli);

?>
