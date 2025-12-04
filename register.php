<?php
// register.php
// User registration with password rules:
// - Minimum 6 characters
// - At least 1 special character (e.g. @, #, $, %, !, ?)

ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'config.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name       = trim($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';

    // Basic required fields check
    if ($name === '' || $email === '' || $password === '' || $confirm === '') {
        $message = "All fields are required.";
    }
    // Password match check
    elseif ($password !== $confirm) {
        $message = "Passwords do not match.";
    }
    // Length check
    elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters long.";
    }
    // Special character check (non a-z, A-Z, 0-9)
    elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $message = "Password must contain at least one special character (e.g. @, #, $, %, !, ?).";
    }
    else {
        // Hash password before saving
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        if (!$stmt) {
            die("Query error: " . $conn->error);
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "An account already exists with this email.";
        } else {
            $stmt->close();

            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            if (!$stmt) {
                die("Insert error: " . $conn->error);
            }
            $stmt->bind_param("sss", $name, $email, $hashed);

            if ($stmt->execute()) {
                $message = "Registration successful! You can now log in.";
            } else {
                $message = "Something went wrong. Please try again.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Smart ToDo</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-body">
    <div class="auth-container">
        <h2 class="auth-title">Register - Smart ToDo</h2>
        <p class="auth-subtitle">Create a free account to manage your tasks.</p>

        <?php if (!empty($message)): ?>
            <div class="msg-error"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="auth-group">
                <label class="auth-label">Full Name</label>
                <input class="auth-input" type="text" name="name" required>
            </div>

            <div class="auth-group">
                <label class="auth-label">Email</label>
                <input class="auth-input" type="email" name="email" required>
            </div>

            <div class="auth-group">
                <label class="auth-label">Password</label>
                <div style="position:relative;">
                    <input
                        class="auth-input"
                        id="password"
                        type="password"
                        name="password"
                        required
                        placeholder="At least 6 chars + 1 special"
                        style="padding-right:40px;"
                    >
                    <button
                        type="button"
                        class="toggle-password"
                        data-target="password"
                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:#9ca3af;cursor:pointer;font-size:14px;"
                    >👁</button>
                </div>
                <span style="display:block;font-size:12px;color:#9ca3af;margin-top:3px;">
                    Password must be at least <strong>6 characters</strong> and contain at least
                    <strong>1 special character</strong> (e.g. @, #, $, %, !, ?).
                </span>
            </div>

            <div class="auth-group">
                <label class="auth-label">Confirm Password</label>
                <div style="position:relative;">
                    <input
                        class="auth-input"
                        id="confirm_password"
                        type="password"
                        name="confirm_password"
                        required
                        style="padding-right:40px;"
                    >
                    <button
                        type="button"
                        class="toggle-password"
                        data-target="confirm_password"
                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:#9ca3af;cursor:pointer;font-size:14px;"
                    >👁</button>
                </div>
            </div>

            <button class="btn-primary" type="submit">Sign Up</button>
        </form>

        <div class="auth-footer">
            Already have an account?
            <a href="login.php">Login</a>
        </div>
    </div>

    <script>
        // Toggle password visibility (eye button)
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.toggle-password').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    if (!input) return;
                    if (input.type === 'password') {
                        input.type = 'text';
                        this.textContent = '🙈';
                    } else {
                        input.type = 'password';
                        this.textContent = '👁';
                    }
                });
            });
        });
    </script>
</body>
</html>
