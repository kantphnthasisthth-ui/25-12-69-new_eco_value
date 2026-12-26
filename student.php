require 'db.php';
require_once 'line_helper.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php"); exit;
}
$student_id = $_SESSION['student_id'];
$msg = '';

// ส่งงาน หรือ อัปเดตลิงก์งาน (แจ้งเตือนเข้า LINE ครูเฉพาะครั้งแรกที่ส่งเท่านั้น เพื่อประหยัดโควต้า)
if (isset($_POST['submit_work'])) {
    $assign_id = (int)$_POST['assignment_id'];
    $link = trim($_POST['worrk_link']);

    // เช็คว่าเคยส่งงานนี้หรือยัง
    $check = $pdo->prepare("SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?");
    $check->execute([$assign_id, $student_id]);
    $exist = $check->fetch();

    if ($exist) {
        // กรณีอัปเดตงานส่งซ้ำ -> บันทึกข้อมูลใหม่ แต่ไม่ส่งข้อความ LINE กวนครูซ้ำ
        $stmt = $pdo->prepare("UPDATE submissions SET worrk_link = ?, submitted_at = NOW(), status = 'submitted' WHERE id = ?");
        $stmt->execute([$link, $exist['id']]);
        $msg = "<div class='alert alert-info'>อัปเดตลิงก์ส่งงานเรียบร้อย!</div>";
    } else {
        // กรณีส่งงานครั้งแรก -> บันทึกข้อมูล + ยิงแจ้งเตือนเข้า LINE ครูผู้สอน 1 ครั้ง
        $stmt = $pdo->prepare("INSERT INTO submissions (assignment_id, student_id, worrk_link, status, submitted_at) VALUES (?, ?, ?, 'submitted', NOW())");
        $stmt->execute([$assign_id, $student_id, $link]);
        $msg = "<div class='alert alert-success'>ส่งงานสำเร็จเรียบร้อย!</div>";

        $stmt_tea = $pdo->prepare("
            SELECT t.line_user_id, a.title, s.subject_name, s.class_group 
            FROM assignments a 
            JOIN subjects s ON a.subject_id = s.id 
            JOIN teachers t ON s.teacher_id = t.id 
            WHERE a.id = ? LIMIT 1
        ");
        $stmt_tea->execute([$assign_id]);
        $info = $stmt_tea->fetch();

        if ($info && !empty($info['line_user_id'])) {
            $stu_name = $_SESSION['fullname'] ?? $student_id;
            $site_url = "https://" . "homework-sangkha." . "infinityfree.me";
            $msg_tea = "📥 มีนักศึกษาส่งงานใหม่เข้ามา!\n"
                     . "ชื่อ: " . $stu_name . "\n"
                     . "ห้อง: " . ($info['class_group'] ?? '-') . "\n"
                     . "วิชา: " . $info['subject_name'] . "\n"
                     . "หัวข้องาน: " . $info['title'] . "\n"
                     . "ตรวจงานได้ที่: " . $site_url;
            sendLinePush($info['line_user_id'], $msg_tea);
        }
    }
}

// ดึงเฉพาะรายวิชาที่ตรงกับครูผู้สอนและกลุ่มเรียนของนักศึกษาคนนี้
$stmt_sub = $pdo->prepare("
    SELECT DISTINCT s.*, t.teacher_name 
    FROM subjects s 
    JOIN teachers t ON s.teacher_id = t.id 
    JOIN students st ON st.teacher_id = s.teacher_id AND st.class_group = s.class_group 
    WHERE st.student_id = ? 
    ORDER BY s.id DESC
");
$stmt_sub->execute([$student_id]);
$subjects = $stmt_sub->fetchAll();

// 1. งานที่ครูสั่งใหม่ (เฉพาะวิชาในกลุ่มเรียนของนักศึกษาคนนี้ และยังไม่ส่ง)
$stmt_todo = $pdo->prepare("
    SELECT DISTINCT a.id, a.title, a.due_date, s.id AS sub_id, s.subject_code
    FROM assignments a
    JOIN subjects s ON a.subject_id = s.id
    JOIN students st ON st.teacher_id = s.teacher_id AND st.class_group = s.class_group
    LEFT JOIN submissions sb ON a.id = sb.assignment_id AND sb.student_id = ?
    WHERE st.student_id = ? AND sb.id IS NULL
    ORDER BY a.due_date ASC
");
$stmt_todo->execute([$student_id, $student_id]);
$todo_list = $stmt_todo->fetchAll();

// 2. งานที่ครูตรวจให้คะแนนแล้ว
$stmt_graded = $pdo->prepare("
    SELECT a.title, sb.score, sb.worrk_link, a.max_score, s.id AS sub_id, s.subject_code
    FROM submissions sb
    JOIN assignments a ON sb.assignment_id = a.id
    JOIN subjects s ON a.subject_id = s.id
    WHERE sb.student_id = ? AND sb.score IS NOT NULL
    ORDER BY sb.id DESC LIMIT 5
");

$stmt_graded->execute([$student_id]);
$graded_list = $stmt_graded->fetchAll();

$std_noti_count = count($todo_list);

?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบนักศึกษา - <?= htmlspecialchars($_SESSION['fullname']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
   <style>
    body { 
        font-family: 'Prompt', sans-serif; 
        background: #f8f9fa; 
    }

    /* =========================================
       1. เฉพาะหน้าจอมือถือ (<= 768px)
       ========================================= */
    @media (max-width: 768px) {
        body { padding-bottom: 62px !important; }

       /* สีพื้นหลัง Navbar และปุ่ม LINE */
nav.navbar.bg-primary {
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 50%, #1e40af 100%) !important;
    box-shadow: 0 4px 14px rgba(29, 78, 216, 0.25) !important;
}
nav.navbar a[href*="liff.line.me"] {
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%) !important;
    border: none !important;
    box-shadow: 0 3px 10px rgba(22, 163, 74, 0.3) !important;
}

/* ปุ่ม 3 ขีดมาตรฐาน (ล็อกขนาดไม่ให้โดน Bootstrap บีบ) */
.btn-nav-hamburger {
    width: 38px !important;
    height: 38px !important;
    padding: 0 !important;
    border-radius: 8px !important;
    display: inline-flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 4px !important;
    border: 1px solid rgba(255, 255, 255, 0.65) !important;
    background: transparent !important;
}
.btn-nav-hamburger span {
    display: block !important;
    width: 18px !important;
    height: 2px !important;
    background-color: #ffffff !important;
    border-radius: 2px !important;
}
.btn-nav-hamburger:hover {
    background: rgba(255, 255, 255, 0.15) !important;
}

/* กล่องเมนูเลื่อนลง */
.nav-dropdown-box {
    display: none;
    position: absolute;
    right: 0;
    top: calc(100% + 8px);
    background: #ffffff;
    min-width: 200px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
    z-index: 2000;
    overflow: hidden;
    text-align: left;
}
.nav-drop-item {
    display: block;
    padding: 11px 16px;
    font-size: 14px;
    font-weight: 500;
    color: #1e293b;
    text-decoration: none;
    transition: background 0.15s ease;
}
.nav-drop-item:hover {
    background: #f1f5f9;
    color: #1d4ed8;
}
.nav-drop-divider {
    height: 1px;
    background: #e2e8f0;
    margin: 4px 0;
}

/* จัดระเบียบ Navbar บนหน้าจอมือถือ (<= 768px) */
@media (max-width: 768px) {
    nav.navbar {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: space-between !important;
        padding: 10px 12px !important;
        gap: 8px 6px !important;
    }
    nav.navbar > .navbar-brand {
        font-size: clamp(11px, 3.3vw, 13.5px) !important;
        white-space: nowrap !important;
        max-width: calc(100% - 95px) !important;
        margin: 0 !important;
        padding: 0 !important;
        order: 1 !important;
    }
    nav.navbar > div { display: contents !important; }

    /* ปุ่มกระดิ่ง (ขวาบนระดับเดียวกับชื่อ) */
    nav.navbar a[href*="show_noti"] {
        order: 2 !important;
        height: 30px !important;
        padding: 0 9px !important;
        font-size: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 8px !important;
        margin-left: auto !important;
    }
    nav.navbar a[href*="show_noti"] .badge {
        position: absolute !important;
        top: -6px !important;
        right: -5px !important;
        font-size: 10px !important;
        padding: 2px 5px !important;
    }

    /* ปุ่ม 3 ขีด (ขวาสุดระดับเดียวกับชื่อและกระดิ่ง) */
    nav.navbar > div > .position-relative {
        order: 3 !important;
        display: inline-flex !important;
    }
    .btn-nav-hamburger {
        width: 30px !important;
        height: 30px !important;
        gap: 3px !important;
    }
    .btn-nav-hamburger span {
        width: 14px !important;
    }

    /* ปุ่มเชื่อมต่อ LINE (บรรทัดที่ 2 ฝั่งซ้าย) */
    nav.navbar a[href*="liff.line.me"] {
        order: 4 !important;
        height: 30px !important;
        padding: 0 12px !important;
        font-size: 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 8px !important;
    }
}


        /* กล่องแจ้งเตือนบนมือถือ (ขยายขนาดให้อ่านง่ายขึ้นและเป็นระเบียบ) */
        .noti-box .card-header {
            padding: 12px 14px !important;
            font-size: 15.5px !important;
        }
        .noti-box .card-body {
            padding: 14px !important;
        }
        .noti-box h6 {
            font-size: 15px !important;
            margin-bottom: 10px !important;
        }
        .noti-box .list-group-item {
            padding: 12px 14px !important;
            font-size: 14.5px !important;
            line-height: 1.5 !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-start !important;
            gap: 8px !important;
        }
        .noti-box .noti-date {
            display: block;
            font-size: 13px !important;
            color: #64748b !important;
            margin-top: 2px;
        }
        .noti-box .noti-btn-row {
            width: 100%;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
        }
        .noti-box .noti-btn-row .btn,
        .noti-box .noti-btn-row .badge {
            font-size: 13.5px !important;
            padding: 6px 14px !important;
            border-radius: 8px !important;
        }

        /* จัดระเบียบการ์ดและฟอร์มส่งงานบนมือถือ */
        .card-body, .card-header { padding: 12px !important; }
        .row.g-2 > div, form.d-flex {
            width: 100% !important;
            flex-direction: column !important;
            gap: 6px !important;
        }
        .card-body .d-flex.justify-content-between {
            flex-direction: column !important;
            align-items: flex-start !important;
            gap: 6px !important;
        }
        .card-body .badge {
            align-self: flex-start !important;
            white-space: normal !important;
        }
    }
               /* 1. เพิ่มพื้นที่ด้านล่างกันปุ่ม "ออกจากระบบ" บังปุ่ม "ส่งงาน" */
        body { padding-bottom: 90px !important; }

        /* 2. ย่อขนาดส่วน "เลือกรายวิชา" ให้พอดีกับจอมือถือ */
        .card-header {
            font-size: 16px !important;
            padding: 12px 14px !important;
        }
        .list-group-item {
            padding: 11px 14px !important;
            font-size: 14px !important;
        }
        .list-group-item small {
            font-size: 12.5px !important;
        }

        /* 3. ย่อขนาดการ์ดรายการงานและจัดป้ายสถานะให้เป็นระเบียบ */
        .card-body {
            padding: 14px !important;
        }
        .card-body h5 {
            font-size: 17px !important;
        }
        .card-body p {
            font-size: 13.5px !important;
        }
        .task-badges {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 6px !important;
            margin-top: 6px;
        }
        .task-badges .badge {
            font-size: 11.5px !important;
            padding: 5px 9px !important;
            border-radius: 6px !important;
        }

        /* 4. ปรับขนาดปุ่มเลือกไฟล์ ช่องวางลิงก์ และปุ่มส่งงาน */
        .card-body button[onclick*="fileInput"] {
            height: 36px !important;
            font-size: 13px !important;
        }
        .card-body input.form-control {
            height: 38px !important;
            font-size: 13.5px !important;
        }
        .card-body button[name="submit_work"] {
            height: 38px !important;
            font-size: 13.5px !important;
        }


    /* =========================================
       2. เฉพาะหน้าจอคอมพิวเตอร์ (> 768px)
       ========================================= */
    @media (min-width: 769px) {
        .navbar { padding: 16px 28px !important; }
        .navbar-brand { font-size: 22px !important; font-weight: 700 !important; }
        .navbar .btn { font-size: 16px !important; padding: 8px 18px !important; border-radius: 8px !important; }
        .container { max-width: 92% !important; margin-top: 28px !important; }
        .card-header { font-size: 19px !important; font-weight: 700 !important; padding: 16px 20px !important; }
        .list-group-item { padding: 16px 20px !important; font-size: 17px !important; }
        .list-group-item small, .list-group-item .small { font-size: 14.5px !important; }
        .card-body { padding: 24px !important; }
        .card-body h4, .card-body h5, .card-body .fw-bold { font-size: 22px !important; }
        .card-body p, .card-body .text-muted { font-size: 16.5px !important; }
        .card-body .badge { font-size: 14.5px !important; padding: 7px 14px !important; }
        .card-body input.form-control { font-size: 16.5px !important; padding: 12px 16px !important; border-radius: 10px !important; }
        .card-body button[type="submit"], .card-body .btn { font-size: 16.5px !important; padding: 12px 24px !important; border-radius: 10px !important; font-weight: 600 !important; }
    }

    /* =========================================
       3. ธีมสีและการตกแต่งร่วมกัน (ทั้งคอมและมือถือ)
       ========================================= */
    nav.navbar.bg-primary {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 50%, #1e40af 100%) !important;
        box-shadow: 0 4px 14px rgba(29, 78, 216, 0.25) !important;
    }
    nav.navbar a[href*="liff.line.me"] {
        background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%) !important;
        border: none !important;
        box-shadow: 0 3px 10px rgba(22, 163, 74, 0.3) !important;
    }
    .card-header {
        background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%) !important;
        border-bottom: 1px solid #dbeafe !important;
        color: #1e3a8a !important;
    }
    .card-body .badge.bg-secondary,
    .card-body span.badge:first-of-type {
        background-color: #f1f5f9 !important;
        color: #475569 !important;
        border: 1px solid #cbd5e1 !important;
        font-weight: 600 !important;
    }
           /* ย่อขนาดปุ่มและป้ายคะแนนในกล่องแจ้งเตือนให้กะทัดรัด (ใช้ทั้งคอมและมือถือ) */
    .noti-box .noti-btn-row .btn,
    .noti-box .noti-btn-row .badge {
        font-size: 12px !important;
        padding: 4px 10px !important;
        border-radius: 6px !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
    }
         /* 1. ขนาดปุ่มในกล่องแจ้งเตือนบนมือถือ (กะทัดรัด) */
    .noti-box .noti-btn-row .btn,
    .noti-box .noti-btn-row .badge {
        font-size: 12px !important;
        padding: 4px 10px !important;
        border-radius: 6px !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
    }

    /* 2. ขนาดปุ่มในกล่องแจ้งเตือนเฉพาะบนคอมพิวเตอร์ (ใหญ่กว่ามือถือ แต่เล็กกว่ารอบแรก) */
    @media (min-width: 769px) {
        .noti-box .noti-btn-row .btn,
        .noti-box .noti-btn-row .badge {
            font-size: 14px !important;
            padding: 6px 14px !important;
            border-radius: 8px !important;
        }
    }
    /* เปลี่ยนเฉพาะป้าย "กำหนดส่ง" ให้เป็นสีเทาอ่อน (ไม่ทับป้ายสถานะ ยังไม่ส่ง/ส่งแล้ว) */
    .card-body .badge.bg-secondary {
        background-color: #f1f5f9 !important;
        color: #475569 !important;
        border: 1px solid #cbd5e1 !important;
        font-weight: 600 !important;
    }



</style>

</head>
<body>
<nav class="navbar navbar-dark bg-primary px-3 mb-4">
    <span class="navbar-brand fw-bold"><?= htmlspecialchars($_SESSION['fullname']) ?> : <?= htmlspecialchars($student_id) ?></span>
    
    <div class="d-flex align-items-center gap-2">
        <?php $line_url = "https://" . "liff." . "line.me/" . "2012883702-7BcIejiK?role=student&code=" . urlencode($student_id); ?>
        <a href="<?= $line_url ?>" target="_blank" class="btn btn-success btn-sm fw-bold shadow-sm">
            เชื่อมต่อ LINE
        </a>

        <a href="?show_noti=1" class="btn btn-light btn-sm fw-bold position-relative">
            🔔<span class="badge bg-danger ms-1"><?= $std_noti_count ?></span>
        </a>

        <!-- ปุ่มเมนู 3 ขีด (ฝังสไตล์ในตัว ไม่เพี้ยนแน่นอน) -->
        <div style="position: relative; display: inline-block;">
            <button type="button" onclick="toggleNavMenu()" 
                    style="width: 38px; height: 38px; padding: 0; border-radius: 8px; border: 1px solid rgba(255,255,255,0.65); background: transparent; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; cursor: pointer;" 
                    aria-label="เมนู">
                <span style="display: block; width: 18px; height: 2px; background: #ffffff; border-radius: 2px;"></span>
                <span style="display: block; width: 18px; height: 2px; background: #ffffff; border-radius: 2px;"></span>
                <span style="display: block; width: 18px; height: 2px; background: #ffffff; border-radius: 2px;"></span>
            </button>

            <!-- กล่องเมนูเลื่อนลง (ซ่อนไว้เป็นค่าเริ่มต้นด้วย display: none) -->
            <div id="navDropdownMenu" 
                 style="display: none; position: absolute; right: 0; top: calc(100% + 8px); background: #ffffff; min-width: 200px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16); z-index: 2000; overflow: hidden; text-align: left;">
                <a href="dashboard.php" style="display: block; padding: 11px 16px; font-size: 14px; font-weight: 500; color: #1e293b; text-decoration: none; border-bottom: 1px solid #f1f5f9;">
                    สรุปผล Dashboard
                </a>
                <a href="profile.php?tab=info" style="display: block; padding: 11px 16px; font-size: 14px; font-weight: 500; color: #1e293b; text-decoration: none; border-bottom: 1px solid #f1f5f9;">
                    ข้อมูลส่วนตัว
                </a>
                <a href="logout.php" style="display: block; padding: 11px 16px; font-size: 14px; font-weight: 700; color: #dc2626; text-decoration: none;">
                    ออกจากระบบ
                </a>
            </div>
        </div>
    </div>
</nav>

<?php if (isset($_GET['show_noti'])): ?>
<div class="container mb-3">
    <div class="card border-secondary shadow-sm noti-box">
        <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
            <span class="fw-bold">การแจ้งเตือนของคุณ</span>
            <a href="student.php" class="btn btn-sm btn-light">ปิด</a>
        </div>
        <div class="card-body">
            <h6 class="fw-bold text-danger">งานใหม่ / งานค้างที่ยังไม่ส่ง (<?= count($todo_list) ?> งาน)</h6>
            <?php if (empty($todo_list)): ?>
                <p class="small text-success">เยี่ยมมาก! ไม่มีงานค้างส่งครับ</p>
            <?php else: ?>
                <div class="list-group mb-3">
                    <?php foreach ($todo_list as $td): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                [<?= htmlspecialchars($td['subject_code']) ?>] <strong><?= htmlspecialchars($td['title']) ?></strong>
                                <span class="noti-date text-muted small"> (กำหนดส่ง: <?= $td['due_date'] ?>)</span>
                            </div>
                            <div class="noti-btn-row">
                                <a href="?sub_id=<?= $td['sub_id'] ?>" class="btn btn-primary btn-sm fw-bold">ไปส่งงาน</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h6 class="fw-bold text-success">งานที่ครูตรวจคะแนนแล้ว</h6>
            <?php if (empty($graded_list)): ?>
                <p class="small text-muted mb-0">ยังไม่มีงานที่ตรวจแล้ว</p>
            <?php else: ?>
                <div class="list-group">
                    <?php foreach ($graded_list as $gd): ?>
                        <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <a href="?sub_id=<?= $gd['sub_id'] ?>" class="text-decoration-none text-dark flex-grow-1">
                                [<?= htmlspecialchars($gd['subject_code']) ?>] <?= htmlspecialchars($gd['title']) ?>
                            </a>

                            <div class="noti-btn-row d-flex align-items-center gap-2">
                                <?php if (!empty($gd['worrk_link'])): ?>
                                    <a href="<?= htmlspecialchars($gd['worrk_link']) ?>" target="_blank" 
                                       class="btn btn-sm fw-bold text-white" 
                                       style="border: none; border-radius: 8px; padding: 4px 12px; font-size: 12.5px; background: linear-gradient(135deg, #38bdf8 0%, #2563eb 60%, #1d4ed8 100%); box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);">
                                        ดูงานที่ส่งแล้ว
                                    </a>
                                <?php endif; ?>
                                <span class="badge bg-success">ได้ <?= $gd['score'] ?> / <?= $gd['max_score'] ?> คะแนน</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="container">
    <?= $msg ?>

    <div class="row">
        <!-- รายวิชาทั้งหมด -->
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold" style="font-size: 20px;">📖 เลือกรายวิชา</div>
                <div class="list-group list-group-flush">
                    <?php foreach ($subjects as $sub): ?>
                        <a href="?sub_id=<?= $sub['id'] ?>" class="list-group-item list-group-item-action <?= (isset($_GET['sub_id']) && $_GET['sub_id'] == $sub['id']) ? 'active' : '' ?>">
                            <div class="fw-bold"><?= htmlspecialchars($sub['subject_code']) ?> - <?= htmlspecialchars($sub['subject_name']) ?></div>
                            <small class="<?= (isset($_GET['sub_id']) && $_GET['sub_id'] == $sub['id']) ? 'text-light' : 'text-muted' ?>">ผู้สอน: <?= htmlspecialchars($sub['teacher_name']) ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- รายการงานของวิชาที่เลือก -->
        <div class="col-md-8">
            <?php if (isset($_GET['sub_id'])): 
                $sub_id = (int)$_GET['sub_id'];
                
                // ดึงชื่อครูและชื่อวิชาปัจจุบัน เพื่อส่งไปสร้างโฟลเดอร์แยกใน Google Drive อัตโนมัติ
                $cur_teacher_name = "ไม่ระบุชื่อครู";
                $cur_subject_folder = "ไม่ระบุรายวิชา";
                foreach ($subjects as $s_item) {
                    if ($s_item['id'] == $sub_id) {
                        $cur_teacher_name = "ครู " . $s_item['teacher_name'];
                        $cur_subject_folder = $s_item['subject_code'] . " - " . $s_item['subject_name'];
                        break;
                    }
                }

                $sql = "SELECT a.*, sb.worrk_link, sb.score, sb.feadback, sb.submitted_at 
                        FROM assignments a 
                        LEFT JOIN submissions sb ON a.id = sb.assignment_id AND sb.student_id = ?
                        WHERE a.subject_id = ? ORDER BY a.id DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$student_id, $sub_id]);
                $tasks = $stmt->fetchAll();
            ?>
                <?php if (empty($tasks)): ?>
                    <div class="alert alert-light border">วิชานี้ยังไม่มีงานที่สั่งครับ</div>
                <?php endif; ?>

                <?php foreach ($tasks as $t): ?>
                    <div class="card shadow-sm mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($t['title']) ?></h5>
                                    <p class="text-muted small mb-2"><?= nl2br(htmlspecialchars($t['detail'])) ?></p>
                                    <span class="badge bg-secondary">กำหนดส่ง: <?= $t['due_date'] ?></span>
                                    <span class="badge bg-warning text-dark">คะแนนเต็ม: <?= $t['max_score'] ?></span>
                                </div>
                                <div>
                                    <?php if ($t['score'] !== null): ?>
                                        <span class="badge bg-success fs-6">ได้ <?= $t['score'] ?> / <?= $t['max_score'] ?> คะแนน</span>
                                    <?php elseif ($t['worrk_link']): ?>
                                        <span class="badge bg-success">ส่งแล้ว (รอตรวจ)</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">ยังไม่ส่ง</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($t['feadback']): ?>
                                <div class="alert alert-warning py-2 px-3 mt-2 mb-0 small">
                                    <strong>💬 ความคิดเห็นครู:</strong> <?= htmlspecialchars($t['feadback']) ?>
                                </div>
                            <?php endif; ?>
