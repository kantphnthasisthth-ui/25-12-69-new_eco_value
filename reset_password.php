<?php
session_start();
include("config.php");
if(isset($_POST['reset_password'])){
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $new_pass = trim($_POST['new_password'] ?? '');

    $stmt = $conn->prepare("SELECT * FROM user WHERE username = :u AND email = :e");
    $stmt->execute([
        ':u' => $username,
        ':e' => $email
    ]);
    $row = $stmt->fetch();

    if($row){
        $stmt_update = $conn->prepare("UPDATE user SET password = :p WHERE id = :id");
        $stmt_update->execute([
            ':p' => $new_pass,
            ':id' => $row['id']
        ]);

        if($row['role'] === 'admin'){
            echo "<script>alert('รีเซ็ทรหัสผ่านสำเร็จ กรุณาเข้าสู่ระบบอีกครั้ง');
            window.location='login_admin.php';
            </script>";
        }
        elseif($row['role'] === 'superuser' || $row['role'] === 'user'){
            echo "<script>alert('รีเซ็ทรหัสผ่านสำเร็จ กรุณาเข้าสู่ระบบอีกครั้ง');
            window.location='login_user.php';
            </script>";
        }
        exit();
    }
    else{
        echo "<script>alert('ไม่พบชื่อผู้ใช้ของคุณในระบบ กรุณาลองใหม่อีกครั้ง');
            window.history.back();
            </script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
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
            max-width: 380px;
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
            font-size: 12px;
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
            font-size: 35px;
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
            width: 80px;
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
            width: 80px;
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
            <h2>RESET PASSWORD</h2>
    </div>

    <form action="" method="POST">
        <label for="username"></label>
        <input type="text" name="username" class="form-control" placeholder="ชื่อผู้ใช้ Username" required>

        <label for="email"></label>
        <input type="text" name="username" class="form-control" placeholder="ที่อยู่ Email" required>
        
        <label for="new_password"></label>
        <input type="password" name="new_password" class="form-control" placeholder="รหัสผ่านใหม่ New password" 
        pattern="(?=.*[A-Za-z])(?=.*\d)(?=.*[\W_]).{8,}" title="รหัสผ่านต้องไม่ต่ำกว่า 8 ตัวอักษร A-Z a-z 0-9 เเละอักขระพิเศษ" required>

        <div class="mb-3">
            <button type="submit" name="reset_password" class="btn-solid btn-anim1">ยืนยัน</button>
            <button type="reset" name="reset" class="btn-solid btn-anim2">ยกเลิก</button>
        </div>
    </form>
        
    </div>
    
</body>
</html>
