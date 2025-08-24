<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT q.id AS queue_id, q.status, q.joined_time,
           q.provider_service_id,
           s.name AS service_name, p.name AS provider_name,
           (SELECT COUNT(*) FROM queue q2 
            WHERE q2.provider_service_id = q.provider_service_id 
            AND q2.status = 'waiting' 
            AND q2.joined_time <= q.joined_time) AS position
    FROM queue q
    JOIN provider_services ps ON q.provider_service_id = ps.id
    JOIN services s ON ps.service_id = s.id
    JOIN providers p ON ps.provider_id = p.id
    WHERE q.user_id = ?
    ORDER BY q.joined_time DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Your Queue Status</title>
    <style>
        table { border-collapse: collapse; width: 90%; margin: 20px auto; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even){background-color: #f2f2f2;}
        button { padding: 6px 12px; }
        .flash { animation: flashRow 1s infinite alternate; }
        @keyframes flashRow {
            0% { background-color: #fff3cd; }
            100% { background-color: #ffeeba; }
        }
        .highlight { background-color: #d4edda !important; }
        .toast {
            min-width: 250px;
            margin-bottom: 10px;
            padding: 15px 20px;
            background-color: #333;
            color: #fff;
            opacity: 0.9;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
            font-family: Arial, sans-serif;
            animation: fadein 0.5s, fadeout 0.5s 3.5s;
        }
        @keyframes fadein {
            from {opacity: 0; right: 0;}
            to {opacity: 0.9; right: 20px;}
        }
        @keyframes fadeout {
            from {opacity: 0.9; right: 20px;}
            to {opacity: 0; right: 0;}
        }
    </style>
</head>
<body>
<h2 style="text-align:center;">Your Queue Status Dashboard</h2>

<table id="queueTable">
    <tr>
        <th>Service</th>
        <th>Provider</th>
        <th>Joined Time</th>
        <th>Status</th>
        <th>Your Position</th>
        <th>Estimated Wait (mins)</th>
        <th>Action</th>
    </tr>

<?php
$avg_service_time = 5;

while ($row = $result->fetch_assoc()) {
    $position = $row['position'] ?? 0;
    $status = $row['status'];
    $estimated_wait = ($position - 1) * $avg_service_time;
    $row_color = $status == 'served' ? '#d4edda' : ($status == 'left' ? '#f8d7da' : ($status == 'expired' ? '#f9c6c9' : '#f2f2f2'));

    echo "<tr data-queue-id='{$row['queue_id']}' data-provider-service-id='{$row['provider_service_id']}' data-status='{$status}' style='background-color: {$row_color};'>";
    echo "<td>" . htmlspecialchars($row['service_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['provider_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['joined_time']) . "</td>";
    echo "<td class='status'>" . htmlspecialchars(ucfirst($status)) . "</td>";
    echo "<td class='position'>" . ($status == 'waiting' ? $position : '-') . "</td>";
    echo "<td class='wait'>" . ($status == 'waiting' ? $estimated_wait . " mins" : '-') . "</td>";

    // Action column
    if ($status == 'waiting') {
            echo "<td>
            <form method='post' action='leave_queue.php' onsubmit='this.querySelector(\"button\").disabled = true; return confirm(\"Are you sure you want to leave this queue?\");'>
            <input type='hidden' name='queue_id' value='" . $row['queue_id'] . "'>
            <input type='hidden' name='provider_service_id' value='" . $row['provider_service_id'] . "'>
            <button type='submit'>Leave Queue</button>
        </form>
    </td>";
    } elseif ($status == 'expired' || $status == 'left') {
        echo "<td><button onclick='rejoinQueue(" . $row['queue_id'] . ")'>Rejoin Queue</button></td>";
    } else {
        echo "<td>-</td>";
    }

    echo "</tr>";
}
$stmt->close();
$conn->close();
?>
</table>

<audio id="notifySound" src="notification.mp3" preload="auto"></audio>

<script>
const audio = document.getElementById("notifySound");

function fetchQueueUpdates() {
    document.querySelectorAll("tr[data-queue-id]").forEach(row => {
        const queueId = row.dataset.queueId;
        const providerServiceId = row.dataset.providerServiceId;

        fetch("get_queue_status.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: `queue_id=${queueId}&provider_service_id=${providerServiceId}`
        })
        .then(res => res.json())
        .then(data => {
            const statusCell = row.querySelector(".status");
            const positionCell = row.querySelector(".position");
            const waitCell = row.querySelector(".wait");

            const oldStatus = statusCell.textContent.trim().toLowerCase();
            const newStatus = data.status;
            const oldPosition = positionCell.textContent.trim();

            if (parseInt(data.position) === 1 && oldPosition !== "1") {
                audio.play();
                row.classList.add("flash");
            } else {
                row.classList.remove("flash");
            }

            if (parseInt(data.position) <= 3 && parseInt(data.position) > 1) {
                row.classList.add("highlight");
            } else {
                row.classList.remove("highlight");
            }

            animateChange(statusCell, ucfirst(newStatus));
            animateChange(positionCell, newStatus === 'waiting' ? data.position : '-');
            animateChange(waitCell, newStatus === 'waiting' ? (data.estimated_wait + " mins") : '-');

            row.style.backgroundColor = getRowColor(newStatus);
            row.dataset.status = newStatus; // update for toast detection
        })
        .catch(err => console.error("Error:", err));
    });
}

function animateChange(cell, newText) {
    if (cell.textContent !== newText) {
        cell.style.transition = "background-color 0.3s ease";
        cell.style.backgroundColor = "#ffffcc";
        cell.textContent = newText;
        setTimeout(() => {
            cell.style.backgroundColor = "";
        }, 300);
    }
}

function getRowColor(status) {
    switch (status) {
        case "waiting": return "#f2f2f2";
        case "served": return "#d4edda";
        case "left": return "#f8d7da";
        case "expired": return "#f9c6c9";
        default: return "#ffffff";
    }
}

function ucfirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

fetchQueueUpdates();
setInterval(fetchQueueUpdates, 5000);
</script>

<div id="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 9999;"></div>
<script>
function showToast(message) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.classList.add('toast');
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.animation = 'fadeout 0.5s forwards';
        toast.addEventListener('animationend', () => toast.remove());
    }, 4000);
}

function notifyExpiredQueues() {
    document.querySelectorAll("tr[data-status='expired']").forEach(row => {
        if (!row.dataset.notified) {
            const serviceName = row.querySelector("td:first-child").textContent;
            showToast(`Your queue for ${serviceName} has expired.`);
            row.dataset.notified = "true";
        }
    });
}

setInterval(notifyExpiredQueues, 5000);

function rejoinQueue(queueId) {
    fetch('rejoin_queue.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ queue_id: queueId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast("Successfully rejoined the queue!");
            setTimeout(() => location.reload(), 2000);
        } else {
            showToast(data.message || "Failed to rejoin the queue.");
        }
    })
    .catch(err => {
        showToast("Error occurred. Please try again.");
    });
}
</script>

