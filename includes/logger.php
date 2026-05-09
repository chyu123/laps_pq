<?php
// includes/logger.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/db.php';
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

function logAction($username, $target_pc, $action, $status) {
    $pdo = getPDO();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    
    $stmt = $pdo->prepare("INSERT INTO logs (tech_username, ip_address, target_pc, action, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$username, $ip, $target_pc, $action, $status]);
    
    // Send email alert
    sendAlertEmail($username, $ip, $target_pc, $action, $status);
}

function sendAlertEmail($username, $ip, $target_pc, $action, $status) {
    $settings = getSettings();
    $to = $settings['alert_email_to'] ?? '';
    $from = $settings['alert_email_from'] ?? 'laps-portal@localhost';
    
    // SMTP fields
    $smtp_host = $settings['smtp_host'] ?? '';
    $smtp_port = $settings['smtp_port'] ?? 587;
    $smtp_user = $settings['smtp_user'] ?? '';
    $smtp_pass = $settings['smtp_pass'] ?? '';
    $smtp_secure = $settings['smtp_secure'] ?? PHPMailer::ENCRYPTION_STARTTLS;
    
    if (empty($to)) return;
    
    $subject = "LAPS Portal Alert: User $username performed $action";
    $message = "Time: " . date('Y-m-d H:i:s') . "\n";
    $message .= "User: $username\n";
    $message .= "IP Address: $ip\n";
    $message .= "Target PC: " . ($target_pc ?: 'N/A') . "\n";
    $message .= "Action: $action\n";
    $message .= "Status: $status\n";
    
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        // Fallback or just return if not installed yet
        @mail($to, $subject, $message, "From: $from\r\n");
        return;
    }
    
    $mail = new PHPMailer(true);
    try {
        if (!empty($smtp_host)) {
            $mail->isSMTP();
            $mail->Host       = $smtp_host;
            $mail->SMTPAuth   = !empty($smtp_user);
            $mail->Username   = $smtp_user;
            $mail->Password   = $smtp_pass;
            $mail->SMTPSecure = $smtp_secure;
            $mail->Port       = $smtp_port;
        }
        
        $mail->setFrom($from);
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        
        $mail->send();
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
    }
}
