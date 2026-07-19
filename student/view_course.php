<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($course_id <= 0) {
    header('Location: my_courses.php');
    exit;
}

// Check if student is enrolled in this course
$check_stmt = $conn->prepare("SELECT e.*, c.*, u.full_name as instructor_name 
                               FROM enrollments e 
                               JOIN courses c ON e.course_id = c.id 
                               JOIN users u ON c.instructor_id = u.id 
                               WHERE e.student_id = ? AND e.course_id = ? AND e.status = 'active'");
$check_stmt->bind_param("ii", $student_id, $course_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();
$course = $check_result->fetch_assoc();
$check_stmt->close();

if (!$course) {
    header('Location: my_courses.php');
    exit;
}

// Get course content
$content_stmt = $conn->prepare("SELECT * FROM course_content WHERE course_id = ? ORDER BY created_at DESC");
$content_stmt->bind_param("i", $course_id);
$content_stmt->execute();
$content_result = $content_stmt->get_result();
$content_stmt->close();

closeConnection($conn);
?>
<div class="main-content">
    <div class="content-header">
        <div>
            <h1><?php echo htmlspecialchars($course['title']); ?></h1>
            <p class="text-muted" style="margin: 0;"><?php echo htmlspecialchars($course['course_code']); ?></p>
        </div>
        <div class="header-actions">
            <a href="my_courses.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to My Courses
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Course Information</h2>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Instructor:</strong> <?php echo htmlspecialchars($course['instructor_name']); ?></p>
                    <p><strong>Credits:</strong> <?php echo htmlspecialchars($course['credits']); ?></p>
                    <p><strong>Start Date:</strong> <?php echo date('M d, Y', strtotime($course['start_date'])); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Enrolled Date:</strong> <?php echo date('M d, Y', strtotime($course['enrolled_date'])); ?></p>
                    <?php if ($course['grade'] !== NULL): ?>
                        <p><strong>Current Grade:</strong> <span class="badge badge-success"><?php echo $course['grade']; ?>%</span></p>
                    <?php endif; ?>
                </div>
            </div>
            <hr>
            <h4>Description</h4>
            <p><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Course Content</h2>
        </div>
        <div class="card-body">
            <?php if ($content_result->num_rows > 0): ?>
                <div class="content-list">
                    <?php while ($content = $content_result->fetch_assoc()): ?>
                        <div class="content-item" style="padding: 1rem; border-bottom: 1px solid var(--grey-200);">
                            <h4><?php echo htmlspecialchars($content['title']); ?></h4>
                            <p class="text-muted"><?php echo htmlspecialchars($content['content_type']); ?> • <?php echo date('M d, Y', strtotime($content['created_at'])); ?></p>
                            <?php if ($content['content_type'] === 'text'): ?>
                                <p><?php echo nl2br(htmlspecialchars($content['content_path'])); ?></p>
                            <?php elseif ($content['content_type'] === 'video' && $content['content_path']): ?>
                                <div class="video-container">
                                    <iframe src="<?php echo htmlspecialchars($content['content_path']); ?>" width="100%" height="400" frameborder="0" allowfullscreen></iframe>
                                </div>
                            <?php elseif ($content['content_type'] === 'file' && $content['content_path']): ?>
                                <a href="../<?php echo htmlspecialchars($content['content_path']); ?>" class="btn btn-primary" download>
                                    <i class="fas fa-download"></i> Download File
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-file-alt fa-3x"></i>
                    <h3>No content available</h3>
                    <p>The instructor hasn't added any content to this course yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Quick Actions</h2>
        </div>
        <div class="card-body">
            <a href="assignments.php?course_id=<?php echo $course_id; ?>" class="btn btn-primary">
                <i class="fas fa-tasks"></i> View Assignments
            </a>
            <a href="grades.php?course_id=<?php echo $course_id; ?>" class="btn btn-secondary">
                <i class="fas fa-chart-line"></i> View Grades
            </a>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>