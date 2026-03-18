<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: index.php"); exit(); }
require_once 'config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_race'])) {
    
    $positions = $_POST['positions']; 
    
    // 🛑 ตรวจสอบอันดับซ้ำ (Backend Validation) กรองเฉพาะอันดับ 1-10
    $scoring_positions = array_filter($positions, function($val) {
        return (int)$val >= 1 && (int)$val <= 10;
    });
    
    // ถ้าจำนวนอันดับที่กรอกมา ไม่เท่ากับ จำนวนอันดับที่ไม่ซ้ำกัน แปลว่ามีคนกรอกซ้ำ!
    if (count($scoring_positions) !== count(array_unique($scoring_positions))) {
        header("Location: drivers.php?error=duplicate_positions");
        exit();
    }

    // 🔴 1. บันทึกอันดับเก่า (Snapshot) ก่อนอัปเดตคะแนน
    // สแนปช็อตนักแข่ง
    $snap_d = $conn->query("SELECT id FROM drivers ORDER BY points DESC, last_name ASC");
    $rank = 1;
    while($r = $snap_d->fetch_assoc()) {
        $conn->query("UPDATE drivers SET previous_position = $rank WHERE id = " . $r['id']);
        $rank++;
    }
    // สแนปช็อตทีมผู้สร้าง
    $snap_t = $conn->query("SELECT id FROM teams ORDER BY points DESC, name ASC");
    $rank = 1;
    while($r = $snap_t->fetch_assoc()) {
        $conn->query("UPDATE teams SET previous_position = $rank WHERE id = " . $r['id']);
        $rank++;
    }

    // 🔴 2. เริ่มคำนวณคะแนนใหม่
    $fl_driver_id = isset($_POST['fastest_lap']) ? $_POST['fastest_lap'] : null;
    $points_map = [ 1=>25, 2=>18, 3=>15, 4=>12, 5=>10, 6=>8, 7=>6, 8=>4, 9=>2, 10=>1 ];

    foreach ($positions as $driver_id => $pos) {
        $pos = (int)$pos;
        $points_to_add = 0;
        if ($pos >= 1 && $pos <= 10) {
            $points_to_add = $points_map[$pos];
            if ($driver_id == $fl_driver_id) $points_to_add += 1;
        }
        if ($points_to_add > 0) {
            $stmt = $conn->prepare("UPDATE drivers SET points = points + ? WHERE id = ?");
            $stmt->bind_param("ii", $points_to_add, $driver_id);
            $stmt->execute();
        }
    }
    // อัปเดตคะแนนรวมของทีม
    $conn->query("UPDATE teams t SET points = IFNULL((SELECT SUM(points) FROM drivers WHERE team_id = t.id), 0)");

    header("Location: drivers.php?success=1");
    exit();
}

if (isset($_GET['reset']) && $_GET['reset'] == 'true') {
    $conn->query("UPDATE drivers SET points = 0, previous_position = 0");
    $conn->query("UPDATE teams SET points = 0, previous_position = 0");
    header("Location: drivers.php?reset_success=1");
    exit();
}

