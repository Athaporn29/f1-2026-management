<?php
session_start();
require_once 'config/db_connect.php';

// รับ ID นักแข่งจาก URL
$driver_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($driver_id === 0) {
    die("ไม่พบข้อมูลนักแข่ง! กรุณากลับไปที่หน้า Standings");
}

// ดึงข้อมูลจากฐานข้อมูล
$stmt = $conn->prepare("
    SELECT d.id, d.first_name, d.last_name, d.points, t.name AS team_name, t.color 
    FROM drivers d 
    LEFT JOIN teams t ON d.team_id = t.id 
    WHERE d.id = ?
");
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("ไม่พบข้อมูลนักแข่งในระบบ!");
}

$driver = $result->fetch_assoc();
$full_name = $driver['first_name'] . ' ' . $driver['last_name'];

// คำนวณอันดับโลกปัจจุบัน (Championship Rank)
$rank_query = $conn->query("SELECT COUNT(*)+1 AS current_rank FROM drivers WHERE points > " . $driver['points']);
$rank_data = $rank_query->fetch_assoc();
$current_rank = $rank_data['current_rank'];

// ข้อมูลจำเพาะของนักแข่ง (เบอร์รถ, สัญชาติ) - ไม่ต้องพึ่ง Database
$driver_details = [
    'Lando Norris' => ['num' => 1, 'nat' => 'British', 'flag' => '🇬🇧'],
    'Oscar Piastri' => ['num' => 81, 'nat' => 'Australian', 'flag' => '🇦🇺'],
    'Max Verstappen' => ['num' => 3, 'nat' => 'Dutch', 'flag' => '🇳🇱'],
    'Isack Hadjar' => ['num' => 20, 'nat' => 'French', 'flag' => '🇫🇷'],
    'Charles Leclerc' => ['num' => 16, 'nat' => 'Monegasque', 'flag' => '🇲🇨'],
    'Lewis Hamilton' => ['num' => 44, 'nat' => 'British', 'flag' => '🇬🇧'],
    'George Russell' => ['num' => 63, 'nat' => 'British', 'flag' => '🇬🇧'],
    'Kimi Antonelli' => ['num' => 12, 'nat' => 'Italian', 'flag' => '🇮🇹'],
    'Fernando Alonso' => ['num' => 14, 'nat' => 'Spanish', 'flag' => '🇪🇸'],
    'Lance Stroll' => ['num' => 18, 'nat' => 'Canadian', 'flag' => '🇨🇦'],
    'Alex Albon' => ['num' => 23, 'nat' => 'Thai', 'flag' => '🇹🇭'],
    'Carlos Sainz' => ['num' => 55, 'nat' => 'Spanish', 'flag' => '🇪🇸'],
    'Liam Lawson' => ['num' => 30, 'nat' => 'New Zealander', 'flag' => '🇳🇿'],
    'Arvid Lindblad' => ['num' => 40, 'nat' => 'British', 'flag' => '🇬🇧'],
    'Esteban Ocon' => ['num' => 31, 'nat' => 'French', 'flag' => '🇫🇷'],
    'Ollie Bearman' => ['num' => 87, 'nat' => 'British', 'flag' => '🇬🇧'],
    'Pierre Gasly' => ['num' => 10, 'nat' => 'French', 'flag' => '🇫🇷'],
    'Jack Doohan' => ['num' => 7, 'nat' => 'Australian', 'flag' => '🇦🇺'],
    'Nico Hülkenberg' => ['num' => 27, 'nat' => 'German', 'flag' => '🇩🇪'],
    'Gabriel Bortoleto' => ['num' => 5, 'nat' => 'Brazilian', 'flag' => '🇧🇷'],
    'Sergio Perez' => ['num' => 11, 'nat' => 'Mexican', 'flag' => '🇲🇽'],
    'Valtteri Bottas' => ['num' => 77, 'nat' => 'Finnish', 'flag' => '🇫🇮']
];

