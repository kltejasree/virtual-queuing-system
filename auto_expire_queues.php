<?php
include __DIR__ . '/config/db.php';

$max_wait_seconds = 1200; // 30 minutes

// 1️⃣ Step: Expire old queues
$update_sql = "UPDATE queue 
               SET status='expired' 
               WHERE status='active' AND TIMESTAMPDIFF(SECOND, joined_time, NOW()) > ?";
$stmt = $conn->prepare($update_sql);
$stmt->bind_param("i", $max_wait_seconds);
$stmt->execute();

// 2️⃣ Step: Fetch only newly expired queues (not yet notified)
$sql = "SELECT q.id, q.user_id, ps.service_name, u.email, u.name 
        FROM queue q
        JOIN user u ON q.user_id = u.id
        JOIN provider_services ps ON q.provider_service_id = ps.id
        WHERE q.status = 'expired' 
          AND q.notified = 0 
          AND TIMESTAMPDIFF(SECOND, q.joined_time, NOW()) > ?";
$stmt2 = $conn->prepare($sql);
$stmt2->bind_param("i", $max_wait_seconds);
$stmt2->execute();
$result = $stmt2->get_result();

while ($row = $result->fetch_assoc()) {
    $to = $row['email'];
    $subject = "Queue Expired Notification";
    $message = "Hi " . $row['name'] . ",\n\n"
             . "Your queue for service '" . $row['service_name'] . "' has expired due to inactivity.\n\n"
             . "You can rejoin the queue from your dashboard.\n\n"
             . "Regards,\nVirtual Queue Team";

    $headers = "From: no-reply@yourdomain.com\r\n" .
               "Reply-To: no-reply@yourdomain.com\r\n" .
               "X-Mailer: PHP/" . phpversion();

    mail($to, $subject, $message, $headers);

    // 3️⃣ Step: Mark this queue entry as notified
    $update_notify = $conn->prepare("UPDATE queue SET notified = 1 WHERE id = ?");
    $update_notify->bind_param("i", $row['id']);
    $update_notify->execute();
    $update_notify->close();
}

$stmt->close();
$stmt2->close();
$conn->close();
?>



