<?php
/*
session_start();

if (!isset($_SESSION['admin_id']) || !$_SESSION['is_admin']) {
    header("Location: ../admin_login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$queue_id = intval($_POST['queue_id'] ?? 0);

if ($queue_id > 0) {
    $stmt = $conn->prepare("UPDATE queue SET status = 'served', served_time = NOW() WHERE id = ?");
    $stmt->bind_param("i", $queue_id);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
header("Location: admin_dashboard.php");
exit();
*/
// After marking status = 'served'
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../phpmailer/PHPMailer.php';
require_once __DIR__ . '/../../phpmailer/SMTP.php';
require_once __DIR__ . '/../../phpmailer/Exception.php';
require_once __DIR__ . '/../../config/db.php';

$config = require __DIR__ . '/../../config/config.php';

// Get queue_id from POST or GET
if (isset($_POST['queue_id'])) {
    $queue_id = intval($_POST['queue_id']);
} elseif (isset($_GET['queue_id'])) {
    $queue_id = intval($_GET['queue_id']);
} else {
    die("Error: queue_id not provided.");
}

// Fetch user, provider_service_id from queue
$sql = "SELECT q.id as queue_id, q.provider_service_id, u.id as user_id, u.name, u.email
        FROM queue q
        JOIN user u ON q.user_id = u.id
        WHERE q.id = $queue_id";

$result = $conn->query($sql);

if ($result->num_rows === 0) {
    die("Error: Queue entry not found.");
}

$row = $result->fetch_assoc();
$provider_service_id = $row['provider_service_id'];
$user_email = $row['email'];
$user_name = $row['name'];
$user_id = $row['user_id'];

// Mark as served
$conn->query("UPDATE queue SET status = 'served' WHERE id = $queue_id");

// Send "You have been served" email
$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $config['mail_username'];
    $mail->Password = $config['mail_password'];
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('yourgmail@gmail.com', 'Virtual Queue');
    $mail->addAddress($user_email, $user_name);

    $mail->Subject = "You have been served!";
    $mail->Body = "Hi $user_name,\n\nYou have been successfully served. Thank you for visiting.\n\n– Virtual Queue Team";

    $mail->send();

    echo "✅ $user_name has been marked served and notified.<br>";
} catch (Exception $e) {
    echo "❌ Error sending email to served user: {$mail->ErrorInfo}<br>";
}

// Notify next 5 waiting users
$next_sql = "SELECT u.name, u.email 
             FROM queue q
             JOIN user u ON q.user_id = u.id
             WHERE q.provider_service_id = $provider_service_id AND q.status = 'waiting'
             ORDER BY q.joined_time ASC
             LIMIT 5";

$next_result = $conn->query($next_sql);

while ($next = $next_result->fetch_assoc()) {
    $next_mail = new PHPMailer(true);
    try {
        $next_mail->isSMTP();
        $next_mail->Host = 'smtp.gmail.com';
        $next_mail->SMTPAuth = true;
        $next_mail->Username = $config['mail_username'];
        $next_mail->Password = $config['mail_password'];
        $next_mail->SMTPSecure = 'tls';
        $next_mail->Port = 587;

        $next_mail->setFrom('yourgmail@gmail.com', 'Virtual Queue');
        $next_mail->addAddress($next['email'], $next['name']);

        $next_mail->Subject = "Your turn is coming soon!";
        $next_mail->Body = "Hi {$next['name']},\n\nA customer ahead of you has just been served. Your turn is coming soon. Please be ready!\n\n– Virtual Queue Team";

        $next_mail->send();
        echo "📩 Notified: {$next['email']}<br>";
    } catch (Exception $e) {
        echo "❌ Failed to notify {$next['email']}: {$next_mail->ErrorInfo}<br>";
    }
}

$conn->close();
?>
