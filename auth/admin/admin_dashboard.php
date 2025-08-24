<?php
session_start();
if (!isset($_SESSION['admin_id']) || $_SESSION['is_admin'] !== true) {
    header("Location: ../admin_login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$sql = "SELECT q.id AS queue_id, u.name AS user_name, s.name AS service_name, p.name AS provider_name,
               q.joined_time, q.status, q.served_time
        FROM queue q
        JOIN user u ON q.user_id = u.id
        JOIN provider_services ps ON q.provider_service_id = ps.id
        JOIN services s ON ps.service_id = s.id
        JOIN providers p ON ps.provider_id = p.id
        ORDER BY q.joined_time ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 30px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .btn { padding: 8px 14px; cursor: pointer; background-color: #28a745; color: white; border: none; border-radius: 5px; }
        .btn:hover { background-color: #218838; }
        #reader { width: 300px; margin-top: 20px; }
    </style>
</head>
<body>

<h2>Welcome, Admin!</h2>
<a href="../admin_logout.php">Logout</a>

<h3>Queue Status</h3>
<table>
    <tr>
        <th>User</th>
        <th>Service</th>
        <th>Provider</th>
        <th>Joined Time</th>
        <th>Status</th>
        <th>Served Time</th>
        <th>Actions</th>
    </tr>
    <?php while ($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($row['user_name']) ?></td>
        <td><?= htmlspecialchars($row['service_name']) ?></td>
        <td><?= htmlspecialchars($row['provider_name']) ?></td>
        <td><?= htmlspecialchars($row['joined_time']) ?></td>
        <td><?= ucfirst($row['status']) ?></td>
        <td><?= $row['served_time'] ?? '-' ?></td>
        <td>
            <?php if ($row['status'] == 'waiting'): ?>
                <form method="post" action="mark_served.php" style="display:inline;">
                    <input type="hidden" name="queue_id" value="<?= $row['queue_id'] ?>">
                    <button class="btn" type="submit">Mark as Served</button>
                </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

<h3>Scan QR Code to Mark as Served</h3>
<div id="reader"></div>
<p id="scan-result" style="font-weight:bold;"></p>

<h3>Notify Waiting Users</h3>
<button id="notifyBtn" class="btn">Send Notifications</button>
<p id="notify-status" style="font-weight:bold;"></p>

<!-- QR Scanner Script -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script>
    const scanner = new Html5QrcodeScanner("reader", {
        fps: 10,
        qrbox: 250
    });

    function onScanSuccess(decodedText, decodedResult) {
        console.log("✅ Scanned QR:", decodedText);
        scanner.clear();

        fetch("scan_qr.php?token=" + encodeURIComponent(decodedText))
            .then(response => response.json())
            .then(data => {
                document.getElementById("scan-result").innerText = data.message;
                document.getElementById("scan-result").style.color = data.success ? "green" : "red";

                if (data.success) {
                    setTimeout(() => location.reload(), 1500);
                } else {
                    scanner.render(onScanSuccess, onScanError);
                }
            })
            .catch(error => {
                console.error("❌ QR Scan Error:", error);
                document.getElementById("scan-result").innerText = "Error processing QR code.";
                document.getElementById("scan-result").style.color = "red";
                scanner.render(onScanSuccess, onScanError);
            });
    }

    function onScanError(errorMessage) {
        console.warn("Scan Error:", errorMessage);
    }

    scanner.render(onScanSuccess, onScanError);

    // Notify button
    document.getElementById("notifyBtn").addEventListener("click", () => {
        fetch("notify_users.php")
            .then(response => response.text())
            .then(data => {
                document.getElementById("notify-status").innerText = "✅ Notifications sent!";
                document.getElementById("notify-status").style.color = "green";
                console.log("Notify Response:", data);
            })
            .catch(error => {
                document.getElementById("notify-status").innerText = "❌ Error sending notifications.";
                document.getElementById("notify-status").style.color = "red";
                console.error("Notify Error:", error);
            });
    });
</script>
</body>
</html>
