<?php
// set-webhook.php
$token = '8773828527:AAHQvOCYktukto7jUtck56fIsmaAcLIWz4U';
$webhookUrl = 'https://itchy-forks-swim.loca.lt/api/telegram/webhook';

$url = "https://api.telegram.org/bot{$token}/setWebhook?url={$webhookUrl}";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Response: $response\n";
if ($error) {
    echo "CURL Error: $error\n";
}
