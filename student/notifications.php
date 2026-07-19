<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];
$message = '';

// Check if notifications table exists
$table_check = $conn->query("SHOW TABLES LIKE 'notifications'");
$notifications_table_exists = ($table_check->num_rows > 0);

// Mark notification as read
if (isset($_GET['read']) && $notifications_table_exists) {
    $notification_id = intval($_GET['read']);
    $stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    if ($stmt !== false) {
        $stmt->bind_param("ii", $notification_id, $student_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: notifications.php');
    exit();
}

// Mark all as read
if (isset($_GET['read_all']) && $notifications_table_exists) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE");
    if ($stmt !== false) {
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: notifications.php');
    exit();
}

// Delete notification
if (isset($_GET['delete']) && $notifications_table_exists) {
    $notification_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    if ($stmt !== false) {
        $stmt->bind_param("ii", $notification_id, $student_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: notifications.php');
    exit();
}

// Get notifications
if ($notifications_table_exists) {
    $notifications_stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
    if ($notifications_stmt !== false) {
        $notifications_stmt->bind_param("i", $student_id);
        $notifications_stmt->execute();
        $notifications_result = $notifications_stmt->get_result();
    } else {
        $notifications_result = false;
    }
    
    // Count unread
    $unread_stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = FALSE");
    if ($unread_stmt !== false) {
        $unread_stmt->bind_param("i", $student_id);
        $unread_stmt->execute();
        $unread_result = $unread_stmt->get_result();
        $row = $unread_result->fetch_assoc();
        $unread_count = $row ? $row['count'] : 0;
        $unread_stmt->close();
    } else {
        $unread_count = 0;
    }
} else {
    $notifications_result = false;
    $unread_count = 0;
}
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Notifications</h1>
            <p class="text-muted" style="margin: 0;">Stay updated with important updates</p>
        </div>
        <div class="header-actions">
            <?php if ($unread_count > 0): ?>
                <a href="?read_all=1" class="btn btn-secondary">
                    <i class="fas fa-check-double"></i> Mark All as Read
                </a>
            <?php endif; ?>
            <span class="badge badge-primary">
                <i class="fas fa-bell"></i> <?php echo $unread_count; ?> Unread
            </span>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-bell"></i> My Notifications (<?php echo ($notifications_result !== false) ? $notifications_result->num_rows : 0; ?>)
            </h2>
        </div>
        <div class="card-body">
            <?php if ($notifications_result !== false && $notifications_result->num_rows > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php while ($notification = $notifications_result->fetch_assoc()): 
                        $type_class = 'alert-' . $notification['type'];
                        $icon_map = [
                            'info' => 'fa-info-circle',
                            'success' => 'fa-check-circle',
                            'warning' => 'fa-exclamation-triangle',
                            'error' => 'fa-exclamation-circle'
                        ];
                        $icon = $icon_map[$notification['type']] ?? 'fa-info-circle';
                    ?>
                        <div class="card" style="margin-bottom: 0; border-left: 4px solid var(--<?php echo $notification['type']; ?>-color); <?php echo !$notification['is_read'] ? 'background: var(--grey-50);' : ''; ?>">
                            <div class="card-body">
                                <div style="display: flex; justify-content: space-between; align-items: start; gap: 1rem;">
                                    <div style="flex: 1;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                            <i class="fas <?php echo $icon; ?>" style="color: var(--<?php echo $notification['type']; ?>-color);"></i>
                                            <h3 style="margin: 0; font-size: 1.1rem; <?php echo !$notification['is_read'] ? 'font-weight: 700;' : ''; ?>">
                                                <?php echo htmlspecialchars($notification['title']); ?>
                                            </h3>
                                            <?php if (!$notification['is_read']): ?>
                                                <span class="badge badge-primary" style="font-size: 0.7rem;">New</span>
                                            <?php endif; ?>
                                        </div>
                                        <p style="margin: 0 0 0.5rem 0; color: var(--grey-700); line-height: 1.6;">
                                            <?php echo nl2br(htmlspecialchars($notification['message'])); ?>
                                        </p>
                                        <span class="text-muted" style="font-size: 0.875rem;">
                                            <i class="fas fa-clock"></i> <?php echo date('M d, Y h:i A', strtotime($notification['created_at'])); ?>
                                        </span>
                                    </div>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <?php if (!$notification['is_read']): ?>
                                            <a href="?read=<?php echo $notification['id']; ?>" 
                                               class="btn btn-sm btn-success"
                                               title="Mark as read">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($notification['link']): ?>
                                            <a href="<?php echo htmlspecialchars($notification['link']); ?>" 
                                               class="btn btn-sm btn-primary"
                                               title="View">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="?delete=<?php echo $notification['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Delete this notification?')"
                                           title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <h3>No notifications</h3>
                    <p>You're all caught up! No notifications at this time.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
if (isset($notifications_stmt) && $notifications_stmt !== false) {
    $notifications_stmt->close();
}
closeConnection($conn);
require_once '../includes/footer.php';
?>

