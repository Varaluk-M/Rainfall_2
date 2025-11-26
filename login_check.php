<?php
session_start();

// ข้อมูลเชื่อมต่อฐานข้อมูล
$host = "localhost";
$dbname = "rainfall";
$dbuser = "root";
$dbpass = "";

// รับค่าจากฟอร์ม
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ตรวจสอบผู้ใช้
    $stmt = $pdo->prepare("SELECT * FROM member WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && $user['admin'] == 1) {
        // ตั้งค่า session เพื่อบอกว่าเป็น admin
        $_SESSION['isAdmin'] = true;
        
        // ส่งคำตอบกลับไปยัง JavaScript ว่าสำเร็จ
        echo "success";
    } else {
        // หากไม่สำเร็จ ส่งคำตอบกลับว่า "fail"
        echo "fail";
    }

} catch (PDOException $e) {
    echo "เกิดข้อผิดพลาด: " . $e->getMessage();
}
?>
