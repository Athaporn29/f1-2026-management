<?php
session_start();
require_once '../config/db_connect.php'; // เช็ค Path ให้ตรงกับโฟลเดอร์ config ของคุณ

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // ค้นหาข้อมูลผู้ใช้ในระบบ
    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            // ล็อกอินสำเร็จ
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            header("Location: ../index.php"); 
            exit();
        } else {
            $error_msg = 'รหัสผ่านไม่ถูกต้อง! กรุณาลองใหม่อีกครั้ง';
        }
    } else {
        $error_msg = 'ไม่พบชื่อผู้ใช้งานนี้ในระบบ!';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Pit Wall Login - F1 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap');
        
        body {
            margin: 0; padding: 0;
            background-color: #050507;
            /* สร้างแสงสลัวๆ พื้นหลังสไตล์ Ambient F1 */
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(225, 6, 0, 0.1), transparent 30%),
                radial-gradient(circle at 85% 30%, rgba(255, 255, 255, 0.03), transparent 30%);
            font-family: 'Montserrat', sans-serif;
            display: flex; justify-content: center; align-items: center; min-height: 100vh;
            color: #fff;
            overflow: hidden;
        }

        /* เอฟเฟกต์แสงวิ่งด้านบน (Racing Line) */
        .login-card {
            background: rgba(22, 22, 26, 0.6);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            width: 100%; max-width: 420px;
            padding: 50px 40px; border-radius: 16px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.8);
            border: 1px solid rgba(255, 255, 255, 0.05);
            position: relative; z-index: 10;
        }

        .login-card::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 4px;
            background: linear-gradient(90deg, #e10600, #ff5e5b, #e10600);
            background-size: 200% auto;
            border-top-left-radius: 16px; border-top-right-radius: 16px;
            animation: shine 3s linear infinite;
        }

        @keyframes shine {
            to { background-position: 200% center; }
        }

        .logo-container { text-align: center; margin-bottom: 40px; }
        .logo-container h1 { font-size: 2.2rem; font-weight: 900; margin: 0; font-style: italic; letter-spacing: 2px; }
        .logo-container h1 span { color: #e10600; }
        .logo-container p { color: #888; font-size: 0.85rem; margin-top: 5px; text-transform: uppercase; letter-spacing: 2px; font-weight: 700; }

        .form-group { position: relative; margin-bottom: 25px; }
        
        .form-group i {
            position: absolute; top: 50%; left: 15px; transform: translateY(-50%);
            color: #555; transition: 0.3s; font-size: 1.1rem;
        }

        .input-box {
            width: 100%; padding: 15px 15px 15px 45px;
            background: rgba(11, 11, 15, 0.7);
            border: 1px solid #2d2d35;
            border-radius: 8px; color: #fff;
            font-size: 1rem; font-family: 'Montserrat', sans-serif;
            box-sizing: border-box; transition: all 0.3s ease;
        }

        /* ลูกเล่นตอนคลิกพิมพ์ */
        .input-box:focus {
            border-color: #e10600; outline: none;
            box-shadow: 0 0 15px rgba(225,6,0,0.2);
            background: rgba(11, 11, 15, 0.9);
        }
        .input-box:focus + i, .input-box:not(:placeholder-shown) + i { color: #e10600; }

        .btn-login {
            width: 100%; padding: 16px;
            background: #e10600; color: #fff;
            border: none; border-radius: 8px;
            font-size: 1.1rem; font-weight: 900; text-transform: uppercase;
            cursor: pointer; transition: all 0.3s ease; letter-spacing: 2px;
            margin-top: 10px; display: flex; justify-content: center; align-items: center; gap: 10px;
        }
        
        .btn-login:hover {
            background: #ff1a1a;
            box-shadow: 0 8px 25px rgba(225,6,0,0.4);
            transform: translateY(-3px);
        }
        .btn-login:active { transform: translateY(0); }

        /* ส่วนของลิงก์ Register */
        .register-link {
            text-align: center; margin-top: 30px;
            font-size: 0.9rem; color: #888; font-weight: 600;
        }
        .register-link a {
            color: #fff; text-decoration: none; font-weight: 800;
            margin-left: 5px; transition: 0.3s;
            border-bottom: 1px solid transparent;
        }
        .register-link a:hover {
            color: #e10600; text-shadow: 0 0 10px rgba(225,6,0,0.5);
            border-bottom: 1px solid #e10600;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="logo-container">
            <h1><span>///</span> PIT WALL</h1>
            <p>Authentication Required</p>
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <input type="text" id="username" name="username" class="input-box" placeholder="Username" required autocomplete="off">
                <i class="fas fa-user"></i>
            </div>

            <div class="form-group">
                <input type="password" id="password" name="password" class="input-box" placeholder="Password" required>
                <i class="fas fa-lock"></i>
            </div>

            <button type="submit" class="btn-login">
                Access System <i class="fas fa-chevron-right"></i>
            </button>
        </form>

        <div class="register-link">
            No access code? <a href="register.php">Request Pit Pass</a>
        </div>
    </div>

    <?php if($error_msg != ''): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Access Denied!',
            text: '<?php echo $error_msg; ?>',
            background: '#16161a',
            color: '#ffffff',
            confirmButtonColor: '#e10600',
            customClass: { popup: 'animated tada' }
        });
    </script>
    <?php endif; ?>

</body>
</html>