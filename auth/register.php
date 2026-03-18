<?php
session_start();
require_once '../config/db_connect.php'; // ตรวจสอบ Path ให้ตรงกับของคุณ

$error_msg = '';
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // 1. เช็ครหัสผ่านว่าตรงกันไหม
    if ($password !== $confirm_password) {
        $error_msg = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน!';
    } else {
        // 2. เช็คว่ามี Username นี้ในระบบแล้วหรือยัง
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_stmt->bind_param("s", $username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error_msg = 'Username นี้ถูกใช้งานแล้ว! กรุณาใช้ชื่ออื่น';
        } else {
            // 3. เข้ารหัสผ่าน (Hashing) เพื่อความปลอดภัยระดับสุดยอด
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // 🔧 ปรับแก้ตรงนี้: เปลี่ยนจาก 'admin' เป็น 'user'
            $role = 'user'; 

            // 4. บันทึกลงฐานข้อมูล
            $insert_stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("sss", $username, $hashed_password, $role);
            
            if ($insert_stmt->execute()) {
                $success_msg = 'สมัครสมาชิกสำเร็จ! กำลังพากลับไปหน้าเข้าสู่ระบบ...';
            } else {
                $error_msg = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล!';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Request Pit Pass - F1 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap');
        
        /* 🏁 Background & Ambient (ตรงกับหน้าอื่นๆ) */
        body {
            margin: 0; padding: 0;
            background-color: #050507;
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(225, 6, 0, 0.1), transparent 40%),
                radial-gradient(circle at 85% 30%, rgba(0, 123, 255, 0.05), transparent 40%);
            font-family: 'Montserrat', sans-serif;
            display: flex; justify-content: center; align-items: center; min-height: 100vh;
            color: #fff; overflow: hidden;
        }

        /* 🪟 Glassmorphism Card */
        .register-card {
            background: rgba(22, 22, 26, 0.4); /* ทำให้ใสขึ้นนิดนึงเพื่อให้เห็น Background */
            backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            width: 100%; max-width: 420px;
            padding: 40px; border-radius: 16px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.8), inset 0 0 10px rgba(255,255,255,0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            position: relative; z-index: 10;
        }

        /* 🔴 Top Highlight Bar */
        .register-card::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 4px;
            background: linear-gradient(90deg, #e10600, #ff5e5b, #e10600);
            background-size: 200% auto;
            border-top-left-radius: 16px; border-top-right-radius: 16px;
            animation: shine 3s linear infinite;
            box-shadow: 0 0 15px rgba(225, 6, 0, 0.5); /* เพิ่มแสงฟุ้งที่ขอบบน */
        }

        @keyframes shine { to { background-position: 200% center; } }

        /* 🏷️ Typography */
        .logo-container { text-align: center; margin-bottom: 35px; }
        .logo-container h1 { 
            font-size: 2rem; font-weight: 900; margin: 0; font-style: italic; 
            letter-spacing: 2px; text-shadow: 0 0 10px rgba(255,255,255,0.1);
        }
        .logo-container h1 span { color: #e10600; text-shadow: 0 0 15px rgba(225, 6, 0, 0.6); }
        .logo-container p { color: #aeb4c0; font-size: 0.85rem; margin-top: 8px; text-transform: uppercase; letter-spacing: 2px; font-weight: 700; }

        /* ⌨️ Form Inputs (Interactive Glow) */
        .form-group { position: relative; margin-bottom: 25px; }
        .form-group i {
            position: absolute; top: 50%; left: 15px; transform: translateY(-50%);
            color: #555; transition: all 0.3s ease; font-size: 1.1rem;
        }

        .input-box {
            width: 100%; padding: 14px 15px 14px 45px;
            background: rgba(11, 11, 15, 0.7); border: 1px solid rgba(255,255,255,0.05);
            border-radius: 8px; color: #fff; font-size: 1rem;
            font-family: 'Montserrat', sans-serif; box-sizing: border-box; transition: all 0.3s ease;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.5);
        }

        /* 🔴 Focus State: เปลี่ยนสีขอบและไอคอนให้เรืองแสง */
        .input-box:focus {
            border-color: #e10600; outline: none;
            box-shadow: 0 0 15px rgba(225,6,0,0.3), inset 0 2px 4px rgba(0,0,0,0.5); 
            background: rgba(20, 20, 25, 0.9);
        }
        
        /* ใช้ :focus-within เพื่อจับการโฟกัสใน .form-group เพื่อเปลี่ยนสีไอคอน */
        .form-group:focus-within i { color: #e10600; text-shadow: 0 0 10px rgba(225, 6, 0, 0.5); transform: translateY(-50%) scale(1.1); }
        
        /* เมื่อมีข้อความอยู่ในช่อง (แต่ไม่ได้โฟกัส) ให้ไอคอนเป็นสีขาวสว่างขึ้นนิดนึง */
        .input-box:not(:placeholder-shown) + i { color: #ccc; }

        /* 🔘 Register Button */
        .btn-register {
            width: 100%; padding: 15px;
            background: linear-gradient(135deg, #e10600 0%, #b30000 100%);
            color: #fff; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px;
            font-size: 1.1rem; font-weight: 900; text-transform: uppercase;
            cursor: pointer; transition: all 0.3s ease; letter-spacing: 2px;
            margin-top: 15px; display: flex; justify-content: center; align-items: center; gap: 10px;
            box-shadow: 0 5px 15px rgba(225, 6, 0, 0.3);
            position: relative; overflow: hidden;
        }
        
        /* Shine effect วิ่งผ่านปุ่มตอน Hover */
        .btn-register::after {
            content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;
            background: rgba(255,255,255,0.1); transform: rotate(45deg); transition: all 0.3s ease; opacity: 0;
        }
        
        .btn-register:hover { 
            background: linear-gradient(135deg, #ff1a1a 0%, #cc0000 100%); 
            box-shadow: 0 8px 25px rgba(225,6,0,0.5); transform: translateY(-3px); 
        }
        .btn-register:hover::after { opacity: 1; left: 100%; transition: all 0.7s ease; }
        .btn-register:active { transform: translateY(0); box-shadow: 0 2px 10px rgba(225,6,0,0.5); }

        /* 🔗 Footer Link */
        .login-link { text-align: center; margin-top: 30px; font-size: 0.9rem; color: #888; font-weight: 600; }
        .login-link a { 
            color: #aeb4c0; text-decoration: none; font-weight: 800; 
            margin-left: 5px; transition: 0.3s; border-bottom: 2px solid transparent; 
            padding-bottom: 2px;
        }
        .login-link a:hover { 
            color: #fff; text-shadow: 0 0 10px rgba(255,255,255,0.5); 
            border-bottom: 2px solid #e10600; 
        }
    </style>
</head>
<body>

    <div class="register-card">
        <div class="logo-container">
            <h1><span>///</span> NEW DRIVER</h1>
            <p>Request Pit Pass Access</p>
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <input type="text" id="username" name="username" class="input-box" placeholder=" " required autocomplete="off">
                <i class="fas fa-user"></i>
            </div>

            <div class="form-group">
                <input type="password" id="password" name="password" class="input-box" placeholder=" " required>
                <i class="fas fa-lock"></i>
            </div>

            <div class="form-group">
                <input type="password" id="confirm_password" name="confirm_password" class="input-box" placeholder=" " required>
                <i class="fas fa-shield-alt"></i>
            </div>

            <button type="submit" class="btn-register">
                Register <i class="fas fa-flag-checkered"></i>
            </button>
        </form>

        <div class="login-link">
            Already have a Pit Pass? <a href="login.php">Access System</a>
        </div>
    </div>

    <?php if($error_msg != ''): ?>
    <script>
        Swal.fire({
            icon: 'error', title: 'Pit Stop Error!', text: '<?php echo $error_msg; ?>',
            background: '#16161a', color: '#ffffff', confirmButtonColor: '#e10600',
            customClass: { popup: 'animated tada' }
        });
    </script>
    <?php endif; ?>

    <?php if($success_msg != ''): ?>
    <script>
        Swal.fire({
            icon: 'success', title: 'Registration Complete!', text: '<?php echo $success_msg; ?>',
            background: '#16161a', color: '#ffffff', showConfirmButton: false, timer: 2000
        }).then(() => {
            window.location.href = 'login.php';
        });
    </script>
    <?php endif; ?>

    <script>
        // Placeholder Animation Hack เพื่อให้ไอคอนทำงานร่วมกับ :placeholder-shown ได้ถูกต้อง
        // เมื่อคลิกที่ไอคอน ให้ไป focus ที่ช่อง input นั้นๆ
        document.querySelectorAll('.form-group i').forEach(icon => {
            icon.addEventListener('click', function() {
                this.previousElementSibling.focus();
            });
        });
        
        // เติม Placeholder ด้วย JavaScript เพื่อให้ CSS :not(:placeholder-shown) ทำงานได้ดีที่สุด
        document.getElementById('username').setAttribute('placeholder', 'Username');
        document.getElementById('password').setAttribute('placeholder', 'Password');
        document.getElementById('confirm_password').setAttribute('placeholder', 'Confirm Password');
    </script>
</body>
</html>