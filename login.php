<?php
// login.php
// User login using email + password (hashed in DB)

ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'config.php';

// If user is already logged in → go to dashboard (no need to show login form)
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $message = "All fields are required.";
    } else {

        $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
        if (!$stmt) {
            die("Query error: " . $conn->error);
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        $stmt->bind_result($id, $name, $hashedPassword);

        if ($stmt->num_rows === 1) {

            $stmt->fetch();

            if (password_verify($password, $hashedPassword)) {

                // Save user info in session
                $_SESSION['user_id']   = $id;
                $_SESSION['user_name'] = $name;

                // Go to dashboard
                header("Location: dashboard.php");
                exit;

            } else {
                $message = "Incorrect email or password.";
            }

        } else {
            $message = "No account found with this email.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Smart ToDo</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="auth-body">

    <div class="auth-container">
        <h2 class="auth-title">Login - Smart ToDo</h2>
        <p class="auth-subtitle">Login to manage your tasks.</p>

        <?php if (!empty($message)): ?>
            <div class="msg-error"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            
            <div class="auth-group">
                <label class="auth-label">Email</label>
                <input class="auth-input" type="email" name="email" required>
            </div>

            <div class="auth-group">
                <label class="auth-label">Password</label>

                <div style="position:relative;">
                    <input
                        class="auth-input"
                        id="login_password"
                        type="password"
                        name="password"
                        required
                        style="padding-right:40px;"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-target="login_password"
                        style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#9ca3af; cursor:pointer;"
                    >👁</button>
                </div>

                <span style="font-size:12px;color:#9ca3af;">
                    Password must be at least 6 characters + 1 special character.
                </span>

            </div>

            <button class="btn-primary" type="submit">Login</button>

        </form>

        <div class="auth-footer">
            New here?
            <a href="register.php">Create an account</a>
        </div>
    </div>

    <script>
        // Eye button toggle
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.toggle-password').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const id = this.getAttribute('data-target');
                    const input = document.getElementById(id);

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
