<?php
include("config.php");
if(isset($_POST['submit'])){
    $title = trim($_POST['title'] ?? '');
    $img = $_FILES['img']['name'] ?? '';
    $date_time = trim($_POST['date_time'] ?? '');
    $detail = trim($_POST['detail'] ?? '');

    move_uploaded_file($_FILES['img']['tmp_name'], "image/" . $img);
        $stmt = $conn->prepare("INSERT INTO promotion(title, img, date_time, detail, date)
                              VALUES(?, ?, ?, ?, NOW())");
        $stmt->execute([$title, $img, $date_time, $detail]);

            echo "<script>alert('บันทึกข้อมูลการเพิ่มโปรโมชั่นสำเร็จ กรุณาตรวจสอบข้อมูลอีกครั้งเพื่อความถูกต้อง');
            window.location='table_promotion.php';
            </script>";
            exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เพิ่มโปรโมชั่นใหม่</title>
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
        .input-detail {
            padding-bottom: 55px;
        }
    </style>
</head>
<body>
    
        <div class="card rounded-6 p-4 mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="fw-bold" style="font-size: 30px">+ โปรโมชั่นใหม่</div>
            </div>
            <hr>

            <form method="POST" enctype="multipart/form-data">

            <div class="gap-3 mb-4">
                <div class="flex-fill">
                    <label for="title"></label>
                    <input type="text" name="title" class="form-control" placeholder="โปรโมชั่น" required>
                </div>

                <div class="flex-fill">
                    <label for="date_time"></label>
                    <input type="text" name="date_time" class="form-control" placeholder="ระยะเวลาโปรโมชั่น" required>
                </div>

                <div class="flex-fill">
                    <label for="img"></label>
                    <input type="file" name="img" class="form-control" placeholder="รูปภาพ" required>
                </div>

                <div class="flex-fill">
                    <label for="detail"></label>
                    <input type="text" name="detail" class="form-control input-detail" placeholder="รายละเอียดปัญหา" required>
                </div>

            </div>
            <button type="submit" name="submit" class="btn-solid btn-anim1 theme-primary">ยืนยัน</button>
            <button type="reset" class="btn-solid btn-anim2 theme-danger">ล้าง</button>
            <a href="table_promotion.php" class="btn-solid btn-anim3 theme-secondary">ยกเลิก</a>
            </form>
        </div>
    
</body>
</html>
