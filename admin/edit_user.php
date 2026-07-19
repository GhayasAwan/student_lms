<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_ADMIN);

$conn = getConnection();
$message = '';
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id <= 0) {
    header('Location: manage_users.php');
    exit;
}

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header('Location: manage_users.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    $errors = [];
    
    if (empty($username) || empty($email) || empty($full_name) || empty($role)) {
        $errors[] = "Username, email, full name, and role are required";
    }
    
    if (!empty($password) && $password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    if (!empty($password) && strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if username/email exists for another user
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
    $check_stmt->bind_param("ssi", $username, $email, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $errors[] = "Username or email already exists for another user";
    }
    $check_stmt->close();
    
    if (empty($errors)) {
        // Update user
        if (!empty($password)) {
            // Store password in plain text
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, role = ?, password_hash = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $username, $email, $full_name, $role, $password, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, role = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $username, $email, $full_name, $role, $user_id);
        }
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> User updated successfully!</div>';
            // Refresh user data
            $stmt_refresh = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt_refresh->bind_param("i", $user_id);
            $stmt_refresh->execute();
            $result_refresh = $stmt_refresh->get_result();
            $user = $result_refresh->fetch_assoc();
            $stmt_refresh->close();
        } else {
            $message = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Error updating user!</div>';
        }
        $stmt->close();
    } else {
        $message = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> ' . implode('<br>', $errors) . '</div>';
    }
}
?>

<div class="main-content">
    <div class="content-header">
        <h1>Edit User</h1>
        <div class="header-actions">
            <a href="manage_users.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Users
            </a>
        </div>
    </div>

    <?php if ($message): ?>
    <?php echo $message; ?>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-user-edit"></i> Edit User
            </h2>
            <p class="text-muted" style="margin: 0;">Update user information and settings</p>
        </div>
        <div class="card-body">
            <form method="POST" action="edit_user.php?id=<?php echo $user_id; ?>">
            <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="full_name">
                            <i class="fas fa-user"></i> Full Name *
                        </label>
                        <input type="text" id="full_name" name="full_name" class="form-control" required
                               placeholder="Enter full name"
                           value="<?php echo htmlspecialchars($user['full_name']); ?>">
                </div>
                
                    <div class="form-group col-md-6">
                        <label for="username">
                            <i class="fas fa-at"></i> Username *
                        </label>
                        <input type="text" id="username" name="username" class="form-control" required
                               placeholder="Choose a username"
                           value="<?php echo htmlspecialchars($user['username']); ?>">
                    <small>Must be unique, no spaces</small>
                </div>
            </div>
            
            <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="email">
                            <i class="fas fa-envelope"></i> Email *
                        </label>
                        <input type="email" id="email" name="email" class="form-control" required
                               placeholder="user@example.com"
                           value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    
                    <div class="form-group col-md-6">
                        <label for="role">
                            <i class="fas fa-user-tag"></i> Role *
                        </label>
                        <select id="role" name="role" class="form-control" required>
                            <option value="">Select Role</option>
                            <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>
                                Administrator
                            </option>
                            <option value="instructor" <?php echo ($user['role'] == 'instructor') ? 'selected' : ''; ?>>
                                Instructor
                            </option>
                            <option value="student" <?php echo ($user['role'] == 'student') ? 'selected' : ''; ?>>
                                Student
                            </option>
                        </select>
                        <small>Select the user's role in the system</small>
                    </div>
                </div>
                
                <hr style="margin: 2rem 0;">
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Password Update:</strong> Leave password fields blank to keep the current password.
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="password">
                            <i class="fas fa-lock"></i> New Password
                        </label>
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="Enter new password (optional)">
                        <small>Minimum 6 characters (leave blank to keep current)</small>
            </div>
            
                    <div class="form-group col-md-6">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i> Confirm New Password
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                               placeholder="Confirm new password">
                    </div>
                </div>
                
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update User
                    </button>
                    <a href="manage_users.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
            </div>
    </div>
</div>

<?php
closeConnection($conn);
require_once '../includes/footer.php';
?>