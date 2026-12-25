<?php
session_start();
include("config.php");
$id = $_GET['id'] ?? 0;

if(isset($_POST['edit_promo'])){
    $title = trim($_POST['title'] ?? '');
    $detail = trim($_POST['detail'] ?? '');
    $date_time = trim($_POST['date_time'] ?? '');
    $img = $_FILES['img']['name'] ?? '';

    if($img != ''){
        move_uploaded_file($_FILES['img']['tmp_name'], "image/" . $img);
        $stmt = $conn->prepare("UPDATE promotion SET title = ?, detail = ?, date_time = ?, img = ?, date = NOW() WHERE id = ?");
        $stmt->execute([$title, $detail, $date_time, $img, $id]);
    }
    else{
        $stmt = $conn->prepare("UPDATE promotion SET title = ?, detail = ?, date_time = ?, date = NOW() WHERE id = ?");
        $stmt->execute([$title, $detail, $date_time, $id]);
    }
    echo "<script>alert('บันทึกข้อมูลการแก้ไขโปรโมชั่นสำเร็จ');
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
    <title>แก้ไขโปรโมชั่น</title>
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

            <?php
            $sql = "SELECT * FROM promotion WHERE id='".$_GET['id']."'";
            $res = $conn->query($sql);
            $arr = $res->fetch();
            ?>
            <form method="POST" enctype="multipart/form-data">

            <div class="gap-3 mb-4">
                <div class="flex-fill">
                    <label for="id"></label>
                    <input type="text" name="id" class="form-control" placeholder="ID" value="<?php echo $arr['id'];?>">
                </div>

                <div class="flex-fill">
                    <label for="title"></label>
                    <input type="text" name="title" class="form-control" placeholder="โปรโมชั่น" value="<?php echo $arr['title'];?>" required>
                </div>

                <div class="flex-fill">
                    <label for="date_time"></label>
                    <input type="text" name="date_time" class="form-control" placeholder="ระยะเวลาโปรโมชั่น" value="<?php echo $arr['date_time'];?>" required>
                </div>

                <div class="flex-fill">
                    <label for="img"></label>
                    <input type="file" name="img" class="form-control" placeholder="รูปภาพ" value="<?php echo $arr['img'];?>" required>
                </div>

                <div class="flex-fill">
                    <label for="detail"></label>
                    <input type="text" name="detail" class="form-control input-detail" placeholder="รายละเอียดปัญหา" value="<?php echo $arr['detail'];?>" required>
                </div>

            </div>
            <button type="submit" name="edit_promo" class="btn-solid btn-anim1 theme-primary">ยืนยัน</button>
            <button type="reset" class="btn-solid btn-anim2 theme-danger">ล้าง</button>
            <a href="table_promotion.php" class="btn-solid btn-anim3 theme-secondary">ยกเลิก</a>
            </form>
        </div>
    
</body>
</html>
