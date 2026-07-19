<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];

// Get enrolled courses
$stmt = $conn->prepare("SELECT c.*, u.full_name as instructor_name, e.enrolled_date, e.grade 
                       FROM enrollments e 
                       JOIN courses c ON e.course_id = c.id 
                       JOIN users u ON c.instructor_id = u.id 
                       WHERE e.student_id = ? AND e.status = 'active' 
                       ORDER BY e.enrolled_date DESC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

// Get student stats
$stats_stmt = $conn->prepare("SELECT 
    COUNT(DISTINCT e.course_id) as total_courses,
    AVG(e.grade) as average_grade,
    SUM(CASE WHEN e.grade >= 50 THEN 1 ELSE 0 END) as passed_courses
    FROM enrollments e 
    WHERE e.student_id = ? AND e.status = 'completed'");
$stats_stmt->bind_param("i", $student_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();
?>

<div class="main-content">
    <div class="content-header">
        <h1>My Courses</h1>
    </div>

    <!-- Student Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon courses" style="background: #e3f2fd; color: #1976d2;">
                <i class="fas fa-book-open"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $result->num_rows; ?></h3>
                <p>Enrolled Courses</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon grades" style="background: #e8f5e9; color: #388e3c;">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['average_grade'] ? number_format($stats['average_grade'], 1) : 'N/A'; ?></h3>
                <p>Average Grade</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon students" style="background: #fff3e0; color: #f57c00;">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['passed_courses'] ?: 0; ?></h3>
                <p>Courses Passed</p>
            </div>
        </div>
    </div>

    <!-- Courses Grid -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">My Enrolled Courses</h2>
        </div>
        <?php if ($result->num_rows > 0): ?>
            <div class="course-grid">
                <?php while ($course = $result->fetch_assoc()): 
                    // Get course progress (completed assignments)
                    $progress_stmt = $conn->prepare("SELECT 
                        COUNT(DISTINCT a.id) as total_assignments,
                        COUNT(DISTINCT s.id) as submitted_assignments
                        FROM assignments a 
                        LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = ?
                        WHERE a.course_id = ?");
                    $progress_stmt->bind_param("ii", $student_id, $course['id']);
                    $progress_stmt->execute();
                    $progress = $progress_stmt->fetch_assoc();
                    $progress_stmt->close();
                    
                    $progress_percentage = $progress['total_assignments'] > 0 
                        ? round(($progress['submitted_assignments'] / $progress['total_assignments']) * 100) 
                        : 0;
                ?>
                    <div class="course-card">
                        <div class="course-header" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                            <div class="course-code"><?php echo htmlspecialchars($course['course_code']); ?></div>
                            <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                            <small>Instructor: <?php echo htmlspecialchars($course['instructor_name']); ?></small>
                        </div>
                        <div class="course-body">
                            <p class="course-description">
                                <?php 
                                $desc = $course['description'];
                                echo strlen($desc) > 100 ? substr($desc, 0, 100) . '...' : $desc;
                                ?>
                            </p>
                            <div class="course-info">
                                <div>
                                    <i class="fas fa-user-graduate"></i>
                                    <span><?php echo $course['instructor_name']; ?></span>
                                </div>
                                <div>
                                    <i class="fas fa-star"></i>
                                    <span><?php echo $course['credits']; ?> credits</span>
                                </div>
                            </div>
                            
                            <!-- Progress Bar -->
                            <div class="course-progress">
                                <div class="progress-header">
                                    <span>Course Progress</span>
                                    <span><?php echo $progress_percentage; ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $progress_percentage; ?>%;"></div>
                                </div>
                                <small><?php echo $progress['submitted_assignments']; ?> of <?php echo $progress['total_assignments']; ?> assignments submitted</small>
                            </div>
                            
                            <!-- Current Grade -->
                            <?php if ($course['grade'] !== NULL): ?>
                                <div class="grade-display">
                                    <strong>Current Grade: <?php echo $course['grade']; ?>%</strong>
                                </div>
                            <?php endif; ?>
                            
                            <div class="course-actions">
                                <a href="view_course.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> View Course
                                </a>
                                <a href="assignments.php?course_id=<?php echo $course['id']; ?>" class="btn btn-sm btn-success">
                                    <i class="fas fa-tasks"></i> Assignments
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-book-open fa-3x"></i>
                <h3>No courses enrolled</h3>
                <p>Browse available courses to enroll</p>
                <a href="browse_courses.php" class="btn btn-primary">Browse Courses</a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Course Schedule (if any courses) -->
    <?php if ($result->num_rows > 0): 
        // Reset pointer
        $result->data_seek(0);
    ?>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Upcoming Assignments</h2>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Assignment</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $found_assignments = false;
                        while ($course = $result->fetch_assoc()):
                            // Get upcoming assignments for this course
                            $assignments_stmt = $conn->prepare("SELECT a.*, s.score 
                                                              FROM assignments a 
                                                              LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = ?
                                                              WHERE a.course_id = ? AND a.due_date >= CURDATE()
                                                              ORDER BY a.due_date ASC
                                                              LIMIT 3");
                            $assignments_stmt->bind_param("ii", $student_id, $course['id']);
                            $assignments_stmt->execute();
                            $assignments = $assignments_stmt->get_result();
                            
                            while ($assignment = $assignments->fetch_assoc()):
                                $found_assignments = true;
                                $status = $assignment['score'] !== NULL ? 'Graded' : 
                                         ($assignment['submission_date'] ? 'Submitted' : 'Pending');
                        ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                    <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                                    <td>
                                        <?php echo date('M d, Y', strtotime($assignment['due_date'])); ?>
                                        <?php if (strtotime($assignment['due_date']) - time() < 86400 * 3): ?>
                                            <span class="badge badge-danger">Soon</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php 
                                            echo $status == 'Graded' ? 'badge-success' : 
                                                 ($status == 'Submitted' ? 'badge-primary' : 'badge-warning'); 
                                        ?>">
                                            <?php echo $status; ?>
                                        </span>
                                        <?php if ($assignment['score'] !== NULL): ?>
                                            <strong><?php echo $assignment['score']; ?>%</strong>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="assignments.php?course_id=<?php echo $course['id']; ?>&assignment=<?php echo $assignment['id']; ?>"
                                           class="btn btn-sm btn-primary">
                                            <?php echo $status == 'Submitted' ? 'View' : 'Submit'; ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php $assignments_stmt->close(); ?>
                        <?php endwhile; ?>
                        
                        <?php if (!$found_assignments): ?>
                            <tr>
                                <td colspan="5" class="empty-state">
                                    <i class="fas fa-calendar-check fa-2x"></i>
                                    <h3>No upcoming assignments</h3>
                                    <p>All caught up for now!</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$stmt->close();
closeConnection($conn);
require_once '../includes/footer.php';
?>