<?php
define('LINE_ACCESS_TOKEN', 'HElfvBgRJniqLv6nsFSgo3qAB4nRG/Y/qT3r7VKEmKB0cPgjGNBHqhju+y0VAxqZ1p/m/Sb0tnYcUzFa6roc1n5EpA11HIkHgUSDJNjY5UoxBWyQiMH0gmDnYWhJZYLfEj56jzHIhUIAyNS6fA2P1AdB04t89/1O/w1cDnyilFU=');

function sendLinePush($lineUserId, $messageText) {
    if (empty($lineUserId) || empty(LINE_ACCESS_TOKEN)) {
        return false;
    }

    $url = 'https://' . 'api.line.me' . '/v2/bot/message/push';
    $data = [
        'to' => $lineUserId,
        'messages' => [
            ['type' => 'text', 'text' => $messageText]
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . LINE_ACCESS_TOKEN
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}
?>