<hr>
<!-- แถบปุ่มเลือกไฟล์ + ปุ่มเปิดดูงานที่ส่งแล้ว (ขนาดเท่ากันเป๊ะและเข้าธีม) -->
<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
    <input type="file" id="fileInput_<?= $t['id'] ?>" accept="image/*,.pdf,.doc,.docx,.ppt,.pptx,.zip" style="display: none;"
           data-teacher="<?= htmlspecialchars($cur_teacher_name, ENT_QUOTES) ?>"
           data-subject="<?= htmlspecialchars($cur_subject_folder, ENT_QUOTES) ?>"
           data-title="<?= htmlspecialchars($t['title'], ENT_QUOTES) ?>"
           onchange="openUploadConfirmModal(this, <?= $t['id'] ?>)">
    <button type="button" onclick="document.getElementById('fileInput_<?= $t['id'] ?>').click()" 
            class="btn btn-sm fw-bold text-white" 
            style="height: 36px !important; padding: 0 14px !important; border: none !important; border-radius: 9px !important; font-size: 13px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 6px !important; background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%) !important; box-shadow: 0 3px 10px rgba(22, 163, 74, 0.25) !important;">
        📁 <?= $t['worrk_link'] ? 'อัปโหลดไฟล์' : 'เลือกไฟล์' ?>
    </button>

    <?php if (!empty($t['worrk_link'])): ?>
        <a href="<?= htmlspecialchars($t['worrk_link']) ?>" target="_blank" 
           class="btn btn-sm fw-bold text-white" 
           style="height: 36px !important; padding: 0 14px !important; border: none !important; border-radius: 9px !important; font-size: 13px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 6px !important; text-decoration: none !important; background: linear-gradient(135deg, #38bdf8 0%, #2563eb 60%, #1d4ed8 100%) !important; box-shadow: 0 3px 10px rgba(37, 99, 235, 0.25) !important;">
            ดูงานที่ส่งแล้ว
        </a>
    <?php endif; ?>