$drivers_query = $conn->query("SELECT d.id, d.first_name, d.last_name, d.points, t.name AS team_name, t.color FROM drivers d LEFT JOIN teams t ON d.team_id = t.id ORDER BY t.name ASC, d.points DESC");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Strategy Computer - F1 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* 🏁 Glassmorphism & Ambient Background */
        body { 
            background-color: #050507 !important;
            background-image: 
                radial-gradient(circle at 80% 20%, rgba(225, 6, 0, 0.08), transparent 40%),
                radial-gradient(circle at 20% 80%, rgba(0, 123, 255, 0.05), transparent 40%) !important;
            background-attachment: fixed !important;
        }

        .navbar {
            background: rgba(11, 11, 15, 0.8) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
            box-shadow: 0 5px 20px rgba(0,0,0,0.5) !important;
        }

        .management-container { max-width: 1100px; margin: 40px auto; padding: 0 20px 100px 20px; }
        
        .header-section { 
            display: flex; justify-content: space-between; align-items: flex-end; 
            margin-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.1); 
            padding-bottom: 20px; 
        }

        /* 🏎️ อัปเกรดแถวนักแข่งให้เป็นกระจกใส */
        .driver-row { 
            display: flex; align-items: center; justify-content: space-between; 
            padding: 12px 20px; 
            background: rgba(22, 22, 26, 0.5) !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            margin-bottom: 10px; 
            border-radius: 10px; 
            border-left: 6px solid; 
            border-right: 1px solid rgba(255,255,255,0.05); 
            border-top: 1px solid rgba(255,255,255,0.05); 
            border-bottom: 1px solid rgba(255,255,255,0.05); 
            transition: all 0.3s ease; 
        }
        .driver-row:hover { 
            background: rgba(30, 30, 36, 0.8) !important; 
            transform: translateX(8px) scale(1.01); 
            box-shadow: -5px 10px 25px rgba(0,0,0,0.5); 
            border-right-color: rgba(255,255,255,0.1);
        }

        .driver-info { flex-grow: 1; display: flex; flex-direction: column; margin-left: 15px; }
        .driver-name { font-size: 1.1rem; font-weight: 700; text-transform: uppercase; color: #fff; letter-spacing: 0.5px; }
        .driver-name span { font-weight: 900; font-size: 1.3rem; text-shadow: 0 0 10px rgba(255,255,255,0.2); }
        .team-name { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; margin-top: 2px; font-weight: 600; }
        
        /* 💻 กล่องคอนโทรลด้านขวา */
        .controls-group { 
            display: flex; align-items: center; gap: 20px; 
            background: rgba(11, 11, 15, 0.6); 
            padding: 8px 20px; border-radius: 8px; 
            border: 1px solid rgba(255,255,255,0.05); 
            box-shadow: inset 0 0 10px rgba(0,0,0,0.5);
        }

        .current-pts { text-align: center; width: 60px; }
        .current-pts .val { font-size: 1.4rem; font-weight: 900; color: #fff; text-shadow: 0 0 10px rgba(255,255,255,0.3); }
        .current-pts .lbl { font-size: 0.6rem; color: #888; text-transform: uppercase; letter-spacing: 1px; }
        
        .select-pos { 
            padding: 10px 15px; 
            background: rgba(22, 22, 26, 0.8); 
            border: 1px solid #38383f; 
            border-radius: 6px; color: #fff; font-weight: bold; cursor: pointer; 
            width: 170px; font-family: 'Montserrat', sans-serif; 
            transition: 0.3s;
        }
        .select-pos:focus { border-color: #e10600; outline: none; box-shadow: 0 0 15px rgba(225,6,0,0.3); background: #16161a; }
        .select-pos option:disabled { color: #555; font-style: italic; }
        
        /* ⏱️ ปุ่ม Fastest Lap */
        .fl-radio { display: none; }
        .fl-label { 
            display: flex; align-items: center; gap: 8px; cursor: pointer; 
            color: #666; font-weight: 800; font-size: 0.9rem; transition: 0.3s; 
            padding: 8px 12px; border-radius: 6px; border: 1px solid transparent; 
        }
        .fl-label i { font-size: 1.2rem; }
        .fl-radio:checked + .fl-label { 
            color: #d500f9; background: rgba(213, 0, 249, 0.15); 
            border-color: #d500f9; box-shadow: 0 0 15px rgba(213,0,249,0.3); 
            text-shadow: 0 0 10px rgba(213,0,249,0.8); 
        }
        .fl-label:hover:not(.fl-radio:checked + .fl-label) { color: #fff; background: rgba(255,255,255,0.05); }
        
        /* 🛑 แถบกดยืนยันด้านล่าง (Sticky Glass Bar) */
        .action-bar { 
            position: fixed; bottom: 0; left: 0; width: 100%; 
            background: rgba(11, 11, 15, 0.8) !important; 
            backdrop-filter: blur(20px); 
            -webkit-backdrop-filter: blur(20px);
            border-top: 1px solid rgba(225, 6, 0, 0.5); 
            padding: 15px 0; display: flex; justify-content: center; z-index: 1000; 
            box-shadow: 0 -10px 30px rgba(0,0,0,0.8); 
        }
        .btn-save-all { 
            background: linear-gradient(135deg, #e10600, #ff1a1a); 
            color: #fff; font-size: 1.2rem; font-weight: 900; 
            padding: 12px 40px; border: none; border-radius: 8px; 
            cursor: pointer; text-transform: uppercase; letter-spacing: 2px; 
            transition: 0.3s; 
            box-shadow: 0 5px 15px rgba(225,6,0,0.3);
        }
        .btn-save-all:hover { box-shadow: 0 8px 25px rgba(225,6,0,0.6); transform: translateY(-2px); }

        .btn { border-radius: 6px; transition: 0.3s; }
        .btn:hover { transform: translateY(-2px); }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="brand-logo"><span>///</span> STRATEGY COMPUTER</div>
        <div class="navbar-user-info"><a href="index.php" class="btn btn-secondary btn-sm" style="margin-right: 15px; border-radius: 8px;"><span><i class="fas fa-home"></i> กลับหน้าหลัก</span></a></div>
    </nav>
    <form method="POST" action="">
        <div class="management-container">
            <div class="header-section">
                <div>
                    <h2 style="font-size: 2.2rem; margin-bottom: 5px; color: #fff; text-shadow: 0 0 15px rgba(255,255,255,0.2);"><i class="fas fa-laptop-code" style="color: #e10600; text-shadow: 0 0 15px rgba(225,6,0,0.5);"></i> RACE RESULTS INPUT</h2>
                    <p style="color: #aeb4c0; letter-spacing: 0.5px;">เลือกอันดับการแข่งขัน ระบบจะจำอันดับเก่าและคำนวณคะแนนใหม่ให้อัตโนมัติ (ห้ามเลือกอันดับซ้ำกัน)</p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <a href="?reset=true" onclick="return confirm('คำเตือน! รีเซ็ตคะแนนเป็น 0 ทั้งหมด?')" class="btn btn-danger" style="background: rgba(225,6,0,0.1); border: 1px solid #e10600; color: #ff4d4d; border-radius: 8px;">
                        <span><i class="fas fa-sync-alt"></i> รีเซ็ตคะแนน</span>
                    </a>
                    <a href="standings.php" class="btn" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white; border-radius: 8px; backdrop-filter: blur(5px);">
                        <span>ดูตารางคะแนน <i class="fas fa-arrow-right"></i></span>
                    </a>
                </div>
            </div>
            
            <?php while($d = $drivers_query->fetch_assoc()): ?>
                <div class="driver-row" style="border-left-color: <?php echo htmlspecialchars($d['color']); ?>;">
                    <div class="driver-info">
                        <div class="driver-name"><?php echo htmlspecialchars($d['first_name']); ?> <span><?php echo htmlspecialchars($d['last_name']); ?></span></div>
                        <div class="team-name" style="color: <?php echo htmlspecialchars($d['color']); ?>; text-shadow: 0 0 8px <?php echo htmlspecialchars($d['color']); ?>55;"><i class="fas fa-car-side"></i> <?php echo htmlspecialchars($d['team_name']); ?></div>
                    </div>
                    <div class="controls-group">
                        <div class="current-pts"><div class="val"><?php echo $d['points']; ?></div><div class="lbl">Total Pts</div></div>
                        <div style="width: 1px; height: 30px; background: rgba(255,255,255,0.1); margin: 0 10px;"></div>
                        <select name="positions[<?php echo $d['id']; ?>]" class="select-pos">
                            <option value="0">-- เลือกอันดับ --</option>
                            <option value="1">🥇 P1 (25 pts)</option>
                            <option value="2">🥈 P2 (18 pts)</option>
                            <option value="3">🥉 P3 (15 pts)</option>
                            <option value="4">P4 (12 pts)</option>
                            <option value="5">P5 (10 pts)</option>
                            <option value="6">P6 (8 pts)</option>
                            <option value="7">P7 (6 pts)</option>
                            <option value="8">P8 (4 pts)</option>
                            <option value="9">P9 (2 pts)</option>
                            <option value="10">P10 (1 pt)</option>
                            <option value="11" style="color: #ff4d4d;">❌ DNF / ไม่มีคะแนน</option>
                        </select>
                        <input type="radio" id="fl_<?php echo $d['id']; ?>" name="fastest_lap" value="<?php echo $d['id']; ?>" class="fl-radio">
                        <label for="fl_<?php echo $d['id']; ?>" class="fl-label" title="Fastest Lap (+1 pt)"><i class="fas fa-stopwatch"></i> FL</label>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <div class="action-bar"><button type="submit" name="submit_race" class="btn-save-all"><i class="fas fa-flag-checkered"></i> ยืนยันผลการแข่งขัน (SAVE RACE RESULTS)</button></div>
    </form>
    
    <?php if(isset($_GET['success'])): ?>
    <script>
        Swal.fire({
            title: 'อัปเดตผลสำเร็จ!', 
            text: 'คำนวณคะแนนและจำอันดับล่าสุดเรียบร้อยแล้ว', 
            icon: 'success', 
            background: 'rgba(30, 30, 36, 0.9)', backdrop: 'rgba(0,0,0,0.6) backdrop-filter: blur(5px)', color: '#ffffff', 
            confirmButtonColor: '#e10600', timer: 2500, showConfirmButton: false,
            customClass: { popup: 'glass-popup' }
        });
    </script>
    <?php endif; ?>

    <?php if(isset($_GET['error']) && $_GET['error'] == 'duplicate_positions'): ?>
    <script>
        Swal.fire({
            title: 'เกิดข้อผิดพลาด!', 
            text: 'ไม่สามารถเลือกอันดับ 1-10 ซ้ำกันได้ กรุณาตรวจสอบอีกครั้ง', 
            icon: 'error', 
            background: 'rgba(30, 30, 36, 0.9)', backdrop: 'rgba(0,0,0,0.6) backdrop-filter: blur(5px)', color: '#ffffff', 
            confirmButtonColor: '#e10600',
            customClass: { popup: 'glass-popup' }
        });
    </script>
    <?php endif; ?>
    
    <?php if(isset($_GET['reset_success'])): ?>
    <script>
        Swal.fire({
            title: 'รีเซ็ตฤดูกาลสำเร็จ!', 
            icon: 'info', 
            background: 'rgba(30, 30, 36, 0.9)', backdrop: 'rgba(0,0,0,0.6) backdrop-filter: blur(5px)', color: '#ffffff', 
            timer: 2500, showConfirmButton: false,
            customClass: { popup: 'glass-popup' }
        });
    </script>
    <?php endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selects = document.querySelectorAll('.select-pos');

            function updateSelects() {
                // เก็บค่าอันดับ (1-10) ที่ถูกเลือกไปแล้วทั้งหมด
                const selectedValues = Array.from(selects)
                    .map(s => s.value)
                    .filter(v => v >= 1 && v <= 10);

                // วนเช็ค Dropdown ทุกตัวเพื่อ Disable ตัวเลือกที่ซ้ำ
                selects.forEach(select => {
                    const currentVal = select.value;
                    Array.from(select.options).forEach(option => {
                        const optVal = option.value;
                        // ล็อกเฉพาะอันดับ 1-10 (ไม่ล็อก 0 และ 11)
                        if (optVal >= 1 && optVal <= 10) {
                            // ถ้ามีคนเลือกไปแล้ว และไม่ได้เป็นค่าปัจจุบันของ Dropdown นี้
                            if (selectedValues.includes(optVal) && optVal !== currentVal) {
                                option.disabled = true;
                            } else {
                                option.disabled = false;
                            }
                        }
                    });
                });
            }

            // สั่งให้ทำงานทุกครั้งที่มีการเปลี่ยน Dropdown
            selects.forEach(select => {
                select.addEventListener('change', updateSelects);
            });

            // ทำงานครั้งแรกตอนโหลดหน้าเว็บ
            updateSelects();
        });
    </script>
</body>
</html>