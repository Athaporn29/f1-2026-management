<?php
session_start();
require_once('config/db_connect.php');

// 🔒 ความปลอดภัย: ตรวจสอบว่าต้องเป็น Admin เท่านั้น
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// 🗑️ ส่วนของการลบ User
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    // ป้องกันการลบตัวเอง
    if ($delete_id == $_SESSION['user_id']) {
        header("Location: admin_users.php?error=self_delete");
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            header("Location: admin_users.php?msg=deleted");
        }
    }
}

// 🔄 ส่วนของการเปลี่ยน Role
if (isset($_GET['change_role_id']) && isset($_GET['new_role'])) {
    $id = $_GET['change_role_id'];
    $role = $_GET['new_role'];
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->bind_param("si", $role, $id);
    if ($stmt->execute()) {
        header("Location: admin_users.php?msg=role_updated");
    }
}

// 📊 ดึงรายชื่อผู้ใช้ทั้งหมด
$result = $conn->query("SELECT id, username, role FROM users ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>User Management - F1 2026 Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap');
        
        body {
            background-color: #050507; color: #fff; font-family: 'Montserrat', sans-serif;
            margin: 0; padding: 40px;
        }

        .container { max-width: 900px; margin: auto; }
        
        h1 { font-weight: 900; font-style: italic; border-left: 5px solid #e10600; padding-left: 15px; margin-bottom: 30px; }
        h1 span { color: #e10600; }

        .user-table {
            width: 100%; border-collapse: collapse; background: rgba(22, 22, 26, 0.6);
            backdrop-filter: blur(10px); border-radius: 12px; overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
        }

        .user-table th, .user-table td { padding: 15px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .user-table th { background: rgba(225, 6, 0, 0.1); color: #e10600; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 1px; }
        
        .role-badge {
            padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase;
        }
        .badge-admin { background: #e10600; color: #fff; }
        .badge-user { background: #333; color: #aaa; }

        .btn {
            padding: 8px 12px; border-radius: 6px; text-decoration: none; font-size: 0.8rem;
            font-weight: 700; margin-right: 5px; transition: 0.3s; color: #fff; display: inline-block;
        }
        .btn-role { background: #007bff; }
        .btn-delete { background: rgba(255, 255, 255, 0.05); color: #ff5e5b; }
        .btn-delete:hover { background: #ff5e5b; color: #fff; }
        
        .back-link { display: inline-block; margin-top: 20px; color: #aaa; text-decoration: none; transition: 0.3s; }
        .back-link:hover { color: #fff; }
    </style>
</head>
<body>

<div class="container">
    <h1><span>///</span> USER MANAGEMENT</h1>

    <table class="user-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Current Role</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td>#<?php echo $row['id']; ?></td>
                <td><strong><?php echo htmlspecialchars($row['username']); ?></strong></td>
                <td>
                    <span class="role-badge <?php echo $row['role'] == 'admin' ? 'badge-admin' : 'badge-user'; ?>">
                        <?php echo $row['role']; ?>
                    </span>
                </td>
                <td>
                    <?php if($row['role'] == 'admin'): ?>
                        <a href="?change_role_id=<?php echo $row['id']; ?>&new_role=user" class="btn btn-role" onclick="return confirm('Demote to User?')">Demote</a>
                    <?php else: ?>
                        <a href="?change_role_id=<?php echo $row['id']; ?>&new_role=admin" class="btn btn-role" onclick="return confirm('Promote to Admin?')">Make Admin</a>
                    <?php endif; ?>

                    <a href="?delete_id=<?php echo $row['id']; ?>" class="btn btn-delete" onclick="return confirm('ลบผู้ใช้งานนี้อย่างถาวร?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
</div>

<?php if(isset($_GET['msg'])): ?>
<script>
    Swal.fire({
        icon: 'success', title: 'Action Complete', text: 'ระบบอัปเดตข้อมูลผู้ใช้งานเรียบร้อยแล้ว',
        background: '#16161a', color: '#fff', confirmButtonColor: '#e10600'
    });
</script>
<?php endif; ?>

</body>
</html>