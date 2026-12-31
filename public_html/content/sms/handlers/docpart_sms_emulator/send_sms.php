<?php
/**
 * Docpart SMS Эмулятор: вместо SMS отправляет письмо на e-mail из настроек sms_api.
 */

require_once $_SERVER['DOCUMENT_ROOT'].'/config.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/lib/PHPMailer/Exception.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/lib/PHPMailer/PHPMailer.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

$DP_Config = new DP_Config();

try {
    $db_link = new PDO(
        'mysql:host='.$DP_Config->host.';dbname='.$DP_Config->db,
        $DP_Config->user,
        $DP_Config->password,
    );
} catch (PDOException $e) {
    exit(json_encode(['status' => false, 'message' => 'Error']));
}

$db_link->query('SET NAMES utf8;');

if (($_POST['check'] ?? '') !== $DP_Config->secret_succession) {
    exit(json_encode(['status' => false, 'message' => 'Forbidden']));
}

$sms_api_query = $db_link->prepare('SELECT * FROM `sms_api` WHERE `handler` = ?;');
$sms_api_query->execute(['docpart_sms_emulator']);
$sms_api = $sms_api_query->fetch(PDO::FETCH_ASSOC);

if ($sms_api === false) {
    exit(json_encode(['status' => false, 'message' => 'SMS operator not found']));
}

$parameters_values = json_decode((string) ($sms_api['parameters_values'] ?? ''), true);
if (!is_array($parameters_values)) {
    $parameters_values = [];
}

$emulator_email = trim((string) ($parameters_values['email'] ?? ''));
if ($emulator_email === '' || filter_var($emulator_email, FILTER_VALIDATE_EMAIL) === false) {
    exit(json_encode(['status' => false, 'message' => 'Укажите корректный E-mail в настройках эмулятора SMS']));
}

if (strtolower(trim((string) $DP_Config->smtp_mode)) === 'disabled' || trim((string) $DP_Config->smtp_host) === '') {
    exit(json_encode(['status' => false, 'message' => 'SMTP не настроен']));
}

$phone = trim((string) ($_POST['main_field'] ?? ''));
$body = trim((string) ($_POST['body'] ?? ''));

if ($phone === '' || $body === '') {
    exit(json_encode(['status' => false, 'message' => 'Получены некорректные данные']));
}

$subject = '[Docpart SMS Emulator] '.$phone;
$html_body = '<p><strong>Docpart SMS Emulator</strong></p>'
    .'<p><strong>Телефон:</strong> '.htmlspecialchars($phone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</p>'
    .'<p><strong>Сообщение:</strong></p>'
    .'<pre>'.htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</pre>'
    .'<p><strong>Время:</strong> '.date('d.m.Y H:i:s').'</p>';
$plain_body = "SMS на {$phone}:\n\n{$body}";

ob_start();
$mail = new PHPMailer(true);

try {
    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host = $DP_Config->smtp_host;
    $mail->SMTPAuth = true;
    $mail->Username = $DP_Config->smtp_username;
    $mail->Password = $DP_Config->smtp_password;
    $mail->Port = $DP_Config->smtp_port;

    $encryption = strtolower(trim((string) $DP_Config->smtp_encryption));
    if (in_array($encryption, ['ssl', 'smtps'], true)) {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    } elseif (in_array($encryption, ['tls', 'starttls'], true)) {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    }

    $mail->setFrom($DP_Config->from_email, $DP_Config->from_name);
    $mail->addAddress($emulator_email);
    $mail->addReplyTo($DP_Config->from_email, $DP_Config->from_name);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $html_body;
    $mail->AltBody = $plain_body;
    $mail->send();
    ob_end_clean();

    exit(json_encode(['status' => true, 'message' => '']));
} catch (Exception $e) {
    $error = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage();
    ob_end_clean();

    exit(json_encode(['status' => false, 'message' => $error]));
}
