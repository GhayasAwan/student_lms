<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];

// Get all courses with grades
$courses_stmt = $conn->prepare("SELECT c.id, c.course_code, c.title, e.grade as course_grade 
                               FROM enrollments e 
                               JOIN courses c ON e.course_id = c.id 
                               WHERE e.student_id = ? AND e.status IN ('active', 'completed')
                               ORDER BY c.title");
$courses_stmt->bind_param("i", $student_id);
$courses_stmt->execute();
$courses_result = $courses_stmt->get_result();

// Calculate overall statistics
$stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total_courses,
    AVG(grade) as average_grade,
    MAX(grade) as highest_grade,
    MIN(grade) as lowest_grade
    FROM enrollments 
    WHERE student_id = ? AND grade IS NOT NULL AND status = 'completed'");
$stats_stmt->bind_param("i", $student_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();
?>

<div class="main-content">
    <div class="content-header">
        <h1>My Grades</h1>
    </div>

    <!-- Overall Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon courses" style="background: #e3f2fd; color: #1976d2;">
                <i class="fas fa-book-open"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $courses_result->num_rows; ?></h3>
                <p>Total Courses</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon grades" style="background: #e8f5e9; color: #388e3c;">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['average_grade'] ? number_format($stats['average_grade'], 1) : 'N/A'; ?>%</h3>
                <p>Average Grade</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon students" style="background: #fff3e0; color: #f57c00;">
                <i class="fas fa-trophy"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['highest_grade'] ? number_format($stats['highest_grade'], 1) : 'N/A'; ?>%</h3>
                <p>Highest Grade</p>
            </div>
        </div>
    </div>

    <!-- Course Grades Summary -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Course Grades</h2>
        </div>
        <div class="table-container">
            <?php if ($courses_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Course Title</th>
                            <th>Final Grade</th>
                            <th>Grade Letter</th>
                            <th>Status</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($course = $courses_result->fetch_assoc()): 
                            // Get all assignments for this course
                            $assignments_stmt = $conn->prepare("SELECT a.*, s.score, s.feedback 
                                                               FROM assignments a 
                                                               LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = ?
                                                               WHERE a.course_id = ? 
                                                               ORDER BY a.due_date");
                            $assignments_stmt->bind_param("ii", $student_id, $course['id']);
                            $assignments_stmt->execute();
                            $assignments_result = $assignments_stmt->get_result();
                            
                            // Calculate current grade if not final
                            $total_weight = 0;
                            $weighted_score = 0;
                            
                            while ($assignment = $assignments_result->fetch_assoc()) {
                                if ($assignment['score'] !== NULL) {
                                    $weight = 1; // Default weight
                                    $weighted_score += $assignment['score'] * $weight;
                                    $total_weight += $weight;
                                }
                            }
                            
                            $current_grade = $total_weight > 0 ? $weighted_score / $total_weight : NULL;
                            $grade = $course['course_grade'] !== NULL ? $course['course_grade'] : $current_grade;
                            
                            // Determine grade letter
                            $grade_letter = '';
                            $grade_color = '';
                            if ($grade !== NULL) {
                                if ($grade >= 90) {
                                    $grade_letter = 'A+';
                                    $grade_color = 'success';
                                } elseif ($grade >= 85) {
                                    $grade_letter = 'A';
                                    $grade_color = 'success';
                                } elseif ($grade >= 80) {
                                    $grade_letter = 'A-';
                                    $grade_color = 'success';
                                } elseif ($grade >= 75) {
                                    $grade_letter = 'B+';
                                    $grade_color = 'primary';
                                } elseif ($grade >= 70) {
                                    $grade_letter = 'B';
                                    $grade_color = 'primary';
                                } elseif ($grade >= 65) {
                                    $grade_letter = 'B-';
                                    $grade_color = 'primary';
                                } elseif ($grade >= 60) {
                                    $grade_letter = 'C+';
                                    $grade_color = 'warning';
                                } elseif ($grade >= 55) {
                                    $grade_letter = 'C';
                                    $grade_color = 'warning';
                                } elseif ($grade >= 50) {
                                    $grade_letter = 'C-';
                                    $grade_color = 'warning';
                                } else {
                                    $grade_letter = 'F';
                                    $grade_color = 'danger';
                                }
                            }
                            
                            $assignments_stmt->close();
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($course['title']); ?></td>
                                <td>
                                    <?php if ($grade !== NULL): ?>
                                        <strong style="font-size: 1.2rem;"><?php echo number_format($grade, 1); ?>%</strong>
                                    <?php else: ?>
                                        <span class="text-muted">Not graded</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($grade_letter): ?>
                                        <span class="badge badge-<?php echo $grade_color; ?>">
                                            <?php echo $grade_letter; ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($course['course_grade'] !== NULL): ?>
                                        <span class="badge badge-success">Final</span>
                                    <?php elseif ($current_grade !== NULL): ?>
                                        <span class="badge badge-primary">In Progress</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">No Grades</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="grade_details.php?course_id=<?php echo $course['id']; ?>" class="btn btn-sm btn-secondary">
                                        <i class="fas fa-chart-bar"></i> View Details
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-graduation-cap fa-2x"></i>
                    <h3>No grades available</h3>
                    <p>Your grades will appear here once assignments are graded</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Graded Assignments -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recently Graded</h2>
        </div>
        <div class="table-container">
            <?php
            $recent_stmt = $conn->prepare("SELECT a.title as assignment_title, c.title as course_title, 
                                          s.score, s.feedback, s.submission_date, c.course_code
                                          FROM submissions s
                                          JOIN assignments a ON s.assignment_id = a.id
                                          JOIN courses c ON a.course_id = c.id
                                          WHERE s.student_id = ? AND s.score IS NOT NULL
                                          ORDER BY s.submission_date DESC
                                          LIMIT 10");
            $recent_stmt->bind_param("i", $student_id);
            $recent_stmt->execute();
            $recent_result = $recent_stmt->get_result();
            
            if ($recent_result->num_rows > 0):
            ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Assignment</th>
                            <th>Course</th>
                            <th>Grade</th>
                            <th>Feedback</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($recent = $recent_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($recent['assignment_title']); ?></td>
                                <td><?php echo htmlspecialchars($recent['course_title']); ?></td>
                                <td>
                                    <strong><?php echo $recent['score']; ?>%</strong>
                                    <?php 
                                    $score = $recent['score'];
                                    if ($score >= 90) echo '🏆';
                                    elseif ($score >= 80) echo '👍';
                                    elseif ($score >= 70) echo '😊';
                                    elseif ($score >= 60) echo '🙂';
                                    else echo '😔';
                                    ?>
                                </td>
                                <td>
                                    <?php if ($recent['feedback']): ?>
                                        <span title="<?php echo htmlspecialchars($recent['feedback']); ?>">
                                            <i class="fas fa-comment"></i> View
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">No feedback</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($recent['submission_date'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox fa-2x"></i>
                    <h3>No graded assignments yet</h3>
                    <p>Submitted assignments awaiting grading will appear here</p>
                </div>
            <?php endif; ?>
            <?php $recent_stmt->close(); ?>
        </div>
    </div>
</div>

<?php
$courses_stmt->close();
closeConnection($conn);
require_once '../includes/footer.php';
?>