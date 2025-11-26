<?php
header('Content-Type: application/json');
require_once("connect.php");

// ✅ ตั้ง timezone เป็น Asia/Bangkok เพื่อให้สอดคล้องกับข้อมูล
date_default_timezone_set('Asia/Bangkok');

// ตรวจสอบพารามิเตอร์
$station_code = $_GET['station_code'] ?? '';
$time_range = $_GET['time_range'] ?? '24h';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

if (!$station_code) {
    echo json_encode(["error" => "Missing station_code"]);
    exit;
}

// ✅ Helper function: ตรวจสอบรูปแบบวันที่ YYYY-MM-DD
function validDate($d) {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;
}

// ✅ กรณีผู้ใช้เลือกช่วงวันที่เอง → ให้ความสำคัญสูงสุด
// ✅ แต่ไม่รวม monthly และ yearly เพราะใช้ logic เดิม (ใช้ month/year parameters)
// ตรวจสอบ start_date/end_date ก่อน switch case
if ($start_date && $end_date && validDate($start_date) && validDate($end_date) && $time_range !== 'monthly' && $time_range !== 'yearly') {
    // ✅ ใช้ช่วงวันที่ที่ผู้ใช้เลือก (เริ่มจาก 07:00 ของวันที่เริ่มต้น)
    $start = new DateTime($start_date . ' 07:00:00');
    // ✅ สิ้นสุดที่ 07:00 ของวันที่ถัดจากวันที่สิ้นสุด (เพื่อให้รวมถึง 07:00 ของวันที่สิ้นสุด)
    $end = new DateTime($end_date . ' 07:00:00');
    $end->modify('+1 day'); // เพิ่ม 1 วันเพื่อให้รวมถึง 07:00 ของวันถัดไป
    
    // ✅ Debug: แสดงช่วงวันที่ที่ใช้
    error_log("✅ Using custom date range: {$start_date} to {$end_date}");
} else {
    // ✅ Debug: ไม่มี custom date range ใช้ time_range แทน
    error_log("⚠️ No custom date range, using time_range: {$time_range}");
    // ✅ Fallback: ใช้ time_range ตามปกติ
    $now = new DateTime();
    $start = clone $now;
    $end = clone $now;

    switch ($time_range) {
        case 'today':
            // ✅ สำหรับ today: เริ่มจาก 7:00 ของวันนี้ ถึง 7:00 ของวันพรุ่งนี้
            $start = new DateTime(date('Y-m-d 07:00:00'));
            $end = new DateTime(date('Y-m-d 07:00:00', strtotime('+1 day')));
            break;
        case 'yesterday':
            // ✅ สำหรับ yesterday: เริ่มจาก 7:00 เมื่อวาน ถึง 7:00 วันนี้
            $start = new DateTime(date('Y-m-d 07:00:00', strtotime('-1 day')));
            $end = new DateTime(date('Y-m-d 07:00:00'));
            break;
        case '3d':
        case '5d':
        case '7d':
        case '15d':
            // ถ้าไม่มี start_date/end_date ให้ใช้ค่า default ตาม time_range
            $days = (int)str_replace('d', '', $time_range);
            $start = new DateTime(date('Y-m-d 07:00:00', strtotime("-{$days} days")));
            $end = new DateTime(date('Y-m-d 07:00:00'));
            break;
    case 'monthly':
        // ✅ รับ month และ year จาก GET parameters
        $month = isset($_GET['month']) ? intval($_GET['month']) : date('m');
        $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
        
        // ✅ Debug: แสดง month และ year ที่รับมา
        error_log("📅 Monthly mode - Month: {$month}, Year: {$year}");
        
        // ✅ เริ่มจาก 7:00 ของวันที่ 1 ของเดือน → 7:00 ของวันที่ 1 ของเดือนถัดไป
        $start = new DateTime("{$year}-{$month}-01 07:00:00");
        $end = clone $start;
        $end->modify('+1 month'); // เดือนถัดไป
        break;
        
    case 'yearly':
        // ✅ รับ year จาก GET parameters
        $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
        
        // ✅ Debug: แสดง year ที่รับมา
        error_log("📅 Yearly mode - Year: {$year}");
        
        // ✅ เริ่มจาก 7:00 ของวันที่ 1 มกราคม → 7:00 ของวันที่ 1 มกราคมปีถัดไป
        $start = new DateTime("{$year}-01-01 07:00:00");
        $end = new DateTime(($year + 1) . "-01-01 07:00:00");
        break;
        
        case 'custom':
            // ✅ กรณี custom: ควรมี start_date/end_date แล้ว (ตรวจสอบไว้ข้างบนแล้ว)
            // ถ้าไม่มี start_date/end_date ให้ fallback เป็น 24h
            $start = new DateTime(date('Y-m-d 07:00:00', strtotime('-1 day')));
            $end = new DateTime(date('Y-m-d 07:00:00'));
            break;
            
        case '24h':
        default:
            // 07:00 ของเมื่อวาน → 07:00 ของวันนี้ (ค่าเริ่มต้น)
            $start = new DateTime(date('Y-m-d 07:00:00', strtotime('-1 day')));
            $end = new DateTime(date('Y-m-d 07:00:00'));
            break;
    }
}