</div>

<!-- ฟอร์มส่งงานแบบวางลิงก์ (เพรียวบาง ช่องยาวขึ้น ปุ่มเล็กลงและไล่เฉดเข้าธีม) -->
<form method="POST" id="submitForm_<?= $t['id'] ?>" class="row g-2 align-items-center">
    <input type="hidden" name="assignment_id" value="<?= $t['id'] ?>">
    <div class="col-md-10">
        <input type="url" name="worrk_link" id="linkInput_<?= $t['id'] ?>" 
               oninput="checkLinkInput(<?= $t['id'] ?>)"
               class="form-control" value="" 
               style="height: 38px !important; font-size: 13.5px !important; border-radius: 9px !important; padding: 0 12px !important;"
               placeholder="วางลิงก์งานที่นี่ (เช่น Canva / YouTube / Google Drive)" required>
    </div>
    <div class="col-md-2">
        <button type="submit" name="submit_work" id="submitBtn_<?= $t['id'] ?>" 
                class="btn w-100 fw-bold" 
                style="height: 38px !important; padding: 0 10px !important; font-size: 13px !important; border-radius: 9px !important; border: none !important; background: linear-gradient(135deg, #cbd5e1 0%, #94a3b8 100%) !important; color: #ffffff !important; opacity: 0.75; cursor: not-allowed;" disabled>
            <?= $t['worrk_link'] ? 'อัปเดตลิงก์' : 'ส่งงาน' ?>
        </button>
    </div>
