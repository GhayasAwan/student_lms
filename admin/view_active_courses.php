<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_ADMIN);

$conn = getConnection();

// Get all active (published) courses
$courses_stmt = $conn->prepare("SELECT c.*, u.full_name as instructor_name, 
                                COUNT(e.id) as enrollment_count
                                FROM courses c
                                JOIN users u ON c.instructor_id = u.id
                                LEFT JOIN enrollments e ON c.id = e.course_id AND e.status = 'active'
                                WHERE c.is_published = TRUE
                                GROUP BY c.id
                                ORDER BY c.title");
$courses_stmt->execute();
$courses_result = $courses_stmt->get_result();

// Get statistics
$total_active = $courses_result->num_rows;
$total_enrollments_stmt = $conn->prepare("SELECT COUNT(*) as count FROM enrollments e 
                                         JOIN courses c ON e.course_id = c.id 
                                         WHERE c.is_published = TRUE AND e.status = 'active'");
$total_enrollments_stmt->execute();
$total_enrollments_result = $total_enrollments_stmt->get_result();
$total_enrollments = $total_enrollments_result->fetch_assoc()['count'];
$total_enrollments_stmt->close();

closeConnection($conn);
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Active Courses</h1>
            <p class="text-muted" style="margin: 0;">All published and active courses</p>
        </div>
        <div class="header-actions">
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon" style="background: #e8f5e9; color: #388e3c;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_active; ?></h3>
                    <p>Active Courses</p>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon" style="background: #e3f2fd; color: #1976d2;">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_enrollments; ?></h3>
                    <p>Total Enrollments</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Courses List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-list"></i> Active Courses List
            </h2>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Title</th>
                        <th>Instructor</th>
                        <th>Credits</th>
                        <th>Enrollments</th>
                        <th>Start Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($courses_result->num_rows > 0): ?>
                        <?php while ($course = $courses_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($course['title']); ?></td>
                                <td><?php echo htmlspecialchars($course['instructor_name']); ?></td>
                                <td><?php echo $course['credits']; ?></td>
                                <td><strong><?php echo $course['enrollment_count']; ?></strong> students</td>
                                <td><?php echo date('M d, Y', strtotime($course['start_date'])); ?></td>
                                <td>
                                    <a href="view_course.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="edit_course.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-secondary">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">No active courses found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

