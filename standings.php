<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: auth/login.php"); exit(); }
require_once 'config/db_connect.php';

$drivers_query = $conn->query("
    SELECT d.id, d.first_name, d.last_name, d.points, d.previous_position, t.name AS team_name, t.color 
    FROM drivers d 
    LEFT JOIN teams t ON d.team_id = t.id 
    ORDER BY d.points DESC, d.last_name ASC
");

$teams_query = $conn->query("SELECT * FROM teams ORDER BY points DESC, name ASC");

// 📈 ปรับปรุงฟังก์ชันสร้างลูกศรเทรนด์ให้เป็นสไตล์ Digital Sensor
function getTrendHtml($current_rank, $prev_rank) {
    if ($prev_rank == 0 || $current_rank == $prev_rank) {
        return '<div class="trend-box trend-none" title="อันดับคงที่"><i class="fas fa-minus"></i></div>';
    }
    if ($current_rank < $prev_rank) {
        $diff = $prev_rank - $current_rank;
        return '<div class="trend-box trend-up" title="ขึ้น '.$diff.' อันดับ"><i class="fas fa-arrow-up"></i> '.$diff.'</div>';
    } else {
        $diff = $current_rank - $prev_rank;
        return '<div class="trend-box trend-down" title="ตก '.$diff.' อันดับ"><i class="fas fa-arrow-down"></i> '.$diff.'</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Championship Standings - F1 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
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

        /* 🏆 บอร์ดตารางคะแนนโปร่งแสง */
        .standings-container { 
            max-width: 900px; margin: 40px auto; 
            background: rgba(22, 22, 26, 0.5); 
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            padding: 40px; border-radius: 12px; 
            border: 1px solid rgba(255, 255, 255, 0.05); 
            box-shadow: 0 15px 35px rgba(0,0,0,0.6);
        }

        /* 📂 Tabs (Segmented Control Style) */
        .tabs-container {
            display: inline-flex; background: rgba(0, 0, 0, 0.4);
            border-radius: 30px; padding: 5px; margin-bottom: 30px;
            border: 1px solid rgba(255,255,255,0.05);
            box-shadow: inset 0 0 10px rgba(0,0,0,0.5);
        }
        .tab-btn { 
            background: transparent; color: #888; border: none; 
            border-radius: 25px; font-size: 1rem; font-family: 'Montserrat', sans-serif; 
            font-weight: 800; cursor: pointer; padding: 10px 25px; 
            transition: all 0.3s ease; text-transform: uppercase; 
        }
        .tab-btn:hover { color: #fff; text-shadow: 0 0 10px rgba(255,255,255,0.3); }
        .tab-btn.active { 
            background: #e10600; color: #fff; 
            box-shadow: 0 5px 15px rgba(225,6,0,0.4); 
            text-shadow: 0 0 5px rgba(255,255,255,0.5); 
        }
        
        /* 🏎️ แถวอันดับนักแข่ง (Glass Row) */
        .standing-row { 
            display: flex; align-items: center; justify-content: space-between; 
            padding: 15px 20px; background: rgba(30, 30, 36, 0.4); 
            backdrop-filter: blur(5px);
            margin-bottom: 10px; border-radius: 8px; border-left: 5px solid; 
            transition: all 0.3s ease; 
            border-right: 1px solid rgba(255,255,255,0.05); 
            border-top: 1px solid rgba(255,255,255,0.05); 
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .standing-row:hover { 
            transform: translateX(8px) scale(1.01) !important; /* !important กัน hover โดน override */
            background: rgba(40, 40, 48, 0.7); 
            box-shadow: -5px 10px 25px rgba(0,0,0,0.4); 
            border-right-color: rgba(255,255,255,0.1);
        }
        
        .rank-section { display: flex; align-items: center; width: 110px; }
        .pos { font-size: 1.8rem; font-weight: 900; color: #fff; font-style: italic; width: 45px; text-shadow: 0 0 10px rgba(255,255,255,0.2); }
        
        /* 📈 สไตล์กล่องลูกศรเทรนด์ (Digital Sensor) */
        .trend-box { 
            font-size: 0.85rem; font-weight: 800; padding: 5px 10px; border-radius: 6px; 
            display: flex; align-items: center; gap: 5px; 
            background: rgba(11, 11, 15, 0.8); box-shadow: inset 0 0 5px rgba(0,0,0,0.8); 
        }
        .trend-up { color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.4); box-shadow: 0 0 10px rgba(46, 204, 113, 0.1), inset 0 0 5px rgba(0,0,0,0.8); text-shadow: 0 0 8px rgba(46, 204, 113, 0.6); }
        .trend-down { color: #ff4d4d; border: 1px solid rgba(255, 77, 77, 0.4); box-shadow: 0 0 10px rgba(255, 77, 77, 0.1), inset 0 0 5px rgba(0,0,0,0.8); text-shadow: 0 0 8px rgba(255, 77, 77, 0.6); }
        .trend-none { color: #666; border: 1px solid rgba(255,255,255,0.05); }

        .info { flex-grow: 1; display: flex; flex-direction: column; margin-left: 15px; }
        .name { font-size: 1.2rem; font-weight: 700; text-transform: uppercase; color: #fff; text-shadow: 0 0 5px rgba(255,255,255,0.1); }
        .team-name { font-size: 0.85rem; color: #aeb4c0; text-transform: uppercase; letter-spacing: 1px; margin-top: 3px; font-weight: bold; }
        
        /* 🏅 Sporty Points Badge */
        .points-badge { 
            background: rgba(0, 0, 0, 0.5); 
            padding: 5px 15px; border-radius: 8px; 
            border: 1px solid rgba(255,255,255,0.05); 
            min-width: 90px; display: flex; align-items: baseline; justify-content: center; gap: 5px;
            box-shadow: inset 0 0 15px rgba(0,0,0,0.6);
            font-family: 'Montserrat', sans-serif;
        }
        .pts-num { font-size: 1.8rem; font-weight: 900; color: #fff; font-style: italic; }
        .pts-text { font-size: 0.7rem; font-weight: 700; color: #888; letter-spacing: 1px; }
        
        /* 🌟 Podium Effects (Top 3) */
        .rank-1 { 
            margin-bottom: 15px; transform: scale(1.02);
            background: linear-gradient(90deg, rgba(255, 215, 0, 0.15) 0%, rgba(30, 30, 36, 0.4) 100%);
            border-top: 1px solid rgba(255, 215, 0, 0.3); border-right: 1px solid rgba(255, 215, 0, 0.3); border-bottom: 1px solid rgba(255, 215, 0, 0.3);
            box-shadow: 0 10px 25px rgba(255, 215, 0, 0.1);
        }
        .rank-1 .pos { color: #ffd700; text-shadow: 0 0 20px rgba(255, 215, 0, 0.7); font-size: 2.2rem; }
        .rank-1 .pts-num { color: #ffd700; text-shadow: 0 0 15px rgba(255, 215, 0, 0.5); }
        
        .rank-2 { 
            margin-bottom: 12px; transform: scale(1.01);
            background: linear-gradient(90deg, rgba(192, 192, 192, 0.1) 0%, rgba(30, 30, 36, 0.4) 100%);
            border-top: 1px solid rgba(192, 192, 192, 0.2); border-right: 1px solid rgba(192, 192, 192, 0.2); border-bottom: 1px solid rgba(192, 192, 192, 0.2);
        }
        .rank-2 .pos { color: #c0c0c0; text-shadow: 0 0 15px rgba(192, 192, 192, 0.5); font-size: 2rem; }
        .rank-2 .pts-num { color: #c0c0c0; text-shadow: 0 0 10px rgba(192, 192, 192, 0.3); }

        .rank-3 { 
            margin-bottom: 12px;
            background: linear-gradient(90deg, rgba(205, 127, 50, 0.1) 0%, rgba(30, 30, 36, 0.4) 100%);
            border-top: 1px solid rgba(205, 127, 50, 0.2); border-right: 1px solid rgba(205, 127, 50, 0.2); border-bottom: 1px solid rgba(205, 127, 50, 0.2);
        }
        .rank-3 .pos { color: #cd7f32; text-shadow: 0 0 15px rgba(205, 127, 50, 0.5); font-size: 1.9rem; }
        .rank-3 .pts-num { color: #cd7f32; text-shadow: 0 0 10px rgba(205, 127, 50, 0.3); }
        
        .btn { border-radius: 8px; transition: 0.3s; }
        .btn:hover { transform: translateY(-2px); }
        
        /* เฟดแอนิเมชันตอนสลับแท็บ */
        .tab-content { transition: opacity 0.3s ease-in-out; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="brand-logo"><span>///</span> F1 2026 MANAGER</div>
        <div class="navbar-user-info">
            <a href="index.php" class="btn btn-secondary btn-sm" style="margin-right: 15px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); backdrop-filter: blur(5px);"><span><i class="fas fa-home"></i> กลับหน้าหลัก</span></a>
            <div class="user-details" style="background: rgba(0,0,0,0.3); padding: 5px 15px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05);"><i class="fas fa-user-circle" style="color: #aeb4c0;"></i><span><?php echo htmlspecialchars($_SESSION['username']); ?></span></div>
        </div>
    </nav>

    <div class="standings-container">
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <div>
                <h2 style="font-size: 2.2rem; margin-bottom: 5px; color: #fff; text-shadow: 0 0 15px rgba(255,255,255,0.2);"><i class="fas fa-trophy" style="color: #ffc107; text-shadow: 0 0 15px rgba(255,193,7,0.5);"></i> CHAMPIONSHIP STANDINGS</h2>
                <p style="color: #aeb4c0; margin-bottom: 25px; letter-spacing: 0.5px;">ตารางคะแนนสะสมชิงแชมป์โลก ฤดูกาล 2026</p>
            </div>
        </div>

        <div class="tabs-container">
            <button class="tab-btn active" onclick="showTab('drivers', this)">นักแข่ง (Drivers)</button>
            <button class="tab-btn" onclick="showTab('constructors', this)">ทีมผู้สร้าง (Constructors)</button>
        </div>

        <div id="drivers" class="tab-content">
            <?php 
            $rank = 1;
            while($d = $drivers_query->fetch_assoc()): 
                // เพิ่ม Logic เพื่อแยกคลาสให้ Top 3
                $row_class = 'standing-row';
                if ($rank == 1) $row_class .= ' rank-1';
                elseif ($rank == 2) $row_class .= ' rank-2';
                elseif ($rank == 3) $row_class .= ' rank-3';
            ?>
                <div class="<?php echo $row_class; ?>" style="border-left-color: <?php echo htmlspecialchars($d['color']); ?>;">
                    <div class="rank-section">
                        <div class="pos"><?php echo $rank; ?></div>
                        <?php echo getTrendHtml($rank, $d['previous_position']); ?>
                    </div>
                    <div class="info">
                        <div class="name">
                            <a href="driver_profile.php?id=<?php echo $d['id']; ?>" style="color: inherit; text-decoration: none; transition: all 0.2s;" onmouseover="this.style.color='#e10600'; this.style.textShadow='0 0 10px rgba(225,6,0,0.5)';" onmouseout="this.style.color='inherit'; this.style.textShadow='none';">
                                <?php echo htmlspecialchars($d['first_name']); ?> <strong style="font-size: 1.4rem;"><?php echo htmlspecialchars($d['last_name']); ?></strong>
                            </a>
                        </div>
                        <div class="team-name" style="color: <?php echo htmlspecialchars($d['color']); ?>; text-shadow: 0 0 8px <?php echo htmlspecialchars($d['color']); ?>55;">
                            <i class="fas fa-car-side"></i> <?php echo htmlspecialchars($d['team_name']); ?>
                        </div>
                    </div>
                    <div class="points-badge">
                        <span class="pts-num"><?php echo $d['points']; ?></span>
                        <span class="pts-text">PTS</span>
                    </div>
                </div>
            <?php $rank++; endwhile; ?>
        </div>

        <div id="constructors" class="tab-content" style="display: none; opacity: 0;">
            <?php 
            $rank = 1;
            while($t = $teams_query->fetch_assoc()): 
                // เพิ่ม Logic ให้ Top 3 ฝั่ง Constructor ด้วย
                $row_class = 'standing-row';
                if ($rank == 1) $row_class .= ' rank-1';
                elseif ($rank == 2) $row_class .= ' rank-2';
                elseif ($rank == 3) $row_class .= ' rank-3';
            ?>
                <div class="<?php echo $row_class; ?>" style="border-left-color: <?php echo htmlspecialchars($t['color']); ?>;">
                    <div class="rank-section">
                        <div class="pos"><?php echo $rank; ?></div>
                        <?php echo getTrendHtml($rank, $t['previous_position']); ?>
                    </div>
                    <div class="info">
                        <div class="name">
                            <strong style="font-size: 1.4rem; color: #fff; text-transform: uppercase; text-shadow: 0 0 5px rgba(255,255,255,0.2);">
                                <?php echo htmlspecialchars($t['name']); ?>
                            </strong>
                        </div>
                    </div>
                    <div class="points-badge">
                        <span class="pts-num"><?php echo $t['points']; ?></span>
                        <span class="pts-text">PTS</span>
                    </div>
                </div>
            <?php $rank++; endwhile; ?>
        </div>
    </div>

    <script>
        function showTab(tabId, btn) {
            document.querySelectorAll('.tab-content').forEach(el => {
                el.style.opacity = '0';
                setTimeout(() => el.style.display = 'none', 300); // รอให้เฟดเสร็จแล้วค่อยซ่อน
            });
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
            
            const activeTab = document.getElementById(tabId);
            setTimeout(() => {
                activeTab.style.display = 'block';
                // Trigger reflow ให้อนิเมชันทำงานสมูท
                void activeTab.offsetWidth; 
                activeTab.style.opacity = '1';
            }, 300);
            
            btn.classList.add('active');
        }
    </script>
</body>
</html>