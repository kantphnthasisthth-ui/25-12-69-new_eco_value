<?php
require_once 'db.php';
require_once 'line_helper.php';

$msg = '';
$status = '';

// รับค่า role และ code ทั้งแบบส่งตรง และแบบที่ LINE LIFF ห่อไว้ใน liff.state
if (!empty($_GET['liff_state'])) {
    parse_str(ltrim($_GET['liff_state'], '?'), $liff_params);
} elseif (!empty($_GET['liff.state'])) {
    parse_str(ltrim($_GET['liff.state'], '?'), $liff_params);
} else {
    $liff_params = [];
}

$auto_role = $_GET['role'] ?? ($liff_params['role'] ?? ($_POST['role'] ?? ''));
$auto_code = trim($_GET['code'] ?? ($liff_params['code'] ?? ($_POST['user_code'] ?? '')));
$locked_fullname = '';

// ค้นหาชื่อจริงจากฐานข้อมูลเพื่อนำมาโชว์ยืนยัน
if ($auto_code !== '' && ($auto_role === 'student' || $auto_role === 'teacher')) {
    if ($auto_role === 'student') {
        $stmt_chk = $pdo->prepare("SELECT fullname FROM students WHERE student_id = ?");
        $stmt_chk->execute([$auto_code]);
        $row_chk = $stmt_chk->fetch();
        if ($row_chk) $locked_fullname = $row_chk['fullname'];
    } else {
        $stmt_chk = $pdo->prepare("SELECT teacher_name FROM teachers WHERE username = ?");
        $stmt_chk->execute([$auto_code]);
        $row_chk = $stmt_chk->fetch();
        if ($row_chk) $locked_fullname = $row_chk['teacher_name'];
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $line_uid = trim($_POST['line_user_id'] ?? '');
    $role     = $_POST['role'] ?? '';
    $code     = trim($_POST['user_code'] ?? '');

    if ($line_uid === '' || $code === '' || ($role !== 'student' && $role !== 'teacher')) {
        $status = 'danger';
        $msg = 'ข้อมูลไม่ครบถ้วน กรุณากดเชื่อมต่อผ่านปุ่มในระบบอีกครั้ง';
    } else {
        if ($role === 'student') {
            $stmt = $pdo->prepare("SELECT id, fullname FROM students WHERE student_id = ?");
            $stmt->execute([$code]);
            $user = $stmt->fetch();

            if ($user) {
                $upd = $pdo->prepare("UPDATE students SET line_user_id = ? WHERE student_id = ?");
                $upd->execute([$line_uid, $code]);
                $status = 'success';
                $msg = "✅ เชื่อมต่อบัญชีนักศึกษา ({$user['fullname']}) สำเร็จแล้ว!";
                sendLinePush($line_uid, "✅ เชื่อมต่อระบบส่งงานสำเร็จ!\nชื่อ: {$user['fullname']}\nรหัสนักศึกษา: {$code}\nระบบจะแจ้งเตือนทันทีเมื่อครูสั่งงานใหม่ครับ");
            } else {
                $status = 'danger';
                $msg = '❌ ไม่พบรหัสนักศึกษานี้ในระบบ';
            }
                } else {
            $stmt = $pdo->prepare("SELECT id, teacher_name FROM teachers WHERE username = ?");
            $stmt->execute([$code]);
            $user = $stmt->fetch();

            if ($user) {
                $upd = $pdo->prepare("UPDATE teachers SET line_user_id = ? WHERE username = ?");
                $upd->execute([$line_uid, $code]);
                $status = 'success';
                $msg = "✅ เชื่อมต่อบัญชีครูผู้สอน ({$user['teacher_name']}) สำเร็จแล้ว!";
                sendLinePush($line_uid, "✅ เชื่อมต่อระบบส่งงานสำเร็จ!\nครูผู้สอน: {$user['teacher_name']}\nระบบจะแจ้งเตือนทันทีเมื่อมีนักศึกษาส่งงานครับ");
            } else {
                $status = 'danger';
                $msg = '❌ ไม่พบ Username ครูผู้สอนนี้ในระบบ';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เชื่อมต่อแจ้งเตือน LINE - ระบบติดตามการส่งงาน</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Prompt', sans-serif;
            background: radial-gradient(circle at top left, #dcfce7 0%, #f0fdf4 45%, #bbf7d0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #1e293b;
        }
        .connect-card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 22px 50px rgba(6, 199, 85, 0.18), 0 4px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(6, 199, 85, 0.22);
            max-width: 410px;
            width: 100%;
            overflow: hidden;
        }
        .card-top {
            background: linear-gradient(135deg, #2ee872 0%, #06C755 52%, #03963e 100%);
            color: #ffffff;
            padding: 30px 20px 24px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        /* แสงสว่างนุ่มๆ ด้านบนของหัวการ์ด */
        .card-top::before {
            content: "";
            position: absolute;
            top: -45px;
            right: -35px;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(255,255,255,0.38) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .card-top::after {
            content: "";
            position: absolute;
            bottom: -55px;
            left: -40px;
            width: 140px;
            height: 140px;
            background: radial-gradient(circle, rgba(255,255,255,0.22) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .line-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3.5px solid #ffffff;
            object-fit: cover;
            margin: 0 auto 10px auto;
            display: block;
            background: #ffffff;
            box-shadow: 0 0 0 5px rgba(255, 255, 255, 0.22), 0 10px 22px rgba(3, 150, 62, 0.35);
            position: relative;
            z-index: 1;
        }
        .line-name { font-size: 19px; font-weight: 700; margin-bottom: 2px; text-shadow: 0 1px 3px rgba(0,0,0,0.14); position: relative; z-index: 1; }
        .line-sub { font-size: 13px; opacity: 0.95; position: relative; z-index: 1; }
        .card-body { padding: 24px 24px 28px; }
        .locked-box {
            background: linear-gradient(180deg, #f0fdf4 0%, #e6fcf0 100%);
            border: 1.5px solid #86efac;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 18px;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.8);
        }
        .role-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            font-size: 13px;
            color: #15803d;
            font-weight: 500;
        }
        .badge-role {
            background: linear-gradient(135deg, #22e06b, #06C755);
            color: #ffffff;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            box-shadow: 0 3px 8px rgba(6, 199, 85, 0.3);
        }
        .user-fullname { font-size: 17px; font-weight: 700; color: #052e16; margin-bottom: 4px; }
        .user-code { font-size: 14px; color: #166534; }
        .btn-confirm {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 14px;
            font-family: 'Prompt', sans-serif;
            font-size: 15px;
            font-weight: 700;
            color: #ffffff;
            background: linear-gradient(135deg, #2ee872 0%, #06C755 52%, #03963e 100%);
            box-shadow: 0 8px 20px rgba(6, 199, 85, 0.38), inset 0 1px 1px rgba(255, 255, 255, 0.4);
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-confirm:hover:not(:disabled) {
            transform: translateY(-1.5px);
            box-shadow: 0 12px 26px rgba(6, 199, 85, 0.48), inset 0 1px 1px rgba(255, 255, 255, 0.5);
        }
        .btn-confirm:disabled {
            background: linear-gradient(135deg, #cbd5e1, #94a3b8);
            box-shadow: none;
            cursor: not-allowed;
        }
        .alert-box {
            padding: 14px 16px;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 600;
            text-align: center;
            margin-bottom: 16px;
            line-height: 1.5;
        }
        .alert-success { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
        .alert-danger { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }
        .alert-warning { background: #fef9c3; color: #a16207; border: 1px solid #fde047; }
    </style>
</head>
<body>
<div class="connect-card">
    <div class="card-top">
        <img id="linePic" src="data:image/svg+xml;utf8,<svg xmlns='http://w3.org' viewBox='0 0 100 100'><circle cx='50' cy='50' r='50' fill='%2306C755'/><text x='50' y='58' font-size='26' font-weight='bold' font-family='sans-serif' fill='white' text-anchor='middle'>LINE</text></svg>" class="line-avatar" alt="LINE">
        <div class="line-name" id="lineName">เชื่อมต่อแจ้งเตือน LINE</div>
        <div class="line-sub" id="lineSub">กำลังเชื่อมต่อกับ LINE...</div>
    </div>

    <div class="card-body">
        <?php if ($msg): ?>
            <div class="alert-box alert-<?= $status ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <?php if ($status === 'success'): ?>
            <button type="button" onclick="closePage()" class="btn-confirm">
                ปิดหน้าต่างนี้ กลับสู่ระบบ ✅
            </button>
        <?php elseif ($locked_fullname !== ''): ?>
            <form method="POST">
                <input type="hidden" name="line_user_id" id="lineUserId" required>
                <input type="hidden" name="role" value="<?= htmlspecialchars($auto_role) ?>">
                <input type="hidden" name="user_code" value="<?= htmlspecialchars($auto_code) ?>">

                <div class="locked-box">
                    <div class="role-row">
                        <span>ข้อมูลบัญชีผู้ใช้งาน (ล็อกอัตโนมัติ)</span>
                        <span class="badge-role"><?= $auto_role === 'student' ? 'นักศึกษา' : 'ครูผู้สอน' ?></span>
                    </div>
                    <div class="user-fullname"><?= htmlspecialchars($locked_fullname) ?></div>
                    <div class="user-code">
                        <?= $auto_role === 'student' ? 'รหัสนักศึกษา' : 'Username' ?>: <strong><?= htmlspecialchars($auto_code) ?></strong>
                    </div>
                </div>

                <button type="submit" id="submitBtn" class="btn-confirm" disabled>
                    ⏳ กำลังโหลดข้อมูล LINE...
                </button>
            </form>
        <?php else: ?>
            <div class="alert-box alert-warning" style="margin-bottom: 0;">
                ⚠️ กรุณากดปุ่ม <strong>"เชื่อมต่อ LINE"</strong> จากหน้าเว็บระบบส่งงาน<br>
                เพื่อให้ระบบดึงชื่อและรหัสของคุณอัตโนมัติครับ
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
const LIFF_ID = "2012883702-7BcIejiK";

function closePage() {
    if (typeof liff !== 'undefined' && liff.isInClient()) {
        liff.closeWindow();
    } else {
        window.close();
    }
}

function startLiffProcess() {
    liff.init({ liffId: LIFF_ID }).then(() => {
        if (!liff.isLoggedIn()) {
            document.getElementById('lineSub').textContent = "กำลังพาท่านไปเข้าสู่ระบบ LINE...";
            liff.login({ redirectUri: window.location.href });
            return;
        }
        liff.getProfile().then(profile => {
            document.getElementById('lineName').textContent = profile.displayName;
            document.getElementById('lineSub').textContent = "พร้อมเชื่อมต่อแจ้งเตือนแล้ว";
            if (profile.pictureUrl) {
                document.getElementById('linePic').src = profile.pictureUrl;
            }
            const uidInput = document.getElementById('lineUserId');
            const submitBtn = document.getElementById('submitBtn');
            if (uidInput && submitBtn) {
                uidInput.value = profile.userId;
                submitBtn.disabled = false;
                submitBtn.textContent = "✅ ยืนยันเชื่อมต่อ LINE บัญชีนี้";
            }
        }).catch(err => {
            document.getElementById('lineSub').textContent = "โหลดโปรไฟล์ไม่สำเร็จ: " + err.message;
        });
    }).catch(err => {
        document.getElementById('lineSub').textContent = "เชื่อมต่อ LIFF ผิดพลาด: " + err.message;
    });
}

// โหลด LINE LIFF SDK แบบต่อสตริง (ป้องกันลิงก์โดนตัดคำ 100%)
const sdkScript = document.createElement('script');
sdkScript.src = "https://" + "static." + "line-scdn." + "net/liff/edge/2/sdk.js";
sdkScript.onload = startLiffProcess;
sdkScript.onerror = function() {
    document.getElementById('lineSub').textContent = "❌ โหลดระบบ LINE ไม่สำเร็จ กรุณารีเฟรชหน้านี้";
};
document.head.appendChild(sdkScript);
</script>
</body>
</html>
