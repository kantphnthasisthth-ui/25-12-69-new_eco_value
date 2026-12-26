<?php
require 'db.php';
$msg = '';
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'student';

// 1. ล็อกอินนักศึกษา (เช็กทั้งรหัสนักศึกษา และ ชื่อ-สกุล ให้ตรงกัน)
if (isset($_POST['login_student'])) {
    $std_id   = trim($_POST['student_id']);
    $fullname = trim($_POST['fullname']);

    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ? AND fullname = ?");
    $stmt->execute([$std_id, $fullname]);
    $student = $stmt->fetch();

    if ($student) {
        $_SESSION['role']       = 'student';
        $_SESSION['student_id'] = $student['student_id'];
        $_SESSION['fullname']   = $student['fullname'];
        header("Location: student.php");
        exit;
    } else {
        $msg = '<div class="alert alert-danger">รหัสนักศึกษา หรือ ชื่อ-สกุล ไม่ตรงกับในระบบ</div>';
    }
}


// 2. ล็อกอินครู
if (isset($_POST['login_teacher'])) {
    $tab = 'teacher';
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE username = ? AND password = ?");
    $stmt->execute([$user, $pass]);
    $teacher = $stmt->fetch();

    if ($teacher) {
        $_SESSION['role'] = 'teacher';
        $_SESSION['teacher_id'] = $teacher['id'];
        $_SESSION['fullname'] = $teacher['teacher_name'];
        header("Location: teacher.php");
        exit;
    } else {
        $msg = '<div class="alert alert-danger">ชื่อผู้ใช้หรือรหัสผ่านครูไม่ถูกต้อง</div>';
    }
}