</form>

                        </div>
                    </div>
                <?php endforeach; ?>
<?php else: ?>
    <div class="alert alert-info shadow-sm p-3 mb-2" style="border-radius: 12px;">
        <div class="fw-bold">กรุณาเลือกรายวิชาเพื่อดูงานและส่งงานครับ</div>
    </div>
    <button type="button" onclick="openGuideModal()" class="btn btn-sm fw-bold text-white" 
            style="border: none; border-radius: 8px; padding: 6px 14px; font-size: 13px; background: linear-gradient(135deg, #38bdf8 0%, #2563eb 60%, #1d4ed8 100%); box-shadow: 0 3px 10px rgba(37, 99, 235, 0.25);">
        💡 คู่มือการใช้งานระบบ
    </button>
<?php endif; ?>
        </div>
    </div>
</div>
<!-- ป๊อปอัปคู่มือการส่งงานและวิธีใช้งานระบบ (ดีไซน์ Clean & Minimal) -->
<div class="modal fade" id="driveGuideModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 20px 40px rgba(15, 23, 42, 0.18);">
            
            <!-- ส่วนหัวเรียบหรู สีน้ำเงินนาวี -->
            <div class="modal-header" style="background: #004db1; color: #ffffff; padding: 16px 22px; border-bottom: none; border-radius: 15px 15px 0 0;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" style="font-size: 17px; letter-spacing: 0.3px;">คู่มือการส่งงานและใช้งานระบบ</h5>
                    <div style="font-size: 12px; color: #cbd5e1; margin-top: 2px;">คำแนะนำสำหรับนักศึกษา</div>
                </div>
                <button type="button" class="btn-close btn-close-white" onclick="closeGuideModal()" aria-label="Close"></button>
            </div>

            <div class="modal-body" style="padding: 22px; font-size: 13.5px; line-height: 1.65; color: #334155; background: #ffffff;">
                
                <!-- หัวข้อที่ 1 -->
                <div class="fw-bold mb-3" style="color: #0f294a; font-size: 14.5px; border-left: 3px solid #1d4ed8; padding-left: 10px;">
                    1. วิธีการส่งงานตามประเภทไฟล์
                </div>
                
                <!-- รายการย่อยแบบสะอาดตา ไม่ใช้แถบสีรุ้ง -->
                <div class="mb-3 pb-3" style="border-bottom: 1px solid #f1f5f9;">
                    <div class="d-flex align-items-start gap-2">
                        <span class="badge rounded-pill" style="background: #eef4fb; color: #0f294a; border: 1px solid #cbd5e1; margin-top: 2px;">1</span>
                        <div>
                            <div class="fw-bold" style="color: #0f172a;">ไฟล์รูปภาพ / PDF / เอกสาร (ไม่เกิน 15 MB)</div>
                            <div style="color: #475569;">กดปุ่ม <strong style="color: #0f294a;">"เลือกไฟล์"</strong> เพื่อเลือกงานจากเครื่อง ระบบจะอัปโหลดเข้าโฟลเดอร์ของรายวิชาและบันทึกส่งงานให้อัตโนมัติ</div>
                        </div>
                    </div>
                </div>

                <div class="mb-3 pb-3" style="border-bottom: 1px solid #f1f5f9;">
                    <div class="d-flex align-items-start gap-2">
                        <span class="badge rounded-pill" style="background: #eef4fb; color: #0f294a; border: 1px solid #cbd5e1; margin-top: 2px;">2</span>
                        <div>
                            <div class="fw-bold" style="color: #0f172a;">งานออกแบบจาก Canva</div>
                            <div style="color: #475569;">กด <strong>แชร์ (Share)</strong> มุมขวาบน &rarr; ตั้งสิทธิ์การเข้าถึงเป็น <strong>"ทุกคนที่มีลิงก์ (Anyone with the link)"</strong> &rarr; คัดลอกลิงก์มาวางในช่องส่งงาน</div>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex align-items-start gap-2">
                        <span class="badge rounded-pill" style="background: #eef4fb; color: #0f294a; border: 1px solid #cbd5e1; margin-top: 2px;">3</span>
                        <div>
                            <div class="fw-bold" style="color: #0f172a;">ไฟล์วิดีโอ หรือไฟล์ขนาดใหญ่</div>
                            <div style="color: #475569;">อัปโหลดลง YouTube (ตั้งค่าเป็น <em>ไม่แสดงรายการ</em>) หรือ Google Drive (เปิดสิทธิ์ <em>ทุกคนที่มีลิงก์</em>) แล้วนำลิงก์มาวางส่ง</div>
                        </div>
                    </div>
                </div>

                <!-- หัวข้อที่ 2 -->
                <div class="fw-bold mb-2" style="color: #0f294a; font-size: 14.5px; border-left: 3px solid #1d4ed8; padding-left: 10px;">
                    2. การแจ้งเตือนและการแก้ไขงาน
                </div>
                
                <div class="p-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; color: #475569;">
                    <div class="mb-2"><strong style="color: #0f172a;">• แจ้งเตือนผ่าน LINE:</strong> กดปุ่ม <em>"เชื่อมต่อ LINE"</em> ด้านบน เพื่อรับการแจ้งเตือนเมื่อมีการสั่งงานใหม่</div>
                    <div class="mb-2"><strong style="color: #0f172a;">• ตรวจสอบงานค้าง:</strong> กดไอคอนรูปกระดิ่งด้านบน เพื่อเช็กรายการงานที่ยังไม่ส่งและผลคะแนน</div>
                    <div><strong style="color: #0f172a;">• ส่งงานแก้ไข:</strong> สามารถอัปโหลดไฟล์ใหม่หรือวางลิงก์ใหม่ทับของเดิมได้ตลอดเวลา</div>
                </div>

            </div>

            <div class="modal-footer" style="border-top: 1px solid #f1f5f9; padding: 14px 22px; background: #ffffff; border-radius: 0 0 15px 15px;">
                <button type="button" class="btn w-100 fw-bold text-white" onclick="closeGuideModal()" 
                        style="background: #0850af; border-radius: 10px; height: 42px; font-size: 14px;">
                    รับทราบและเริ่มใช้งาน
                </button>
            </div>

        </div>
    </div>
