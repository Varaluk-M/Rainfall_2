<?php
session_start();
require_once("../connect.php");

$strDate = date('Y',strtotime("now"));
$strDatex = date('Y-m-d H:i:s',strtotime("now"));
$adminname = $_SESSION["username"];

$type_input = @$_POST['type'];


//####################################### Edit Rainfall ######################################################
if($type_input == "10"){

     $datein = @$_POST['datein'];
     $measure = @$_POST['measure'];
     $location = @$_POST['location'];
     $user = @$_POST['user'];
     $no = @$_POST['no'];

     //echo "Location = ".$location." User = ".$user." No = ".$no;
     //exit();

     $strSQLfrm3 = "UPDATE rainfalldata SET date_record='".$datein."', measure='".$measure."', location='".$location."', user='".$user."' WHERE no='".$no."'";
     $objQueryfrm3 = $mysqli->query($strSQLfrm3);
     if($objQueryfrm3){
          echo("<script type='text/javascript'>alert('สำเร็จ'); window.location = 'admin.php';</script>"); 
     }else{
          echo("<script type='text/javascript'>alert('ไม่สำเร็จ'); window.location = 'admin.php';</script>"); 
     }
  }

  //####################################### Edit Rainfall######################################################

  //####################################### Delete Rainfall######################################################

  //Get 
  if(@$_GET["type"] == "11"){ //ลบ 

       $sql_del_ot = "DELETE FROM rainfalldata WHERE no='".$_GET["no"]."'";
       $objQuerydel_ot = $mysqli->query($sql_del_ot);
       if($objQuerydel_ot){
          echo("<script type='text/javascript'>alert('สำเร็จ'); window.location = 'admin.php';</script>"); 
       }else{
          echo("<script type='text/javascript'>alert('ไม่สำเร็จ'); window.location = 'admin.php';</script>"); 
       }

   }

//####################################### Delete Rainfall######################################################

//####################################### Edit member ######################################################
if($type_input == "20"){

     $username = @$_POST['username'];
     $password = @$_POST['password'];
     $division = @$_POST['division'];
     $user_admin = @$_POST['user_admin'];
     $no2 = @$_POST['no'];

     $strSQLfrm4 = "UPDATE member SET username='".$username."', password='".$password."', devision='".$division."', admin='".$user_admin."' WHERE no='".$no2."'";
     $objQueryfrm4 = $mysqli->query($strSQLfrm4);
     if($objQueryfrm4){
          echo("<script type='text/javascript'>alert('สำเร็จ'); window.location = 'admin.php';</script>"); 
     }else{
          echo("<script type='text/javascript'>alert('ไม่สำเร็จ'); window.location = 'admin.php';</script>"); 
     }
  }

  //####################################### Edit member ######################################################


  //####################################### Delete member ######################################################

  //Get 
  if(@$_GET["type"] == "21"){ //ลบ 

       $sql_del_ot2 = "DELETE FROM member WHERE no='".$_GET["no"]."'";
       $objQuerydel_ot2 = $mysqli->query($sql_del_ot2);
       if($objQuerydel_ot2){
          echo("<script type='text/javascript'>alert('สำเร็จ'); window.location = 'admin.php';</script>"); 
       }else{
          echo("<script type='text/javascript'>alert('ไม่สำเร็จ'); window.location = 'admin.php';</script>"); 
       }

   }

//####################################### Delete member ######################################################

//####################################### Add member ######################################################
  
  if($type_input == "30"){

     $username = @$_POST['username'];
     $password = @$_POST['password'];
     $division = @$_POST['division'];
     $user_admin = @$_POST['user_admin'];
     

     $strSQLfrm6 = "INSERT INTO member (username,password,devision,admin) VALUES ('".$username."','".$password."','".$division."','".$user_admin."')";
     $objQueryfrm6 = $mysqli->query($strSQLfrm6);
     if($objQueryfrm6){
          echo("<script type='text/javascript'>alert('สำเร็จ'); window.location = 'admin.php';</script>"); 
     }else{
          echo("<script type='text/javascript'>alert('ไม่สำเร็จ'); window.location = 'admin.php';</script>"); 
     }
  }


//####################################### Add member ######################################################

//###################################### Add Station ######################################################
  if($type_input == "40"){

     $station_name = @$_POST['station_name'];
     $station_code = @$_POST['station_code'];

     $strSQLB = "SELECT no FROM basestation WHERE station_code = '".$station_code."'";
     $objQueryB = $mysqli->query($strSQLB);
     $objResultB = mysqli_fetch_array($objQueryB,MYSQLI_ASSOC);
     if($objResultB){
          echo("<script type='text/javascript'>alert('Station Code ซ้ำ!!! โปรดใช้รหัสอื่น'); window.location = 'admin.php';</script>"); 
          exit();
     }
 

     $strSQLfrm7 = "INSERT INTO basestation (station_name,station_code,date_record,record_by,status) VALUES ('".$station_name."','".$station_code."','".$strDatex."','".$adminname."','1')";
     $objQueryfrm7 = $mysqli->query($strSQLfrm7);
     if($objQueryfrm7){
          echo("<script type='text/javascript'>alert('สำเร็จ'); window.location = 'admin.php';</script>"); 
     }else{
          echo("<script type='text/javascript'>alert('ไม่สำเร็จ'); window.location = 'admin.php';</script>"); 
     }
  }

//###################################### Add Station ######################################################

//###################################### Delete Station ###################################################
  if(@$_GET["type"] == "41"){ //ลบ 

       $sql_del_st = "DELETE FROM basestation WHERE no='".$_GET["no"]."'";
       $objQuerydel_st = $mysqli->query($sql_del_st);
       if($objQuerydel_st){
          echo("<script type='text/javascript'>alert('สำเร็จ'); window.location = 'admin.php';</script>"); 
       }else{
          echo("<script type='text/javascript'>alert('ไม่สำเร็จ'); window.location = 'admin.php';</script>"); 
       }

   }


//###################################### Delete Station ###################################################

//###################################### Update status Station Show/Hide ###################################################
  if(@$_GET["type"] == "42"){ //ลบ 

     $status_st = @$_GET['status'];
     $no_st = @$_GET['no'];

     if($status_st =="1"){
          $status_st_up = 0;
     }else{
          $status_st_up = 1;
     }


     $strSQLfrm4 = "UPDATE basestation SET status='".$status_st_up."' WHERE no='".$no_st."'";
     $objQueryfrm4 = $mysqli->query($strSQLfrm4);
     if($objQueryfrm4){
          echo("<script type='text/javascript'>window.location = 'admin.php';</script>"); 
     }else{
          echo("<script type='text/javascript'>alert('ไม่สำเร็จ'); window.location = 'admin.php';</script>"); 
     }

   }

//###################################### Update status Station Show/Hide ###################################################
  
?>