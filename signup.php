<?php
include 'db.php';
include 'auth_ui.php';

define('STUDENT_EMAIL_DOMAIN', 'std.ewubd.edu');

$err = "";
$msg = "";
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email     = strtolower(trim($_POST['email']));
    $phone     = trim($_POST['phone']);
    $pass      = $_POST['password'];
    $pass2     = $_POST['confirm_password'];

    $old = ['full_name' => $full_name, 'email' => $email, 'phone' => $phone];

    $pattern = '/^(\d{4}-\d-\d{2}-\d{3})@' . preg_quote(STUDENT_EMAIL_DOMAIN, '/') . '$/';

    if ($full_name === "" || $email === "" || $phone === "" || $pass === "") {
        $err = "All fields are required.";
    } elseif (!preg_match($pattern, $email, $m)) {
        $err = "Email must match the student format, e.g. 2024-3-40-273@" . STUDENT_EMAIL_DOMAIN;
    } elseif (!preg_match('/^01\d{9}$/', $phone)) {
        $err = "Phone must be 11 digits and start with 01 (e.g. 01712345678).";
    } elseif (strlen($pass) < 6) {
        $err = "Password must be at least 6 characters.";
    } elseif ($pass !== $pass2) {
        $err = "Passwords do not match.";
    } else {
        $ewu_id = $m[1];

        $chk = $conn->prepare("SELECT user_id FROM Users WHERE ewu_id = ? OR email = ?");
        $chk->bind_param("ss", $ewu_id, $email);
        $chk->execute();

        if ($chk->get_result()->num_rows > 0) {
            $err = "An account with this Student ID or email already exists. Please log in.";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $role = 'Student';
            $stmt = $conn->prepare("INSERT INTO Users (ewu_id, full_name, email, password, role, phone) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $ewu_id, $full_name, $email, $hash, $role, $phone);

            if ($stmt->execute()) {
                $msg = "Account created successfully! You can now log in with your Student ID or email.";
                $old = ['full_name' => '', 'email' => '', 'phone' => ''];
            } else {
                $err = "Could not create the account. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sign Up - EWU Lost & Found</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php renderStyles(); ?>
    <?php renderAuthStyles(); ?>
</head>
<body>
<div class="auth-page">
    <?php renderAuthSlider(); ?>

    <div class="auth-form-side">
        <div class="box">
            <h3>EWU Lost & Found - Student Sign Up</h3>

            <?php if ($msg != "") echo "<div class='alert'>" . htmlspecialchars($msg) . "</div>"; ?>
            <?php if ($err != "") echo "<div class='alert alert-err'>" . htmlspecialchars($err) . "</div>"; ?>

            <form method="POST">
                <div style="margin-bottom: 14px;">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required placeholder="Enter your full name"
                           value="<?php echo htmlspecialchars($old['full_name']); ?>">
                </div>
                <div style="margin-bottom: 14px;">
                    <label>Student Email</label>
                    <input type="email" name="email" required placeholder="e.g. 2024-3-40-273@<?php echo STUDENT_EMAIL_DOMAIN; ?>"
                           value="<?php echo htmlspecialchars($old['email']); ?>">
                    <small style="color:#64748b;">Your Student ID is taken from this email.</small>
                </div>
                <div style="margin-bottom: 14px;">
                    <label>Phone Number</label>
                    <input type="text" name="phone" required placeholder="e.g. 01712345678"
                           value="<?php echo htmlspecialchars($old['phone']); ?>">
                </div>
                <div style="margin-bottom: 14px;">
                    <label>Password (min 6 characters)</label>
                    <input type="password" name="password" required placeholder="Create a password">
                </div>
                <div style="margin-bottom: 16px;">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required placeholder="Re-enter password">
                </div>
                <button type="submit" style="width: 100%; padding: 11px;">Create Account</button>
            </form>

            <p style="margin-top: 16px; font-size: 13.5px; text-align: center;">
                Already have an account? <a href="login.php">Back to Login</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>