</div>

<!-- หน้าต่างป๊อปอัปยืนยันก่อนอัปโหลดไฟล์ส่งงาน -->
<div id="uploadConfirmModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); z-index: 99999; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; width: 100%; max-width: 420px; border-radius: 16px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.25);">
        <div style="background: linear-gradient(135deg, #10b981, #059669); color: #ffffff; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center;">
            <span style="font-weight: 700; font-size: 16px;">ยืนยันการส่งไฟล์งาน</span>
            <button type="button" id="modalCloseX" onclick="closeUploadModal()" style="background: rgba(255,255,255,0.2); border: none; color: #ffffff; width: 30px; height: 30px; border-radius: 50%; font-size: 16px; font-weight: bold; cursor: pointer; display: flex; align-items: center; justify-content: center;">✕</button>
        </div>

        <div style="padding: 18px; text-align: center;">
            <img id="modalPreviewImg" src="" alt="Preview" style="max-width: 100%; max-height: 180px; border-radius: 10px; border: 1px solid #e2e8f0; margin: 0 auto 12px auto; display: none; object-fit: contain;">
            <div id="modalPreviewIcon" style="font-size: 52px; margin-bottom: 8px; display: none;">📄</div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; text-align: left; margin-bottom: 12px;">
                <div style="font-size: 12px; color: #64748b;">ชื่อไฟล์ที่จัดเตรียมสำหรับส่ง:</div>
                <div id="modalFileName" style="font-weight: 700; font-size: 13.5px; color: #0f172a; word-break: break-all; margin-top: 2px;"></div>
                <div id="modalFileSize" style="font-size: 12.5px; color: #059669; font-weight: 600; margin-top: 4px;"></div>
            </div>

            <div id="modalUploadStatus" style="font-size: 13.5px; font-weight: 700; margin-bottom: 12px; display: none;"></div>

            <div style="display: flex; gap: 10px;">
                <button type="button" id="modalCancelBtn" onclick="closeUploadModal()" style="flex: 1; height: 42px; border-radius: 10px; border: 1px solid #cbd5e1; background: #f1f5f9; color: #475569; font-weight: 700; font-size: 14px; cursor: pointer;">
                    ยกเลิก
                </button>
                <button type="button" id="modalConfirmBtn" onclick="executeDriveUpload()" style="flex: 1.4; height: 42px; border-radius: 10px; border: none; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #ffffff; font-weight: 700; font-size: 14px; cursor: pointer; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);">
                    ยืนยันและส่งงาน
                </button>
            </div>
        </div>
    </div>
