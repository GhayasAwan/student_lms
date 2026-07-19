<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_INSTRUCTOR);

$conn = getConnection();
$instructor_id = $_SESSION['user_id'];
$message = '';

// Handle announcement creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_announcement'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $course_id = !empty($_POST['course_id']) ? intval($_POST['course_id']) : NULL;
    $is_global = isset($_POST['is_global']) ? 1 : 0;
    
    if (empty($title) || empty($content)) {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Title and content are required.</div>';
    } else {
        // Check if announcements table exists
        $table_check = $conn->query("SHOW TABLES LIKE 'announcements'");
        if ($table_check === false || $table_check->num_rows == 0) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Announcements table does not exist. Please run the database setup first.</div>';
        } else {
            $stmt = $conn->prepare("INSERT INTO announcements (title, content, course_id, created_by, is_global) VALUES (?, ?, ?, ?, ?)");
            if ($stmt === false) {
                $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error preparing statement: ' . $conn->error . '</div>';
            } else {
                $stmt->bind_param("ssiii", $title, $content, $course_id, $instructor_id, $is_global);
                
                if ($stmt->execute()) {
                    $announcement_id = $conn->insert_id;
                    
                    // Create notifications for students
                    if ($is_global) {
                        // Notify all students
                        $students_stmt = $conn->prepare("SELECT id FROM users WHERE role = 'student' AND is_active = TRUE");
                        if ($students_stmt !== false) {
                            $students_stmt->execute();
                            $students_result = $students_stmt->get_result();
                            
                            while ($student = $students_result->fetch_assoc()) {
                                createNotification(
                                    $student['id'],
                                    $title,
                                    substr($content, 0, 200) . (strlen($content) > 200 ? '...' : ''),
                                    'info',
                                    '../student/announcements.php'
                                );
                            }
                            $students_stmt->close();
                        }
                    } elseif ($course_id) {
                        // Notify enrolled students
                        $enrolled_stmt = $conn->prepare("SELECT student_id FROM enrollments WHERE course_id = ? AND status = 'active'");
                        if ($enrolled_stmt !== false) {
                            $enrolled_stmt->bind_param("i", $course_id);
                            $enrolled_stmt->execute();
                            $enrolled_result = $enrolled_stmt->get_result();
                            
                            while ($enrollment = $enrolled_result->fetch_assoc()) {
                                createNotification(
                                    $enrollment['student_id'],
                                    $title,
                                    substr($content, 0, 200) . (strlen($content) > 200 ? '...' : ''),
                                    'info',
                                    '../student/announcements.php'
                                );
                            }
                            $enrolled_stmt->close();
                        }
                    }
                    
                    $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Announcement created successfully and students have been notified!</div>';
                    $_POST = array();
                } else {
                    $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error creating announcement.</div>';
                }
                $stmt->close();
            }
        }
    }
}

// Handle announcement deletion
if (isset($_GET['delete'])) {
    // Check if announcements table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'announcements'");
    if ($table_check !== false && $table_check->num_rows > 0) {
        $announcement_id = intval($_GET['delete']);
        $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ? AND created_by = ?");
        if ($stmt !== false) {
            $stmt->bind_param("ii", $announcement_id, $instructor_id);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Announcement deleted successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error deleting announcement.</div>';
            }
            $stmt->close();
        } else {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error preparing delete statement: ' . $conn->error . '</div>';
        }
    }
}

// Get instructor's courses
$courses_stmt = $conn->prepare("SELECT id, course_code, title FROM courses WHERE instructor_id = ? ORDER BY title");
if ($courses_stmt === false) {
    error_log("Error preparing courses statement: " . $conn->error);
    $courses_result = false;
} else {
    $courses_stmt->bind_param("i", $instructor_id);
    $courses_stmt->execute();
    $courses_result = $courses_stmt->get_result();
}

