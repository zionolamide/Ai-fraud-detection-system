<?php
session_start();
require_once 'db.php'; // Assuming this file contains the PDO connection $pdo

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        // Fetch user by email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_type'] = $user['user_type'] ?? 'user';

            // Redirect based on user type
            if ($_SESSION['user_type'] === 'admin') {
                header("Location: /Ai-fraud-detection-system/src/admin/dashboard.php");
            } else {
                header("Location: /Ai-fraud-detection-system/src/frontend/unified_dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login - FraudGuard AI</title>
    <link href="../assets/css/unified_design.css" rel="stylesheet" />
</head>
<body>
    <div class="login-container">
        <h2>Sign In</h2>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST" action="login.php">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required autocomplete="email" />
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password" />
            <button type="submit">Sign In</button>
        </form>
        <p>Don't have an account? <a href="../register.php">Create one here</a></p>
    </div>
</body>
</html>
