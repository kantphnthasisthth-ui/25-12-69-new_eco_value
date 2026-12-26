<?php
session_start();
date_default_timezone_set('Asia/Bangkok');

$h = 'sql106.infinityfree.com';
$d = 'if0_43564926_homework_tracker';
$u = 'if0_43564926';
$p = 'ZPsCkh0hp9ZuooJ';

try {
    $pdo = new PDO('mysql:host='.$h.';dbname='.$d.';charset=utf8mb4', $u, $p);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('เชื่อมต่อฐานข้อมูลล้มเหลว: ' . $e->getMessage());
}
?>