// 3. สมัครสมาชิกครูใหม่
if (isset($_POST['register_teacher'])) {
    $tab = 'teacher';
    $fullname = trim($_POST['teacher_name']);
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);

    try {
        $stmt = $pdo->prepare("INSERT INTO teachers (username, password, teacher_name) VALUES (?, ?, ?)");
        $stmt->execute([$user, $pass, $fullname]);
        $msg = '<div class="alert alert-success">ลงทะเบียนครูสำเร็จ! เข้าสู่ระบบได้เลย</div>';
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
    <title>ระบบติดตามการส่งงานออนไลน์</title>
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/bootstrap.min.css" rel="stylesheet">
<style>
    * { box-sizing: border-box; font-family: sans-serif; }

    html, body {
        margin: 0 !important;
        padding: 16px !important;
        width: 100% !important;
        min-height: 90vh !important;
        background: #ebf4ff !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        overflow-x: hidden !important;
    }

    .container {
        width: 100% !important;
        display: flex !important;
        justify-content: center !important;
        padding: 0 !important;
    }

    /* 1. เพิ่มความสูงและพื้นที่หายใจให้การ์ดสมส่วน */
    .login-card {
        width: 100%;
        max-width: 410px;
        background: #f6fbff !important;
        border-radius: 22px !important;
        border: none !important;
        padding: 42px 30px !important;
        box-shadow: 0 12px 30px rgba(130, 158, 194, 0.35) !important;
    }

    /* 2. หัวข้อ HOMEWORK TRACKER (ไม่ล้นบรรทัดแน่นอน) */
    .login-card h4 {
        font-weight: 800 !important;
        letter-spacing: 1px !important;
        text-transform: uppercase !important;
        color: #000843 !important;
        font-size: 24px !important;
        white-space: nowrap !important;
        margin-bottom: 26px !important;
    }

    /* รางแคปซูลสลับโหมด */
    @keyframes flipBtn3D {
        0% { transform: perspective(600px) rotateY(-90deg) scale(0.95); opacity: 0.4; }
        60% { transform: perspective(600px) rotateY(15deg) scale(1.02); opacity: 1; }
        100% { transform: perspective(600px) rotateY(0deg) scale(1); opacity: 1; }
    }

    .login-card .btn-group {
        background: #ebf4ff !important;
        padding: 6px !important;
        border-radius: 13px !important;
        box-shadow: inset 3px 3px 6px #cfdbe9, inset -3px -3px 6px #ffffff !important;
        display: flex !important;
        width: 100% !important;
        gap: 6px !important;
        margin-bottom: 24px !important;
    }

    .login-card .btn-group .btn {
        flex: 1 1 0 !important;
        padding: 10px 8px !important;
        border-radius: 10px !important;
        font-size: 14px !important;
        border: none !important;
        white-space: nowrap !important;
    }

    .login-card .btn-group .btn.btn-outline {
        background: transparent !important;
        color: #476282 !important;
        font-weight: 600 !important;
    }

    .login-card .btn-group .btn.btn-solid {
        background: #00295e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        box-shadow: 0 4px 10px rgba(0, 41, 94, 0.3) !important;
        animation: flipBtn3D 0.45s cubic-bezier(0.25, 0.8, 0.25, 1) forwards !important;
    }

    /* 3. เพิ่มระยะห่างและความสูงของช่องกรอกข้อมูล */
    .login-card .mb-3 {
        margin-bottom: 18px !important;
    }

    .form-control {
        width: 100% !important;
        height: 48px !important;
        border-radius: 12px !important;
        padding: 12px 16px !important;
        font-size: 14.5px !important;
        background: #f6fbff !important;
        color: #000843 !important;
        border: 1px solid #dbeefb !important;
        box-shadow: inset 4px 4px 8px #cfdbe9, inset -4px -4px 8px #ffffff !important;
        transition: 0.15s !important;
    }

    .form-control:focus {
        border-color: #0453ae !important;
        outline: none !important;
    }

    /* 4. ปุ่มเข้าสู่ระบบให้สูงและเว้นระยะห่างด้านบนเพิ่ม */
    .btn-anim1 {
        width: 100%;
        height: 48px;
        margin-top: 8px !important;
        border: none !important;
        border-radius: 12px !important;
        background-color: #00295e !important;
        color: #ffffff !important;
        font-weight: bold !important;
        font-size: 15px !important;
        cursor: pointer;
        transition: transform 0.18s ease, background 0.18s ease, color 0.18s ease, box-shadow 0.18s ease !important;
    }

    .btn-anim1:hover {
        transform: translateY(-3px);
        background: #ffffff !important;
        color: #00295e !important;
        box-shadow: 0 4px 10px rgba(0, 41, 94, 0.25) !important;
    }

    .btn-anim1:active { transform: scale(0.97); }

    .btn-anim2 {
        width: 100%;
        height: 48px;
        margin-top: 8px !important;
        border-radius: 12px !important;
        background-color: #f6f6fa !important;
        color: #04004f !important;
        font-weight: bold !important;
        font-size: 15px !important;
        border: 1px solid #c2c1c1 !important;
        text-decoration: none !important;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.18s ease, background 0.18s ease, color 0.18s ease, box-shadow 0.18s ease !important;
    }

    .btn-anim2:hover {
        transform: translateY(-3px);
        background: #00295e !important;
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(0, 41, 94, 0.25) !important;
    }

    .btn-anim2:active { transform: scale(0.97); }

    /* แอนิเมชันตัวอักษรหัวเรื่อง */
    @keyframes letterWave {
        0% { opacity: 0; transform: translateY(-12px) scale(0.85); }
        60% { opacity: 1; transform: translateY(3px) scale(1.05); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }

    .title-letter {
        display: inline-block;
        animation: letterWave 0.4s cubic-bezier(0.25, 0.8, 0.25, 1) backwards;
        color: #000843;
    }

    .forgot-link {
        display: inline-block;
        margin-top: 6px;
        color: #00295e !important;
        font-size: 13px;
        font-weight: bold;
        text-decoration: none;
    }
    .forgot-link:hover { text-decoration: underline; }

    /* 5. ปรับขนาดอัตโนมัติบนหน้าจอมือถือ (แก้หัวข้อล้นบรรทัด) */
    @media (max-width: 480px) {
        .login-card {
            padding: 36px 20px !important;
        }
        .login-card h4 {
            font-size: 19px !important;
            letter-spacing: 0.5px !important;
            margin-bottom: 20px !important;
        }
        .login-card .btn-group .btn {
            font-size: 13px !important;
            padding: 9px 4px !important;
        }
    }
    
</style>

</head>
    <body>
<div class="container">
    <div class="card login-card">
        <div class="text-center">
            <h4>HOMEWORK TRACKER</h4>
        </div>
        <?= $msg ?? '' ?>

        <!-- ปุ่มสลับโหมด -->
        <div class="btn-group">
            <button type="button" id="btnTabStudent" onclick="switchLoginTab('student')" 
            class="btn <?= ($tab ?? 'student') == 'student' ? 'btn-solid' : 'btn-outline' ?>">สำหรับนักศึกษา</button>
            <button type="button" id="btnTabTeacher" onclick="switchLoginTab('teacher')" 
            class="btn <?= ($tab ?? '') == 'teacher' ? 'btn-solid' : 'btn-outline' ?>">สำหรับครูผู้สอน</button>
        </div>

        <!-- ฟอร์มนักศึกษา -->
        <div id="formBoxStudent" style="display: <?= ($tab ?? 'student') == 'student' ? 'block' : 'none' ?>;">
            <form method="POST">
                <div class="mb-3">
                    <input type="text" name="student_id" class="form-control" placeholder="กรอกรหัสนักศึกษา" required>
                </div>
                <div class="mb-3">
                    <input type="text" name="fullname" class="form-control" placeholder="ชื่อ-สกุล" required>
                </div>
                <button type="submit" name="login_student" class="btn-anim1 mt-2">เข้าสู่ระบบ</button>
            </form>
        </div>

        <!-- ฟอร์มครูผู้สอน -->
        <div id="formBoxTeacher" style="display: <?= ($tab ?? '') == 'teacher' ? 'block' : 'none' ?>;">
            <form method="POST">
                <div class="mb-3">
                    <input type="text" name="username" class="form-control" placeholder="กรอกชื่อผู้ใช้" required>
                </div>
                <div class="mb-3" style="position: relative;">
                    <input type="password" name="password" id="passwordInput" class="form-control" placeholder="รหัสผ่าน" required style="padding-right: 42px;">
                    <button type="button" onclick="togglePassword('passwordInput', this)" 
                          style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 18px; color: #64748b; padding: 0;"
                          title="แสดง/ซ่อนรหัสผ่าน">👁️</button>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 14px;">
                    <button type="submit" name="login_teacher" class="btn-anim1" style="flex: 1;">เข้าสู่ระบบ</button>
                    <a href="register_teacher.php" class="btn-anim2" style="flex: 1;">สมัครสมาชิก</a>
                </div>
            </form>
            <div class="text-center mt-3">
                <a href="forgot_password.php" class="forgot-link">ลืมรหัสผ่าน?</a>
            </div>
        </div>
    </div>
</div>

<script>
// แอนิเมชันตัวอักษรหัวเรื่องวิ่งเรียงตัว
function animateTitleLetters() {
    const titleEl = document.querySelector('.login-card h4');
    if (!titleEl) return;
    
    if (!titleEl.dataset.originalText) {
        titleEl.dataset.originalText = titleEl.textContent.trim();
    }
    
    const text = titleEl.dataset.originalText;
    titleEl.innerHTML = '';
    
    text.split('').forEach((char, index) => {
        const span = document.createElement('span');
        span.className = 'title-letter';
        span.textContent = (char === ' ') ? '\u00A0' : char;
        span.style.animationDelay = (index * 0.03) + 's';
        titleEl.appendChild(span);
    });
}

// สลับโหมดนักศึกษา / ครูผู้สอน
function switchLoginTab(tab) {
    const btnStu = document.getElementById('btnTabStudent');
    const btnTea = document.getElementById('btnTabTeacher');
    const boxStu = document.getElementById('formBoxStudent');
    const boxTea = document.getElementById('formBoxTeacher');

    if (tab === 'student') {
        boxStu.style.display = 'block';
        boxTea.style.display = 'none';
        btnStu.className = 'btn btn-solid';
        btnTea.className = 'btn btn-outline';
        btnStu.style.animation = 'none';
        btnStu.offsetHeight;
        btnStu.style.animation = '';
    } else {
        boxStu.style.display = 'none';
        boxTea.style.display = 'block';
        btnTea.className = 'btn btn-solid';
        btnStu.className = 'btn btn-outline';
        btnTea.style.animation = 'none';
        btnTea.offsetHeight;
        btnTea.style.animation = '';
    }
    animateTitleLetters();
}

// แสดง / ซ่อนรหัสผ่าน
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

document.addEventListener('DOMContentLoaded', function() {
    animateTitleLetters();
    document.querySelectorAll('.login-card form').forEach(form => {
        form.addEventListener('submit', function() {
            const btn = this.querySelector('button[type="submit"]');
            if (btn) {
                btn.innerHTML = '⏳ กำลังเข้าสู่ระบบ...';
                btn.style.opacity = '0.8';
                btn.style.pointerEvents = 'none';
            }
        });
    });
});
</script>
</body>
</html>