</div>
<script>
// 1. เปิด-ปิดป๊อปอัปคู่มือ
function openGuideModal() {
    const modalEl = document.getElementById('driveGuideModal');
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.style.backgroundColor = 'rgba(0,0,0,0.5)';
    }
}

function closeGuideModal() {
    const modalEl = document.getElementById('driveGuideModal');
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    } else {
        modalEl.classList.remove('show');
        modalEl.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    if (!sessionStorage.getItem('driveGuideShown')) {
        openGuideModal();
        sessionStorage.setItem('driveGuideShown', 'true');
    }
});

// 2. ตั้งค่าเชื่อมต่อ Google Apps Script และตัวแปรนักศึกษา
const GAS_ID = "AKfycbzYzLwgJLmkGszfvfhw-8Qmdua9-LxlUMYXCFR9NO9xDfbsAtQ9j-CTAJHLsL8FKGOWBQ";
const GAS_WEBAPP_URL = "https://" + "script.google." + "com/macros/s/" + GAS_ID + "/exec";
const STUDENT_ID = "<?= htmlspecialchars($student_id) ?>";
const STUDENT_NAME = "<?= htmlspecialchars(addslashes($_SESSION['fullname'] ?? '')) ?>";

let currentUploadData = null;
let currentInputEl = null;

