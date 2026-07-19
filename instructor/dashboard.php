<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_INSTRUCTOR);
$conn = getConnection();
$instructor_id = intval($_SESSION['user_id']);

// Get instructor stats
$query = "SELECT 
    (SELECT COUNT(*) FROM courses WHERE instructor_id = ?) as total_courses,
    (SELECT COUNT(*) FROM courses WHERE instructor_id = ? AND is_published = TRUE) as published_courses,
    (SELECT COUNT(DISTINCT student_id) FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.instructor_id = ?) as total_students";
$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}
$stmt->bind_param("iii", $instructor_id, $instructor_id, $instructor_id);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

// Get recent activities
$recent_activity_query = "SELECT title, updated_at FROM courses WHERE instructor_id = ? ORDER BY updated_at DESC LIMIT 5";
$activity_stmt = $conn->prepare($recent_activity_query);
if (!$activity_stmt) {
    error_log("SQL Error in instructor dashboard: " . $conn->error);
    $activity_result = null;
} else {
    $activity_stmt->bind_param("i", $instructor_id);
    $activity_stmt->execute();
    $activity_result = $activity_stmt->get_result();
    $activity_stmt->close();
}

closeConnection($conn);
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Instructor Dashboard</h1>
            <p class="text-muted" style="margin: 0;">Manage your courses and students</p>
        </div>
        <div class="header-actions">
            <span class="badge badge-primary">
                <i class="fas fa-chalkboard-teacher"></i> <?php echo ucfirst($_SESSION['user_role']); ?>
            </span>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <a href="my_courses.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_courses']; ?></h3>
                    <p>Total Courses <i class="fas fa-arrow-right" style="font-size: 0.8em; margin-left: 5px;"></i></p>
                </div>
            </div>
        </a>
        <a href="view_my_students.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_students']; ?></h3>
                    <p>Total Students <i class="fas fa-arrow-right" style="font-size: 0.8em; margin-left: 5px;"></i></p>
                </div>
            </div>
        </a>
        <a href="view_published_courses.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['published_courses']; ?></h3>
                    <p>Published Courses <i class="fas fa-arrow-right" style="font-size: 0.8em; margin-left: 5px;"></i></p>
                </div>
            </div>
        </a>
        <a href="view_assignments_to_grade.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-pencil-alt"></i>
                </div>
                <div class="stat-info">
                    <h3>0</h3>
                    <p>Assignments to Grade <i class="fas fa-arrow-right" style="font-size: 0.8em; margin-left: 5px;"></i></p>
                </div>
            </div>
        </a>
    </div>


    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Quick Actions</h2>
        </div>
        <div class="card-body">
            <a href="my_courses.php" class="btn btn-primary">
                <i class="fas fa-book-open"></i> My Courses
            </a>
            <a href="add_course.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create New Course
            </a>
            <a href="gradebook.php" class="btn btn-secondary">
                <i class="fas fa-graduation-cap"></i> Gradebook
            </a>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Course Updates</h2>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Course Title</th>
                        <th>Last Updated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($activity_result && $activity_result->num_rows > 0): ?>
                        <?php while($row = $activity_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($row['updated_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center">No recent activity.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>