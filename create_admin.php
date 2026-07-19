<?php
require_once 'config/database.php';

$conn = getConnection();

// Check if admin user already exists
$check_stmt = $conn->prepare("SELECT id FROM users WHERE username = 'admin'");
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    echo "<h2>Admin user already exists!</h2>";
    echo "<p>The admin user is already present in the database.</p>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p>If you've forgotten the password, please use the <a href='auth/forgot_password.php'>Forgot Password</a> flow or reset the password directly in the database.</p>";
    echo "<p><a href='auth/login.php'>Go to Login Page</a></p>";
} else {
    // Store password in plain text
    // Create admin user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, ?, TRUE)");
    $stmt->bind_param("sssss", $username, $email, $password_hash, $full_name, $role);
    
    $username = 'admin';
    $email = 'admin@lms.edu';
    $password_hash = 'admin123';
    $full_name = 'System Admin';
    $role = 'admin';
    
    if ($stmt->execute()) {
        echo "<h2 style='color: green;'>Admin user created successfully!</h2>";
        echo "<div style='background: #e8f5e9; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h3>Login Credentials:</h3>";
        echo "<p><strong>Username:</strong> <code style='background: #fff; padding: 5px 10px; border-radius: 3px;'>admin</code></p>";
        echo "<p><strong>Password:</strong> <code style='background: #fff; padding: 5px 10px; border-radius: 3px;'>admin123</code></p>";
        echo "</div>";
        echo "<p><a href='auth/login.php' style='display: inline-block; padding: 10px 20px; background: #6366f1; color: white; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    } else {
        echo "<h2 style='color: red;'>Error creating admin user!</h2>";
        echo "<p>Error: " . $stmt->error . "</p>";
    }
    
    $stmt->close();
}

$check_stmt->close();
closeConnection($conn);
?>

