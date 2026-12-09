<?php
include 'db.php';
include 'auth_ui.php';
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login_id = trim($_POST['login_id']);
    $pass = $_POST['password'];

    $stmt = $conn->prepare("SELECT user_id, ewu_id, full_name, role, password FROM Users WHERE ewu_id = ? OR email = ?");
    $stmt->bind_param("ss", $login_id, $login_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($user = $res->fetch_assoc()) {
        $stored = $user['password'];
        $ok = password_verify($pass, $stored) || hash_equals($stored, $pass);

        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['ewu_id'] = $user['ewu_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            header("Location: " . ($user['role'] == 'Admin' ? "admin_dashboard.php" : "user_dashboard.php"));
            exit();
        }
    }
    $error = "Invalid Student ID / Email or Password!";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - EWU Lost & Found</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php renderStyles(); ?>
    <?php renderAuthStyles(); ?>
</head>
<body>
<div class="auth-page">
    <?php renderAuthSlider(); ?>

    <div class="auth-form-side">
        <div class="box">
            <h3>EWU Lost & Found System Login</h3>
            <?php if ($error != "") echo "<div class='alert alert-err'>" . htmlspecialchars($error) . "</div>"; ?>
            <form method="POST">
                <div style="margin-bottom: 14px;">
                    <label>Student ID or Email</label>
                    <input type="text" name="login_id" required placeholder="Student ID or student email">
                </div>
                <div style="margin-bottom: 16px;">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Enter password">
                </div>
                <button type="submit" style="width: 100%; padding: 11px;">Login</button>
            </form>

            <p style="margin-top: 16px; font-size: 13.5px; text-align: center;">
                Don't have an account? <a href="signup.php">Sign Up</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>