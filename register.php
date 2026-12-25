<?php
include("config.php");
if(isset($_POST['submit'])){
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if($password !== $confirm_password){
        echo "<script>alert('รหัสผ่านไม่ตรงกัน กรุณากรอกรหัสผ่านอีกครั้ง');
        window.history.back();
        </script>";
        exit();
    }

    $chk_user = $conn->prepare("SELECT * FROM user WHERE username = ?");
    $chk_user->execute([$username]);

    $chk_submit = $conn->prepare("SELECT * FROM submit_user WHERE username = ?");
    $chk_submit->execute([$username]);

    if($chk_user->fetch() || $chk_submit->fetch()){
        echo "<script>alert('ชื่อนี้มีผู้ใช้เเล้ว กรุณาลองใหม่อีกครั้ง');
            window.history.back();
            </script>";
            exit();
    }

        $stmt = $conn->prepare("INSERT INTO submit_user(username, password, fullname, email, phone, date)
                              VALUES(?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$username, $password, $fullname, $email, $phone]);

            echo "<script>alert('บันทึกข้อมูลการสมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ');
            window.location='login_user.php';
            </script>";
            exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REGISTER</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        *{
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: sans-serif;
        }
        body {
            justify-content: center;
            align-items: center;
            display: flex;
            min-height: 90vh;
            background-image: url('image/img31.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
        .login-card{
            background: #ebf1f8;
            padding: 25px;
            border-radius: 18px;
            width: 100%;
            max-width: 520px;
            text-align: center;
            box-shadow: 4px 8px 16px rgb(51, 81, 148, 0.55),
            -4px -8px 16px rgb(255, 255, 255, 0.75);
            border: 1 #000;
        }
        .form-control {
            background: #f6f9fd;
            padding-left: 4px;
            font-size: 14px;
            font-weight: normal;
            margin-bottom: 5px;
        }
        .options {
            justify-content: space-between;
            display: flex;
        }
        .options a, .footer a {
            color: #00295e;
            font-size: 16px;
            text-decoration: none;
            font-weight: bold;
            margin-top: 8px;
        }
        .options label {
            margin-top: 8px;
        }
        .header h2 {
            color: #00295e;
            font-weight: bold;
            font-size: 45px;
            margin-bottom: 5px;
        }
        .header p {
            color: #222222;
            font-weight: normal;
            font-size: 14px;
        }
        .btn-anim1 {
            transition: transform 0.18s ease;
            background: #00295e;
            box-shadow: 0.18s ease;
            color: #ffffff;
            width: 100px;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-anim1:hover{
            transform: translateY(-4px);
            background: #ffffff;
            color: #00295e;
            box-shadow: 0 2px 4px #044997;
        }
        .btn-anim1:active{
            transform: scale(0.97);
            background: #ffffff;
            color: #00295e;
            box-shadow: 0 2px 4px #044997;
        }
        .btn-anim2 {
            transition: transform 0.18s ease;
            background: #ffffff;
            box-shadow: 0.18s ease;
            color: #00295e;
            width: 100px;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-anim2:hover{
            transform: translateY(-4px);
            background: #ffffff;
            color: #00295e;
            box-shadow: 0 2px 4px #044997;
        }
        .btn-anim2:active{
            transform: scale(0.97);
            background: #ffffff;
            color: #00295e;
            box-shadow: 0 2px 4px #044997;
        }
        .footer{
            text-decoration: none;
            font-size: 14px;
            font-weight: normal;
            margin-top: 8px;
        }

    </style>
</head>
<body>
    <div class="login-card">
        <div class="header">
            <h2>REGISTER</h2>
            <p>สมัครสมาชิกเเละเข้าสู่ระบบ เพื่อรับสทธิพิเศษก่อนใคร</p>
    </div>

    <form action="" method="POST">
        <label for="username"></label>
        <input type="text" name="username" class="form-control" placeholder="ชื่อผู้ใช้ Username" required>
        
        <label for="password"></label>
        <input type="password" name="password" class="form-control" placeholder="สร้างรหัสผ่าน Password" 
        pattern="(?=.*[A-Za-z])(?=.*\d)(?=.*[\W_]).{8,}" title="รหัสผ่านต้องไม่ต่ำกว่า 8 ตัวอักษร A-Z a-z 0-9 เเละอักขระพิเศษ" required>

        <label for="confirm_password"></label>
        <input type="password" name="password" class="form-control" placeholder="ยืนยันรหัสผ่าน" required>

        <label for="fullname"></label>
        <input type="text" name="fullname" class="form-control" placeholder="ชื่อ-นามสกุล Fullname" required>

        <label for="email"></label>
        <input type="text" name="email" class="form-control" placeholder="ที่อยู่ Email" required>

        <label for="phone"></label>
        <input type="text" name="phone" class="form-control" placeholder="ที่อยู่ Email" required>

        <div class="options">
            <label><input type="checkbox" name="remember"></label>
            <a href="login_user.php">←ย้อนกลับ</a>
        </div>

        <div class="mb-3">
            <button type="submit" name="submit" class="btn-solid btn-anim1">ยืนยัน</button>
            <button type="reset" name="reset" class="btn-solid btn-anim2">ยกเลิก</button>
        </div>
    </form>
        
    </div>
    
</body>
</html>
