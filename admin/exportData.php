<?php 
 
// Load the database configuration file 
require_once("../connect.php");
 
// Fetch records from database 
$query = $mysqli->query("SELECT * FROM rainfalldata"); 
 
if($query->num_rows > 0){ 
    $delimiter = ","; 
    $filename = "rainfall-data_" . date('Y-m-d') . ".csv"; 
     
    // Create a file pointer 
    $f = fopen('php://memory', 'w'); 
     
    // Set column headers 
    $fields = array('No', 'Date', 'Value', 'Location', 'User', 'Create_date'); 
    fputcsv($f, $fields, $delimiter); 
     
    // Output each row of the data, format line as csv and write to file pointer 
    while($row = $query->fetch_assoc()){ 
        $location = ($row['location'] == 1)?'HScamp':'CoalStockYard'; 
        $lineData = array($row['no'], $row['date_record'], $row['measure'], $location, $row['user'], $row['date_create']); 
        fputcsv($f, $lineData, $delimiter); 
    } 
     
    // Move back to beginning of file 
    fseek($f, 0); 
     
    // Set headers to download file rather than displayed 
    header('Content-Type: text/csv'); 
    header('Content-Disposition: attachment; filename="' . $filename . '";'); 
     
    //output all remaining data on a file pointer 
    fpassthru($f); 
} 
exit; 
 
?>