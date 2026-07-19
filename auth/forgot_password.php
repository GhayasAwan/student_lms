<?php
require_once '../config/constants.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $message = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Please enter your email address.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Invalid email format.</div>';
    } else {
        // For now, just a success message
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> If an account with that email exists, a password reset link has been sent.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo SITE_NAME; ?></title>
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
                    <i class="fas fa-key" style="font-size: 3rem; opacity: 0.9;"></i>
                </div>
                <h1 class="card-title">Forgot Password</h1>
                <p style="margin: 0; opacity: 0.9;">Enter your email to reset your password</p>
            </div>
            
            <div class="card-body">
                <?php if ($message): ?>
                <?php echo $message; ?>
                <?php endif; ?>
                
                <form method="POST" action="" class="auth-form">
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> Email Address
                        </label>
                        <input type="email" id="email" name="email" required 
                               class="form-control"
                               placeholder="Enter your email address"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="form-group" style="margin-top: 1.5rem;">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-paper-plane"></i> Send Reset Link
                        </button>
                    </div>
                    
                    <div class="text-center mt-3">
                        <p style="color: var(--grey-600);">
                            Remember your password? 
                            <a href="login.php" style="font-weight: 600;">Login here</a>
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