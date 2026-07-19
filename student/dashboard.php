<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];

// Get student stats
$stats_stmt = $conn->prepare("SELECT 
    COUNT(DISTINCT e.course_id) as total_courses,
    AVG(e.grade) as average_grade,
    SUM(CASE WHEN e.grade >= 50 THEN 1 ELSE 0 END) as passed_courses
    FROM enrollments e 
    WHERE e.student_id = ?");
$stats_stmt->bind_param("i", $student_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();

// Get enrolled courses count
$courses_stmt = $conn->prepare("SELECT COUNT(*) as enrolled_courses FROM enrollments WHERE student_id = ? AND status = 'active'");
$courses_stmt->bind_param("i", $student_id);
$courses_stmt->execute();
$courses_result = $courses_stmt->get_result();  // Added this line
$row = $courses_result->fetch_assoc();          // Changed this line
$enrolled_courses = $row['enrolled_courses'];
$courses_stmt->close();

closeConnection($conn);

// Make sure stats are not null
if (!$stats) {
    $stats = [
        'total_courses' => 0,
        'average_grade' => null,
        'passed_courses' => 0
    ];
}
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Student Dashboard</h1>
            <p class="text-muted" style="margin: 0;">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
        </div>
        <div class="header-actions">
            <span class="badge badge-primary">
                <i class="fas fa-user-graduate"></i> <?php echo ucfirst($_SESSION['user_role']); ?>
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
                    <h3><?php echo $enrolled_courses; ?></h3>
                    <p>Enrolled Courses</p>
                </div>
            </div>
        </a>
        
        <a href="grades.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['average_grade'] ? number_format($stats['average_grade'], 1) : 'N/A'; ?></h3>
                    <p>Average Grade</p>
                </div>
            </div>
        </a>
        
        <a href="grades.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['passed_courses'] ?: 0; ?></h3>
                    <p>Courses Passed</p>
                </div>
            </div>
        </a>
        
        <a href="assignments.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-info">
                    <h3>0</h3>
                    <p>Pending Assignments</p>
                </div>
            </div>
        </a>
    </div>

    <!-- Quick Links -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Quick Links</h2>
        </div>
        <div class="card-body flex-wrap">
            <a href="my_courses.php" class="btn btn-primary">
                <i class="fas fa-book-open"></i> My Courses
            </a>
            <a href="assignments.php" class="btn btn-success">
                <i class="fas fa-tasks"></i> Assignments
            </a>
            <a href="grades.php" class="btn btn-secondary">
                <i class="fas fa-chart-line"></i> My Grades
            </a>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Activities</h2>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Activity</th>
                        <th>Details</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Welcome</td>
                        <td>Welcome to LMS Student Portal</td>
                        <td><?php echo date('M d, Y'); ?></td>
                    </tr>
                    <tr>
                        <td>Login</td>
                        <td>Successfully logged into system</td>
                        <td><?php echo date('M d, Y'); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
