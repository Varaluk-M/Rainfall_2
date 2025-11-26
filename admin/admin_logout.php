<?php
	session_start();
	require_once("../connect.php");
	
	
	
	unset($_SESSION["no"]);
	unset($_SESSION["username"]);
    unset($_SESSION["admin"]);
	session_destroy();
	header("location:index.php");
	
	//update last login
			
?>