<?php
require 'db.php';
require_once 'line_helper.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher') {
    header("Location: index.php"); exit;
}
$teacher_id = $_SESSION['teacher_id'];
$msg = '';

// 1. เพิ่มรายชื่อนักศึกษา (รองรับทั้งเว้น 1 เคาะ, Tab, ลูกน้ำ และอัปเดตชื่อถ้ามีรหัสซ้ำ)
// 1. เพิ่มรายชื่อนักศึกษา (ผูกกับครูและกลุ่มเรียน)
if (isset($_POST['add_students_bulk'])) {
    $class_group = trim($_POST['class_group'] ?? 'กลุ่ม 1') ?: 'กลุ่ม 1';
    $lines = explode("\n", trim($_POST['bulk_data']));
    $count = 0;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $parts = preg_split('/[\s,]+/', $line, 3);
        if (count($parts) === 3) {
            list($num, $sid, $name) = $parts;
            $stmt = $pdo->prepare("INSERT INTO students (number, student_id, fullname, teacher_id, class_group) VALUES (?, ?, ?, ?, ?) 
                                   ON DUPLICATE KEY UPDATE number = VALUES(number), fullname = VALUES(fullname), class_group = VALUES(class_group)");
            $stmt->execute([(int)$num, trim($sid), trim($name), $teacher_id, $class_group]);
            $count++;
        }
    }
    $msg = "<div class='alert alert-success'>นำเข้ารายชื่อสำเร็จ $count รายการ</div>";
}

// 2. สร้างรายวิชาใหม่ (ระบุกลุ่มเรียน)
if (isset($_POST['add_subject'])) {
    $class_group = trim($_POST['class_group'] ?? 'กลุ่ม 1') ?: 'กลุ่ม 1';
    $stmt = $pdo->prepare("INSERT INTO subjects (teacher_id, subject_code, subject_name, class_group) VALUES (?, ?, ?, ?)");
    $stmt->execute([$teacher_id, trim($_POST['subject_code']), trim($_POST['subject_name']), $class_group]);
    $new_sub_id = $pdo->lastInsertId();
    header("Location: teacher.php?sub_id=$new_sub_id");
    exit;
}

// 3. สั่งงานใหม่ + ส่งแจ้งเตือนเข้า LINE ส่วนตัวนักศึกษาทั้งห้อง
if (isset($_POST['add_assignment'])) {
    $sub_id = (int)$_POST['subject_id'];
    $title = trim($_POST['title']);
    $detail = trim($_POST['detail']);
    $max_score = (int)$_POST['max_score'];
    $due_date = $_POST['due_date'];

    $stmt = $pdo->prepare("INSERT INTO assignments (subject_id, title, detail, max_score, due_date) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$sub_id, $title, $detail, $max_score, $due_date]);

    // ดึงข้อมูลวิชาและห้องเรียน เพื่อส่งแจ้งเตือนเฉพาะนักศึกษาในห้องนี้ที่ผูก LINE ไว้
    $stmt_sub = $pdo->prepare("SELECT subject_name, class_group FROM subjects WHERE id = ? AND teacher_id = ? LIMIT 1");
    $stmt_sub->execute([$sub_id, $teacher_id]);
    $sub_info = $stmt_sub->fetch();

    if ($sub_info) {
              $stmt_stu = $pdo->prepare("SELECT DISTINCT line_user_id FROM students WHERE class_group = ? AND line_user_id IS NOT NULL AND line_user_id != ''");
              $stmt_stu->execute([$sub_info['class_group']]);
              $due_formatted = date('d/m/Y เวลา H:i น.', strtotime($due_date));
        $web_url = 'https://' . 'homework-sangkha.' . 'infinityfree.me';

        $msg_line = "📢 มีงานใหม่มอบหมาย!\n"
                  . "วิชา: " . $sub_info['subject_name'] . "\n"
                  . "ห้อง: " . $sub_info['class_group'] . "\n"
                  . "หัวข้องาน: " . $title . "\n"
                  . "กำหนดส่ง: " . $due_formatted . "\n"
                  . "เข้าส่งงานได้ที่: " . $web_url;


        while ($row_stu = $stmt_stu->fetch()) {
            sendLinePush($row_stu['line_user_id'], $msg_line);
        }
    }

    header("Location: teacher.php?sub_id=$sub_id");
    exit;
}

if (isset($_GET['del_sub'])) {
    $pdo->prepare("DELETE FROM subjects WHERE id = ? AND teacher_id = ?")->execute([(int)$_GET['del_sub'], $teacher_id]);
    header("Location: teacher.php"); exit;
}

if (isset($_GET['del_std'])) {
    $pdo->prepare("DELETE FROM students WHERE id = ? AND teacher_id = ?")->execute([(int)$_GET['del_std'], $teacher_id]);
    header("Location: teacher.php?action=add_student"); exit;
}

if (isset($_POST['edit_student'])) {
    $class_group = trim($_POST['class_group'] ?? 'ปวส.1/1') ?: 'ปวส.1/1';
    $stmt = $pdo->prepare("UPDATE students SET number = ?, student_id = ?, fullname = ?, class_group = ? WHERE id = ? AND teacher_id = ?");
    $stmt->execute([(int)$_POST['number'], trim($_POST['student_id']), trim($_POST['fullname']), $class_group, (int)$_POST['std_db_id'], $teacher_id]);
    header("Location: teacher.php?action=add_student");
    exit;
}

if (isset($_POST['edit_assignment'])) {
    $pdo->prepare("UPDATE assignments SET title=?, detail=?, max_score=?, due_date=? WHERE id=?")
        ->execute([trim($_POST['title']), trim($_POST['detail']), (int)$_POST['max_score'], $_POST['due_date'], (int)$_POST['assign_id']]);
    $msg = "<div class='alert alert-info'>แก้ไขข้อมูลงานเรียบร้อย!</div>";
}

if (isset($_GET['del_assign'])) {
    $aid = (int)$_GET['del_assign'];
    $pdo->prepare("DELETE FROM assignments WHERE id = ?")->execute([$aid]);
    $pdo->prepare("DELETE FROM submissions WHERE assignment_id = ?")->execute([$aid]);
    header("Location: teacher.php?sub_id=" . (int)$_GET['sub_id']); exit;
}
// บันทึกคะแนนและคอมเมนต์ตรวจงาน
if (isset($_POST['save_grade'])) {
    $sub_id_post = (int)$_POST['submission_id'];
    $score = ($_POST['score'] !== '') ? (float)$_POST['score'] : null;
    $feadback = trim($_POST['feadback'] ?? '');

    $stmt = $pdo->prepare("UPDATE submissions SET score = ?, feadback = ?, status = 'graded' WHERE id = ?");
    $stmt->execute([$score, $feadback, $sub_id_post]);
    $msg = "<div class='alert alert-success'>✅ บันทึกคะแนนเรียบร้อยแล้ว!</div>";
}

if (isset($_GET['export_assign'])) {
    $aid = (int)$_GET['export_assign'];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=grades_assignment_'.$aid.'.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['เลขที่', 'รหัสนักศึกษา', 'ชื่อ-สกุล', 'สถานะ', 'ลิงก์งาน', 'เวลาที่ส่ง', 'คะแนน', 'ความคิดเห็น']);

    $sql = "SELECT st.number, st.student_id, st.fullname, sb.worrk_link, sb.submitted_at, sb.score, sb.feadback 
            FROM students st 
            JOIN assignments a ON a.id = ?
            JOIN subjects s ON a.subject_id = s.id
            LEFT JOIN submissions sb ON st.student_id = sb.student_id AND sb.assignment_id = a.id 
            WHERE st.teacher_id = ? AND st.class_group = s.class_group 
            ORDER BY st.number ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$aid, $teacher_id]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($out, [
            $row['number'], "\t".$row['student_id'], $row['fullname'],
            $row['worrk_link'] ? 'ส่งแล้ว' : 'ยังไม่ส่ง',
            $row['worrk_link'] ?? '-', $row['submitted_at'] ?? '-',
            $row['score'] ?? '-', $row['feadback'] ?? '-'
        ]);
    }
    fclose($out);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM subjects WHERE teacher_id = ? ORDER BY id DESC");
