<?php
	session_start();
	require_once("connect.php");
	
	
	$mydatenow = date('Y-m-d',strtotime("now"));

	$strUsername = mysqli_real_escape_string($mysqli,$_GET['username']);
	$strPassword = mysqli_real_escape_string($mysqli,$_GET['password']);

        $strSQL = "SELECT * FROM member WHERE password = '".$strPassword."' AND username = '".$strUsername."'";
	 $objQuery = $mysqli->query($strSQL);
	 $objResult = mysqli_fetch_array($objQuery,MYSQLI_ASSOC);
	 if($objResult){

              $_SESSION["no"] = $objResult["no"];
              $_SESSION["username"] = $objResult["username"];

              if($objResult["admin"]=="1"){
                $_SESSION["admin"] = 1;
              }else{
              	$_SESSION["admin"] = 0;
              }
              echo "1";
	 }else{

             echo "0";
             exit();
	 }

		
session_write_close();
mysqli_close($mysqli);
?>