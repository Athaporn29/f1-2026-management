<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: ../index.php"); exit(); }
require_once '../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $round = $_POST['round'];
    $country = $_POST['country'];
    $circuit_name = $_POST['circuit_name'];
    $race_date = $_POST['race_date'];
    $status = $_POST['status'];
    $track_length = $_POST['track_length'];
    $laps = $_POST['laps'];
    $lap_record = $_POST['lap_record'];

    $stmt = $conn->prepare("INSERT INTO races (round, country, circuit_name, race_date, status, track_length, laps, lap_record) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssis", $round, $country, $circuit_name, $race_date, $status, $track_length, $laps, $lap_record);
    
    if ($stmt->execute()) {
        header("Location: ../index.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Add New Race - F1 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <style>
        .form-container { max-width: 800px; margin: 50px auto; background: #16161a; padding: 40px; border-radius: 12px; border: 1px solid #2d2d35; border-top: 4px solid #e10600; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #aeb4c0; margin-bottom: 8px; font-weight: 700; font-size: 0.9rem; text-transform: uppercase; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; background: #1e1e24; border: 1px solid #38383f; border-radius: 6px; color: #fff; font-size: 1rem; font-family: 'Montserrat', sans-serif; transition: 0.3s; }
        .form-group input:focus, .form-group select:focus { border-color: #e10600; outline: none; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2 style="margin-bottom: 30px; font-size: 2rem; font-style: italic;"><i class="fas fa-plus-circle" style="color: #e10600;"></i> เพิ่มสนามแข่งขันใหม่</h2>
        <form method="POST" action="">
            <div class="form-grid">
                <div class="form-group"><label>สนามที่ (Round)</label><input type="number" name="round" required></div>
                <div class="form-group"><label>ประเทศ (Country)</label><input type="text" name="country" required></div>
                <div class="form-group"><label>ชื่อสนาม (Circuit Name)</label><input type="text" name="circuit_name" required></div>
                <div class="form-group"><label>วันที่แข่งขัน (Race Date)</label><input type="date" name="race_date" required></div>
                <div class="form-group">
                    <label>สถานะ (Status)</label>
                    <select name="status">
                        <option value="Upcoming">Upcoming (กำลังจะมาถึง)</option>
                        <option value="Completed">Completed (แข่งจบแล้ว)</option>
                        <option value="Cancelled">Cancelled (ยกเลิก)</option>
                    </select>
                </div>
                <div class="form-group"><label>ความยาวสนาม (Track Length - km)</label><input type="text" name="track_length" placeholder="เช่น 5.278"></div>
                <div class="form-group"><label>จำนวนรอบ (Laps)</label><input type="number" name="laps" placeholder="เช่น 58"></div>
                <div class="form-group"><label>สถิติเวลา (Lap Record)</label><input type="text" name="lap_record" placeholder="เช่น 1:20.235"></div>
            </div>
            <div style="margin-top: 30px; display: flex; gap: 15px; justify-content: flex-end;">
                <a href="../index.php" class="btn btn-secondary" style="background: #38383f; color: white;">ยกเลิก</a>
                <button type="submit" class="btn btn-primary" style="background: #e10600; color: white;">บันทึกข้อมูลสนาม</button>
            </div>
        </form>
    </div>
</body>
</html>