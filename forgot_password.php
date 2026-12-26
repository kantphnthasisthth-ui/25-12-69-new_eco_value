<?php
require 'db.php';
$msg = '';

if (isset($_POST['reset_password'])) {
    $username = trim($_POST['username']);
    $teacher_name = trim($_POST['teacher_name']);
    $new_pass = trim($_POST['new_password']);

    // ตรวจสอบ Username + ชื่อ-นามสกุลครู ในตาราง teachers
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE username = ? AND teacher_name = ? LIMIT 1");
    $stmt->execute([$username, $teacher_name]);
    $teacher = $stmt->fetch();

    if ($teacher) {
        // อัปเดตรหัสผ่านใหม่แบบข้อความตรงๆ ให้ตรงกับระบบ login ของ index.php
        $upd = $pdo->prepare("UPDATE teachers SET password = ? WHERE id = ?");
        $upd->execute([$new_pass, $teacher['id']]);
        $msg = "<div class='alert alert-success'>เปลี่ยนรหัสผ่านสำเร็จ! <a href='index.php'>คลิกเพื่อเข้าสู่ระบบ</a></div>";
    } else {
        $msg = "<div class='alert alert-danger'>ไม่พบข้อมูล หรือชื่อผู้ใช้และชื่อ-นามสกุลครูไม่ตรงกับในระบบ</div>";
    }
}
?>


<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ลืมรหัสผ่านครูผู้สอน - ระบบส่งงานออนไลน์</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        body {
            font-family: sans-serif;
            background: #ebf4ff;
            justify-content: center;
            align-items: center;
            min-height: 90vh;
            display: flex;
            margin: 0;
            padding: 16px;
        }
        .login-card {
            background: #f6fbff;
            text-align: center;
            padding: 24px 20px;
            border-radius: 12px;
            box-shadow: 8px 12px 24px rgba(163, 184, 212, 0.55),
                        -8px -12px 24px rgba(255, 255, 255, 0.75);
            width: 100%;
            max-width: 360px;
        }
        .logo {
            color: #000843;
            font-weight: bold;
            font-size: 26px;
            margin-bottom: 4px;
        }
        .tag {
            color: #556987;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .form-control {
            width: 100%;
            margin-bottom: 18px;
            border-radius: 8px;
            height: 42px;
            font-size: 14px;
            background: #f6fbff;
            box-shadow: inset 4px 4px 8px #cfdbe9, inset -4px -4px 8px #ffffff;
            border: 1px solid #dbeefb;
            transition: 0.1s;
        }
        .form-control:focus {
            border-color: #0453ae;
            box-shadow: inset 4px 4px 8px #cfdbe9, inset -4px -4px 8px #ffffff;
        }
        .password-wrap {
            position: relative;
            width: 100%;
            margin-bottom: 12px;
        }
        .password-wrap .form-control {
            margin-bottom: 0;
            padding-right: 40px;
        }
        .toggle-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 17px;
            color: #64748b;
            padding: 0;
        }
        .btn-group-custom {
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        .btn-anim1 {
            width: 100%;
            padding: 8px 12px;
            border: none;
            border-radius: 8px;
            background-color: #00295e;
            color: #ffffff;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            transition: transform 0.18s ease, background 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
            margin-top: 8px;
            margin-bottom: 4px;
        }
        .btn-anim1:hover {
            transform: translateY(-4px);
            background: #ffffff;
            color: #00295e;
            box-shadow: 0 2px 4px #151bce;
        }
        .btn-anim1:active {
            transform: scale(0.97);
        }
        .alert {
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 14px;
            text-align: left;
        }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .footer {
            font-size: 14px;
            margin-top: 8px;
            color: #00295e;
        }
        .footer a {
            text-decoration: none;
            color: #00295e;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="header">
            <h1 class="logo">รีเซ็ตรหัสผ่าน</h1>
            <p class="tag">สำหรับบัญชีครูผู้สอน</p>
        </div>

         <?= $msg ?>

        <form method="POST">
            <input type="text" name="username" class="form-control" placeholder="กรอก Username ของคุณ" required>

            <input type="text" name="teacher_name" class="form-control" placeholder="ชื่อ-สกุล" required>

            <div class="password-wrap">
                <input type="password" name="password" id="passwordInput" class="form-control" placeholder="ตั้งรหัสผ่านใหม่" required>
                <button type="button" class="toggle-btn" onclick="togglePassword('passwordInput', this)" title="แสดง/ซ่อนรหัสผ่าน">👁️</button>
            </div>

            <div class="btn-group-custom">
                <button type="submit" name="reset_password" class="btn-anim1">ยืนยันเปลี่ยนรหัส</button>
            </div>

            <div class="footer">
                <a href="index.php">← กลับหน้าหลัก</a>
            </div>
        </form>
    </div>

    <script>
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = '🙈';
            } else {
                input.type = 'password';
                btn.textContent = '👁️';
            }
        }
    </script>
</body>
</html>