$details = isset($driver_details[$full_name]) ? $driver_details[$full_name] : ['num' => '?', 'nat' => 'Unknown', 'flag' => '🏁'];
$team_color = $driver['color'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title><?php echo $full_name; ?> - Telemetry</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap');
        
        /* 🏁 Glassmorphism & Ambient Background */
        body { 
            background-color: #050507; 
            background-image: 
                radial-gradient(circle at 80% 20%, rgba(225, 6, 0, 0.08), transparent 40%),
                radial-gradient(circle at 20% 80%, rgba(0, 123, 255, 0.05), transparent 40%);
            background-attachment: fixed;
            color: #fff; font-family: 'Montserrat', sans-serif; 
            margin: 0; padding: 0; display: flex; justify-content: center; align-items: center; min-height: 100vh; 
        }
        
        /* 🏎️ Glass Card Container */
        .card-container {
            width: 100%; max-width: 600px; 
            background: rgba(22, 22, 26, 0.6);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 15px; overflow: hidden;
            box-shadow: 0 25px 50px rgba(0,0,0,0.8), inset 0 0 0 1px rgba(255,255,255,0.05);
            position: relative;
            transform: translateY(20px);
            opacity: 0;
            animation: floatUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes floatUp {
            to { transform: translateY(0); opacity: 1; }
        }
        
        /* แถบสีประจำทีมพร้อมออร่า */
        .color-banner { 
            height: 12px; width: 100%; 
            background-color: <?php echo $team_color; ?>; 
            box-shadow: 0 0 20px <?php echo $team_color; ?>88;
        }
        
        .header-section { 
            padding: 40px 30px; display: flex; justify-content: space-between; align-items: flex-start; 
            background: linear-gradient(180deg, rgba(255,255,255,0.03) 0%, transparent 100%);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        
        .driver-info h1 { margin: 0; font-size: 1.5rem; font-weight: 400; text-transform: uppercase; letter-spacing: 2px; color: #aeb4c0; text-shadow: 0 0 10px rgba(255,255,255,0.1); }
        .driver-info h2 { margin: -5px 0 0 0; font-size: 3.5rem; font-weight: 900; text-transform: uppercase; font-style: italic; text-shadow: 0 5px 15px rgba(0,0,0,0.5); }
        .driver-info .flag { font-size: 1.5rem; margin-top: 10px; display: flex; align-items: center; }
        .driver-info .flag span { font-size: 1rem; color: #888; text-transform: uppercase; font-weight: 700; margin-left: 8px; letter-spacing: 1px; }
        
        /* เบอร์รถตัวเบ้อเร่อ */
        .car-number { 
            font-size: 7.5rem; font-weight: 900; font-style: italic; line-height: 0.8; 
            color: transparent; 
            -webkit-text-stroke: 2px <?php echo $team_color; ?>;
            text-shadow: 0 0 30px <?php echo $team_color; ?>55;
            opacity: 0.9; 
            margin-top: -10px;
        }
        
        /* 📊 Holographic Stats Grid */
        .stats-grid { 
            display: grid; grid-template-columns: 1fr 1fr; gap: 10px; 
            padding: 20px;
        }
        .stat-box { 
            background: rgba(11, 11, 15, 0.5); 
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 12px;
            padding: 25px 20px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; 
            transition: all 0.3s ease;
            box-shadow: inset 0 0 20px rgba(0,0,0,0.5);
        }
        .stat-box:hover {
            transform: translateY(-5px);
            background: rgba(20, 20, 25, 0.7);
            border-color: rgba(255,255,255,0.1);
            box-shadow: 0 10px 20px rgba(0,0,0,0.4), inset 0 0 20px rgba(0,0,0,0.5);
        }
        
        .stat-label { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1.5px; color: #aeb4c0; margin-bottom: 8px; font-weight: 700; }
        .stat-value { font-size: 2rem; font-weight: 900; color: #fff; text-shadow: 0 0 10px rgba(255,255,255,0.2); }
        .stat-value.highlight { color: <?php echo $team_color; ?>; text-shadow: 0 0 20px <?php echo $team_color; ?>88; }
        
        /* Action Button */
        .btn-back { 
            display: block; width: 100%; padding: 20px 0; text-align: center; 
            background: rgba(11, 11, 15, 0.8); color: #888; text-decoration: none; 
            font-weight: 700; text-transform: uppercase; letter-spacing: 2px; transition: 0.3s; 
            border-top: 1px solid rgba(255,255,255,0.05);
        }
        .btn-back:hover { 
            background: rgba(225, 6, 0, 0.8); color: #fff;
            box-shadow: 0 -10px 25px rgba(225,6,0,0.4);
            text-shadow: 0 0 5px rgba(255,255,255,0.5);
        }
        .btn-back i { margin-right: 8px; }
    </style>
</head>
<body>

    <div class="card-container">
        <div class="color-banner"></div>
        
        <div class="header-section">
            <div class="driver-info">
                <h1><?php echo htmlspecialchars($driver['first_name']); ?></h1>
                <h2><?php echo htmlspecialchars($driver['last_name']); ?></h2>
                <div class="flag"><?php echo $details['flag']; ?> <span><?php echo $details['nat']; ?></span></div>
            </div>
            <div class="car-number"><?php echo $details['num']; ?></div>
        </div>

        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-label">Constructor</div>
                <div class="stat-value" style="font-size: 1.2rem; margin-top: 5px; color: <?php echo $team_color; ?>; text-shadow: 0 0 10px <?php echo $team_color; ?>55;">
                    <i class="fas fa-car-side"></i> <?php echo htmlspecialchars($driver['team_name']); ?>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Championship Rank</div>
                <div class="stat-value">P<?php echo $current_rank; ?></div>
            </div>
            <div class="stat-box" style="grid-column: span 2;">
                <div class="stat-label">Total Points</div>
                <div class="stat-value highlight" style="font-size: 3.5rem; font-style: italic;"><?php echo $driver['points']; ?></div>
            </div>
        </div>

        <a href="standings.php" class="btn-back"><i class="fas fa-arrow-left"></i> กลับไปหน้าตารางคะแนน (STANDINGS)</a>
    </div>

</body>
</html>