// Get announcements
// Check if announcements table exists
$table_check = $conn->query("SHOW TABLES LIKE 'announcements'");
$announcements_stmt = false;
if ($table_check !== false && $table_check->num_rows > 0) {
    $announcements_stmt = $conn->prepare("SELECT a.*, c.title as course_title, c.course_code 
                                          FROM announcements a 
                                          LEFT JOIN courses c ON a.course_id = c.id 
                                          WHERE a.created_by = ? 
                                          ORDER BY a.created_at DESC");
    if ($announcements_stmt !== false) {
        $announcements_stmt->bind_param("i", $instructor_id);
        $announcements_stmt->execute();
        $announcements_result = $announcements_stmt->get_result();
    } else {
        error_log("Error preparing announcements statement: " . $conn->error);
        $announcements_result = false;
    }
} else {
    // Table doesn't exist, create empty result set
    $announcements_result = false;
}
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Announcements</h1>
            <p class="text-muted" style="margin: 0;">Create and manage course announcements</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-primary" onclick="document.getElementById('createForm').scrollIntoView({behavior: 'smooth'})">
                <i class="fas fa-plus"></i> New Announcement
            </button>
        </div>
    </div>

    <?php echo $message; ?>

    <!-- Create Announcement Form -->
    <div class="card" id="createForm">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-bullhorn"></i> Create New Announcement
            </h2>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="title">
                        <i class="fas fa-heading"></i> Announcement Title *
                    </label>
                    <input type="text" id="title" name="title" class="form-control" required
                           placeholder="Enter announcement title"
                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="content">
                        <i class="fas fa-align-left"></i> Content *
                    </label>
                    <textarea id="content" name="content" class="form-control" rows="6" required
                              placeholder="Enter announcement content..."><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="course_id">
                            <i class="fas fa-book"></i> Course (Optional)
                        </label>
                        <select id="course_id" name="course_id" class="form-control">
                            <option value="">All Courses (Global)</option>
                            <?php 
                            if ($courses_result !== false && $courses_result->num_rows > 0) {
                                $courses_result->data_seek(0);
                                while ($course = $courses_result->fetch_assoc()): ?>
                                    <option value="<?php echo $course['id']; ?>" 
                                        <?php echo (isset($_POST['course_id']) && $_POST['course_id'] == $course['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['title']); ?>
                                    </option>
                                <?php endwhile;
                            }
                            ?>
                        </select>
                        <small>Leave blank for global announcement</small>
                    </div>
                    <div class="form-group col-md-6">
                        <label style="display: flex; align-items: center; margin-top: 2rem;">
                            <input type="checkbox" name="is_global" value="1" 
                                   <?php echo (isset($_POST['is_global'])) ? 'checked' : ''; ?>
                                   style="margin-right: 0.5rem; width: auto;">
                            <span>Make this a global announcement</span>
                        </label>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" name="create_announcement" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Publish Announcement
                    </button>
                    <button type="reset" class="btn btn-outline-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Existing Announcements -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-list"></i> My Announcements (<?php echo ($announcements_result !== false) ? $announcements_result->num_rows : 0; ?>)
            </h2>
        </div>
        <div class="card-body">
            <?php if ($announcements_result !== false && $announcements_result->num_rows > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php while ($announcement = $announcements_result->fetch_assoc()): ?>
                        <div class="card" style="margin-bottom: 0; border-left: 4px solid var(--primary-color);">
                            <div class="card-body">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                                    <div>
                                        <h3 style="margin: 0 0 0.5rem 0; font-size: 1.25rem;">
                                            <?php echo htmlspecialchars($announcement['title']); ?>
                                        </h3>
                                        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                            <?php if ($announcement['is_global']): ?>
                                                <span class="badge badge-info">
                                                    <i class="fas fa-globe"></i> Global
                                                </span>
                                            <?php elseif ($announcement['course_title']): ?>
                                                <span class="badge badge-primary">
                                                    <i class="fas fa-book"></i> <?php echo htmlspecialchars($announcement['course_code']); ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="text-muted" style="font-size: 0.875rem;">
                                                <i class="fas fa-clock"></i> <?php echo date('M d, Y h:i A', strtotime($announcement['created_at'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <a href="?delete=<?php echo $announcement['id']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this announcement?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                                <p style="margin: 0; color: var(--grey-700); line-height: 1.7;">
                                    <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                                </p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php elseif ($announcements_result === false): ?>
                <div class="empty-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Database Setup Required</h3>
                    <p>The announcements table does not exist. Please run the database setup script first.</p>
                    <a href="../config/setup.php" class="btn btn-primary">Run Database Setup</a>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-bullhorn"></i>
                    <h3>No announcements yet</h3>
                    <p>Create your first announcement to communicate with students</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
if ($courses_stmt !== false) {
    $courses_stmt->close();
}
if ($announcements_stmt !== false) {
    $announcements_stmt->close();
}
closeConnection($conn);
require_once '../includes/footer.php';
?>

