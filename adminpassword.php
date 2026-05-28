<?php
require_once __DIR__ . '/database/database.php';

$username = 'admin';
$plain_password = 'ejjaye18'; 

// Generate a proper bcrypt hash
$hash = password_hash($plain_password, PASSWORD_DEFAULT);

// Update the database
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ? AND role = 'admin'");
$stmt->bind_param('ss', $hash, $username);

if ($stmt->execute()) {
    echo "✅ Password updated successfully for user '$username'.<br>";
    echo "New hash: " . $hash . "<br>";
    echo "You can now log in with password: " . $plain_password;
} else {
    echo "❌ Error: " . $stmt->error;
}
$stmt->close();
$conn->close();
?>