$stmt->execute([$teacher_id]);
$my_subjects = $stmt->fetchAll();

$stmt_std = $pdo->prepare("SELECT * FROM students WHERE teacher_id = ? ORDER BY class_group ASC, number ASC");
$stmt_std->execute([$teacher_id]);
$students = $stmt_std->fetchAll();

// ดึงรายการงานที่เด็กส่งเข้ามาแล้ว แต่ครูยังไม่ได้ตรวจให้คะแนน (score IS NULL)
$stmt_noti = $pdo->prepare("
    SELECT sb.id, st.student_id, st.fullname, a.title, a.id AS assign_id, s.id AS sub_id, s.subject_code, sb.submitted_at
    FROM submissions sb
    JOIN assignments a ON sb.assignment_id = a.id
    JOIN subjects s ON a.subject_id = s.id
    JOIN students st ON sb.student_id = st.student_id AND st.teacher_id = s.teacher_id
    WHERE s.teacher_id = ? AND sb.score IS NULL
    ORDER BY sb.submitted_at DESC LIMIT 10
");
$stmt_noti->execute([$teacher_id]);
$noti_list = $stmt_noti->fetchAll();
$noti_count = count($noti_list);


?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบครูผู้สอน - <?= htmlspecialchars($_SESSION['fullname']) ?></title>
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    /* =========================================
       1. สไตล์พื้นฐาน (ใช้ร่วมกันทั้งคอมและมือถือ)
       ========================================= */
    :root, html, body {
        color-scheme: light !important;
        background-color: #f4f6f9 !important;
        color: #1e293b !important;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .navbar {
        background: linear-gradient(135deg, #1e3a8a, #2563eb) !important;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    .navbar-brand { color: #ffffff !important; }

    /* ปุ่มหลัก 3 ปุ่มด้านบน */
    .d-flex.flex-wrap.gap-2.mb-4 a:nth-child(1) {
        background: linear-gradient(135deg, #1d4ed8, #3b82f6) !important;
        border: none !important; color: #ffffff !important; font-weight: 600;
        box-shadow: 0 3px 8px rgba(29, 78, 216, 0.25);
    }
    .d-flex.flex-wrap.gap-2.mb-4 a:nth-child(2) {
        background: linear-gradient(135deg, #059669, #10b981) !important;
        border: none !important; color: #ffffff !important; font-weight: 600;
        box-shadow: 0 3px 8px rgba(5, 150, 105, 0.25);
    }
    .d-flex.flex-wrap.gap-2.mb-4 a:nth-child(3) {
        background: linear-gradient(135deg, #f59e0b, #fbbf24) !important;
        border: none !important; color: #1e293b !important; font-weight: 700;
        box-shadow: 0 3px 8px rgba(245, 158, 11, 0.25);
    }

    /* กล่องการ์ดและรายการ */
    .card {
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 14px !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04) !important;
        overflow: hidden;
    }
    .card-header.bg-white {
        background-color: #e2e8f0 !important;
        color: #1e293b !important;
        border-bottom: 1px solid #cbd5e1 !important;
        font-weight: 700 !important;
    }
    .card-header.bg-primary {
        background: linear-gradient(135deg, #475569, #64748b) !important;
        border-bottom: none !important;
    }

    .list-group-item {
        background-color: #ffffff !important;
        color: #1e293b !important;
        border-color: #f1f5f9 !important;
    }
    .list-group-item.active {
        background-color: #0d6efd !important;
        border-color: #0d6efd !important;
        color: #ffffff !important;
    }
    .list-group-item .badge {
        background-color: #e2e8f0 !important;
        color: #0f172a !important;
        font-weight: 600 !important;
    }
    .list-group-item.active .badge {
        background-color: #ffffff !important;
        color: #1d4ed8 !important;
        font-weight: 700 !important;
    }

    /* ตารางตรวจงาน & ตารางรายชื่อ */
    .table-responsive { overflow-x: auto !important; -webkit-overflow-scrolling: touch; }
    .table { width: 100% !important; min-width: 100% !important; table-layout: auto !important; }
    .table thead th {
        background-color: #f1f5f9 !important;
        color: #334155 !important;
        font-weight: 700 !important;
        white-space: nowrap !important;
    }
    .table tbody td { vertical-align: middle !important; }
    .table .badge { font-size: 11.5px !important; padding: 4px 8px !important; border-radius: 6px !important; }
    .table .badge.bg-info {
        background-color: #e0f2fe !important;
        color: #0369a1 !important;
        border: 1px solid #bae6fd !important;
        font-weight: 600 !important;
        padding: 4px 10px !important;
    }
    tr.room-divider-row td {
        background-color: #e0f2fe !important;
        color: #0369a1 !important;
        border-top: 1px solid #bae6fd !important;
        border-bottom: 1px solid #bae6fd !important;
    }

    /* สัดส่วนคอลัมน์รายชื่อ */
    .table-responsive .table th:nth-child(1), .table-responsive .table td:nth-child(1) { width: 55px !important; text-align: center !important; white-space: nowrap !important; }
    .table-responsive .table th:nth-child(2), .table-responsive .table td:nth-child(2) { width: 120px !important; white-space: nowrap !important; }
    .table-responsive .table th:nth-child(3), .table-responsive .table td:nth-child(3) { width: auto !important; white-space: nowrap !important; }

    /* ปุ่มในตาราง (ค่าเริ่มต้น / คอมพิวเตอร์) */
    .table .btn-info {
        background-color: #f1f5f9 !important;
        border: 1px solid #cbd5e1 !important;
        color: #1e293b !important;
        border-radius: 6px !important;
        font-weight: 600 !important;
        padding: 4px 10px !important;
        font-size: 12px !important;
    }
    .table .btn-success {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
        border-radius: 6px !important;
        font-weight: 600 !important;
        padding: 5px 12px !important;
        font-size: 12.5px !important;
    }

    /* ฟอร์มกรอกคะแนนในตาราง (คอมพิวเตอร์) */
    .table form.d-flex { flex-direction: row !important; align-items: center !important; gap: 6px !important; }
    .table form.d-flex input[type="number"] { width: 65px !important; padding: 4px 8px !important; border-radius: 6px !important; text-align: center; }
    .table form.d-flex input[type="text"] { min-width: 110px !important; padding: 4px 8px !important; border-radius: 6px !important; }

    /* =========================================
       2. ปรับแต่งเฉพาะบนหน้าจอคอมพิวเตอร์ (> 768px)
       ========================================= */
    @media (min-width: 769px) {
        .mobile-only-logout { display: none !important; }
        .navbar { padding: 16px 28px !important; }
        .navbar > .container-fluid { display: flex !important; flex-wrap: nowrap !important; align-items: center !important; justify-content: space-between !important; }
        .navbar-brand { font-size: 22px !important; font-weight: 700 !important; }
        .navbar-brand .nav-name-badge, .navbar-brand .badge {
            background-color: #ffffff !important; color: #0f172a !important;
            font-size: 14px !important; font-weight: 600 !important; padding: 5px 12px !important;
        }
        .navbar .btn { font-size: 16px !important; padding: 8px 18px !important; border-radius: 8px !important; }
        .navbar .order-2 { margin-left: auto !important; margin-right: 8px !important; width: auto !important; }
        .navbar .order-3 { width: auto !important; margin-top: 0 !important; display: inline-block !important; }

        .container { max-width: 92% !important; margin-top: 24px !important; }
        .d-flex.flex-wrap.gap-2.mb-4 { display: flex !important; flex-direction: row !important; gap: 12px !important; margin-bottom: 22px !important; }
        .d-flex.flex-wrap.gap-2.mb-4 a { font-size: 16.5px !important; padding: 11px 22px !important; border-radius: 10px !important; }

        .card-header { font-size: 19px !important; padding: 15px 22px !important; }
        .card-body { padding: 24px !important; font-size: 16.5px !important; }
        .card-body label, .card-body .fw-bold { font-size: 16.5px !important; margin-bottom: 8px !important; }
        .card-body input.form-control, .card-body textarea.form-control { font-size: 16px !important; padding: 12px 15px !important; border-radius: 10px !important; }
        .card-body select.form-select {
            padding: 6px 32px 6px 12px !important; font-size: 14.5px !important;
            border-radius: 8px !important; display: inline-block !important; width: auto !important; min-width: 130px !important;
        }
        .card-body button[type="submit"], .card-body .btn-primary, .card-body .btn-secondary {
            font-size: 16px !important; padding: 10px 22px !important; border-radius: 8px !important;
        }

        .table { font-size: 16px !important; }
        .table thead th { font-size: 16.5px !important; padding: 14px 16px !important; }
        .table tbody td { padding: 13px 16px !important; }
        .table .btn-sm { font-size: 14px !important; padding: 6px 14px !important; border-radius: 6px !important; }
        .list-group-item { padding: 16px 20px !important; font-size: 17px !important; }
    }
        /* =========================================
       3. ปรับแต่งเฉพาะบนหน้าจอมือถือ (<= 768px)
       ========================================= */
    @media (max-width: 768px) {
        body { padding-bottom: 62px !important; }
        .container { padding-left: 10px !important; padding-right: 10px !important; }
        .card-header { padding: 12px 16px !important; }
        .card-header .btn-outline-danger { padding: 3px 10px !important; font-size: 12px !important; border-radius: 6px !important; }
        .card-body { padding: 14px 12px !important; }

        /* แถบ Navbar 2 แถว */
        nav.navbar { padding: 10px 12px !important; }
        nav.navbar .container, nav.navbar .container-fluid {
            display: flex !important; flex-wrap: wrap !important;
            align-items: center !important; justify-content: space-between !important; gap: 8px 4px !important;
        }
        nav.navbar .navbar-brand {
            order: 1 !important; margin: 0 !important; max-width: calc(100% - 42px) !important;
            gap: 6px !important; display: inline-flex !important; align-items: center !important;
        }
        nav.navbar .nav-title-text { font-size: 15px !important; font-weight: 700 !important; color: #ffffff !important; white-space: nowrap !important; }
        nav.navbar .nav-name-badge {
            font-size: 13.5px !important; font-weight: 700 !important; color: #1e293b !important;
            background-color: #ffffff !important; padding: 4px 11px !important;
            white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important;
        }
        nav.navbar .order-2, nav.navbar .order-3 { display: contents !important; }

        /* ปุ่มกระดิ่ง & LINE */
        nav.navbar a[href*="show_noti"] {
            order: 2 !important; width: 32px !important; height: 32px !important;
            min-width: 32px !important; border-radius: 9px !important; margin-left: auto !important; padding: 0 !important;
        }
        nav.navbar a[href*="show_noti"] span:first-child { font-size: 15px !important; }
        nav.navbar a[href*="show_noti"] .badge { font-size: 9.5px !important; padding: 2px 5px !important; }
        nav.navbar a[href*="liff.line.me"] {
            order: 3 !important; height: 28px !important; padding: 0 10px !important;
            font-size: 11px !important; border-radius: 7px !important; width: auto !important;
        }

        /* ปุ่มออกจากระบบลอยตรงกลางขอบล่างสุด (โชว์ตัวเดียว) */
        .mobile-only-logout { display: block !important; }
        body > :not(nav) a[href*="logout.php"],
        .container a[href*="logout.php"],
        .card a[href*="logout.php"] { display: none !important; }

        nav.navbar a[href*="logout.php"] {
            display: inline-flex !important; visibility: visible !important; opacity: 1 !important;
            position: fixed !important; bottom: 12px !important; left: 50% !important; right: auto !important;
            transform: translateX(-50%) !important; width: auto !important; min-width: 115px !important;
            height: 33px !important; padding: 0 18px !important;
            background-color: #e2e8f0 !important; border: 1px solid #cbd5e1 !important; color: #475569 !important;
            font-size: 12.5px !important; font-weight: 600 !important; border-radius: 20px !important;
            align-items: center !important; justify-content: center !important; z-index: 9999 !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12) !important;
        }

        /* ปุ่มหลัก 3 ปุ่มด้านบน (เรียง 2 แถว) */
        .d-flex.flex-wrap.gap-2.mb-4 { display: grid !important; grid-template-columns: 1fr 1fr; gap: 8px !important; margin-bottom: 16px !important; }
        .d-flex.flex-wrap.gap-2.mb-4 a { padding: 8px 10px !important; font-size: 13px !important; border-radius: 8px !important; text-align: center !important; }
        .d-flex.flex-wrap.gap-2.mb-4 a:nth-child(3) { grid-column: span 2; }

        /* ฟอร์มสร้างวิชา / สั่งงาน / นำเข้ารายชื่อ */
        .card-body select.form-select, .card-body input.form-control, .card-body textarea.form-control, textarea[name="bulk_data"] {
            width: 100% !important; min-width: 100% !important; box-sizing: border-box !important; font-size: 14px !important;
        }
        .card-body .row > [class*="col-"] { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; margin-bottom: 10px !important; }
        button[name="add_students_bulk"], button[name="add_assignment"], button[name="add_subject"] {
            width: 100% !important; background-color: #0d6efd !important; border-color: #0d6efd !important;
            color: #ffffff !important; border-radius: 8px !important; padding: 10px !important; font-weight: 600 !important; margin-top: 4px !important;
        }

        /* รายการวิชาและปุ่มจัดการงาน */
        .list-group-item { padding: 12px 16px !important; }
        .list-group-item.d-flex { flex-direction: column !important; align-items: flex-start !important; gap: 6px !important; }
        .list-group-item .btn-group { width: 100% !important; display: flex !important; gap: 6px !important; }
        .list-group-item .btn-group .btn { padding: 5px 8px !important; font-size: 12.5px !important; border-radius: 6px !important; font-weight: 600; }
        .list-group-item .btn-group .btn-primary { flex: 2 !important; }
        .list-group-item .btn-group .btn-warning, .list-group-item .btn-group .btn-danger { flex: 1 !important; }
        .task-action-btns { display: flex; gap: 4px; flex-wrap: nowrap; }
        .task-action-btns .btn { font-size: 12px !important; padding: 4px 8px !important; height: auto !important; line-height: 1.3 !important; border-radius: 7px !important; }

        /* ตารางและฟอร์มให้คะแนนบนมือถือ */
        .table { font-size: 13px !important; }
        .table thead th, .table tbody td { padding: 8px 6px !important; }
        .table form.d-flex { flex-direction: column !important; align-items: stretch !important; gap: 6px !important; min-width: 130px !important; }
        .table form.d-flex input[type="number"], .table form.d-flex input[type="text"], .table form.d-flex button {
            width: 100% !important; min-width: 100% !important; text-align: left !important;
        }
        .table form.d-flex button { text-align: center !important; }

        /* เปลี่ยนปุ่ม "กดตรวจเลย" และปุ่มสีเขียวในตาราง เป็นสีเทาอ่อนที่สุด เฉพาะบนมือถือ */
        .table .btn-success,
        .table a.btn-success {
            background: #f1f5f9 !important;
            border: 1px solid #cbd5e1 !important;
            color: #334155 !important;
            box-shadow: none !important;
        }
        .table .btn-success:active,
        .table a.btn-success:active {
            background: #e2e8f0 !important;
            color: #0f172a !important;
        }
    }
 /* =========================================================
   แยกสีปุ่ม "กดตรวจเลย" ระหว่างคอมพิวเตอร์ กับ มือถือ ชัดเจน
   ========================================================= */

/* =========================================================
   แยกสีปุ่ม "กดตรวจเลย" ระหว่างคอมพิวเตอร์ กับ มือถือ (ไม่พึ่ง .card)
   ========================================================= */

/* 1. หน้าจอคอมพิวเตอร์ (> 768px): บังคับให้เป็นสีเขียวสดเหมือนเดิม */
@media (min-width: 769px) {
    .list-group-item a.btn,
    .list-group-item .btn-success,
    a.btn-success[href*="assign_id"] {
        background: #16a34a !important;
        border: 1px solid #16a34a !important;
        color: #ffffff !important;
    }
}

/* 2. หน้าจอมือถือ (<= 768px): เปลี่ยนเป็นสีเทาอ่อนที่สุด + แก้ป้ายชื่อครูไม่ให้หด */
@media (max-width: 768px) {
    /* ปุ่ม "กดตรวจเลย" -> สีเทาอ่อนที่สุด */
    .list-group-item a.btn,
    .list-group-item .btn-success,
    a.btn-success[href*="assign_id"],
    .alert a.btn {
        background: #f1f5f9 !important;      /* สีเทาอ่อนที่สุด */
        border: 1px solid #cbd5e1 !important; /* เส้นขอบเทาบางๆ */
        color: #334155 !important;            /* ตัวหนังสือสีเทาเข้มอ่านง่าย */
        box-shadow: none !important;
    }
    .list-group-item a.btn:active,
    .list-group-item .btn-success:active {
        background: #e2e8f0 !important;
        color: #0f172a !important;
    }

    /* ป้ายชื่อครูบนแถบสีน้ำเงิน -> ไม่ให้หดและไม่โดนตัดขอบ */
    nav.navbar .navbar-brand {
        max-width: calc(100% - 48px) !important;
        display: flex !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 6px !important;
        overflow: visible !important;
    }
    nav.navbar .nav-title-text {
        font-size: 13.5px !important;
        flex-shrink: 0 !important;
    }
    nav.navbar .nav-name-badge {
        font-size: 12.5px !important;
        padding: 3px 10px !important;
        border-radius: 20px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        max-width: 155px !important;
        display: inline-block !important;
    }
}
/* =========================================================
   แยกสีปุ่ม "กดตรวจเลย" & แก้ป้ายชื่อครู ตามโครงสร้าง HTML จริง
   ========================================================= */

/* 1. หน้าจอคอมพิวเตอร์ (> 768px): ปุ่ม "กดตรวจเลย" เป็นสีเขียวสดตามปกติ */
@media (min-width: 769px) {
    .card.border-warning .list-group-item span.btn-solid {
        background: #16a34a !important;
        border: 1px solid #16a34a !important;
        color: #ffffff !important;
        font-weight: 600 !important;
    }
}

/* 2. หน้าจอมือถือ (<= 768px): ปุ่ม "กดตรวจเลย" สีเทาอ่อนที่สุด + ป้ายชื่อครูไม่หด */
@media (max-width: 768px) {
    /* ปุ่ม "กดตรวจเลย" -> สีเทาอ่อนที่สุด */
    .card.border-warning .list-group-item span.btn-solid {
        background: #f1f5f9 !important;      /* สีเทาอ่อนที่สุด */
        border: 1px solid #cbd5e1 !important; /* เส้นขอบเทาบางๆ */
        color: #334155 !important;            /* ตัวหนังสือสีเทาเข้มอ่านง่าย */
        font-weight: 600 !important;
        box-shadow: none !important;
        align-self: flex-start !important;
        margin-top: 6px !important;
    }

    /* รักษากล่องฝั่งซ้ายใน Navbar ไม่ให้โดนยุบจนป้ายชื่อครูหด */
    nav.navbar .container-fluid > div:first-child {
        display: flex !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        max-width: calc(100% - 48px) !important;
    }
    nav.navbar .navbar-brand {
        max-width: 100% !important;
        display: flex !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 6px !important;
        overflow: visible !important;
    }
    nav.navbar .nav-title-text {
        font-size: 13.5px !important;
        flex-shrink: 0 !important;
    }
    nav.navbar .nav-name-badge {
        font-size: 12.5px !important;
        padding: 3px 10px !important;
        border-radius: 20px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        max-width: 155px !important;
        display: inline-block !important;
    }
}
/* ขยายช่องเลือกชั้นเรียน (select) ให้ใหญ่พอดีนิ้ว เฉพาะบนมือถือ */
@media (max-width: 768px) {
    .card-body select.form-select {
        height: 40px !important;
        padding: 10px 36px 10px 14px !important;
        font-size: 15px !important;
        border-radius: 10px !important;
        line-height: 1.4 !important;
    }
}

</style>


</head>
<body>
<nav class="navbar navbar-dark bg-primary px-3 mb-4">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-2 p-0">
        
        <!-- ฝั่งซ้าย: ชื่อระบบ + ชื่อครู (บรรทัดบน) และ ปุ่มเชื่อมต่อ LINE (บรรทัดล่าง) -->
        <div class="d-flex flex-column align-items-start gap-2">
            <span class="navbar-brand fw-bold d-flex align-items-center gap-2 mb-0 py-0">
                <span class="nav-title-text">ระบบครูผู้สอน :</span>
                <span class="badge bg-white text-dark rounded-pill nav-name-badge">
                    <?= htmlspecialchars($_SESSION['fullname']) ?>
                </span>
            </span>

            <?php
            $stmt_tuser = $pdo->prepare("SELECT username FROM teachers WHERE id = ?");
            $stmt_tuser->execute([$teacher_id]);
            $t_username = $stmt_tuser->fetchColumn() ?: ($_SESSION['username'] ?? '');
            $tea_line_url = "https://" . "liff." . "line.me/" . "2012883702-7BcIejiK?role=teacher&code=" . urlencode($t_username);
            ?>
            <a href="<?= $tea_line_url ?>" target="_blank" class="btn btn-solid theme-success btn-sm fw-bold shadow-sm d-inline-flex align-items-center" style="border-radius: 10px; height: 36px; padding: 0 14px; font-size: 13.5px;">
                เชื่อมต่อ LINE
            </a>
        </div>

        <!-- ฝั่งขวา: ปุ่มกระดิ่ง + ปุ่มออกจากระบบ -->
        <div class="d-flex align-items-center gap-2">
            <a href="?show_noti=1" class="btn btn-light position-relative d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px; border-radius: 12px; padding: 0;">
                <span style="font-size: 20px; line-height: 1;">🔔</span>
                <?php if ($noti_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-2 border-white" style="font-size: 11px; padding: 3px 6px;">
                        <?= $noti_count ?>
                    </span>
                <?php endif; ?>
            </a>

            <a href="logout.php" class="btn btn-outline-light btn-sm">ออกจากระบบ</a>
        </div>

    </div>
</nav>


<?php if (isset($_GET['show_noti'])): ?>
<div class="container mb-3">
    <div class="card border-warning shadow-sm">
        <div class="card-header bg-secondary text-dark d-flex justify-content-between align-items-center">
            <span class="fw-bold">🔔 รายการส่งงานที่รอตรวจ (<?= $noti_count ?> รายการ)</span>
            <a href="teacher.php" class="btn btn-sm btn-light">✕ ปิด</a>
        </div>
        <div class="list-group list-group-flush">
            <?php if (empty($noti_list)): ?>
                <div class="p-3 text-muted small">ตรวจงานครบทุกรายการแล้วครับ!</div>
            <?php endif; ?>
            <?php foreach ($noti_list as $n): ?>
                <a href="?sub_id=<?= $n['sub_id'] ?>&assign_id=<?= $n['assign_id'] ?>#std-<?= htmlspecialchars($n['student_id']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?= htmlspecialchars($n['fullname']) ?></strong> ส่งงาน <u><?= htmlspecialchars($n['title']) ?></u> (วิชา <?= htmlspecialchars($n['subject_code']) ?>)
                        <div class="small text-muted">ส่งเมื่อ: <?= $n['submitted_at'] ?></div>
                    </div>
                    <span class="btn btn-sm btn-solid">กดตรวจเลย</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<br>
<div class="container">
    <?= $msg ?>
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="?action=add_subject" class="btn btn-solid theme-secondary">+ รายวิชาใหม่</a>
        <a href="?action=add_assign" class="btn btn-solid theme-secondary">+ งานใหม่</a>
        <a href="?action=add_student" class="btn btn-solid theme-secondary">จัดการรายชื่อนักศึกษา (<?= count($students) ?> คน)</a>
    </div>
    
    <?php if (isset($_GET['action'])): ?>
        <div class="card shadow-sm mb-4 border-primary">
            <div class="card-header bg-primary text-white">
                <table width="100%">
                    <tr>
                        <td align="left" class="fw-bold" style="color: #ffffff !important;">
                            <?php 
                                if ($_GET['action'] == 'add_subject') echo 'สร้างรายวิชาใหม่';
                                elseif ($_GET['action'] == 'add_assign') echo 'สั่งงานใหม่';
                                elseif ($_GET['action'] == 'add_student') echo 'จัดการรายชื่อนักศึกษา';
                            ?>
                        </td>
                        <td align="right">
                            <a href="teacher.php" class="btn btn-sm btn-light">✕ ปิด</a>
                        </td>
                    </tr>
                </table>
            </div>
          <div class="card-body">
    <?php if ($_GET['action'] == 'add_subject'): ?>
        <form method="POST" class="row g-2">
            <div class="col-md-3"><input type="text" name="subject_code" class="form-control" placeholder="รหัสวิชา (เช่น ว30281)" required></div>
            <div class="col-md-4"><input type="text" name="subject_name" class="form-control" placeholder="ชื่อรายวิชา" required></div>
            <div class="col-md-3">
                <select name="class_group" class="form-select" required>
                    <option value="ปวช.1/1">ปวช.1/1</option>
                    <option value="ปวช.1/2">ปวช.1/2</option>
                    <option value="ปวช.2/1">ปวช.2/1</option>
                    <option value="ปวช.2/2">ปวช.2/2</option>
                    <option value="ปวช.3/1">ปวช.3/1</option>
                    <option value="ปวช.3/2">ปวช.3/2</option>
                    <option value="ปวส.1/1">ปวส.1/1</option>
                    <option value="ปวส.1/2">ปวส.1/2</option>
                    <option value="ปวส.2/1">ปวส.2/1</option>
                    <option value="ปวส.2/2">ปวส.2/2</option>
                </select>
            </div>
            <div class="col-md-2"><button type="submit" name="add_subject" class="btn btn-primary w-100">บันทึก</button></div>
        </form>
    <?php elseif ($_GET['action'] == 'add_assign'): ?>
        <form method="POST">
            <div class="mb-2">
                <label>เลือกรายวิชา</label>
                <select name="subject_id" class="form-select" required>
                    <?php foreach ($my_subjects as $sub): ?>
                        <option value="<?= $sub['id'] ?>"><?= $sub['subject_code'] ?> - <?= $sub['subject_name'] ?> (<?= htmlspecialchars($sub['class_group'] ?? 'ปวส.1/1') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2"><label>หัวข้องาน</label><input type="text" name="title" class="form-control" required></div>
            <div class="mb-2"><label>รายละเอียด / คำสั่ง</label><textarea name="detail" class="form-control" rows="2"></textarea></div>
            <div class="row g-2 mb-3">
                <div class="col-6"><label>คะแนนเต็ม</label><input type="number" name="max_score" value="10" class="form-control" required></div>
                <div class="col-6"><label>กำหนดส่ง</label><input type="datetime-local" name="due_date" class="form-control" required></div>
            </div>
            <button type="submit" name="add_assignment" class="btn btn-warning w-100 fw-bold">ยืนยันสั่งงาน</button>
        </form>
    <?php elseif ($_GET['action'] == 'add_student'): ?>
        <form method="POST">
            <div class="mb-2">
                <label class="fw-bold small">เลือกชั้นเรียน</label>
                <select name="class_group" class="form-select" required>
                    <option value="ปวช.1/1">ปวช.1/1</option>
                    <option value="ปวช.1/2">ปวช.1/2</option>
                    <option value="ปวช.2/1">ปวช.2/1</option>
                    <option value="ปวช.2/2">ปวช.2/2</option>
                    <option value="ปวช.3/1">ปวช.3/1</option>
                    <option value="ปวช.3/2">ปวช.3/2</option>
                    <option value="ปวส.1/1">ปวส.1/1</option>
                    <option value="ปวส.1/2">ปวส.1/2</option>
                    <option value="ปวส.2/1">ปวส.2/1</option>
                    <option value="ปวส.2/2">ปวส.2/2</option>
                </select>
            </div>
            <p class="small text-muted mb-2">รูปแบบ: <strong>เลขที่ รหัสนักศึกษา ชื่อ-นามสกุล</strong> (สามารถ Copy จาก Excel วางได้เลย)</p>
            <textarea name="bulk_data" class="form-control mb-2" rows="5" placeholder="1	66001100222	ชื่อ-สกุล
2	66002200111	ชื่อ-สกุล" required></textarea>
            <button type="submit" name="add_students_bulk" class="btn btn-primary">นำเข้ารายชื่อ</button>
        </form>
        <hr class="my-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <h6 class="fw-bold mb-0">📋 รายชื่อนักศึกษาในความดูแล (<?= count($students) ?> คน)</h6>
    <div style="min-width: 240px;">
        <input type="text" id="searchStudentInput" class="form-control form-control-sm" placeholder="ค้นหาชื่อ, รหัส, หรือห้อง...">
    </div>
</div>

<div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
    <table class="table table-sm table-bordered table-hover align-middle mb-0" id="studentTable">
        <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
            <tr>
                <th style="width: 60px;">เลขที่</th>
                <th style="width: 110px;">ห้อง / ชั้น</th>
                <th style="width: 130px;">รหัสนักศึกษา</th>
                <th>ชื่อ-นามสกุล</th>
                <th style="width: 120px;" class="text-center">จัดการ</th>
            </tr>
        </thead>
        <tbody>
                      <?php 
            $rooms = ['ปวช.1/1', 'ปวช.1/2', 'ปวช.2/1', 'ปวช.2/2', 'ปวช.3/1', 'ปวช.3/2', 'ปวส.1/1', 'ปวส.1/2', 'ปวส.2/1', 'ปวส.2/2'];
            $current_room = '';
            foreach ($students as $st): 
                $st_room = $st['class_group'] ?? 'ไม่ระบุห้อง';
                // ถ้าเปลี่ยนห้อง และไม่ใช่ห้องแรกสุด -> ให้สร้างแถบคั่นแยกห้อง
                if ($current_room !== '' && $current_room !== $st_room):
            ?>
                <tr class="room-divider-row">
                    <td colspan="5" class="fw-bold py-2 px-3" style="font-size: 13.5px;">
                        ห้อง / ชั้นเรียน : <?= htmlspecialchars($st_room) ?>
                    </td>
                </tr>
            <?php 
                endif; 
                $current_room = $st_room;
            ?>

                <?php if (isset($_GET['edit_std']) && $_GET['edit_std'] == $st['id']): ?>
                    <tr class="table-warning student-data-row">
                        <form method="POST">
                            <input type="hidden" name="std_db_id" value="<?= $st['id'] ?>">
                            <td><input type="number" name="number" value="<?= $st['number'] ?>" class="form-control form-control-sm" required></td>
                            <td>
                                <select name="class_group" class="form-select form-select-sm" required>
                                    <?php foreach ($rooms as $r): ?>
                                        <option value="<?= $r ?>" <?= ($st_room == $r) ? 'selected' : '' ?>><?= $r ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="text" name="student_id" value="<?= htmlspecialchars($st['student_id']) ?>" class="form-control form-control-sm" required></td>
                            <td><input type="text" name="fullname" value="<?= htmlspecialchars($st['fullname']) ?>" class="form-control form-control-sm" required></td>
                            <td class="text-center text-nowrap">
                                <button type="submit" name="edit_student" class="btn btn-success btn-sm py-0 px-2">บันทึก</button>
                                <a href="?action=add_student" class="btn btn-secondary btn-sm py-0 px-2">ยกเลิก</a>
                            </td>
                        </form>
                    </tr>
                <?php else: ?>
                    <tr class="student-data-row">
                        <td><?= $st['number'] ?></td>
                        <td><span class="badge bg-info text-dark"><?= htmlspecialchars($st_room) ?></span></td>
                        <td><?= htmlspecialchars($st['student_id']) ?></td>
                        <td><?= htmlspecialchars($st['fullname']) ?></td>
                        <td class="text-center text-nowrap">
                            <a href="?action=add_student&edit_std=<?= $st['id'] ?>" class="btn btn-solid theme-warning btn-sm py-0 px-3">แก้ไข</a>
                            <a href="?action=add_student&del_std=<?= $st['id'] ?>" class="btn btn-solid theme-danger btn-sm py-0 px-3" onclick="return confirm('ยืนยันลบรายชื่อนี้?')">ลบ</a>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

    <?php endif; ?>
</div>
</div>
<br><br>
<?php endif; ?>

    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">📘 รายวิชาของฉัน</div>
                <div class="list-group list-group-flush">
                    <?php if (empty($my_subjects)): ?>
                        <div class="p-3 text-muted small">ยังไม่มีรายวิชา</div>
                    <?php endif; ?>
                    <?php foreach ($my_subjects as $sub): ?>
                        <a href="?sub_id=<?= $sub['id'] ?>" class="list-group-item list-group-item-action <?= (isset($_GET['sub_id']) && $_GET['sub_id'] == $sub['id']) ? 'active' : '' ?>">
                            <strong><?= htmlspecialchars($sub['subject_code']) ?></strong> - <?= htmlspecialchars($sub['subject_name']) ?>
                            <span class="badge bg-secondary ms-1"><?= htmlspecialchars($sub['class_group'] ?? 'กลุ่ม 1') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <?php if (isset($_GET['sub_id'])): 
                $sub_id = (int)$_GET['sub_id'];
                $stmt = $pdo->prepare("SELECT * FROM assignments WHERE subject_id = ? ORDER BY id DESC");
                $stmt->execute([$sub_id]);
                $assignments = $stmt->fetchAll();
            ?>
            
         <div class="card shadow-sm mb-3">
    <div class="card-header bg-white py-3 px-3" style="display: flex !important; flex-direction: row !important; flex-wrap: wrap !important; justify-content: space-between !important; align-items: center !important; gap: 10px !important; text-align: left !important;">
        <span class="fw-bold" style="font-size: 17px;">📝 รายการงานที่สั่งในวิชานี้</span>
        <a href="?del_sub=<?= $sub_id ?>" class="btn btn-outline theme-danger btn-sm" onclick="return confirm('ยืนยันลบรายวิชานี้?')">ลบวิชานี้</a>
    </div>
    <div class="card-body">
        <?php if (empty($assignments)): ?>
            <p class="text-muted mb-0">ยังไม่มีการสั่งงานในวิชานี้</p>
        <?php else: ?>
            <div class="list-group">
                <?php foreach ($assignments as $as): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center <?= (isset($_GET['assign_id']) && $_GET['assign_id'] == $as['id']) ? 'list-group-item-primary' : '' ?>">
                        <div>
                            <div class="mb-1">
                               <span class="badge rounded-pill" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 15.5px; font-weight: 700; padding: 6px 14px;">
                                  <?= htmlspecialchars($as['title']) ?>
                               </span>
                            </div>
                            <small class="text-muted">กำหนดส่ง: <?= $as['due_date'] ?> | เต็ม: <?= $as['max_score'] ?></small>
                        </div>
                            <div class="btn-sm task-action-btns">
                            <a href="?sub_id=<?= $sub_id ?>&assign_id=<?= $as['id'] ?>" class="btn btn-solid theme-secondary">ตรวจงาน</a>
                            <a href="?sub_id=<?= $sub_id ?>&edit_as=<?= $as['id'] ?>" class="btn btn-solid theme-warning">แก้ไข</a>
                            <a href="?sub_id=<?= $sub_id ?>&del_assign=<?= $as['id'] ?>" class="btn btn-solid theme-danger" onclick="return confirm('ยืนยันลบงานนี้?')">ลบ</a>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($_GET['edit_as']) && $_GET['edit_as'] == $as['id']): ?>
                        <form method="POST" class="p-3 bg-light border border-top-0">
                            <input type="hidden" name="assign_id" value="<?= $as['id'] ?>">
                            <div class="mb-2"><label class="small fw-bold">หัวข้องาน</label><input type="text" name="title" value="<?= htmlspecialchars($as['title']) ?>" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="small fw-bold">รายละเอียด</label><textarea name="detail" class="form-control form-control-sm" rows="2"><?= htmlspecialchars($as['detail']) ?></textarea></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="small fw-bold">คะแนนเต็ม</label><input type="number" name="max_score" value="<?= $as['max_score'] ?>" class="form-control form-control-sm" required></div>
                                <div class="col-6"><label class="small fw-bold">กำหนดส่ง</label><input type="datetime-local" name="due_date" value="<?= date('Y-m-d\TH:i', strtotime($as['due_date'])) ?>" class="form-control form-control-sm" required></div>
                            </div>
                            <button type="submit" name="edit_assignment" class="btn btn-warning btn-sm">บันทึกการแก้ไข</button>
                            <a href="?sub_id=<?= $sub_id ?>" class="btn btn-secondary btn-sm">ยกเลิก</a>
                        </form>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>


                        <?php if (isset($_GET['assign_id'])): 
                $assign_id = (int)$_GET['assign_id'];
                $as_info = $pdo->prepare("SELECT a.*, s.class_group FROM assignments a JOIN subjects s ON a.subject_id = s.id WHERE a.id = ?");
                $as_info->execute([$assign_id]);
                $curr_as = $as_info->fetch();

                $sql = "SELECT st.*, sb.id as sub_id, sb.worrk_link, sb.score, sb.feadback, sb.submitted_at 
                        FROM students st 
                        LEFT JOIN submissions sb ON st.student_id = sb.student_id AND sb.assignment_id = ? 
                        WHERE st.teacher_id = ? AND st.class_group = ? 
                        ORDER BY st.number ASC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$assign_id, $teacher_id, $curr_as['class_group']]);
                $work_list = $stmt->fetchAll();
            ?>
            <div class="card shadow-sm" style="border-radius: 16px; overflow: hidden; border: none !important; background: #ffffff !important; padding: 0 !important;">
    <!-- หัวการ์ดตารางตรวจงาน: ชิดซ้าย-ขวา + ไล่เฉดสี -->
   <div class="card-header bg-white py-3 px-3" style="margin: 0 !important; border-radius: 0 !important; border-bottom: 1px solid #f1f5f9 !important; display: flex !important; flex-direction: row !important; flex-wrap: wrap !important; justify-content: space-between !important; align-items: center !important; gap: 10px !important; text-align: left !important;">
        <span class="fw-bold text-white" style="font-size: 14.5px; padding: 7px 15px; border-radius: 10px; background: linear-gradient(135deg, #34d399 0%, #10b981 55%, #059669 100%); box-shadow: 0 3px 10px rgba(16, 185, 129, 0.25);">
            📋 ตรวจงาน: <?= htmlspecialchars($curr_as['title']) ?> (<?= htmlspecialchars($curr_as['class_group']) ?>)
        </span>
      <a href="?export_assign=<?= $assign_id ?>" class="btn btn-sm fw-bold" 
   style="border: 1px solid #cbd5e1 !important; border-radius: 9px !important; padding: 7px 14px !important; font-size: 13px !important; color: #334155 !important; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%) !important; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06) !important;">
    📥 Excel (.csv)
</a>

    </div>

    <!-- ตารางตรวจงาน: เว้นระยะห่างคอลัมน์สบายตา + รองรับมือถือ -->
    <div class="table-responsive" style="margin: 0 !important; padding: 0 !important;">
        <table class="table table-hover align-middle mb-0" style="min-width: 720px;">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width: 70px; padding: 14px 12px;">เลขที่</th>
                    <th style="min-width: 190px; padding: 14px 16px;">รหัส / ชื่อ-สกุล</th>
                    <th style="min-width: 170px; padding: 14px 16px;">สถานะ & ลิงก์งาน</th>
                    <th style="min-width: 310px; padding: 14px 16px;">ให้คะแนน (เต็ม <?= $curr_as['max_score'] ?>)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($work_list as $w): 
                    $is_late = ($w['submitted_at'] && $w['submitted_at'] > $curr_as['due_date']);
                ?>
                <tr id="std-<?= htmlspecialchars($w['student_id']) ?>">
                    <td class="text-center fw-bold text-secondary" style="padding: 14px 12px;">
                        <?= $w['number'] ?>
                    </td>
                    <td style="padding: 14px 16px;">
                        <div class="fw-bold text-dark" style="font-size: 14.5px;"><?= htmlspecialchars($w['fullname']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($w['student_id']) ?></small>
                    </td>
       <td style="padding: 14px 16px;">
   <?php if ($w['worrk_link']): ?>
       <div class="mb-1 d-flex flex-wrap gap-1">
           <?php if ($w['score'] !== null && $w['score'] !== ''): ?>
               <span class="badge rounded-pill" style="background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #ffffff !important; padding: 5px 11px;">
                   ✅ ตรวจแล้ว (<?= rtrim(rtrim(number_format((float)$w['score'], 2), '0'), '.') ?>/<?= $curr_as['max_score'] ?>)
               </span>
           <?php endif; ?>

           <?= $is_late 
               ? '<span class="badge rounded-pill" style="background: linear-gradient(135deg, #fde047, #f59e0b); color: #1e293b !important; padding: 5px 11px;">ส่งช้า</span>' 
               : '<span class="badge rounded-pill" style="background: linear-gradient(135deg, #34d399, #10b981); color: #ffffff !important; padding: 5px 11px;">ทันเวลา</span>' ?>
       </div>
       <div class="small text-muted mb-1" style="font-size: 12px;"><?= $w['submitted_at'] ?></div>
       <a href="<?= htmlspecialchars($w['worrk_link']) ?>" target="_blank" class="btn btn-sm fw-bold" 
          style="border: 1px solid #cbd5e1 !important; border-radius: 8px !important; padding: 4px 12px !important; font-size: 12.5px !important; color: #334155 !important; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%) !important; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06) !important;">
           🔗 เปิดงาน
       </a>
   <?php else: ?>
       <span class="badge rounded-pill" style="background: linear-gradient(135deg, #f87171, #dc2626); color: #ffffff !important; padding: 5px 12px;">ยังไม่ส่ง</span>
   <?php endif; ?>
</td>

                   <td style="padding: 14px 16px;">
    <?php if ($w['sub_id']): ?>
        <?php 
        $has_score = ($w['score'] !== null && $w['score'] !== '');
        $is_editing_grade = (isset($_GET['edit_grade']) && $_GET['edit_grade'] == $w['sub_id']);
        ?>

        <?php if ($has_score && !$is_editing_grade): ?>
            <!-- กรณีบันทึกคะแนนแล้ว -> ซ่อนช่องกรอก โชว์คะแนน + ปุ่มแก้ไข -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <span class="fw-bold text-success" style="font-size: 14.5px;">
                        ได้ <?= rtrim(rtrim(number_format((float)$w['score'], 2), '0'), '.') ?> / <?= $curr_as['max_score'] ?> คะแนน
                    </span>
                    <?php if (!empty($w['feadback'])): ?>
                        <div class="small text-muted mt-1">💬 <?= htmlspecialchars($w['feadback']) ?></div>
                    <?php endif; ?>
                </div>
                <a href="?sub_id=<?= $sub_id ?>&assign_id=<?= $assign_id ?>&edit_grade=<?= $w['sub_id'] ?>#std-<?= htmlspecialchars($w['student_id']) ?>" 
                   class="btn btn-sm fw-bold" 
                   style="border: 1px solid #cbd5e1 !important; border-radius: 8px !important; padding: 5px 12px !important; font-size: 12.5px !important; color: #334155 !important; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%) !important; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06) !important; white-space: nowrap;">
                    แก้ไข
                </a>
            </div>
        <?php else: ?>
            <!-- กรณียังไม่ให้คะแนน หรือ กดปุ่มแก้ไข -> แสดงช่องกรอกคะแนนและคอมเมนต์ -->
            <form method="POST" action="?sub_id=<?= $sub_id ?>&assign_id=<?= $assign_id ?>#std-<?= htmlspecialchars($w['student_id']) ?>" class="d-flex align-items-center gap-2">
                 <input type="hidden" name="submission_id" value="<?= $w['sub_id'] ?>">
                 <input type="number" name="score" value="<?= $w['score'] ?>" max="<?= $curr_as['max_score'] ?>" min="0" step="any" 
                        class="form-control form-control-sm text-center fw-bold" 
                        style="width: 88px; min-width: 88px; height: 36px; border-radius: 8px;" placeholder="คะแนน" required>
                 <input type="text" name="feadback" value="<?= htmlspecialchars($w['feadback'] ?? '') ?>" 
                        class="form-control form-control-sm" 
                        style="min-width: 150px; height: 36px; border-radius: 8px;" placeholder="เพิ่มคอมเมนต์ / ข้อเสนอแนะ...">
                 <button type="submit" name="save_grade" class="btn btn-sm fw-bold px-3" 
                         style="height: 36px; border: 1px solid #cbd5e1 !important; border-radius: 8px !important; white-space: nowrap; color: #334155 !important; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%) !important; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06) !important;">
                     บันทึก
                 </button>
                 <?php if ($is_editing_grade): ?>
                     <a href="?sub_id=<?= $sub_id ?>&assign_id=<?= $assign_id ?>#std-<?= htmlspecialchars($w['student_id']) ?>" class="btn btn-sm btn-light border" style="height: 36px; border-radius: 8px; display: inline-flex; align-items: center;">ยกเลิก</a>
                 <?php endif; ?>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <span class="text-muted small">-</span>
    <?php endif; ?>
</td>

                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

            <?php endif; ?>
        </div>
    </div>
</div>
       <!-- ปุ่มออกจากระบบด้านล่างสุด (แสดงเฉพาะบนหน้าจอมือถือเท่านั้น) -->
<div class="mobile-only-logout mt-4 mb-5 px-2">
    <a href="logout.php" class="btn btn-danger w-100 py-2 fw-bold shadow-sm" style="border-radius: 10px;" onclick="return confirm('ยืนยันออกจากระบบ?')">
        ออกจากระบบ
    </a>
</div>


    <script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchStudentInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const filter = this.value.toLowerCase().trim();
            const dataRows = document.querySelectorAll('#studentTable tbody tr.student-data-row');
            const dividerRows = document.querySelectorAll('#studentTable tbody tr.room-divider-row');

            // ซ่อนแถบคั่นห้องชั่วคราวขณะกำลังพิมพ์ค้นหา จะได้เห็นผลลัพธ์ชัดๆ
            dividerRows.forEach(div => {
                div.style.display = (filter === '') ? '' : 'none';
            });

            // กรองรายชื่อตามคำที่พิมพ์
            dataRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    }
});
</script>
</body>
</html>
