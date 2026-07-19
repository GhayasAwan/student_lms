<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_ADMIN);

$conn = getConnection();

// Get statistics
$stats = array();

// Total students
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stats['students'] = $row['count'];
$stmt->close();

// Total instructors
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'instructor'");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stats['instructors'] = $row['count'];
$stmt->close();

// Total courses
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM courses");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stats['courses'] = $row['count'];
$stmt->close();

// Total active courses
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM courses WHERE is_published = TRUE");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stats['active_courses'] = $row['count'];
$stmt->close();

// Recent users
$recent_users_stmt = $conn->prepare("SELECT full_name, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
$recent_users_stmt->execute();
$recent_users_result = $recent_users_stmt->get_result();


$recent_users_stmt->close();
closeConnection($conn);
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Admin Dashboard</h1>
            <p class="text-muted" style="margin: 0;">System overview and management</p>
        </div>
        <div class="header-actions">
            <span class="badge badge-primary">
                <i class="fas fa-user-shield"></i> <?php echo ucfirst($_SESSION['user_role']); ?>
            </span>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <a href="view_students.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['students']; ?></h3>
                    <p>Total Students <i class="fas fa-arrow-right" style="font-size: 0.8em; margin-left: 5px;"></i></p>
                </div>
            </div>
        </a>
        <a href="view_instructors.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['instructors']; ?></h3>
                    <p>Instructors <i class="fas fa-arrow-right" style="font-size: 0.8em; margin-left: 5px;"></i></p>
                </div>
            </div>
        </a>
        <a href="manage_courses.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['courses']; ?></h3>
                    <p>Total Courses <i class="fas fa-arrow-right" style="font-size: 0.8em; margin-left: 5px;"></i></p>
                </div>
            </div>
        </a>
        <a href="view_active_courses.php" class="stat-card" style="text-decoration: none; color: inherit; cursor: pointer;">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['active_courses']; ?></h3>
                    <p>Active Courses <i class="fas fa-arrow-right" style="font-size: 0.8em; margin-left: 5px;"></i></p>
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
            <a href="manage_users.php" class="btn btn-primary">
                <i class="fas fa-users"></i> Manage Users
            </a>
            <a href="manage_courses.php" class="btn btn-primary">
                <i class="fas fa-book"></i> Manage Courses
            </a>
            <a href="reports.php" class="btn btn-secondary">
                <i class="fas fa-chart-bar"></i> View Reports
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
                        <th>User</th>
                        <th>Action</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_users_result->num_rows > 0): ?>
                        <?php while($row = $recent_users_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['full_name']; ?></td>
                                <td>Registered as <?php echo ucfirst($row['role']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center">No recent activities to display.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>