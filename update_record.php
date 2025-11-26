<?php
require_once("connect.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no = $_POST['no'];
    $date_record = $_POST['date_record'];
    $measure = $_POST['measure'];

    $stmt = $mysqli->prepare("UPDATE rainfalldata SET date_record = ?, measure = ? WHERE no = ?");
    $stmt->bind_param("sdi", $date_record, $measure, $no);

    if ($stmt->execute()) {
        echo "<script>
                alert('✅ แก้ไขข้อมูลเรียบร้อยแล้ว');
                window.location.href = 'test.php';
              </script>";
    } else {
        echo "<script>
                alert('❌ เกิดข้อผิดพลาดในการบันทึก');
                history.back();
              </script>";
    }

    $stmt->close();
    $mysqli->close();
}
?>

