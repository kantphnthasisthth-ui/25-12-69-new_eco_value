<?php
session_start();
include("config.php");
$id = $_GET['id'] ?? 0;
if(isset($_POST['edit_user'])){
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $point = trim($_POST['point'] ?? '');

    if($password !== $confirm_password){
        echo "<script>alert('รหัสผ่านไม่ตรงกัน กรุณากรอกรหัสผ่านอีกครั้ง');
        window.history.back();
        </script>";
        exit();
    }

    $chk_user = $conn->prepare("SELECT * FROM user WHERE username = ? AND id != ?");
    $chk_user->execute([$username, $id]);

    $chk_submit = $conn->prepare("SELECT * FROM submit_user WHERE username = ?");
    $chk_submit->execute([$username]);

    if($chk_user->fetch() || $chk_submit->fetch()){
        echo "<script>alert('ชื่อนี้มีผู้ใช้เเล้ว กรุณาลองใหม่อีกครั้ง');
            window.history.back();
            </script>";
            exit();
    }

        $stmt = $conn->prepare("UPDATE user SET username = ?, password = ?, fullname = ?, email = ?, phone = ?, point = ?, date = NOW() WHERE id = ?");
        $stmt->execute([$username, $password, $fullname, $email, $phone, $point, $id]);

            echo "<script>alert('บันทึกข้อมูลการแก้ไขข้อมูลสมาชิกสำเร็จ กรุณาตรวจสอบข้อมูลอีกครั้งความถูกต้อง');
            window.location='table_user.php';
            </script>";
            exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขข้อมูลสมาชิก</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        .icon-box{
            height: 40px;
            width: 40px;
            font-size: 25px;
            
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
            box-shadow: 0.18s ease;
            width: 100px;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-anim2:hover{
            transform: translateY(-4px);
            background: #ffffff;
            color: #272727;
            box-shadow: 0 2px 4px #bd0303;
        }
        .btn-anim2:active{
            transform: scale(0.97);
            background: #ffffff;
            color: #000000;
            box-shadow: 0 2px 4px #b90202;
        }
        .btn-anim3 {
            transition: transform 0.18s ease;
            box-shadow: 0.18s ease;
            width: 100px;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-anim3:hover{
            transform: translateY(-4px);
            background: #ffffff;
            color: #00295e;
            box-shadow: 0 2px 4px #044997;
        }
        .btn-anim3:active{
            transform: scale(0.97);
            background: #ffffff;
            color: #00295e;
            box-shadow: 0 2px 4px #044997;
        }
        .card{
            border: 1px solid white;
            box-shadow: 0 5px 15px #c9c9c9;
        }
    </style>
</head>
<body>
    
        <div class="card rounded-6 p-4 mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex icon-box justify-content-center align-items-center text-decoration-none rounded-4" 
                style="background: #77afe7;">➕</div>
                <div class="fw-bold">เพิ่มสมาชิกใหม่</div>
            </div>
            <hr>
            <?php
            $sql = "SELECT * FROM user WHERE id='".$_GET['id']."'";
            $res = $conn->query($sql);
            $arr = $res->fetch();
            ?>

            <form method="POST">

            <div class="gap-3 mb-4">
                <div class="flex-fill">
                    <label for="id"></label>
                    <input type="text" name="id" class="form-control" placeholder="ID" vlaue="<?php echo $arr['id'];?>">
                </div>

                <div class="flex-fill">
                    <label for="username"></label>
                    <input type="text" name="username" class="form-control" placeholder="ชื่อผู้ใช้ Username" vlaue="<?php echo $arr['username'];?>" required>
                </div>

                <div class="flex-fill">
                    <label for="password"></label>
                    <input type="password" name="password" class="form-control" placeholder="สร้างรหัสผ่าน Password" 
                    pattern="(?=.*[A-Za-z])(?=.*\d)(?=.*[\W_]).{8,}" title="รหัสผ่านต้องไม่ต่ำกว่า 8 ตัวอักษร A-Z a-z 0-9 เเละอักขระพิเศษ" vlaue="<?php echo $arr['password'];?>" required>
                </div>

                <div class="flex-fill">
                    <label for="confirm_password"></label>
                    <input type="password" name="password" class="form-control" placeholder="ยืนยันรหัสผ่าน" vlaue="<?php echo $arr['password'];?>" required>
                </div>

                <div class="flex-fill">
                    <label for="fullname"></label>
                    <input type="text" name="fullname" class="form-control" placeholder="ชื่อ-นามสกุล Fullname" vlaue="<?php echo $arr['fullname'];?>" required>
                </div>

                <div class="flex-fill">
                    <label for="email"></label>
                    <input type="text" name="email" class="form-control" placeholder="ที่อยู่ Email" vlaue="<?php echo $arr['email'];?>" required>
                </div>

                <div class="flex-fill">
                    <label for="phone"></label>
                    <input type="text" name="phone" class="form-control" placeholder="เบอร์โทรศัพท์" vlaue="<?php echo $arr['phone'];?>" required>
                </div>

                <div class="flex-fill">
                    <label for="point"></label>
                    <input type="text" name="point" class="form-control" placeholder="เเต้ม" vlaue="<?php echo $arr['point'];?>" required>
                </div>

            </div>
            <button type="submit" name="edit_user" class="btn-solid btn-anim1 theme-primary">ยืนยัน</button>
            <button type="reset" class="btn-solid btn-anim2 theme-danger">ล้าง</button>
            <a href="table_user.php" class="btn-solid btn-anim3 theme-secondary">ยกเลิก</a>
            </form>
        </div>
    
</body>
</html>