</body>
</html>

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

$stmt = $conn->prepare("
    SELECT q.id AS queue_id, q.status, q.joined_time,
           q.provider_service_id,
           s.name AS service_name, p.name AS provider_name,
           (SELECT COUNT(*) FROM queue q2 
            WHERE q2.provider_service_id = q.provider_service_id 
            AND q2.status = 'waiting' 
            AND q2.joined_time <= q.joined_time) AS position
    FROM queue q
    JOIN provider_services ps ON q.provider_service_id = ps.id
    JOIN services s ON ps.service_id = s.id
    JOIN providers p ON ps.provider_id = p.id
    WHERE q.user_id = ?
    ORDER BY q.joined_time DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Your Queue Status</title>
    <style>
        table { border-collapse: collapse; width: 90%; margin: 20px auto; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even){background-color: #f2f2f2;}
        button { padding: 6px 12px; }
        .flash { animation: flashRow 1s infinite alternate; }
        @keyframes flashRow {
            0% { background-color: #fff3cd; }
            100% { background-color: #ffeeba; }
        }
        .highlight { background-color: #d4edda !important; }
        .toast {
            min-width: 250px;
            margin-bottom: 10px;
            padding: 15px 20px;
            background-color: #333;
            color: #fff;
            opacity: 0.9;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
            font-family: Arial, sans-serif;
            animation: fadein 0.5s, fadeout 0.5s 3.5s;
        }
        @keyframes fadein {
            from {opacity: 0; right: 0;}
            to {opacity: 0.9; right: 20px;}
        }
        @keyframes fadeout {
            from {opacity: 0.9; right: 20px;}
            to {opacity: 0; right: 0;}
        }
    </style>
</head>
<body>
<h2 style="text-align:center;">Your Queue Status Dashboard</h2>

<table id="queueTable">
    <tr>
        <th>Service</th>
        <th>Provider</th>
        <th>Joined Time</th>
        <th>Status</th>
        <th>Your Position</th>
        <th>Estimated Wait (mins)</th>
        <th>Action</th>
    </tr>

<?php
$avg_service_time = 5;

while ($row = $result->fetch_assoc()) {
    $position = $row['position'] ?? 0;
    $status = $row['status'];
    $estimated_wait = ($position - 1) * $avg_service_time;
    $row_color = $status == 'served' ? '#d4edda' : ($status == 'left' ? '#f8d7da' : ($status == 'expired' ? '#f9c6c9' : '#f2f2f2'));

    echo "<tr data-queue-id='{$row['queue_id']}' data-provider-service-id='{$row['provider_service_id']}' style='background-color: {$row_color};'>";
    echo "<td>" . htmlspecialchars($row['service_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['provider_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['joined_time']) . "</td>";
    echo "<td class='status'>" . htmlspecialchars(ucfirst($status)) . "</td>";
    echo "<td class='position'>" . ($status == 'waiting' ? $position : '-') . "</td>";
    echo "<td class='wait'>" . ($status == 'waiting' ? $estimated_wait . " mins" : '-') . "</td>";

    // Action column
    if ($status == 'waiting') {
        echo "<td>
            <form method='post' action='leave_queue.php' onsubmit='this.querySelector(\"button\").disabled = true; return confirm(\"Are you sure you want to leave this queue?\");'>
                <input type='hidden' name='queue_id' value='" . $row['queue_id'] . "'>
                <button type='submit'>Leave Queue</button>
            </form>
        </td>";
    } elseif ($status == 'expired' || $status == 'left') {
        echo "<td><button onclick='rejoinQueue(" . $row['queue_id'] . ")'>Rejoin Queue</button></td>";
    } else {
        echo "<td>-</td>";
    }

    echo "</tr>";
}
$stmt->close();
$conn->close();
?>
</table>

<audio id="notifySound" src="notification.mp3" preload="auto"></audio>

<script>
const audio = document.getElementById("notifySound");

function fetchQueueUpdates() {
    document.querySelectorAll("tr[data-queue-id]").forEach(row => {
        const queueId = row.dataset.queueId;
        const providerServiceId = row.dataset.providerServiceId;

        fetch("get_queue_status.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: `queue_id=${queueId}&provider_service_id=${providerServiceId}`
        })
        .then(res => res.json())
        .then(data => {
            const statusCell = row.querySelector(".status");
            const positionCell = row.querySelector(".position");
            const waitCell = row.querySelector(".wait");

            const oldStatus = statusCell.textContent.trim().toLowerCase();
            const newStatus = data.status;
            const oldPosition = positionCell.textContent.trim();

            if (parseInt(data.position) === 1 && oldPosition !== "1") {
                audio.play();
                row.classList.add("flash");
            } else {
                row.classList.remove("flash");
            }

            if (parseInt(data.position) <= 3 && parseInt(data.position) > 1) {
                row.classList.add("highlight");
            } else {
                row.classList.remove("highlight");
            }

            animateChange(statusCell, ucfirst(newStatus));
            animateChange(positionCell, newStatus === 'waiting' ? data.position : '-');
            animateChange(waitCell, newStatus === 'waiting' ? (data.estimated_wait + " mins") : '-');

            row.style.backgroundColor = getRowColor(newStatus);
        })
        .catch(err => console.error("Error:", err));
    });
}

function animateChange(cell, newText) {
    if (cell.textContent !== newText) {
        cell.style.transition = "background-color 0.3s ease";
        cell.style.backgroundColor = "#ffffcc";
        cell.textContent = newText;
        setTimeout(() => {
            cell.style.backgroundColor = "";
        }, 300);
    }
}

function getRowColor(status) {
    switch (status) {
        case "waiting": return "#f2f2f2";
        case "served": return "#d4edda";
        case "left": return "#f8d7da";
        case "expired": return "#f9c6c9";
        default: return "#ffffff";
    }
}

function ucfirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

fetchQueueUpdates();
setInterval(fetchQueueUpdates, 5000);
</script>

<div id="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 9999;"></div>
<script>
function showToast(message) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.classList.add('toast');
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.animation = 'fadeout 0.5s forwards';
        toast.addEventListener('animationend', () => toast.remove());
    }, 4000);
}

function notifyExpiredQueues() {
    document.querySelectorAll("tr[data-status='expired']").forEach(row => {
        if (!row.dataset.notified) {
            const serviceName = row.querySelector("td:first-child").textContent;
            showToast(`Your queue for ${serviceName} has expired.`);
            row.dataset.notified = "true";
        }
    });
}

setInterval(notifyExpiredQueues, 5000);

function rejoinQueue(queueId) {
    fetch('rejoin_queue.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ queue_id: queueId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast("Successfully rejoined the queue!");
            setTimeout(() => location.reload(), 2000);
        } else {
            showToast(data.message || "Failed to rejoin the queue.");
        }
    })
    .catch(err => {
        showToast("Error occurred. Please try again.");
    });
}
</script>

</body>
</html>
*/