#logout#
<?php
session_start();
$role = $_SESSION['role'] ?? '';
session_unset();
session_destroy();
if($role === 'admin'){
    header("Location:login_admin.php");
}
elseif($role === 'superuser' || $role === 'user'){
    header("Location:login_user.php");
}
exit();
?>
#login_user#
<?php
session_start();
include("config.php");
if(isset($_POST['login'])){
    if(!empty($_POST['username']) && !empty($_POST['password'])){
        $stmt = $conn->prepare("SELECT * FROM user WHERE username = :un AND password = :pa AND role IN ('superuser', 'user')");
        $stmt->execute([
            ':un' => trim($_POST['username']),
            ':pa' => trim($_POST['password'])
        ]);
        $row = $stmt->fetch();

        if($row){
            if($row['status'] == 'on'){
                $_SESSION['id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['status'] = 'on';

                if($row['role'] === 'superuser'){
                    header("Location:index_superuser.php");
                }
                else{
                    header("Location:index_user.php");
                }
                exit();
            }
            else{
                echo "<script>alert('บัญชีผู้ใช้ของคุณถูกระงับการใช้งาน กรุณาลองใหม่อีกครั้ง');
                window.location='login_user.php';
                </script>";
                exit();
            }
        }
    }
    echo "<script>alert('ไม่พบบัญชีผู้ใช้ในระบบ หรือชื่อผู้ใช้เเละรหัสผ่านไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง');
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
    <title>LOGIN USER</title>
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
            max-width: 350px;
            text-align: center;
            box-shadow: 4px 8px 16px rgb(53, 92, 177, 0.55),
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
            font-size: 40px;
        }
        .header p {
            color: #222222;
            font-weight: normal;
            font-size: 14px;
        }
        .btn-anim {
            transition: transform 0.18s ease;
            background: #00295e;
            box-shadow: 0.18s ease;
            color: #ffffff;
            font-size: 16px;
            font-weight: bold;
            width: 100%;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-anim:hover{
            transform: translateY(-4px);
            background: #ffffff;
            color: #00295e;
            box-shadow: 0 2px 4px #044997;
        }
        .btn-anim:active{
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
            <h2>WELCOME</h2>
            <p>Sigin to continue your journey</p>
    </div>

    <form action="" method="POST">
        <label for="username"></label>
        <input type="text" name="username" class="form-control" placeholder="กรอกชื่อผู้ใช้ Username" required>
        
        <label for="password"></label>
        <input type="password" name="password" class="form-control" placeholder="กรอกรหัสผ่าน Password" required>

        <div class="options">
            <label><input type="checkbox" name="remember"></label>
            <a href="reset_password.php">Forgot Password?</a>
        </div>

        <button type="submit" name="login" class="btn-solid btn-anim">Sign In</button>
    </form>
        
        <div class="footer">
            Don't have an account? <a href="register.php">Sign up</a>
        </div>
    </div>
    
</body>
</html>

#login_admin#

<?php
session_start();
include("config.php");
if(isset($_POST['login_admin'])){
    if(!empty($_POST['username']) && !empty($_POST['password'])){
        $stmt = $conn->prepare("SELECT * FROM user WHERE username = :u AND password = :p AND role = 'admin'");
        $stmt->execute([
            ':u' => trim($_POST['username']),
            ':p' => trim($_POST['password'])
        ]);
        $row = $stmt->fetch();

        if($row){
            if($row['status'] == 'on'){
                $_SESSION['id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = 'admin';
                $_SESSION['status'] = 'on';
                header("Location:index_admin.php");
                exit();
            }
            else{
                echo "<script>alert('บัญชีผู้ใช้ของคุณถูกระงับการใช้งาน กรุณาลองใหม่อีกครั้ง');
                window.location='login_admin.php';
                </script>";
                exit();
            }
        }
    }
    echo "<script>alert('ไม่พบบัญชีผู้ใช้ในระบบ หรือชื่อผู้ใช้เเละรหัสผ่านไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง');
    window.location='login_admin.php';
    </script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LOGIN ADMIN</title>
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
            max-width: 350px;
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
            font-size: 33px;
        }
        .header p {
            color: #222222;
            font-weight: normal;
            font-size: 14px;
        }
        .btn-anim {
            transition: transform 0.18s ease;
            background: #00295e;
            box-shadow: 0.18s ease;
            color: #ffffff;
            font-size: 16px;
            font-weight: bold;
            width: 100%;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-anim:hover{
            transform: translateY(-4px);
            background: #ffffff;
            color: #00295e;
            box-shadow: 0 2px 4px #044997;
        }
        .btn-anim:active{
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
            <h2>WELCOME BACK</h2>
    </div>

    <form action="" method="POST">
        <label for="username"></label>
        <input type="text" name="username" class="form-control" placeholder="กรอกชื่อผู้ใช้ Username" required>
        
        <label for="password"></label>
        <input type="password" name="password" class="form-control" placeholder="กรอกรหัสผ่าน Password" required>

        <div class="options">
            <label><input type="checkbox" name="remember"></label>
            <a href="reset_password.php">Forgot Password?</a>
        </div>

        <button type="submit" name="login_admin" class="btn-solid btn-anim">Sign In</button>
    </form>
        
    </div>
    
</body>
</html>
