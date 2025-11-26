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

       $strSQL = "SELECT * FROM member WHERE no = '".$no."'";
       $objQuery = $mysqli->query($strSQL);
       $objResult = mysqli_fetch_array($objQuery,MYSQLI_ASSOC);

       if($objResult["admin"]=="1"){
           $ws = "<option value='1'>Admin</option>";
       }else{
           $ws = "<option value='0'>User</option>";
       }



       echo '
       <form class="w3-container" action="admin_action.php" method="POST" name="frm3" id="frm3" enctype="multipart/form-data">
        <input type="hidden" name="type" value="20">
        <input type="hidden" name="no" value="'.$no.'">
        <div class="w3-section">
          <label><h3> >>>> แก้ไข Member</h3></label>
            <div class="w3-row-padding">
            <div class="w3-half">
              <label><b>Username</b></label>
              <input class="w3-input w3-border" type="text"  name="username" id="username" value="'.$objResult["username"].'" required>
            </div>
            <div class="w3-half">
              <label><b>Password</b></label><br>
              <input class="w3-input w3-border" type="text" name="password" id="password" value="'.$objResult["password"].'"  required>
            </div>
          </div>
            <br>
           <div class="w3-row-padding">
            <div class="w3-half">
              <label><b>Division</b></label>
              <input class="w3-input w3-border" type="text" name="division" id="division" value="'.$objResult["devision"].'"  required>
            </div>
            <div class="w3-half">
              <label><b>Status</b></label><br>
              <select name="user_admin" id="user_admin" required>
                '.$ws.'
                <option value="0">User</option>
                <option value="1">Admin</option>
              </select>
            </div>
          </div>
          <br>
          <br>
          <button class="w3-button w3-block w3-indigo w3-section w3-padding" type="submit">แก้ไข</button> 
        </div>
      </form>';


    




  mysqli_close($mysqli);

?>
