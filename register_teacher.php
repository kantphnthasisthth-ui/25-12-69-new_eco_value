<?php
require 'db.php';
$msg = '';

if (isset($_POST['register_teacher'])) {
    $fullname = trim($_POST['teacher_name']);
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);

    try {
        $stmt = $pdo->prepare("INSERT INTO teachers (username, password, teacher_name) VALUES (?, ?, ?)");
        $stmt->execute([$user, $pass, $fullname]);
        $msg = '<div class="alert alert-success">ลงทะเบียนครูสำเร็จ! <a href="index.php?tab=teacher" class="alert-link">คลิกเพื่อกลับไปเข้าสู่ระบบ</a></div>';
    } catch (PDOException $e) {
        $msg = '<div class="alert alert-danger">ชื่อผู้ใช้นี้มีคนใช้แล้ว กรุณาเปลี่ยนใหม่</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิกครูผู้สอน - ระบบติดตามการส่งงาน</title>
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/bootstrap.min.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

        /* 1. สไตล์สำหรับคอมพิวเตอร์ (Desktop: > 768px) */
        @media (min-width: 769px) {
            body {
                margin: 0;
                padding: 20px;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background-color: #cbd5e1;
                background-image: 
                    radial-gradient(circle at 0% 0%, rgba(59, 130, 246, 0.25) 0%, transparent 50%),
                    radial-gradient(circle at 100% 100%, rgba(14, 165, 233, 0.25) 0%, transparent 50%),
                    linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
                background-attachment: fixed;
            }
            .container {
                width: 100%;
                max-width: 460px;
                padding: 0;
                margin: 0 auto;
            }
            .box-card {
                width: 100%;
                background: #ffffff !important;
                border-radius: 24px !important;
                border: 1px solid rgba(14, 165, 233, 0.35) !important;
                box-shadow: 0 20px 65px rgba(14, 165, 233, 0.35), 0 10px 30px rgba(37, 99, 235, 0.20) !important;
                padding: 40px 36px !important;
            }
            .page-title {
                font-size: 30px;
                font-weight: 700;
                color: #0f172a;
                margin-bottom: 6px;
            }
            .page-subtitle {
                font-size: 13.5px;
                color: #64748b;
                margin-bottom: 28px;
            }
            .input-group-custom {
                margin-bottom: 16px;
            }
            .form-control {
                width: 100%;
                border-radius: 12px !important;
                padding: 12px 16px !important;
                font-size: 15px !important;
                border: 1.5px solid #cbd5e1 !important;
                background-color: #f8fafc !important;
                color: #1e293b !important;
            }
            .form-control:focus {
                background-color: #ffffff !important;
                border-color: #2563eb !important;
                box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15) !important;
            }
            .btn-group-custom {
                display: flex;
                gap: 12px;
                margin-top: 24px;
            }
            .btn-submit {
                flex: 2;
                background: linear-gradient(135deg, #2563eb, #0284c7) !important;
                color: #ffffff !important;
                border: none !important;
                border-radius: 12px !important;
                padding: 12px !important;
                font-size: 15px !important;
                font-weight: 600 !important;
                box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
                cursor: pointer;
            }
            .btn-back {
                flex: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #f1f5f9 !important;
                color: #475569 !important;
                border: 1px solid #e2e8f0 !important;
                border-radius: 12px !important;
                padding: 12px !important;
                font-size: 14.5px !important;
                font-weight: 600 !important;
                text-decoration: none !important;
            }
        }
          /* 2. สไตล์สำหรับมือถือ (Mobile: <= 768px) */
        @media (max-width: 768px) {
            :root, html, body {
                color-scheme: light !important;
                min-height: 100vh !important;
                margin: 0 !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
                background-color: #cbd5e1 !important;
                background-image: 
                    radial-gradient(circle at 0% 0%, rgba(59, 130, 246, 0.25) 0%, transparent 50%),
                    radial-gradient(circle at 100% 100%, rgba(14, 165, 233, 0.25) 0%, transparent 50%),
                    linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%) !important;
                background-attachment: fixed !important;
                padding: 16px !important;
            }
            .container {
                width: 100% !important;
                max-width: 390px !important;
                padding: 0 !important;
                margin: auto !important;
                background: transparent !important;
                box-shadow: none !important;
                border: none !important;
            }
            .box-card {
                width: 100% !important;
                margin: 0 !important;
                background: #ffffff !important;
                border: 1px solid rgba(14, 165, 233, 0.35) !important;
                border-radius: 22px !important;
                box-shadow: 
                    0 20px 65px rgba(14, 165, 233, 0.45),
                    0 10px 30px rgba(37, 99, 235, 0.30) !important;
                padding: 28px 22px 20px 22px !important;
                color: #1e293b !important;
            }
            .page-title {
                font-size: 24px !important;
                font-weight: 700 !important;
                color: #0f172a !important;
                margin-bottom: 4px !important;
                line-height: 1.3 !important;
                text-align: center !important;
            }
            .page-subtitle {
                font-size: 12px !important;
                color: #64748b !important;
                margin-bottom: 20px !important;
                line-height: 1.4 !important;
                text-align: center !important;
            }
            .input-group-custom {
                margin-bottom: 12px !important;
            }
            .form-control {
                width: 100% !important;
                border-radius: 12px !important;
                padding: 11px 14px !important;
                font-size: 14.5px !important;
                border: 1.5px solid #cbd5e1 !important;
                background-color: #f8fafc !important;
                color: #1e293b !important;
                margin: 0 !important;
            }
            .form-control:focus {
                background-color: #ffffff !important;
                border-color: #2563eb !important;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
            }
            .btn-group-custom {
                display: flex;
                flex-direction: column;
                gap: 8px;
                margin-top: 18px;
            }
            .btn-submit {
                display: block !important;
                width: 100% !important;
                background: linear-gradient(135deg, #2563eb, #0284c7) !important;
                color: #ffffff !important;
                border: none !important;
                border-radius: 12px !important;
                padding: 12px !important;
                font-size: 15px !important;
                font-weight: 600 !important;
                box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
            }
            .btn-back {
                display: block !important;
                width: 100% !important;
                background: transparent !important;
                border: none !important;
                box-shadow: none !important;
                color: #64748b !important;
                font-size: 13.5px !important;
                font-weight: 500 !important;
                text-align: center !important;
                text-decoration: none !important;
                padding: 6px 0 2px 0 !important;
            }
        }

        /* ปุ่มลูกตาดูรหัสผ่าน */
        .password-wrapper {
            position: relative;
            width: 100%;
        }
        .password-wrapper .form-control {
            padding-right: 42px !important;
        }
        .toggle-eye-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
            color: #64748b;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>
<br>

<div class="container">
    <div class="box-card">
        <div class="text-center">
            <h4 class="page-title">สมัครสมาชิกครูผู้สอน</h4>
            <p class="page-subtitle">(สร้างบัญชีใหม่เพื่อใช้งานระบบติดตามการส่งงาน)</p>
        </div>

        <?= $msg ?>

        <form method="POST">
            <div class="input-group-custom">
                <input type="text" name="teacher_name" class="form-control" placeholder="ชื่อ-สกุล" required>
            </div>
            
            <div class="input-group-custom">
                <input type="text" name="username" class="form-control" placeholder="Username" required>
            </div>
            
            <div class="input-group-custom password-wrapper">
                <input type="password" name="password" id="passwordInput" class="form-control" placeholder="ตั้งค่ารหัสผ่าน" required>
                <button type="button" onclick="togglePassword('passwordInput', this)" class="toggle-eye-btn" title="แสดง/ซ่อนรหัสผ่าน">👁️</button>
            </div>

            <div class="btn-group-custom">
                <input type="submit" name="register_teacher" class="btn-submit" value="ยืนยันการสมัครสมาชิก">
                <a href="index.php?tab=teacher" class="btn-back">← ย้อนกลับ</a>
            </div>
        </form>
    </div>
</div>

<script>
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
        btn.textContent = "🙈";
    } else {
        input.type = "password";
        btn.textContent = "👁️";
    }
}
</script>

</body>
</html>
