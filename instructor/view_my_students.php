<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_INSTRUCTOR);

$conn = getConnection();
$instructor_id = $_SESSION['user_id'];

// Get all students enrolled in instructor's courses
$students_stmt = $conn->prepare("SELECT DISTINCT u.id, u.full_name, u.email, u.username,
                                 COUNT(DISTINCT e.course_id) as course_count
                                 FROM users u
                                 JOIN enrollments e ON u.id = e.student_id
                                 JOIN courses c ON e.course_id = c.id
                                 WHERE c.instructor_id = ? AND e.status = 'active' AND u.role = 'student'
                                 GROUP BY u.id
                                 ORDER BY u.full_name");
$students_stmt->bind_param("i", $instructor_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();

// Get statistics
$total_students = $students_result->num_rows;
$total_enrollments_stmt = $conn->prepare("SELECT COUNT(*) as count FROM enrollments e 
                                         JOIN courses c ON e.course_id = c.id 
                                         WHERE c.instructor_id = ? AND e.status = 'active'");
$total_enrollments_stmt->bind_param("i", $instructor_id);
$total_enrollments_stmt->execute();
$total_enrollments_result = $total_enrollments_stmt->get_result();
$total_enrollments = $total_enrollments_result->fetch_assoc()['count'];
$total_enrollments_stmt->close();

closeConnection($conn);
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>My Students</h1>
            <p class="text-muted" style="margin: 0;">Students enrolled in your courses</p>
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
                <div class="stat-icon" style="background: #e3f2fd; color: #1976d2;">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_students; ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon" style="background: #e8f5e9; color: #388e3c;">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_enrollments; ?></h3>
                    <p>Total Enrollments</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Students List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-list"></i> Students List
            </h2>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Courses Enrolled</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($students_result->num_rows > 0): ?>
                        <?php while ($student = $students_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $student['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($student['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($student['username']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><strong><?php echo $student['course_count']; ?></strong> course(s)</td>
                                <td>
                                    <a href="gradebook.php?student_id=<?php echo $student['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-graduation-cap"></i> View Grades
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">No students enrolled in your courses yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

