<?php
require_once("connect.php");

if (!isset($_GET['no'])) {
    http_response_code(400);
    echo json_encode(["error" => "Missing no"]);
    exit;
}

$no = $_GET['no'];

$stmt = $mysqli->prepare("SELECT no, date_record, measure FROM rainfalldata WHERE no = ?");
$stmt->bind_param("i", $no);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode($row);
} else {
    http_response_code(404);
    echo json_encode(["error" => "Record not found"]);
}
?>
