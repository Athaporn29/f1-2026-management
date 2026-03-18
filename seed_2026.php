<?php
session_start();
// ป้องกันไม่ให้คนอื่นรันไฟล์นี้ได้นอกจาก Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("<div style='background:#111; color:#ff4d4d; padding:20px; font-family:sans-serif; text-align:center; height:100vh;'>
            <h2>🚫 Access Denied!</h2>
            <p>คุณไม่มีสิทธิ์ใช้งานส่วนนี้ครับ Race Engineer! เฉพาะระดับ Admin เท่านั้น</p>
            <a href='index.php' style='color:#fff;'>กลับสู่หน้าหลัก</a>
         </div>");
}

require_once 'config/db_connect.php';

// ปิดการเช็ค Foreign Key ชั่วคราวเพื่อล้างข้อมูลเก่า
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$conn->query("TRUNCATE TABLE drivers");
$conn->query("TRUNCATE TABLE teams");
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// ข้อมูลทีมแข่ง F1 ฤดูกาล 2026 (11 ทีม)
$teams = [
    ['McLaren', '#FF8000'],
    ['Red Bull Racing', '#3671C6'],
    ['Scuderia Ferrari', '#E80020'],
    ['Mercedes-AMG', '#27F4D2'],
    ['Aston Martin', '#229971'],
    ['Williams Racing', '#005AFF'],
    ['Racing Bulls (VCARB)', '#6692FF'],
    ['Haas F1 Team', '#B6BABD'],
    ['Alpine F1 Team', '#FF87BC'],
    ['Audi F1 Team', '#F50537'],
    ['Cadillac Racing', '#D4AF37']
];

$team_ids = [];

// Insert ทีมและเก็บ ID ไว้
$stmt_team = $conn->prepare("INSERT INTO teams (name, color, points) VALUES (?, ?, 0)");
foreach ($teams as $t) {
    $stmt_team->bind_param("ss", $t[0], $t[1]);
    $stmt_team->execute();
    $team_ids[$t[0]] = $conn->insert_id;
}

// ข้อมูลนักแข่ง 2026
$drivers = [
    // 🟠 McLaren
    ['Lando', 'Norris', $team_ids['McLaren']],
    ['Oscar', 'Piastri', $team_ids['McLaren']],
    
    // 🔵 Red Bull Racing
    ['Max', 'Verstappen', $team_ids['Red Bull Racing']],
    ['Isack', 'Hadjar', $team_ids['Red Bull Racing']],
    
    // 🔴 Scuderia Ferrari
    ['Charles', 'Leclerc', $team_ids['Scuderia Ferrari']],
    ['Lewis', 'Hamilton', $team_ids['Scuderia Ferrari']],
    
    // 🟢 Mercedes-AMG
    ['George', 'Russell', $team_ids['Mercedes-AMG']],
    ['Kimi', 'Antonelli', $team_ids['Mercedes-AMG']],
    
    // 🟢 Aston Martin
    ['Fernando', 'Alonso', $team_ids['Aston Martin']],
    ['Lance', 'Stroll', $team_ids['Aston Martin']],
    
    // 🔵 Williams Racing
    ['Alex', 'Albon', $team_ids['Williams Racing']],
    ['Carlos', 'Sainz', $team_ids['Williams Racing']],
    
    // 🔵 Racing Bulls (VCARB)
    ['Liam', 'Lawson', $team_ids['Racing Bulls (VCARB)']],
    ['Arvid', 'Lindblad', $team_ids['Racing Bulls (VCARB)']],
    
    // ⚪ Haas F1 Team
    ['Esteban', 'Ocon', $team_ids['Haas F1 Team']],
    ['Ollie', 'Bearman', $team_ids['Haas F1 Team']],
    
    // 🩷 Alpine F1 Team
    ['Pierre', 'Gasly', $team_ids['Alpine F1 Team']],
    ['Jack', 'Doohan', $team_ids['Alpine F1 Team']],
    
    // 🔴 Audi F1 Team
    ['Nico', 'Hülkenberg', $team_ids['Audi F1 Team']],
    ['Gabriel', 'Bortoleto', $team_ids['Audi F1 Team']],
    
    // 🟡 Cadillac Racing
    ['Sergio', 'Perez', $team_ids['Cadillac Racing']],
    ['Valtteri', 'Bottas', $team_ids['Cadillac Racing']]
];

// Insert นักแข่งทุกคน
$stmt_driver = $conn->prepare("INSERT INTO drivers (first_name, last_name, team_id, points) VALUES (?, ?, ?, 0)");
foreach ($drivers as $d) {
    $stmt_driver->bind_param("ssi", $d[0], $d[1], $d[2]);
    $stmt_driver->execute();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Database Seeder - F1 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap');
        body { background: #0b0b0f; color: #fff; font-family: 'Montserrat', sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .success-card { background: #16161a; border-radius: 15px; padding: 40px; max-width: 600px; width: 90%; box-shadow: 0 20px 40px rgba(0,0,0,0.5); border: 1px solid #2d2d35; text-align: center; }
        .icon-box { width: 80px; height: 80px; background: rgba(40, 167, 69, 0.1); border: 2px solid #28a745; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: #28a745; font-size: 2.5rem; }
        h2 { font-weight: 900; margin-bottom: 10px; color: #fff; letter-spacing: 1px; }
        p { color: #aeb4c0; line-height: 1.6; margin-bottom: 30px; }
        .grid-status { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; text-align: left; margin-bottom: 30px; border-left: 4px solid #e10600; font-size: 0.9rem; }
        .btn-link { display: inline-block; padding: 15px 30px; background: #e10600; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s; }
        .btn-link:hover { background: #ff0800; transform: translateY(-3px); box-shadow: 0 10px 20px rgba(225, 6, 0, 0.4); }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="icon-box"><i class="fas fa-check-double"></i></div>
        <h2>F1 2026 GRID UPDATED</h2>
        <p>ระบบทำการรีเซ็ตฐานข้อมูลและติดตั้งไลน์อัปนักแข่งประจำปี 2026 เรียบร้อยแล้ว ข้อมูลทีมทั้ง 11 ทีมถูกจัดระเบียบใหม่พร้อมแข่งขัน</p>
        
        <div class="grid-status">
            <strong><i class="fas fa-info-circle"></i> Telemetry Note:</strong><br>
            - Isack Hadjar: เลื่อนชั้นสู่ Red Bull Racing<br>
            - Arvid Lindblad: โปรโมตเข้าสู่ Racing Bulls<br>
            - Cadillac Racing: เข้าร่วมกริดอย่างเป็นทางการ
        </div>

        <a href="standings.php" class="btn-link"><i class="fas fa-flag-checkered"></i> ไปที่หน้าตารางคะแนน</a>
    </div>
</body>
</html>