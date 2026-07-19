<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_INSTRUCTOR);

$conn = getConnection();
$instructor_id = $_SESSION['user_id'];

// Get assignments that need grading (submitted but not graded)
$assignments_stmt = $conn->prepare("SELECT a.id, a.title, a.due_date, c.course_code, c.title as course_title,
                                   s.id as submission_id, s.student_id, u.full_name as student_name,
                                   s.submission_date, s.score
                                   FROM assignments a
                                   JOIN courses c ON a.course_id = c.id
                                   JOIN submissions s ON a.id = s.assignment_id
                                   JOIN users u ON s.student_id = u.id
                                   WHERE c.instructor_id = ? AND s.score IS NULL
                                   ORDER BY s.submission_date DESC");
$assignments_stmt->bind_param("i", $instructor_id);
$assignments_stmt->execute();
$assignments_result = $assignments_stmt->get_result();

// Get statistics
$pending_count = $assignments_result->num_rows;
$graded_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM submissions s
                                     JOIN assignments a ON s.assignment_id = a.id
                                     JOIN courses c ON a.course_id = c.id
                                     WHERE c.instructor_id = ? AND s.score IS NOT NULL");
$graded_count_stmt->bind_param("i", $instructor_id);
$graded_count_stmt->execute();
$graded_count_result = $graded_count_stmt->get_result();
$graded_count = $graded_count_result->fetch_assoc()['count'];
$graded_count_stmt->close();

closeConnection($conn);
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Assignments to Grade</h1>
            <p class="text-muted" style="margin: 0;">Pending assignment submissions</p>
        </div>
        <div class="header-actions">
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <a href="gradebook.php" class="btn btn-primary">
                <i class="fas fa-graduation-cap"></i> Go to Gradebook
            </a>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon" style="background: #fff3e0; color: #f57c00;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $pending_count; ?></h3>
                    <p>Pending Grading</p>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon" style="background: #e8f5e9; color: #388e3c;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $graded_count; ?></h3>
                    <p>Already Graded</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Assignments List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-list"></i> Pending Assignments
            </h2>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Assignment</th>
                        <th>Student</th>
                        <th>Submitted</th>
                        <th>Due Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($assignments_result->num_rows > 0): ?>
                        <?php while ($assignment = $assignments_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($assignment['course_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                                <td><?php echo htmlspecialchars($assignment['student_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($assignment['submission_date'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($assignment['due_date'])); ?></td>
                                <td>
                                    <a href="gradebook.php?assignment_id=<?php echo $assignment['id']; ?>&student_id=<?php echo $assignment['student_id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i> Grade
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">No pending assignments to grade. All caught up!</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

