<?php
require 'db.php';
require 'line_helper.php';

$content = file_get_contents('php://input');
$events = json_decode($content, true);

if (!empty($events['events'])) {
    foreach ($events['events'] as $event) {
        if ($event['type'] === 'message' && $event['message']['type'] === 'text') {
            $userId = $event['source']['userId'];
            $replyToken = $event['replyToken'];
            $text = trim($event['message']['text']);
            $replyMsg = '';

            // 1. นักศึกษาพิมพ์รหัสนักศึกษา (เช่น 68319100022)
            if (preg_match('/^\d{8,15}$/', $text)) {
                $stmt = $pdo->prepare("SELECT fullname FROM students WHERE student_id = ? LIMIT 1");
                $stmt->execute([$text]);
                $stu = $stmt->fetch();

                if ($stu) {
                    $upd = $pdo->prepare("UPDATE students SET line_user_id = ? WHERE student_id = ?");
                    $upd->execute([$userId, $text]);
                    $replyMsg = "✅ ผูกบัญชีนักศึกษาสำเร็จ!\nชื่อ: " . $stu['fullname'] . "\nระบบจะแจ้งเตือนทันทีเมื่อครูสั่งงานใหม่ครับ";
                } else {
                    $replyMsg = "❌ ไม่พบรหัสนักศึกษา " . $text . " ในระบบ กรุณาตรวจสอบอีกครั้ง";
                }
            }
            // 2. ครูพิมพ์ "ครู:ชื่อผู้ใช้" (เช่น ครู:admin)
            elseif (mb_strpos($text, 'ครู:') === 0) {
                $username = trim(mb_substr($text, 4));
                $stmt = $pdo->prepare("SELECT id, teacher_name FROM teachers WHERE username = ? LIMIT 1");
                $stmt->execute([$username]);
                $tea = $stmt->fetch();

                if ($tea) {
                    $upd = $pdo->prepare("UPDATE teachers SET line_user_id = ? WHERE id = ?");
                    $upd->execute([$userId, $tea['id']]);
                    $replyMsg = "✅ ผูกบัญชีครูผู้สอนสำเร็จ!\nชื่อ: " . $tea['teacher_name'] . "\nระบบจะแจ้งเตือนทันทีเมื่อมีนักศึกษาส่งงานครับ";
                } else {
                    $replyMsg = "❌ ไม่พบชื่อผู้ใช้ครู '" . $username . "' ในระบบ";
                }
            } else {
                $replyMsg = "📌 วิธีเชื่อมต่อแจ้งเตือนระบบส่งงาน:\n• นักศึกษา: พิมพ์รหัสนักศึกษาของคุณส่งมาได้เลย\n• ครูผู้สอน: พิมพ์ ครู:ชื่อผู้ใช้ (เช่น ครู:somchai)";
            }

            $ch = curl_init('https://line.me');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'replyToken' => $replyToken,
                'messages' => [['type' => 'text', 'text' => $replyMsg]]
            ]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . LINE_ACCESS_TOKEN
            ]);
            curl_exec($ch);
            curl_close($ch);
        }
    }
}
echo "OK";
?>
