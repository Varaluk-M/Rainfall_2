<?php
require_once("../connect.php");
// Set the content type to JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Allow all origins for CORS (adjust if needed)
// Handle HTTP methods
$method = $_SERVER['REQUEST_METHOD'];


if(isset($_GET['limit'])){
   $limit = $_GET['limit'];
}else{
	 $limit = 50;
}

switch ($method) {
	 case 'GET':
	 // Read operation (fetch books)
	 $strSQL = "SELECT * FROM rainfalldata ORDER BY no DESC LIMIT ".$limit;
	 $objQuery = $mysqli->query($strSQL);
   $result = [];  // Start with an empty array
	 if(!$objQuery){
     echo json_encode(['message' => 'Error executing query']);
	 }else{
	 	 while ($objResult = mysqli_fetch_array($objQuery,MYSQLI_ASSOC)) {
	 	 	 $result[] = $objResult;
	 	 }
	 	 echo json_encode($result);
	 }
	 
	 break;
	 case 'POST':
	 // Create operation (add a new book)
	 $data = json_decode(file_get_contents('php://input'), true);
   // Check for successful JSON decoding
   if (json_last_error() === JSON_ERROR_NONE) {

			 $location = $data['location'];
			 $measure = $data['measure'];
			 $published_at = $data['date_record'];
			 $user = $data['user'];


			 $strSQLfrm6 = "INSERT INTO rainfalldata (measure,location,date_record,user) VALUES ('".$measure."','".$location."','".$published_at."','".$user."')";
		   $objQueryfrm6 = $mysqli->query($strSQLfrm6);
		   if($objQueryfrm6){
		     echo json_encode(['message' => 'Data added successfully']);
		   }else{
		     echo json_encode(['message' => 'Error Add Data']);
		     break;
		   }

	  } else {
        echo "Error decoding JSON data: " . json_last_error_msg() . "\n";
        break;
   }
	 break;
	
	 default:
	 // Invalid method
	 http_response_code(405);
	 echo json_encode(['error' => 'Method not allowed']);
	 break;
}
?>