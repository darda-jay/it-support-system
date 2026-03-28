<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Make sure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!$current_password || !$new_password || !$confirm_password) {
        $message = "Please fill in all fields.";
    } elseif ($new_password !== $confirm_password) {
        $message = "New passwords do not match!";
    } else {
        $conn = mysqli_connect("localhost", "root", "", "it_support");
        if (!$conn) {
            die("Connection failed: " . mysqli_connect_error());
        }

        $user_id = $_SESSION['user_id'];
        $hashed_current = hash('sha256', $current_password);

        // Check if current password is correct
        $sql = "SELECT * FROM users WHERE id='$user_id' AND password='$hashed_current'";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) === 1) {
            // Update with new password
            $hashed_new = hash('sha256', $new_password);
            $update = "UPDATE users SET password='$hashed_new' WHERE id='$user_id'";
            if (mysqli_query($conn, $update)) {
                $message = "Password updated successfully!";
            } else {
                $message = "Error updating password: " . mysqli_error($conn);
            }
        } else {
            $message = "Current password is incorrect.";
        }

        mysqli_close($conn);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Change Password</title>
</head>
<body>
    <h2>Change Password</h2>

    <?php if ($message): ?>
        <p style="color:red;"><?php echo $message; ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        Current Password: <input type="password" name="current_password" required><br><br>
        New Password: <input type="password" name="new_password" required><br><br>
        Confirm New Password: <input type="password" name="confirm_password" required><br><br>
        <input type="submit" value="Change Password">
    </form>

    <p><a href="login.php">Back to Login</a></p>
</body>
</html>