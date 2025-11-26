<?php
require_once("connect.php");

if (!isset($_GET['no'])) {
    echo "<script>alert('ไม่พบหมายเลข record ที่ต้องการลบ'); window.location.href='test.php';</script>";
    exit();
}

$no = $_GET['no'];

// เตรียมคำสั่ง SQL สำหรับลบ
$stmt = $mysqli->prepare("DELETE FROM rainfalldata WHERE no = ?");
$stmt->bind_param("i", $no);

if ($stmt->execute()) {
    echo "<script>alert('Delete ข้อมูลสำเร็จ ✅'); window.location.href='test.php';</script>";
} else {
    echo "<script>alert('❌ เกิดข้อผิดพลาดในการลบข้อมูล'); window.location.href='test.php';</script>";
}

$stmt->close();
$mysqli->close();
?>