// 3. ฟังก์ชันบีบอัดรูปภาพให้เบาและไวขึ้น 20 เท่า
function compressImageFast(file, maxWidth = 1600, quality = 0.82) {
    return new Promise((resolve) => {
        const ext = file.name.split('.').pop();
        if (!file.type.startsWith('image/') || file.type === 'image/gif') {
            const reader = new FileReader();
            reader.onload = (e) => {
                const fullData = e.target.result;
                const base64 = fullData.substring(fullData.indexOf(',') + 1);
                resolve({ base64: base64, mimeType: file.type || 'application/octet-stream', ext: ext, sizeKB: Math.round(file.size / 1024), previewUrl: null });
            };
            reader.readAsDataURL(file);
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                let w = img.width, h = img.height;
                if (w > maxWidth || h > maxWidth) {
                    if (w > h) { h = Math.round((h * maxWidth) / w); w = maxWidth; }
                    else { w = Math.round((w * maxWidth) / h); h = maxWidth; }
                }
                const canvas = document.createElement('canvas');
                canvas.width = w; canvas.height = h;
                canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                const dataUrl = canvas.toDataURL('image/jpeg', quality);
                const base64 = dataUrl.substring(dataUrl.indexOf(',') + 1);
                resolve({ base64: base64, mimeType: 'image/jpeg', ext: 'jpg', sizeKB: Math.round((base64.length * 3) / 4 / 1024), previewUrl: dataUrl });
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}
// 4. เปิดป๊อปอัปทันทีเมื่อกด Open File
async function openUploadConfirmModal(inputEl, assignId) {
    const file = inputEl.files.item(0);
    if (!file) return;

    if (!file.type.startsWith('image/') && file.size > 15 * 1024 * 1024) {
        alert("ไฟล์เอกสารมีขนาดใหญ่เกิน 15 MB กรุณาอัปโหลดลง Google Drive เองแล้วนำลิงก์มาวางครับ");
        inputEl.value = "";
        return;
    }

    currentInputEl = inputEl;
    const processed = await compressImageFast(file);
    const taskTitle = inputEl.dataset.title || "งานส่ง";
    const cleanFileName = `${STUDENT_ID}_${STUDENT_NAME}_${taskTitle}.${processed.ext}`;

    currentUploadData = {
        assignId: assignId,
        teacherName: inputEl.dataset.teacher,
        subjectName: inputEl.dataset.subject,
        cleanFileName: cleanFileName,
        ...processed
    };

    const imgEl = document.getElementById('modalPreviewImg');
    const iconEl = document.getElementById('modalPreviewIcon');
    if (processed.previewUrl) {
        imgEl.src = processed.previewUrl;
        imgEl.style.display = "block";
        iconEl.style.display = "none";
    } else {
        imgEl.style.display = "none";
        iconEl.style.display = "block";
    }

    document.getElementById('modalFileName').textContent = cleanFileName;
    document.getElementById('modalFileSize').textContent = `บีบอัดไฟล์พร้อมส่งแล้ว (ขนาด: ${processed.sizeKB} KB)`;
    document.getElementById('modalUploadStatus').style.display = "none";
    document.getElementById('modalConfirmBtn').disabled = false;
    document.getElementById('modalCancelBtn').disabled = false;
    document.getElementById('modalCloseX').disabled = false;
    document.getElementById('modalConfirmBtn').innerHTML = "ยืนยันและส่งงาน";

    document.getElementById('uploadConfirmModal').style.display = "flex";
}

// 5. ปิดป๊อปอัปเมื่อกดยกเลิกหรือกากบาท
function closeUploadModal() {
    document.getElementById('uploadConfirmModal').style.display = "none";
    if (currentInputEl) currentInputEl.value = "";
    currentUploadData = null;
}

// 6. กดปุ่มยืนยัน -> อัปโหลดเข้า Drive และบันทึกเข้าหน้าครูทันที
function executeDriveUpload() {
    if (!currentUploadData) return;

    const statusEl = document.getElementById('modalUploadStatus');
    const confirmBtn = document.getElementById('modalConfirmBtn');
    const cancelBtn = document.getElementById('modalCancelBtn');
    const closeX = document.getElementById('modalCloseX');

    confirmBtn.disabled = true;
    cancelBtn.disabled = true;
    closeX.disabled = true;
    confirmBtn.innerHTML = "⏳ กำลังส่ง...";
    statusEl.style.display = "block";
    statusEl.style.color = "#2563eb";
    statusEl.innerHTML = "🚀 กำลังอัปโหลดไฟล์...";

    fetch(GAS_WEBAPP_URL, {
        method: "POST",
        body: JSON.stringify({
            teacherName: currentUploadData.teacherName,
            subjectName: currentUploadData.subjectName,
            fileName: currentUploadData.cleanFileName,
            mimeType: currentUploadData.mimeType,
            fileData: currentUploadData.base64
        })
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === "success" && res.url) {
            statusEl.style.color = "#16a34a";
            statusEl.innerHTML = "ส่งงานสำเร็จ! กำลังบันทึกข้อมูล...";

            const assignId = currentUploadData.assignId;
            document.getElementById('linkInput_' + assignId).value = res.url;

            const hiddenSubmit = document.createElement('input');
            hiddenSubmit.type = 'hidden';
            hiddenSubmit.name = 'submit_work';
            hiddenSubmit.value = '1';
            document.getElementById('submitForm_' + assignId).appendChild(hiddenSubmit);
            document.getElementById('submitForm_' + assignId).submit();
        } else {
            throw new Error(res.message || "เกิดข้อผิดพลาดในการอัปโหลด!");
        }
    })
    .catch(err => {
        statusEl.style.color = "#dc2626";
        statusEl.innerHTML = "ส่งไม่สำเร็จ!!: " + err.message;
        confirmBtn.disabled = false;
        cancelBtn.disabled = false;
        closeX.disabled = false;
        confirmBtn.innerHTML = "ลองใหม่อีกครั้ง";
    });
}
    // 7. เปิดปุ่มส่งงานเฉพาะตอนที่มีการพิมพ์หรือวางลิงก์ลงในช่องเท่านั้น
function checkLinkInput(assignId) {
    const input = document.getElementById('linkInput_' + assignId);
    const btn = document.getElementById('submitBtn_' + assignId);
    if (input.value.trim() !== "") {
        btn.disabled = false;
        btn.className = "btn btn-primary text-white w-100 fw-bold";
        btn.style.cssText = "";
    } else {
        btn.disabled = true;
        btn.className = "btn w-100 fw-bold";
        btn.style.cssText = "background: #e2e8f0; color: #94a3b8; cursor: not-allowed;";
    }
}

</script>
    <script>
function toggleNavMenu() {
    const menu = document.getElementById('navDropdownMenu');
    menu.style.display = (menu.style.display === 'none' || menu.style.display === '') ? 'block' : 'none';
}
document.addEventListener('click', function(e) {
    if (!e.target.closest('button[onclick="toggleNavMenu()"]') && !e.target.closest('#navDropdownMenu')) {
        const menu = document.getElementById('navDropdownMenu');
        if (menu) menu.style.display = 'none';
    }
});
</script>

</body>
</html>
