<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';
require_once 'phpqrcode/qrlib.php';

$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) die("You must be logged in to join the queue.");

$provider_service_id = intval($_GET['provider_service_id'] ?? 0);
if (!$provider_service_id) die("Invalid service selected.");

$stmt = $conn->prepare("SELECT id FROM queue WHERE user_id = ? AND provider_service_id = ? AND status = 'waiting'");
$stmt->bind_param("ii", $user_id, $provider_service_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->close();
    die("You are already in the queue for this service.");
}
$stmt->close();

$stmt = $conn->prepare("INSERT INTO queue (user_id, provider_service_id, joined_time, status) VALUES (?, ?, NOW(), 'waiting')");
$stmt->bind_param("ii", $user_id, $provider_service_id);
$stmt->execute();
$queue_id = $stmt->insert_id;
$stmt->close();

$stmt = $conn->prepare("SELECT joined_time FROM queue WHERE id = ?");
$stmt->bind_param("i", $queue_id);
$stmt->execute();
$joined_time = $stmt->get_result()->fetch_assoc()['joined_time'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS position FROM queue WHERE provider_service_id = ? AND joined_time <= ?");
$stmt->bind_param("is", $provider_service_id, $joined_time);
$stmt->execute();
$position = $stmt->get_result()->fetch_assoc()['position'] ?? 1;
$stmt->close();

$estimated_wait = ($position - 1) * 5;

$stmt = $conn->prepare("SELECT name, email FROM user WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_info = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("
    SELECT s.name AS service_name, p.name AS provider_name
    FROM provider_services ps
    JOIN services s ON ps.service_id = s.id
    JOIN providers p ON ps.provider_id = p.id
    WHERE ps.id = ?
");
$stmt->bind_param("i", $provider_service_id);
$stmt->execute();
$info = $stmt->get_result()->fetch_assoc();
$stmt->close();

$token = bin2hex(random_bytes(8));
$stmt = $conn->prepare("INSERT INTO qr_tokens (token, queue_id, user_id, provider_service_id) VALUES (?, ?, ?, ?)");
$stmt->bind_param("siii", $token, $queue_id, $user_id, $provider_service_id);
$stmt->execute();
$stmt->close();

$qr_dir = "qr_codes/";
if (!is_dir($qr_dir)) mkdir($qr_dir, 0777, true);
$qr_file = $qr_dir . "queue_$queue_id.png";
// OLD - Mismatch!
// NEW - Corrected path (same as where scanner exists)
$qr_url = $token;  // Just the token itself
QRcode::png($qr_url, $qr_file, QR_ECLEVEL_L, 4);

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $config = require 'config/config.php';
    $mail->Username = $config['mail_username'];
    $mail->Password = $config['mail_password'];
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('yourgmail@gmail.com', 'Virtual Queue');
    $mail->addAddress($user_info['email'], $user_info['name']);

    $mail->Subject = 'Queue Confirmation';
    $mail->Body = "Dear {$user_info['name']},\n\n"
        . "You have successfully joined the queue.\n"
        . "Service: {$info['service_name']}\n"
        . "Provider: {$info['provider_name']}\n"
        . "Your position: $position\nEstimated wait time: $estimated_wait mins\n\n"
        . "Please show this QR code when requested.\n\n"
        . "Thank you,\nVirtual Queue Team";

    $mail->addAttachment($qr_file, "Queue_QR.png");
    $mail->send();
} catch (Exception $e) {
    error_log("Mail Error: " . $mail->ErrorInfo);
}

$_SESSION['flash_message'] = "You have joined the queue! Check your email for the QR code.";
header("Location: queue_confirm.php?queue_id=$queue_id");
exit();
