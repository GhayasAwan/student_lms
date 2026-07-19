<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_ADMIN);

$conn = getConnection();

// Get all instructors
$instructors_stmt = $conn->prepare("SELECT u.id, u.username, u.email, u.full_name, u.is_active, u.created_at, 
                                    COUNT(c.id) as course_count
                                    FROM users u
                                    LEFT JOIN courses c ON u.id = c.instructor_id
                                    WHERE u.role = 'instructor'
                                    GROUP BY u.id
                                    ORDER BY u.full_name");
$instructors_stmt->execute();
$instructors_result = $instructors_stmt->get_result();

// Get statistics
$total_instructors = $instructors_result->num_rows;
$active_instructors_stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'instructor' AND is_active = TRUE");
$active_instructors_stmt->execute();
$active_instructors_result = $active_instructors_stmt->get_result();
$active_instructors = $active_instructors_result->fetch_assoc()['count'];
$active_instructors_stmt->close();

closeConnection($conn);
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>All Instructors</h1>
            <p class="text-muted" style="margin: 0;">Complete list of registered instructors</p>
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
                <div class="stat-icon" style="background: #fff3e0; color: #f57c00;">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_instructors; ?></h3>
                    <p>Total Instructors</p>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon" style="background: #e8f5e9; color: #388e3c;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $active_instructors; ?></h3>
                    <p>Active Instructors</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Instructors List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-list"></i> Instructors List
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
                        <th>Courses</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($instructors_result->num_rows > 0): ?>
                        <?php while ($instructor = $instructors_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $instructor['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($instructor['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($instructor['username']); ?></td>
                                <td><?php echo htmlspecialchars($instructor['email']); ?></td>
                                <td><strong><?php echo $instructor['course_count']; ?></strong> courses</td>
                                <td>
                                    <span class="badge <?php echo $instructor['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo $instructor['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($instructor['created_at'])); ?></td>
                                <td>
                                    <a href="edit_user.php?id=<?php echo $instructor['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">No instructors found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

