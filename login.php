<?php
session_start();
include __DIR__ . '/db_config.php'; // Make sure this file connects using $conn

// 🔹 If user already logged in, redirect to their dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'Admin') {
        header("Location: admin_dashboard.php");
    } elseif ($_SESSION['role'] === 'Student') {
        header("Location: student_dashboard.php");
    }
    exit;
}

$error = "";

// 🔹 Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];

    // Choose table based on role
    if ($role === "Student") {
        $query = "SELECT * FROM students WHERE email = ?";
    } else {
        $query = "SELECT * FROM administrators WHERE email = ?";
    }

    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Plain password check (for local testing only)
            if ($password === $user['password']) {
                $_SESSION['user_id'] = $role === "Student" ? $user['student_id'] : $user['admin_id'];
                $_SESSION['user_name'] = $user['name'] ?? ($user['first_name'] . ' ' . $user['last_name']);
                $_SESSION['role'] = $role;

                // Redirect by role
                if ($role === "Admin") {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: student_dashboard.php");
                }
                exit;
            } else {
                $error = "❌ Invalid password!";
            }
        } else {
            $error = "❌ No user found with that email!";
        }
        $stmt->close();
    } else {
        $error = "Database query failed!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Campus_Wallet Login</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; background: #f5f5f5; margin: 0; padding: 0; }
        .login-box {
            width: 360px; margin: 100px auto; padding: 25px;
            background: white; border-radius: 12px; box-shadow: 0 0 10px #ccc;
        }
        h2 { text-align: center; margin-bottom: 20px; }
        input, select {
            width: 100%; padding: 10px; margin: 8px 0;
            border: 1px solid #ccc; border-radius: 5px;
        }
        button {
            width: 100%; padding: 10px; margin-top: 10px;
            background: #007BFF; color: white; border: none;
            border-radius: 5px; cursor: pointer;
        }
        button:hover { background: #0056b3; }
        .error { color: red; text-align: center; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Campus Wallet Login</h2>
        <form method="POST" action="">
            <select name="role" required>
                <option value="Student">Student</option>
                <option value="Admin">Admin</option>
            </select>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <?php if (!empty($error)): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
    </div>
</body>
</html>