$startStr = $start->format('Y-m-d H:i:s');
$endStr = $end->format('Y-m-d H:i:s');

// ✅ Debug: แสดงช่วงเวลาที่ใช้ query
error_log("🔍 Query Range - Station: {$station_code}, Start: {$startStr}, End: {$endStr}, Time Range: {$time_range}");

// ดึงข้อมูลจากฐานข้อมูล
$stmt = $mysqli->prepare("
    SELECT date_record, measure
    FROM auto_10min 
    WHERE location = ? 
    AND date_record >= ? AND date_record < ?
    ORDER BY date_record ASC
");

if (!$stmt) {
    echo json_encode(["error" => "Prepare failed: " . $mysqli->error]);
    exit;
}

$stmt->bind_param("sss", $station_code, $startStr, $endStr);
$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    echo json_encode(["error" => "Query failed: " . $stmt->error]);
    exit;
}

    // ✅ ถ้าเป็น 24h, today, หรือ yesterday ให้รวมข้อมูลราย 10 นาทีเป็นรายชั่วโมง (เริ่ม 7:00)
if ($time_range === '24h' || $time_range === 'today' || $time_range === 'yesterday') {
    // ✅ เก็บข้อมูลราย 10 นาทีทั้งหมด (สำหรับ navigator)
    $raw10minData = [];
    
    // ✅ รวมข้อมูลราย 10 นาทีเป็นรายชั่วโมง (ใช้ชั่วโมงจริงตาม timestamp)
    $hourlyData = [];
    
    // ✅ สำหรับ today: เก็บวันที่ปัจจุบันเพื่อกรองข้อมูล
    $currentDateStr = date('Y-m-d');
    $nextDateStr = date('Y-m-d', strtotime('+1 day'));
    $yesterdayDateStr = date('Y-m-d', strtotime('-1 day'));
    
    while ($row = $result->fetch_assoc()) {
        $dateTime = new DateTime($row['date_record']);
        $rain = floatval($row['measure']);
        $dateStr = $dateTime->format('Y-m-d');
        $hour = (int)$dateTime->format('H');
        
        // ✅ สำหรับ today: กรองข้อมูลก่อน 07:00 ของวันพรุ่งนี้ออก
        if ($time_range === 'today') {
            // ถ้าเป็นวันพรุ่งนี้และชั่วโมงน้อยกว่า 07:00 → ข้าม
            if ($dateStr === $nextDateStr && $hour < 7) {
                continue;
            }
            
            // ถ้าเป็นวันนี้และชั่วโมงน้อยกว่า 07:00 → ข้าม
            if ($dateStr === $currentDateStr && $hour < 7) {
                continue;
            }
        }
        
        // ✅ สำหรับ yesterday: กรองข้อมูลก่อน 07:00 ของเมื่อวานและวันนี้ออก
        if ($time_range === 'yesterday') {
            // ถ้าเป็นวันนี้และชั่วโมงน้อยกว่า 07:00 → ข้าม
            if ($dateStr === $currentDateStr && $hour < 7) {
                continue;
            }
            
            // ถ้าเป็นเมื่อวานและชั่วโมงน้อยกว่า 07:00 → ข้าม
            if ($dateStr === $yesterdayDateStr && $hour < 7) {
                continue;
            }
        }
        
        // ✅ เก็บข้อมูลราย 10 นาที (สำหรับ navigator)
        $raw10minData[] = [
            "datetime" => $dateTime->format('Y-m-d H:i:s'),
            "rainfall" => round($rain, 2),
            "time" => $dateTime->format('d-M H:i')
        ];
        
        // ✅ ทำ group รายชั่วโมง - ใช้ชั่วโมงจริงตาม timestamp
        $hourKey = $dateTime->format("Y-m-d H:00:00");
        
        if (!isset($hourlyData[$hourKey])) {
            $hourlyData[$hourKey] = [
                'first_value' => $rain,  // ค่าแรกของชั่วโมง
                'last_value' => $rain,   // ค่าสุดท้ายของชั่วโมง
                'first_datetime' => $dateTime->format('Y-m-d H:i:s'),
                'last_datetime' => $dateTime->format('Y-m-d H:i:s'),
                'delta_sum' => 0,        // ผลรวมของผลต่าง
                'prev_value' => null     // ค่าก่อนหน้า
            ];
        } else {
            // ✅ คำนวณผลต่างระหว่างค่าปัจจุบันและค่าก่อนหน้า
            $prevValue = $hourlyData[$hourKey]['last_value'];
            $delta = $rain - $prevValue;
            
            // ✅ ถ้าผลต่างเป็นบวก (ค่าล่าสุด > ค่าก่อนหน้า) ให้เพิ่มเข้า delta_sum
            if ($delta > 0) {
                $hourlyData[$hourKey]['delta_sum'] += $delta;
            }
            
            // ✅ อัปเดตค่าสุดท้าย
            $hourlyData[$hourKey]['last_value'] = $rain;
            $hourlyData[$hourKey]['last_datetime'] = $dateTime->format('Y-m-d H:i:s');
        }
    }
    
    // ✅ ทำ Accumulate เริ่มที่ 07:00 เท่านั้น
    $accumulated = 0;
    $hourlyFinalData = [];
    
    // เรียงลำดับตามเวลา
    ksort($hourlyData);
    
    foreach ($hourlyData as $hourKey => $data) {
        $dt = new DateTime($hourKey);
        $hour = (int)$dt->format('H');
        $dateStr = $dt->format('Y-m-d');
        
        // ✅ สำหรับ today: ข้ามข้อมูลก่อน 07:00
        if ($time_range === 'today') {
            // ถ้าเป็นวันพรุ่งนี้และชั่วโมงน้อยกว่า 07:00 → ข้าม
            if ($dateStr === $nextDateStr && $hour < 7) {
                continue;
            }
            
            // ถ้าเป็นวันนี้และชั่วโมงน้อยกว่า 07:00 → ข้าม
            if ($dateStr === $currentDateStr && $hour < 7) {
                continue;
            }
        }
        
        // ✅ สำหรับ yesterday: ข้ามข้อมูลก่อน 07:00
        if ($time_range === 'yesterday') {
            // ถ้าเป็นวันนี้และชั่วโมงน้อยกว่า 07:00 → ข้าม
            if ($dateStr === $currentDateStr && $hour < 7) {
                continue;
            }
            
            // ถ้าเป็นเมื่อวานและชั่วโมงน้อยกว่า 07:00 → ข้าม
            if ($dateStr === $yesterdayDateStr && $hour < 7) {
                continue;
            }
        }
        
        // ✅ ถ้าเป็นชั่วโมง 07:00 → reset accumulated
        if ($hour == 7) {
            $accumulated = 0;
        }
        
        // ✅ ใช้ delta_sum เป็นปริมาณฝนรายชั่วโมง
        $hourlyRainfall = $data['delta_sum'];
        $accumulated += $hourlyRainfall;
        
        $hourlyFinalData[] = [
            "datetime" => $dt->format('Y-m-d H:i:s'),
            "time" => $dt->format('d-M H:i'),
            "rainfall" => round($hourlyRainfall, 2),
            "accumulated" => round($accumulated, 2)
        ];
    }
    
    // ✅ ส่งข้อมูลเป็น array (สำหรับ CanvasJS)
    echo json_encode($hourlyFinalData, JSON_UNESCAPED_UNICODE);
    
} else if ($time_range === '3d' || $time_range === '5d' || $time_range === '7d' || $time_range === '15d' || $time_range === 'custom') {
    // ✅ สำหรับ 3d, 5d, 7d, 15d: รวมข้อมูลราย 10 นาทีเป็นรายวัน (เริ่ม 7:00)
    $dailyData = [];
    
    // ✅ เก็บวันที่ปัจจุบันสำหรับ reset accumulated
    $currentDateStr = date('Y-m-d');
    
while ($row = $result->fetch_assoc()) {
        $dateTime = new DateTime($row['date_record']);
        $rain = floatval($row['measure']);
        $dateStr = $dateTime->format('Y-m-d');
        $hour = (int)$dateTime->format('H');
        
        // ✅ กรองข้อมูลก่อน 07:00 ออก
        if ($hour < 7) {
            // ถ้าเป็นวันนี้และชั่วโมงน้อยกว่า 07:00 → ข้าม
            if ($dateStr === $currentDateStr) {
                continue;
            }
            
            // ถ้าเป็นวันอื่น ให้นับเป็นของวันก่อนหน้า (เริ่ม 07:00)
            $prevDate = clone $dateTime;
            $prevDate->modify('-1 day');
            $dateStr = $prevDate->format('Y-m-d');
        }
        
        // ✅ ทำ group รายวัน - ใช้วันที่จริง (เริ่ม 07:00)
        $dayKey = $dateStr;
        
        if (!isset($dailyData[$dayKey])) {
            $dailyData[$dayKey] = [
                'date' => $dateStr,
                'datetime' => $dateStr . ' 07:00:00',
                'first_value' => $rain,  // ค่าแรกของวัน
                'last_value' => $rain,    // ค่าสุดท้ายของวัน
                'delta_sum' => 0          // ผลรวมของผลต่าง
            ];
        } else {
            // ✅ คำนวณผลต่างระหว่างค่าปัจจุบันและค่าก่อนหน้า
            $prevValue = $dailyData[$dayKey]['last_value'];
            $delta = $rain - $prevValue;
            
            // ✅ ถ้าผลต่างเป็นบวก (ค่าล่าสุด > ค่าก่อนหน้า) ให้เพิ่มเข้า delta_sum
            if ($delta > 0) {
                $dailyData[$dayKey]['delta_sum'] += $delta;
            }
            
            // ✅ อัปเดตค่าสุดท้าย
            $dailyData[$dayKey]['last_value'] = $rain;
        }
    }
    
    // ✅ เรียงลำดับตามวันที่
    ksort($dailyData);
    
    // ✅ ทำ Accumulate เริ่มที่ 07:00 ของวันแรก
    $accumulated = 0;
    $dailyFinalData = [];
    $firstDay = true;
    
    foreach ($dailyData as $dayKey => $data) {
        // ✅ ถ้าเป็นวันแรกที่มีข้อมูล → reset accumulated
        if ($firstDay) {
            $accumulated = 0;
            $firstDay = false;
        }
        
        // ✅ ใช้ delta_sum เป็นปริมาณฝนรายวัน
        $dailyRainfall = $data['delta_sum'];
        $accumulated += $dailyRainfall;
        
        $dailyFinalData[] = [
            "datetime" => $data['datetime'],
            "time" => (new DateTime($data['date']))->format('d-M-Y'),
            "date" => $data['date'],
            "rainfall" => round($dailyRainfall, 2),
            "accumulated" => round($accumulated, 2)
        ];
    }
    
    // ✅ Debug: แสดงจำนวนวันที่ได้ข้อมูล
    error_log("📅 Daily Data - Found " . count($dailyFinalData) . " days");
    if (count($dailyFinalData) > 0) {
        error_log("📅 First day: " . $dailyFinalData[0]['date'] . ", Last day: " . end($dailyFinalData)['date']);
    }
    
    // ✅ ส่งข้อมูลเป็น array
    echo json_encode($dailyFinalData, JSON_UNESCAPED_UNICODE);
    
} else if ($time_range === 'monthly') {
    // ✅ สำหรับ monthly: รวมข้อมูลราย 10 นาทีเป็นรายวัน (เริ่ม 7:00)
    $dailyData = [];
    
    while ($row = $result->fetch_assoc()) {
        $dateTime = new DateTime($row['date_record']);
        $rain = floatval($row['measure']);
        $dateStr = $dateTime->format('Y-m-d');
        $hour = (int)$dateTime->format('H');
        
        // ✅ กรองข้อมูลก่อน 07:00 ออก
        if ($hour < 7) {
            $prevDate = clone $dateTime;
            $prevDate->modify('-1 day');
            $dateStr = $prevDate->format('Y-m-d');
        }
        
        $dayKey = $dateStr;
        
        if (!isset($dailyData[$dayKey])) {
            $dailyData[$dayKey] = [
                'date' => $dateStr,
                'datetime' => $dateStr . ' 07:00:00',
                'first_value' => $rain,
                'last_value' => $rain,
                'delta_sum' => 0
            ];
        } else {
            $prevValue = $dailyData[$dayKey]['last_value'];
            $delta = $rain - $prevValue;
            
            if ($delta > 0) {
                $dailyData[$dayKey]['delta_sum'] += $delta;
            }
            
            $dailyData[$dayKey]['last_value'] = $rain;
        }
    }
    
    ksort($dailyData);
    
    // ✅ ทำ Accumulate เริ่มที่ 07:00 ของวันแรก
    $accumulated = 0;
    $dailyFinalData = [];
    $firstDay = true;
    
    foreach ($dailyData as $dayKey => $data) {
        if ($firstDay) {
            $accumulated = 0;
            $firstDay = false;
        }
        
        $dailyRainfall = $data['delta_sum'];
        $accumulated += $dailyRainfall;
        
        $dailyFinalData[] = [
            "datetime" => $data['datetime'],
            "time" => (new DateTime($data['date']))->format('d-M-Y'),
            "date" => $data['date'],
            "rainfall" => round($dailyRainfall, 2),
            "accumulated" => round($accumulated, 2)
        ];
    }
    
    echo json_encode($dailyFinalData, JSON_UNESCAPED_UNICODE);
    
} else if ($time_range === 'yearly') {
    // ✅ สำหรับ yearly: รวมข้อมูลราย 10 นาทีเป็นรายเดือน (12 เดือน: มกราคม-ธันวาคม)
    $dailyData = [];
    
    while ($row = $result->fetch_assoc()) {
        $dateTime = new DateTime($row['date_record']);
        $rain = floatval($row['measure']);
        $dateStr = $dateTime->format('Y-m-d');
        $hour = (int)$dateTime->format('H');
        
        // ✅ กรองข้อมูลก่อน 07:00 ออก
        if ($hour < 7) {
            $prevDate = clone $dateTime;
            $prevDate->modify('-1 day');
            $dateStr = $prevDate->format('Y-m-d');
        }
        
        $dayKey = $dateStr;
        
        if (!isset($dailyData[$dayKey])) {
            $dailyData[$dayKey] = [
                'date' => $dateStr,
                'datetime' => $dateStr . ' 07:00:00',
                'first_value' => $rain,
                'last_value' => $rain,
                'delta_sum' => 0
            ];
        } else {
            $prevValue = $dailyData[$dayKey]['last_value'];
            $delta = $rain - $prevValue;
            
            if ($delta > 0) {
                $dailyData[$dayKey]['delta_sum'] += $delta;
            }
            
            $dailyData[$dayKey]['last_value'] = $rain;
        }
    }
    
    ksort($dailyData);
    
    // ✅ รวมข้อมูลรายวันเป็นรายเดือน
    $monthlyData = [];
    foreach ($dailyData as $dayKey => $data) {
        $dateTime = new DateTime($data['date']);
        $month = (int)$dateTime->format('m'); // 1-12
        
        if (!isset($monthlyData[$month])) {
            $monthlyData[$month] = [
                'month' => $month,
                'rainfall' => 0,
                'days' => 0
            ];
        }
        
        $monthlyData[$month]['rainfall'] += $data['delta_sum'];
        $monthlyData[$month]['days']++;
    }
    
    // ✅ สร้าง array สำหรับ 12 เดือน (มกราคม-ธันวาคม) และถ้าเดือนไหนไม่มีข้อมูลให้แสดง 0
    $yearlyFinalData = [];
    $accumulated = 0;
    
    for ($month = 1; $month <= 12; $month++) {
        $monthRainfall = isset($monthlyData[$month]) ? $monthlyData[$month]['rainfall'] : 0;
        $accumulated += $monthRainfall;
        
        // ✅ สร้างวันที่สำหรับเดือนนี้ (ใช้วันที่ 1 ของเดือน)
        $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
        $monthDate = new DateTime("{$year}-{$month}-01");
        
        $yearlyFinalData[] = [
            "datetime" => $monthDate->format('Y-m-01 07:00:00'),
            "time" => $monthDate->format('M-Y'),
            "date" => $monthDate->format('Y-m-01'),
            "month" => $month,
            "rainfall" => round($monthRainfall, 2),
            "accumulated" => round($accumulated, 2)
        ];
    }
    
    echo json_encode($yearlyFinalData, JSON_UNESCAPED_UNICODE);
    
} else {
    // ✅ สำหรับ time_range อื่นๆ ให้ส่งข้อมูลราย 10 นาทีตามปกติ
    $finalData = [];
    while ($row = $result->fetch_assoc()) {
        $dateTime = new DateTime($row['date_record']);
    $finalData[] = [
            "time" => $dateTime->format('d-M H:i'),
            "datetime" => $dateTime->format('Y-m-d H:i:s'),
            "rainfall" => floatval($row['measure'])
    ];
}

echo json_encode($finalData, JSON_UNESCAPED_UNICODE);
}
?>
