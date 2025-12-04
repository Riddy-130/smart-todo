<?php
// profile.php
// User profile + change password page

ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'config.php';

// must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$general_message = "";
$password_message = "";

// Fetch current user info
$stmt = $conn->prepare("SELECT name, email, password FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($currentName, $currentEmail, $currentHashedPassword);
$stmt->fetch();
$stmt->close();

// Handle profile update or password change
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';

    // Update profile (only name for simplicity)
    if ($action === 'update_profile') {
        $newName = trim($_POST['name'] ?? '');

        if ($newName === '') {
            $general_message = "Name cannot be empty.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $newName, $user_id);
            if ($stmt->execute()) {
                $general_message = "Profile updated successfully.";
                $_SESSION['user_name'] = $newName;
                $currentName = $newName;
            } else {
                $general_message = "Failed to update profile. Please try again.";
            }
            $stmt->close();
        }
    }

    // Change password
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password     = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Check current password
        if (!password_verify($current_password, $currentHashedPassword)) {
            $password_message = "Current password is incorrect.";
        } elseif ($new_password === '' || $confirm_password === '') {
            $password_message = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $password_message = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $password_message = "New password must be at least 6 characters.";
        } elseif (!preg_match('/[^A-Za-z0-9]/', $new_password)) {
            $password_message = "New password must contain at least one special character (e.g. @, #, $, %, !, ?).";
        } else {
            // Update password
            $newHashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $newHashed, $user_id);
            if ($stmt->execute()) {
                $password_message = "Password changed successfully.";
                // update in memory
                $currentHashedPassword = $newHashed;
            } else {
                $password_message = "Failed to change password. Please try again.";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile - Smart ToDo</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="dash-body">
    <div class="dash-container">
        <div class="dash-header">
            <div>
                <div class="dash-title">Profile</div>
                <div class="dash-subtitle">
                    Manage your account details and password. (Dark theme enabled)
                </div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <a href="dashboard.php" style="padding:7px 13px;border-radius:999px;border:1px solid #4b5563;font-size:13px;text-decoration:none;color:#e5e7eb;">
                    ← Back to dashboard
                </a>
                <a class="btn-logout" href="logout.php">Logout</a>
            </div>
        </div>

        <div class="dash-grid">
            <!-- Profile info -->
            <div class="card">
                <div class="card-title">Basic Information</div>

                <?php if (!empty($general_message)): ?>
                    <div class="msg-error" style="margin-bottom:10px;">
                        <?php echo htmlspecialchars($general_message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="add-task-form">
                    <input type="hidden" name="action" value="update_profile">

                    <div>
                        <label style="font-size:13px;display:block;margin-bottom:4px;">Full Name</label>
                        <input
                            type="text"
                            name="name"
                            value="<?php echo htmlspecialchars($currentName); ?>"
                            required
                        >
                    </div>

                    <div>
                        <label style="font-size:13px;display:block;margin-bottom:4px;">Email (read-only)</label>
                        <input
                            type="email"
                            value="<?php echo htmlspecialchars($currentEmail); ?>"
                            disabled
                        >
                    </div>

                    <button type="submit" class="btn-add">Save Profile</button>
                </form>
            </div>

            <!-- Change password -->
            <div class="card">
                <div class="card-title">Change Password</div>

                <?php if (!empty($password_message)): ?>
                    <div class="msg-error" style="margin-bottom:10px;">
                        <?php echo htmlspecialchars($password_message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="add-task-form">
                    <input type="hidden" name="action" value="change_password">

                    <div>
                        <label style="font-size:13px;display:block;margin-bottom:4px;">Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>

                    <div>
                        <label style="font-size:13px;display:block;margin-bottom:4px;">New Password</label>
                        <input type="password" name="new_password" required>
                    </div>

                    <div>
                        <label style="font-size:13px;display:block;margin-bottom:4px;">Confirm New Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>

                    <span style="font-size:12px;color:#9ca3af;">
                        New password must be at least 6 characters and contain at least 1 special character (e.g. @, #, $, %, !, ?).
                    </span>

                    <button type="submit" class="btn-add">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
