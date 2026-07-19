<?php
require_once '../config/constants.php';
require_once '../config/database.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please fill all fields';
    } else {
        $conn = getConnection();
        
        // First, check if user exists (case-insensitive for username)
        $check_stmt = $conn->prepare("SELECT id, username, email, password_hash, full_name, role, is_active FROM users WHERE LOWER(username) = LOWER(?)");
        $check_stmt->bind_param("s", $username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            // User doesn't exist
            $error = 'Invalid username or password';
            $check_stmt->close();
        } else {
            $user = $check_result->fetch_assoc();
            $check_stmt->close();
            
            // Check if account is active
            if (!$user['is_active']) {
                $error = 'Your account is inactive. Please contact administrator.';
            } else {
                // Verify password. Support both legacy plain-text and modern hashed passwords.
                $stored = $user['password_hash'];
                $password_ok = false;

                // If password was stored using password_hash(), use password_verify()
                if (password_get_info($stored)['algo'] !== 0) {
                    if (password_verify($password, $stored)) {
                        $password_ok = true;
                    }
                }

                // Fallback: legacy plain-text comparison (keeps existing behavior)
                if (!$password_ok && $password === $stored) {
                    $password_ok = true;
                }

                if ($password_ok) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    // Redirect to appropriate dashboard based on role
                    // Admin users will be redirected to admin dashboard
                    // Instructor users will be redirected to instructor dashboard
                    // Student users will be redirected to student dashboard
                    redirectToDashboard();
                } else {
                    // Password incorrect
                    $error = 'Invalid username or password';
                }
            }
        }
        
        closeConnection($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/new_style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card card">
            <div class="card-header text-center">
                <div style="margin-bottom: 1rem;">
                    <i class="fas fa-graduation-cap" style="font-size: 3rem; opacity: 0.9;"></i>
                </div>
                <h1 class="card-title"><?php echo SITE_NAME; ?></h1>
                <p style="margin: 0; opacity: 0.9;">Sign in to your account</p>
            </div>
            
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="auth-form">
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> Username
                        </label>
                        <input type="text" id="username" name="username" required 
                               class="form-control"
                               placeholder="Enter your username"
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <input type="password" id="password" name="password" required 
                               class="form-control"
                               placeholder="Enter your password">
                    </div>
                    
                    <div class="form-group" style="margin-top: 1.5rem;">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-sign-in-alt"></i> Sign In
                        </button>
                    </div>
                    
                    <div class="text-center mt-3">
                        <p style="color: var(--grey-600);">
                            Don't have an account? 
                            <a href="register.php" style="font-weight: 600;">Register here</a>
                        </p>
                        <p style="margin-top: 0.5rem;">
                            <a href="forgot_password.php" style="color: var(--primary-color); font-weight: 500;">
                                <i class="fas fa-key"></i> Forgot password?
                            </a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/script.js"></script>
</body>
</html>