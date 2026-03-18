<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: ../index.php"); exit(); }
require_once '../config/db_connect.php';

// ดึงข้อมูลเดิมมาแสดง
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM races WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $race = $stmt->get_result()->fetch_assoc();
    if (!$race) { header("Location: ../index.php"); exit(); }
}

// อัปเดตข้อมูลเมื่อกด Submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $round = $_POST['round'];
    $country = $_POST['country'];
    $circuit_name = $_POST['circuit_name'];
    $race_date = $_POST['race_date'];
    $status = $_POST['status'];
    $track_length = $_POST['track_length'];
    $laps = $_POST['laps'];
    $lap_record = $_POST['lap_record'];

    $stmt = $conn->prepare("UPDATE races SET round=?, country=?, circuit_name=?, race_date=?, status=?, track_length=?, laps=?, lap_record=? WHERE id=?");
    $stmt->bind_param("isssssisi", $round, $country, $circuit_name, $race_date, $status, $track_length, $laps, $lap_record, $id);
    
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
    <title>Edit Race - F1 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <style>
        .form-container { max-width: 800px; margin: 50px auto; background: #16161a; padding: 40px; border-radius: 12px; border: 1px solid #2d2d35; border-top: 4px solid #ffc107; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #aeb4c0; margin-bottom: 8px; font-weight: 700; font-size: 0.9rem; text-transform: uppercase; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; background: #1e1e24; border: 1px solid #38383f; border-radius: 6px; color: #fff; font-size: 1rem; font-family: 'Montserrat', sans-serif; transition: 0.3s; }
        .form-group input:focus, .form-group select:focus { border-color: #ffc107; outline: none; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2 style="margin-bottom: 30px; font-size: 2rem; font-style: italic;"><i class="fas fa-edit" style="color: #ffc107;"></i> แก้ไขข้อมูลสนามแข่งขัน</h2>
        <form method="POST" action="">
            <input type="hidden" name="id" value="<?php echo $race['id']; ?>">
            <div class="form-grid">
                <div class="form-group"><label>สนามที่ (Round)</label><input type="number" name="round" value="<?php echo $race['round']; ?>" required></div>
                <div class="form-group"><label>ประเทศ (Country)</label><input type="text" name="country" value="<?php echo htmlspecialchars($race['country']); ?>" required></div>
                <div class="form-group"><label>ชื่อสนาม (Circuit Name)</label><input type="text" name="circuit_name" value="<?php echo htmlspecialchars($race['circuit_name']); ?>" required></div>
                <div class="form-group"><label>วันที่แข่งขัน (Race Date)</label><input type="date" name="race_date" value="<?php echo $race['race_date']; ?>" required></div>
                <div class="form-group">
                    <label>สถานะ (Status)</label>
                    <select name="status">
                        <option value="Upcoming" <?php if($race['status'] == 'Upcoming') echo 'selected'; ?>>Upcoming (กำลังจะมาถึง)</option>
                        <option value="Completed" <?php if($race['status'] == 'Completed') echo 'selected'; ?>>Completed (แข่งจบแล้ว)</option>
                        <option value="Cancelled" <?php if($race['status'] == 'Cancelled') echo 'selected'; ?>>Cancelled (ยกเลิก)</option>
                    </select>
                </div>
                <div class="form-group"><label>ความยาวสนาม (Track Length - km)</label><input type="text" name="track_length" value="<?php echo htmlspecialchars($race['track_length']); ?>"></div>
                <div class="form-group"><label>จำนวนรอบ (Laps)</label><input type="number" name="laps" value="<?php echo htmlspecialchars($race['laps']); ?>"></div>
                <div class="form-group"><label>สถิติเวลา (Lap Record)</label><input type="text" name="lap_record" value="<?php echo htmlspecialchars($race['lap_record']); ?>"></div>
            </div>
            <div style="margin-top: 30px; display: flex; gap: 15px; justify-content: flex-end;">
                <a href="../index.php" class="btn btn-secondary" style="background: #38383f; color: white;">ยกเลิก</a>
                <button type="submit" class="btn btn-primary" style="background: #ffc107; color: #000; font-weight: 800;">บันทึกการเปลี่ยนแปลง</button>
            </div>
        </form>
    </div>
</body>
</html>