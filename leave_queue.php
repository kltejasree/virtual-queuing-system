<?php
/*
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_id = $_SESSION['user_id'];
$queue_id = intval($_POST['queue_id'] ?? 0);

if (!$queue_id) {
    die("Invalid request.");
}

// Check if queue belongs to user and status is waiting
$stmt = $conn->prepare("SELECT status FROM queue WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $queue_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    die("Queue not found or you do not have permission.");
}

$row = $result->fetch_assoc();
if ($row['status'] != 'waiting') {
    die("You can only leave queues that are waiting.");
}
$stmt->close();

// Update status to canceled
$stmt = $conn->prepare("UPDATE queue SET status = 'canceled' WHERE id = ?");
$stmt->bind_param("i", $queue_id);
$stmt->execute();
$stmt->close();

$conn->close();

header("Location: user_dashboard.php");
exit();
?>*/
// After updating queue status to 'left'
// Include PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/phpmailer/Exception.php';
require __DIR__ . '/phpmailer/PHPMailer.php';
require __DIR__ . '/phpmailer/SMTP.php';
require __DIR__ . '/config/db.php';

// Config for mail (optional config.php use)
$mail_username = 'your_email@gmail.com'; // replace with your Gmail
$mail_password = 'your_app_password';    // replace with App Password

// Get queue_id from GET or POST
if (isset($_POST['queue_id'])) {
    $queue_id = intval($_POST['queue_id']);
} elseif (isset($_GET['queue_id'])) {
    $queue_id = intval($_GET['queue_id']);
} else {
    die("Error: queue_id not provided.");
}

// Fetch provider_service_id for this queue
$sql = "SELECT provider_service_id FROM queue WHERE id = $queue_id";
$result = $conn->query($sql);
if (!$result || $result->num_rows === 0) {
    die("Invalid queue_id.");
}
$row = $result->fetch_assoc();
$provider_service_id = $row['provider_service_id'];

// Mark user as 'left' and update timestamp
$update = "UPDATE queue SET status = 'left' WHERE id = $queue_id";
$conn->query($update);

// Now notify next 5 waiting users
$sql_next = "SELECT u.email, u.name
             FROM queue q
             JOIN user u ON q.user_id = u.id
             WHERE q.provider_service_id = $provider_service_id
             AND q.status = 'waiting'
             ORDER BY q.joined_time ASC
             LIMIT 5";
$result_next = $conn->query($sql_next);

function sendMail($to, $name, $subject, $body, $mail_username, $mail_password) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $mail_username;
        $mail->Password = $mail_password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom($mail_username, 'Virtual Queue');
        $mail->addAddress($to, $name);
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
    } catch (Exception $e) {
        error_log("Mail Error: {$mail->ErrorInfo}");
    }
}

if ($result_next && $result_next->num_rows > 0) {
    while ($row = $result_next->fetch_assoc()) {
        $to = $row['email'];
        $name = $row['name'];
        $subject = "Queue Update: Your turn is coming soon!";
        $message = "Hi {$name},\n\nA user before you has just left the queue. Your turn is coming soon, please be ready.\n\n– Virtual Queue Team";

        sendMail($to, $name, $subject, $message, $mail_username, $mail_password);
    }
    echo "✅ Next 5 users notified.";
} else {
    echo "⚠️ No users found in the queue.";
}

$conn->close();
?>