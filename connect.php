
<?php
	
	//ini_set('display_errors', 1);
	ini_set('max_execution_time', 0);

    $dbhost = "localhost";
    $dbusername = "root";
    $dbpassword = "";
    $dbname = "rainfall";
	
    $mysqli = new mysqli ($dbhost, $dbusername, $dbpassword, $dbname);
    $mysqli->set_charset("utf8");


	if (mysqli_connect_errno())
	{
		echo "Database Connect Failed : " . mysqli_connect_error();
		exit();
	}
	
	date_default_timezone_set("Asia/Bangkok");

	
?>