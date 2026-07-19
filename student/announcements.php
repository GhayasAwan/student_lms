<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];

// Get enrolled course IDs
$enrolled_stmt = $conn->prepare("SELECT course_id FROM enrollments WHERE student_id = ? AND status = 'active'");
$course_ids = [];
if ($enrolled_stmt !== false) {
    $enrolled_stmt->bind_param("i", $student_id);
    $enrolled_stmt->execute();
    $enrolled_result = $enrolled_stmt->get_result();
    while ($row = $enrolled_result->fetch_assoc()) {
        $course_ids[] = $row['course_id'];
    }
    $enrolled_stmt->close();
} else {
    error_log("Error preparing enrolled courses statement: " . $conn->error);
}

// Get announcements
// Check if announcements table exists
$table_check = $conn->query("SHOW TABLES LIKE 'announcements'");
$stmt = false;
if ($table_check !== false && $table_check->num_rows > 0) {
    if (count($course_ids) > 0) {
        $placeholders = str_repeat('?,', count($course_ids) - 1) . '?';
        $query = "SELECT a.*, c.title as course_title, c.course_code, u.full_name as instructor_name
                  FROM announcements a
                  LEFT JOIN courses c ON a.course_id = c.id
                  JOIN users u ON a.created_by = u.id
                  WHERE (a.is_global = TRUE OR a.course_id IN ($placeholders))
                  ORDER BY a.created_at DESC";
        $stmt = $conn->prepare($query);
        if ($stmt !== false) {
            $types = str_repeat('i', count($course_ids));
            $stmt->bind_param($types, ...$course_ids);
            $stmt->execute();
            $announcements_result = $stmt->get_result();
        } else {
            $announcements_result = false;
        }
    } else {
        // No enrolled courses, only show global announcements
        $query = "SELECT a.*, NULL as course_title, NULL as course_code, u.full_name as instructor_name
                  FROM announcements a
                  JOIN users u ON a.created_by = u.id
                  WHERE a.is_global = TRUE
                  ORDER BY a.created_at DESC";
        $stmt = $conn->prepare($query);
        if ($stmt !== false) {
            $stmt->execute();
            $announcements_result = $stmt->get_result();
        } else {
            $announcements_result = false;
        }
    }
} else {
    // Table doesn't exist
    $announcements_result = false;
    $stmt = false;
}
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Announcements</h1>
            <p class="text-muted" style="margin: 0;">Stay updated with latest course announcements</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-bullhorn"></i> All Announcements (<?php echo ($announcements_result !== false) ? $announcements_result->num_rows : 0; ?>)
            </h2>
        </div>
        <div class="card-body">
            <?php if ($announcements_result !== false && $announcements_result->num_rows > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    <?php while ($announcement = $announcements_result->fetch_assoc()): ?>
                        <div class="card" style="margin-bottom: 0; border-left: 4px solid var(--primary-color);">
                            <div class="card-body">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; flex-wrap: wrap; gap: 1rem;">
                                    <div style="flex: 1;">
                                        <h3 style="margin: 0 0 0.5rem 0; font-size: 1.25rem; color: var(--primary-color);">
                                            <?php echo htmlspecialchars($announcement['title']); ?>
                                        </h3>
                                        <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
                                            <?php if ($announcement['is_global']): ?>
                                                <span class="badge badge-info">
                                                    <i class="fas fa-globe"></i> Global Announcement
                                                </span>
                                            <?php elseif ($announcement['course_title']): ?>
                                                <span class="badge badge-primary">
                                                    <i class="fas fa-book"></i> <?php echo htmlspecialchars($announcement['course_code'] . ' - ' . $announcement['course_title']); ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="text-muted" style="font-size: 0.875rem;">
                                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($announcement['instructor_name']); ?>
                                            </span>
                                            <span class="text-muted" style="font-size: 0.875rem;">
                                                <i class="fas fa-clock"></i> <?php echo date('M d, Y h:i A', strtotime($announcement['created_at'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div style="padding: 1rem; background: var(--grey-50); border-radius: var(--radius-md); margin-top: 1rem;">
                                    <p style="margin: 0; color: var(--grey-700); line-height: 1.7;">
                                        <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php elseif ($announcements_result === false): ?>
                <div class="empty-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Database Setup Required</h3>
                    <p>The announcements table does not exist. Please contact your administrator.</p>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-bullhorn"></i>
                    <h3>No announcements</h3>
                    <p>There are no announcements at this time. Check back later!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
if ($stmt !== false) {
    $stmt->close();
}
closeConnection($conn);
require_once '../includes/footer.php';
?>

