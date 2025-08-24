<?php
session_start();
$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? '';
    $email_or_username = trim($_POST['email_or_username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($role === 'user') {
        $stmt = $conn->prepare("SELECT id, name, password FROM user WHERE email = ?");
    } elseif ($role === 'admin') {
        $stmt = $conn->prepare("SELECT id, username, password FROM admin WHERE username = ?");
    } else {
        $error = "Please select a role.";
    }

    if (!empty($stmt)) {
        $stmt->bind_param("s", $email_or_username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $row = $res->fetch_assoc();
            if (password_verify($password, $row['password'])) {
                if ($role === 'user') {
                    $_SESSION["user_id"] = $row['id'];
                    $_SESSION["user_name"] = $row['name'];
                    $_SESSION["role"] = "user";
                    header("Location: ../dashboard.php");
                } else {
                    $_SESSION["admin_id"] = $row['id'];
                    $_SESSION["admin_username"] = $row['username'];
                    $_SESSION["role"] = "admin";
                    header("Location: admin/admin_dashboard.php");
                }
                exit;
            } else {
                $error = "Invalid password!";
            }
        } else {
            $error = ucfirst($role) . " not found!";
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        /* Reset & base */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #6a11cb, #2575fc);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* Card container */
        .login-container {
            background: #fff;
            padding: 40px 30px;
            width: 350px;
            border-radius: 15px;
            box-shadow: 0px 8px 25px rgba(0,0,0,0.2);
            text-align: center;
            animation: fadeIn 1s ease-in-out;
        }

        .login-container h2 {
            margin-bottom: 20px;
            color: #333;
            font-size: 26px;
        }

        /* Input fields */
        .login-container input,
        .login-container select {
            width: 100%;
            padding: 12px 15px;
            margin: 10px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
            outline: none;
            transition: 0.3s;
            font-size: 14px;
        }

        .login-container input:focus,
        .login-container select:focus {
            border-color: #2575fc;
            box-shadow: 0 0 8px rgba(37,117,252,0.4);
        }

        /* Button */
        .login-container button {
            width: 100%;
            padding: 12px;
            margin-top: 15px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #2575fc, #6a11cb);
            color: #fff;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .login-container button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
        }

        /* Error message */
        .error {
            margin-top: 15px;
            color: #e74c3c;
            font-size: 14px;
            font-weight: bold;
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        <form method="post">
            <select name="role" required>
                <option value="">-- Select Role --</option>
                <option value="user">User</option>
                <option value="admin">Admin</option>
            </select>
            <input type="text" name="email_or_username" placeholder="Email (User) / Username (Admin)" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
            <?php if ($error): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
        </form>
    </div>
</body>
</html>
