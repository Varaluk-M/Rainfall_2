<?php

    $servername="localhost";
    $Username = "root";
    $password = "";
    $dbname="rainfall";

    //create connection
    $conn = mysqli_connect($servername,$Username,$password,$dbname);

    //Check Connection
    if (!$conn){
        die("Connection failed".my_sqli_connect_error());
    }
    date_default_timezone_set("Asia/Bangkok");



?>
    