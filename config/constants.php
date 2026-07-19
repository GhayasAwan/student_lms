<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lms_db');

// Site constants
define('SITE_NAME', 'Learning Management System');
define('SITE_URL', 'http://localhost/student_lms/');
define('UPLOAD_PATH', 'assets/uploads/');

// User roles
define('ROLE_ADMIN', 'admin');
define('ROLE_INSTRUCTOR', 'instructor');
define('ROLE_STUDENT', 'student');

// =============== AUTHENTICATION FUNCTIONS ===============

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check user role
function checkRole($requiredRole) {
    if (!isLoggedIn()) {
        header('Location: ../auth/login.php');
        exit();
    }
    
    if ($_SESSION['user_role'] !== $requiredRole) {
        // Show error or redirect based on role
        switch ($_SESSION['user_role']) {
            case ROLE_ADMIN:
                header('Location: ../admin/dashboard.php');
                break;
            case ROLE_INSTRUCTOR:
                header('Location: ../instructor/dashboard.php');
                break;
            case ROLE_STUDENT:
                header('Location: ../student/dashboard.php');
                break;
            default:
                header('Location: ../index.php');
        }
        exit();
    }
}

// Redirect based on role
function redirectToDashboard() {
    if (isLoggedIn()) {
        switch ($_SESSION['user_role']) {
            case ROLE_ADMIN:
                header('Location: ../admin/dashboard.php');
                break;
            case ROLE_INSTRUCTOR:
                header('Location: ../instructor/dashboard.php');
                break;
            case ROLE_STUDENT:
                header('Location: ../student/dashboard.php');
                break;
            default:
                header('Location: ../index.php');
        }
        exit();
    }
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// Debug function
function debug($data) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
}

// Create notification
function createNotification($user_id, $title, $message, $type = 'info', $link = NULL) {
    require_once __DIR__ . '/database.php';
    $conn = getConnection();
    
    // Check if notifications table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'notifications'");
    if ($table_check->num_rows == 0) {
        closeConnection($conn);
        return false; // Table doesn't exist yet
    }
    
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)");
    if ($stmt === false) {
        closeConnection($conn);
        return false;
    }
    
    $stmt->bind_param("issss", $user_id, $title, $message, $type, $link);
    $result = $stmt->execute();
    $stmt->close();
    closeConnection($conn);
    
    return $result;
}

// Get unread notification count
function getUnreadNotificationCount($user_id) {
    require_once __DIR__ . '/database.php';
    $conn = getConnection();
    
    // Check if notifications table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'notifications'");
    if ($table_check->num_rows == 0) {
        closeConnection($conn);
        return 0; // Table doesn't exist yet, return 0
    }
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = FALSE");
    if ($stmt === false) {
        // If prepare fails, return 0
        closeConnection($conn);
        return 0;
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $count = $row ? $row['count'] : 0;
    $stmt->close();
    closeConnection($conn);
    
    return $count;
}

// Initialize database if needed
function initializeDatabase() {
    $conn = getConnection();
    
    // Check if users table exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows == 0) {
        // Create tables if they don't exist
        require_once 'setup_database.php';
    }
    
    closeConnection($conn);
}

// Call initialization (optional)
// initializeDatabase();
?>