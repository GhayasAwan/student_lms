<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_INSTRUCTOR);

$conn = getConnection();
$instructor_id = $_SESSION['user_id'];

// Get instructor's courses and stats
$query = "SELECT c.*, 
            (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count
          FROM courses c 
          WHERE c.instructor_id = ? 
          ORDER BY c.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$result = $stmt->get_result();

$stats_query = "SELECT 
    COUNT(*) as total_courses,
    SUM(CASE WHEN is_published = TRUE THEN 1 ELSE 0 END) as published_courses,
    (SELECT COUNT(DISTINCT student_id) FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.instructor_id = ?) as total_students
    FROM courses WHERE instructor_id = ?";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("ii", $instructor_id, $instructor_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();
?>

<div class="main-content">
    <div class="content-header">
        <h1>My Courses</h1>
        <div class="header-actions">
            <a href="add_course.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create New Course
            </a>
        </div>
    </div>

    <!-- Instructor Stats -->
    <div class="row">
        <div class="col-md-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon"><i class="fas fa-book-open"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_courses']; ?></h3>
                        <p>Total Courses</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_students']; ?></h3>
                        <p>Total Students</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $stats['published_courses']; ?></h3>
                        <p>Published Courses</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Courses Grid -->
    <div class="row">
        <?php if ($result->num_rows > 0): ?>
            <?php while ($course = $result->fetch_assoc()): ?>
                <div class="col-md-4">
                    <div class="card course-card-grid">
                        <div class="card-header">
                            <h3 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                            <p class="text-muted"><?php echo htmlspecialchars($course['course_code']); ?></p>
                        </div>
                        <div class="card-body">
                            <p><?php echo substr(htmlspecialchars($course['description']), 0, 100); ?>...</p>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="badge <?php echo $course['is_published'] ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo $course['is_published'] ? 'Published' : 'Draft'; ?>
                                </span>
                                <span class="text-muted">
                                    <i class="fas fa-users"></i> <?php echo $course['student_count']; ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-footer">
                            <a href="view_course.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-info">View</a>
                            <a href="edit_course.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                            <a href="gradebook.php?course_id=<?php echo $course['id']; ?>" class="btn btn-sm btn-primary">Gradebook</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                        <h3>No courses yet</h3>
                        <p>Create your first course to get started.</p>
                        <a href="add_course.php" class="btn btn-primary">Create Course</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$stmt->close();
closeConnection($conn);
require_once '../includes/footer.php';
?>