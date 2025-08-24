<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once '../phpmailer/PHPMailer.php';
require_once '../phpmailer/SMTP.php';
require_once '../phpmailer/Exception.php';

// Database connection
$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Fetch users in queue with 'waiting' status
$sql = "SELECT q.id as queue_id, u.id as user_id, u.name, u.email, s.name AS service_name, p.name AS provider_name, q.joined_time
        FROM queue q
        JOIN user u ON q.user_id = u.id
        JOIN provider_services ps ON q.provider_service_id = ps.id
        JOIN services s ON ps.service_id = s.id
        JOIN providers p ON ps.provider_id = p.id
        WHERE q.status = 'waiting'";
$result = $conn->query($sql);

if ($result->num_rows === 0) {
    echo "No users in queue.";
    exit;
}

// Load email config
$config = require '../config/config.php';

// Loop through users and notify
while ($row = $result->fetch_assoc()) {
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
        $mail->addAddress($row['email'], $row['name']);

        $subject = "Queue Notification for " . $row['service_name'];
        $body = "Dear {$row['name']},\n\nYou are currently in queue for:\n"
              . "Service: {$row['service_name']}\nProvider: {$row['provider_name']}\n"
              . "Joined at: {$row['joined_time']}\n\nPlease be ready.\n\n- Virtual Queue Team";

        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();

        // Log into notification_logs
        $stmt = $conn->prepare("INSERT INTO notification_logs (user_id, queue_id, email, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $row['user_id'], $row['queue_id'], $row['email'], $body);
        $stmt->execute();
        $stmt->close();

        echo "✅ Notification sent to: {$row['email']}<br>";
    } catch (Exception $e) {
        echo "❌ Failed to notify {$row['email']}: {$mail->ErrorInfo}<br>";
    }
}
$conn->close();
?>
