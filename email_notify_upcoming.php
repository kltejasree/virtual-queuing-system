<?php
/*
include __DIR__ . '/config/db.php';

$avg_service_time = 5; // in minutes

$sql = "SELECT q.id, q.user_id, u.name, u.email, q.joined_time, 
               TIMESTAMPDIFF(MINUTE, q.joined_time, NOW()) AS waited_minutes,
               (SELECT COUNT(*) FROM queue q2 
                WHERE q2.provider_service_id = q.provider_service_id 
                AND q2.status = 'waiting' 
                AND q2.joined_time <= q.joined_time) AS position
        FROM queue q
        JOIN user u ON q.user_id = u.id
        WHERE q.status = 'waiting' AND q.notified_upcoming = 0";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    $position = $row['position'];
    $estimated_wait = ($position - 1) * $avg_service_time;

    if ($estimated_wait <= 5) {
        $to = $row['email'];
        $subject = "Your turn is coming soon!";
        $message = "Hi {$row['name']},\n\nYour turn in the virtual queue is coming up shortly. Please be prepared.\n\n- Virtual Queue Team";

        $headers = "From: no-reply@yourdomain.com\r\n";
        mail($to, $subject, $message, $headers);

        // Mark as notified
        $conn->query("UPDATE queue SET notified_upcoming = 1 WHERE id = {$row['id']}");
    }
}

$conn->close();
?>*/
include __DIR__ . '/config/db.php';

$avg_service_time = 5; // in minutes

// 1️⃣ NOTIFY users 10 mins before their turn (already existing logic - ENHANCED)
$sql = "SELECT q.id, q.user_id, u.name, u.email, q.joined_time, 
               TIMESTAMPDIFF(MINUTE, q.joined_time, NOW()) AS waited_minutes,
               (SELECT COUNT(*) FROM queue q2 
                WHERE q2.provider_service_id = q.provider_service_id 
                AND q2.status = 'waiting' 
                AND q2.joined_time <= q.joined_time) AS position
        FROM queue q
        JOIN user u ON q.user_id = u.id
        WHERE q.status = 'waiting' AND q.notified_upcoming = 0";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    $position = $row['position'];
    $estimated_wait = ($position - 1) * $avg_service_time;

    if ($estimated_wait <= 10) {  // ✅ Changed from 5 to 10 mins
        $to = $row['email'];
        $subject = "Your turn is coming soon!";
        $message = "Hi {$row['name']},\n\nYour turn in the virtual queue is coming up shortly. Please be prepared.\n\n- Virtual Queue Team";

        $headers = "From: no-reply@yourdomain.com\r\n";
        mail($to, $subject, $message, $headers);

        // Mark as notified
        $conn->query("UPDATE queue SET notified_upcoming = 1 WHERE id = {$row['id']}");
    }
}

// 2️⃣ Notify next 5 users if someone is SERVED or LEFT the queue recently

// Fetch provider_service_id where someone recently left or got served (last 1 minute)
$sql_updates = "SELECT provider_service_id
                FROM queue 
                WHERE status IN ('served', 'left') 
                AND TIMESTAMPDIFF(MINUTE, updated_at, NOW()) <= 1";  // Assumes 'updated_at' tracks changes

$updates_result = $conn->query($sql_updates);

$notified_providers = [];

while ($update_row = $updates_result->fetch_assoc()) {
    $provider_id = $update_row['provider_service_id'];

    // Avoid duplicate notifications for same provider in same run
    if (in_array($provider_id, $notified_providers)) continue;
    $notified_providers[] = $provider_id;

    // Get next 5 waiting users
    $sql_next5 = "SELECT q.id, u.name, u.email 
                  FROM queue q 
                  JOIN user u ON q.user_id = u.id 
                  WHERE q.provider_service_id = $provider_id 
                  AND q.status = 'waiting' 
                  ORDER BY q.joined_time ASC 
                  LIMIT 5";

    $next5_result = $conn->query($sql_next5);

    while ($row = $next5_result->fetch_assoc()) {
        $to = $row['email'];
        $subject = "Queue Update: Your turn is getting closer!";
        $message = "Hi {$row['name']},\n\nA customer ahead of you has been served or left. Your turn is coming soon, please be ready.\n\n- Virtual Queue Team";

        $headers = "From: no-reply@yourdomain.com\r\n";
        mail($to, $subject, $message, $headers);
    }
}

$conn->close();
?>

