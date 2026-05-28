<?php
session_start();
require_once __DIR__ . '/../database/database.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';

// Verify token
if (empty($token)) {
    $error = "Invalid reset link";
} else {
    $stmt = $conn->prepare("SELECT email, expires_at FROM password_resets WHERE token = ? AND used = 0");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $error = "Invalid or already used reset link";
    } else {
        $row = $result->fetch_assoc();
        if (strtotime($row['expires_at']) < time()) {
            $error = "Reset link has expired. Please request a new one.";
        } else {
            $username = $row['email']; // username stored in email field
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $password = $_POST['password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                if (strlen($password) < 6) {
                    $error = "Password must be at least 6 characters";
                } elseif ($password !== $confirm_password) {
                    $error = "Passwords do not match";
                } else {
                    // Hash new password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Update user password using username (since username is unique)
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
                    $stmt->bind_param("ss", $hashed_password, $username);
                    
                    if ($stmt->execute()) {
                        // Mark token as used
                        $stmt = $conn->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
                        $stmt->bind_param("s", $token);
                        $stmt->execute();
                        
                        $success = true;
                    } else {
                        $error = "Failed to reset password. Please try again.";
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Feedback Hub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .reset-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 450px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h2 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .input-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        button:hover {
            transform: translateY(-2px);
        }
        .error {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .success {
            background: #efe;
            color: #3c3;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <?php if($success): ?>
            <h2>Password Reset Successfully!</h2>
            <div class="success">
                ✓ Your password has been updated.
            </div>
            <div class="back-link">
                <a href="../index.php">← Click here to login</a>
            </div>
        <?php elseif($error): ?>
            <h2>Reset Failed</h2>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <div class="back-link">
                <a href="forgot_password.php">← Request new reset link</a>
            </div>
        <?php else: ?>
            <h2>Create New Password</h2>
            <p class="subtitle">Enter your new password for username: <strong><?php echo htmlspecialchars($username); ?></strong></p>
            
            <form method="POST">
                <div class="input-group">
                    <label>New Password</label>
                    <input type="password" name="password" placeholder="Enter new password" required minlength="6">
                </div>
                <div class="input-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Confirm new password" required>
                </div>
                <button type="submit">Update Password</button>
            </form>
            
            <div class="back-link">
                <a href="../index.php">← Back to Login</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>