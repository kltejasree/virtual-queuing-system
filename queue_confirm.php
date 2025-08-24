<?php
session_start();
if (!isset($_SESSION['user_id']) || !isset($_GET['queue_id'])) {
    header("Location: login.php");
    exit();
}

$queue_id = intval($_GET['queue_id']);
$qr_file = "qr_codes/queue_$queue_id.png";

if (!file_exists($qr_file)) {
    die("QR Code not found.");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Queue Confirmation</title>
    <style>
        body {
            font-family: Arial;
            text-align: center;
            padding-top: 40px;
            background-color: #f4f4f4;
        }
        .card {
            display: inline-block;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        img {
            margin-top: 20px;
            max-width: 100%;
        }
        .btn {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>🎉 You've Successfully Joined the Queue!</h2>
        <p>Please save or download this QR code. You may be asked to scan it at the service counter.</p>
        <img src="<?php echo $qr_file; ?>" alt="Queue QR Code">
        <br>
        <a href="<?php echo $qr_file; ?>" class="btn" download="Queue_QR_<?php echo $queue_id; ?>.png">⬇ Download QR Code</a>
        <br><br>
        <a href="user_dashboard.php">← Back to Dashboard</a>
    </div>
</body>
</html>
