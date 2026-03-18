<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: auth/login.php"); exit(); }
require_once 'config/db_connect.php';

$result = $conn->query("SELECT * FROM races ORDER BY round ASC");
$total_races = $conn->query("SELECT COUNT(id) AS count FROM races")->fetch_assoc()['count'];
$completed_races = $conn->query("SELECT COUNT(id) AS count FROM races WHERE status = 'Completed'")->fetch_assoc()['count'];
$upcoming_races = $conn->query("SELECT COUNT(id) AS count FROM races WHERE status = 'Upcoming'")->fetch_assoc()['count'];
$next_race_query = $conn->query("SELECT * FROM races WHERE status = 'Upcoming' AND race_date >= CURDATE() ORDER BY race_date ASC LIMIT 1");
$next_race = $next_race_query->fetch_assoc();

// [NEW] ดึง Top 3 Drivers สำหรับ Widget โชว์ผู้นำคะแนน
$top_drivers = $conn->query("SELECT * FROM drivers ORDER BY points DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>F1 2026 Schedule</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link rel="stylesheet" href="style.css"> 
    <style>
        /* สร้างบรรยากาศโรงรถ F1 ด้วย Ambient Background */
        body {
            background-color: #050507 !important;
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(225, 6, 0, 0.1), transparent 30%),
                radial-gradient(circle at 85% 30%, rgba(255, 255, 255, 0.03), transparent 30%) !important;
            background-attachment: fixed !important;
        }

        /* ปรับ Navbar ให้เป็นกระจกโปร่งแสง */
        .navbar {
            background: rgba(11, 11, 15, 0.8) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
            box-shadow: 0 5px 20px rgba(0,0,0,0.5) !important;
        }

        /* ปรับกล่องสถิติ (Stat Cards) ให้ลอยขึ้นและเรืองแสงตอนชี้ */
        .stat-card {
            background: rgba(22, 22, 26, 0.6) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border: 1px solid rgba(255, 255, 255, 0.05) !important;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5) !important;
            transition: transform 0.3s ease, box-shadow 0.3s ease !important;
            border-top-width: 4px !important;
            border-top-style: solid !important;
        }
        .stat-card:hover { transform: translateY(-5px) !important; }
        
        .stat-card:nth-child(1) { border-top-color: #e10600 !important; }
        .stat-card:nth-child(1):hover { box-shadow: 0 10px 30px rgba(225,6,0,0.2) !important; }
        
        .stat-card:nth-child(2) { border-top-color: #28a745 !important; }
        .stat-card:nth-child(2):hover { box-shadow: 0 10px 30px rgba(40,167,69,0.2) !important; }
        
        .stat-card:nth-child(3) { border-top-color: #ffc107 !important; }
        .stat-card:nth-child(3):hover { box-shadow: 0 10px 30px rgba(255,193,7,0.2) !important; }

        /* ปรับป้าย Countdown ให้ดูล้ำยุค */
        .countdown-banner {
            background: linear-gradient(135deg, rgba(225, 6, 0, 0.1), rgba(22, 22, 26, 0.6)) !important;
            backdrop-filter: blur(15px) !important;
            -webkit-backdrop-filter: blur(15px) !important;
            border: 1px solid rgba(225, 6, 0, 0.2) !important;
            box-shadow: 0 15px 40px rgba(0,0,0,0.6) !important;
        }

        /* กล่องค้นหา (Search) ใส่เอฟเฟกต์ตอนกดพิมพ์ */
        .search-container { background: transparent !important; }
        .search-input {
            background: rgba(11, 11, 15, 0.7) !important;
            border: 1px solid #2d2d35 !important;
            color: #fff !important;
            transition: 0.3s !important;
        }
        .search-input:focus {
            border-color: #e10600 !important;
            box-shadow: 0 0 15px rgba(225,6,0,0.2) !important;
            background: rgba(11, 11, 15, 0.9) !important;
            outline: none !important;
        }

        /* ตารางการแข่งขัน ปรับให้แยกเป็นชิ้นๆ (Card rows) */
        .racing-table { border-collapse: separate !important; border-spacing: 0 8px !important; background: transparent !important; box-shadow: none !important; }
        .racing-table thead th { background: rgba(11, 11, 15, 0.8) !important; color: #888 !important; border: none !important; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px;}
        
        .racing-table tr.race-row {
            background: rgba(22, 22, 26, 0.6) !important;
            backdrop-filter: blur(10px) !important;
            transition: all 0.3s ease !important;
        }
        .racing-table tr.race-row:hover {
            background: rgba(30, 30, 35, 0.9) !important;
            transform: scale(1.01);
            box-shadow: 0 5px 20px rgba(0,0,0,0.5) !important;
        }
        .racing-table td { border: none !important; border-top: 1px solid rgba(255,255,255,0.02) !important; border-bottom: 1px solid rgba(255,255,255,0.02) !important; }
        .racing-table td:first-child { border-left: 3px solid #e10600 !important; border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
        .racing-table td:last-child { border-right: 1px solid rgba(255,255,255,0.02) !important; border-top-right-radius: 8px; border-bottom-right-radius: 8px; }

        /* อัปเกรดปุ่มต่างๆ ให้มีแสงตอนชี้ */
        .btn-primary { transition: 0.3s !important; }
        .btn-primary:hover { transform: translateY(-2px) !important; box-shadow: 0 5px 15px rgba(225,6,0,0.4) !important; }
        .btn-secondary:hover { transform: translateY(-2px) !important; box-shadow: 0 5px 15px rgba(255,255,255,0.1) !important; }
        
        .btn[href="standings.php"]:hover { box-shadow: 0 5px 15px rgba(255,193,7,0.4) !important; }
        .btn[onclick="exportToExcel()"]:hover { box-shadow: 0 5px 15px rgba(29,111,66,0.4) !important; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="brand-logo"><span>///</span> F1 2026 MANAGER</div>
        
        <div class="navbar-user-info">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="drivers.php" class="btn" style="background: transparent; border: 1px solid #007bff; color: #007bff; padding: 5px 15px; margin-right: 15px; border-radius: 8px; transition: 0.3s;" onmouseover="this.style.boxShadow='0 0 15px rgba(0,123,255,0.3)'" onmouseout="this.style.boxShadow='none'">
                    <span><i class="fas fa-users-cog"></i> จัดการนักแข่ง</span>
                </a>
                
                <a href="admin_users.php" class="btn" style="background: transparent; border: 1px solid #28a745; color: #28a745; padding: 5px 15px; border-radius: 8px; transition: 0.3s;" onmouseover="this.style.boxShadow='0 0 15px rgba(40,167,69,0.3)'" onmouseout="this.style.boxShadow='none'">
                    <span><i class="fas fa-user-shield"></i> จัดการผู้ใช้งาน</span>
                </a>
            <?php endif; ?>
            <div class="user-details">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <span class="user-role" style="color:#e10600;">(<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
            </div>
            <a href="auth/logout.php" class="btn btn-logout-nav" style="border-radius: 8px;"><span>ออกจากระบบ</span></a>
        </div>
    </nav>

    <div class="container">
        
        <div class="top-3-widget" style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 25px; background: rgba(22, 22, 26, 0.6); padding: 15px 25px; border-radius: 12px; align-items: center; border: 1px solid rgba(255,255,255,0.05); backdrop-filter: blur(15px); box-shadow: 0 5px 20px rgba(0,0,0,0.3);">
            <div style="font-size: 0.8rem; font-weight: 900; color: #e10600; text-transform: uppercase; letter-spacing: 1px; margin-right: 10px;">
                <i class="fas fa-chart-line"></i> Championship Leaders:
            </div>
            <?php if($top_drivers && $top_drivers->num_rows > 0): ?>
                <?php $rank = 1; while($td = $top_drivers->fetch_assoc()): ?>
                    <?php 
                        $border_color = '#cd7f32'; // Bronze
                        if($rank == 1) $border_color = '#f1c40f'; // Gold
                        if($rank == 2) $border_color = '#bdc3c7'; // Silver
                    ?>
                    <div style="background: rgba(0,0,0,0.5); padding: 6px 15px; border-radius: 30px; font-size: 0.85rem; border-left: 3px solid <?php echo $border_color; ?>; display: flex; align-items: center; gap: 8px;">
                        <span style="font-weight: 700; color: #fff;"><?php echo htmlspecialchars($td['last_name'] ?? 'Driver'); ?></span>
                        <span style="color: #aaa; font-size: 0.75rem; font-weight: bold; background: rgba(255,255,255,0.1); padding: 2px 8px; border-radius: 10px;"><?php echo $td['points'] ?? 0; ?> PTS</span>
                    </div>
                <?php $rank++; endwhile; ?>
            <?php else: ?>
                <span style="color:#aaa; font-size: 0.8rem; font-style: italic;">รออัปเดตคะแนนการแข่งขัน...</span>
            <?php endif; ?>
        </div>
        
        <div class="dashboard-grid">
            <div class="stat-card">
                <i class="fas fa-flag-checkered stat-icon"></i>
                <div class="stat-info"><h3 style="color:#888;">สนามทั้งหมด (TOTAL)</h3><div class="stat-value"><?php echo $total_races; ?></div></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-trophy stat-icon"></i>
                <div class="stat-info"><h3 style="color:#888;">แข่งจบแล้ว (COMPLETED)</h3><div class="stat-value" style="color: #28a745; text-shadow: 0 0 10px rgba(40,167,69,0.3);"><?php echo $completed_races; ?></div></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-stopwatch stat-icon"></i>
                <div class="stat-info"><h3 style="color:#888;">กำลังจะมาถึง (UPCOMING)</h3><div class="stat-value" style="color: #ffc107; text-shadow: 0 0 10px rgba(255,193,7,0.3);"><?php echo $upcoming_races; ?></div></div>
            </div>
        </div>

        <?php if($next_race): ?>
        <div class="countdown-banner">
            <div class="next-race-info">
                <h2><i class="fas fa-forward" style="color: #e10600;"></i> NEXT RACE</h2>
                <p style="font-size: 1.2rem; font-weight: 700; margin-top: 5px;"><?php echo htmlspecialchars($next_race['country']) . ' - <span style="color:#e10600;">' . htmlspecialchars($next_race['circuit_name']) . '</span>'; ?></p>
                <small style="color: #888; font-weight: bold; letter-spacing: 1px;"><?php echo date('d M Y', strtotime($next_race['race_date'])); ?></small>
            </div>
            <?php $safe_date = date('Y-m-d\T00:00:00', strtotime($next_race['race_date'])); ?>
            <div class="timer-display" id="countdown-timer" data-date="<?php echo $safe_date; ?>">
                <div class="time-box"><span id="days">00</span><label>Days</label></div>
                <div class="time-box"><span id="hours">00</span><label>Hours</label></div>
                <div class="time-box"><span id="mins">00</span><label>Mins</label></div>
                <div class="time-box"><span id="secs">00</span><label>Secs</label></div>
            </div>
        </div>
        <?php endif; ?>

        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin: 40px 0 20px 0;">
            <h2 style="font-style: italic; letter-spacing: 1px;"><span style="color:#e10600;">///</span> OFFICIAL RACE SCHEDULE</h2>
            <div style="display: flex; gap: 15px;">
                <a href="standings.php" class="btn btn-primary" style="background-color: #ffc107; color: #000; border-radius: 8px; font-weight: 800;">
                    <span><i class="fas fa-trophy"></i> ตารางคะแนน</span>
                </a>
                <button onclick="exportToExcel()" class="btn btn-secondary" style="background-color: #1d6f42; border-radius: 8px; font-weight: 800; border: none; color: white;">
                    <span><i class="fas fa-file-excel"></i> ดาวน์โหลด EXCEL</span>
                </button>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="races/create.php" class="btn btn-primary" style="border-radius: 8px; font-weight: 800; background-color: #e10600;">
                        <span><i class="fas fa-plus"></i> เพิ่มสนาม</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="search-container">
            <i class="fas fa-search search-icon" style="color: #e10600;"></i>
            <input type="text" id="searchInput" class="search-input" placeholder="พิมพ์ชื่อประเทศ, สนาม, หรือสถานะ เพื่อค้นหาข้อมูลแบบ Real-time..." style="border-radius: 8px;">
        </div>

        <table class="racing-table" id="raceTable">
            <thead>
                <tr>
                    <th>RND</th><th>ประเทศ</th><th>ชื่อสนาม</th><th>วันที่</th><th>สถานะ</th>
                    <th>รายละเอียด</th>
                    <?php if ($_SESSION['role'] === 'admin'): ?><th>จัดการ</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="race-row">
                            <td class="round-num" style="color:#e10600; font-weight:900; font-size:1.2rem;"><?php echo str_pad($row['round'], 2, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($row['country']); ?></td>
                            <td style="font-weight:700; letter-spacing:0.5px;"><?php echo htmlspecialchars($row['circuit_name']); ?></td>
                            <td style="color: #aaa; font-size:0.9rem;"><?php echo date('d M Y', strtotime($row['race_date'])); ?></td>
                            <td><span class="status-tag status-<?php echo $row['status']; ?>" style="border-radius:4px; font-size:0.75rem; letter-spacing:1px; box-shadow: 0 0 10px rgba(0,0,0,0.5);"><?php echo $row['status']; ?></span></td>
                            
                            <?php 
                                $c_name = htmlspecialchars($row['circuit_name'], ENT_QUOTES, 'UTF-8');
                                $t_length = !empty($row['track_length']) ? htmlspecialchars($row['track_length'], ENT_QUOTES, 'UTF-8') : '-';
                                $laps = !empty($row['laps']) ? (int)$row['laps'] : 0;
                                $l_record = !empty($row['lap_record']) ? htmlspecialchars($row['lap_record'], ENT_QUOTES, 'UTF-8') : '-';
                            ?>
                            <td>
                                <button type="button" class="btn btn-secondary btn-sm" style="background-color: rgba(42, 42, 50, 0.8); border-radius:6px; border: 1px solid rgba(255,255,255,0.1); transition: 0.3s;" onmouseover="this.style.background='#e10600'; this.style.borderColor='#e10600'" onmouseout="this.style.background='rgba(42, 42, 50, 0.8)'; this.style.borderColor='rgba(255,255,255,0.1)'"
                                    onclick="showCircuitInfo('<?php echo $c_name; ?>', '<?php echo $t_length; ?>', '<?php echo $laps; ?>', '<?php echo $l_record; ?>')">
                                    <span><i class="fas fa-info-circle"></i> ข้อมูล</span>
                                </button>
                            </td>

                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <td class="no-export">
                                    <?php if ($row['status'] === 'Upcoming' || $row['status'] === 'Completed'): ?>
                                        <a href="drivers.php" class="btn btn-sm" style="border-radius:6px; background: rgba(225,6,0,0.15); color: #fff; border: 1px solid #e10600; margin-right: 5px; transition: 0.3s;" onmouseover="this.style.background='#e10600'; this.style.boxShadow='0 0 10px rgba(225,6,0,0.5)'" onmouseout="this.style.background='rgba(225,6,0,0.15)'; this.style.boxShadow='none'">
                                            <span><i class="fas fa-keyboard"></i> กรอกผล</span>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="races/edit.php?id=<?php echo $row['id']; ?>" class="btn btn-secondary btn-sm" style="border-radius:6px; background: rgba(255,255,255,0.1); border:none;"><span>แก้ไข</span></a>
                                    <form action="races/delete.php" method="POST" class="delete-form" style="display:inline;">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button type="button" class="btn btn-danger btn-sm btn-delete" style="border-radius:6px;"><span>ลบ</span></button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr id="noDataRow"><td colspan="7" style="text-align: center; padding: 20px; background: rgba(22, 22, 26, 0.6); border-radius: 8px;">ยังไม่มีข้อมูลตารางการแข่งขัน</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        const timerElement = document.getElementById('countdown-timer');
        if (timerElement) {
            const dateString = timerElement.getAttribute('data-date');
            const raceDate = new Date(dateString).getTime();
            
            const updateTimer = setInterval(function() {
                const now = new Date().getTime();
                const distance = raceDate - now;
                
                if (distance < 0 || isNaN(distance)) {
                    clearInterval(updateTimer);
                    document.getElementById("days").innerText = "00";
                    document.getElementById("hours").innerText = "00";
                    document.getElementById("mins").innerText = "00";
                    document.getElementById("secs").innerText = "00";
                    return;
                }
                document.getElementById("days").innerText = Math.floor(distance / (1000 * 60 * 60 * 24)).toString().padStart(2, '0');
                document.getElementById("hours").innerText = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)).toString().padStart(2, '0');
                document.getElementById("mins").innerText = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60)).toString().padStart(2, '0');
                document.getElementById("secs").innerText = Math.floor((distance % (1000 * 60)) / 1000).toString().padStart(2, '0');
            }, 1000);
        }

        document.getElementById('searchInput').addEventListener('keyup', function() {
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll('.race-row');
            rows.forEach(row => {
                let text = row.innerText.toLowerCase(); 
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });

        const deleteButtons = document.querySelectorAll('.btn-delete');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                const form = this.closest('.delete-form');
                Swal.fire({
                    title: 'ยืนยันการลบข้อมูล?',
                    text: "การกระทำนี้ไม่สามารถย้อนกลับได้ คุณแน่ใจหรือไม่?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e10600',
                    cancelButtonColor: '#38383f',
                    confirmButtonText: 'ใช่, ลบสนามนี้!',
                    cancelButtonText: 'ยกเลิก',
                    background: '#1e1e24', color: '#ffffff'
                }).then((result) => {
                    if (result.isConfirmed) form.submit();
                })
            });
        });

        function exportToExcel() {
            let table = document.getElementById("raceTable").cloneNode(true);
            let rows = table.querySelectorAll("tr");
            rows.forEach(row => {
                let lastCell = row.querySelector(".no-export");
                if(lastCell) lastCell.remove();
                let ths = row.querySelectorAll("th");
                if(ths.length > 0 && ths[ths.length-1].innerText.trim() === 'จัดการ') ths[ths.length-1].remove();
            });
            let wb = XLSX.utils.table_to_book(table, {sheet: "F1 Schedule 2026"});
            XLSX.writeFile(wb, "F1_2026_Schedule.xlsx");
        }

        function showCircuitInfo(name, length, laps, record) {
            Swal.fire({
                title: `<div style="font-family: 'Montserrat', sans-serif; font-style: italic; font-weight: 900; text-transform: uppercase; font-size: 1.5rem; letter-spacing: 1px;"><span style="color: #e10600;">///</span> ${name}</div>`,
                html: `
                    <div style="background: linear-gradient(145deg, rgba(22,22,26,0.8), rgba(17,17,21,0.8)); backdrop-filter: blur(10px); padding: 25px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); border-left: 4px solid #e10600; text-align: left; margin-top: 20px; box-shadow: inset 0 0 20px rgba(0,0,0,0.5);">
                        <div style="display: flex; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #2d2d35; padding-bottom: 10px;">
                            <i class="fas fa-road" style="color: #aeb4c0; font-size: 1.5rem; width: 40px; text-align: center;"></i> 
                            <div>
                                <div style="font-size: 0.75rem; color: #aeb4c0; text-transform: uppercase; font-weight: 700; letter-spacing: 1px;">ความยาวสนาม (Track Length)</div>
                                <div style="color: #ffffff; font-size: 1.2rem; font-weight: 700;">${length} <span style="color: #e10600; font-size: 0.9rem;">km</span></div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #2d2d35; padding-bottom: 10px;">
                            <i class="fas fa-sync-alt" style="color: #aeb4c0; font-size: 1.5rem; width: 40px; text-align: center;"></i> 
                            <div>
                                <div style="font-size: 0.75rem; color: #aeb4c0; text-transform: uppercase; font-weight: 700; letter-spacing: 1px;">จำนวนรอบแข่งขัน (Laps)</div>
                                <div style="color: #ffffff; font-size: 1.2rem; font-weight: 700;">${laps} <span style="color: #e10600; font-size: 0.9rem;">Laps</span></div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center;">
                            <i class="fas fa-stopwatch" style="color: #aeb4c0; font-size: 1.5rem; width: 40px; text-align: center;"></i> 
                            <div>
                                <div style="font-size: 0.75rem; color: #aeb4c0; text-transform: uppercase; font-weight: 700; letter-spacing: 1px;">สถิติเวลาต่อรอบ (Lap Record)</div>
                                <div style="color: #ffc107; font-size: 1.2rem; font-family: 'Montserrat', sans-serif; font-style: italic; font-weight: 900; text-shadow: 0 0 10px rgba(255,193,7,0.3);">${record}</div>
                            </div>
                        </div>
                    </div>
                `,
                background: 'rgba(30, 30, 36, 0.9)', 
                backdrop: 'rgba(0,0,0,0.8) backdrop-filter: blur(5px)', 
                color: '#ffffff', width: '500px', buttonsStyling: false,
                customClass: { confirmButton: 'btn btn-primary', popup: 'glass-popup' },
                confirmButtonText: '<span><i class="fas fa-times"></i> ปิดหน้าต่าง</span>',
                showClass: { popup: 'animate__animated animate__fadeInDown animate__faster' },
                hideClass: { popup: 'animate__animated animate__fadeOutUp animate__faster' }
            });
        }
    </script>
</body>
</html>