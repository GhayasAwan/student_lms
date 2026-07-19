<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_ADMIN);

$conn = getConnection();
$message = '';

// Handle course deletion
if (isset($_GET['delete'])) {
    $course_id = intval($_GET['delete']);
    
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->bind_param("i", $course_id);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Course deleted successfully!</div>';
    } else {
        $message = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Error deleting course! Make sure no students are enrolled.</div>';
    }
    $stmt->close();
}

// Handle course status toggle
if (isset($_GET['toggle'])) {
    $course_id = intval($_GET['toggle']);
    
    $stmt = $conn->prepare("UPDATE courses SET is_published = NOT is_published WHERE id = ?");
    $stmt->bind_param("i", $course_id);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Course status updated!</div>';
    } else {
        $message = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Error updating course!</div>';
    }
    $stmt->close();
}

// Get all courses with instructor names
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT c.*, u.full_name as instructor_name, COALESCE(e.enrolled_count, 0) as student_count
          FROM courses c 
          JOIN users u ON c.instructor_id = u.id 
          LEFT JOIN (
              SELECT course_id, COUNT(*) as enrolled_count FROM enrollments GROUP BY course_id
          ) e ON c.id = e.course_id
          WHERE 1=1";
          
if (!empty($search)) {
    $query .= " AND (c.title LIKE ? OR c.course_code LIKE ? OR u.full_name LIKE ?)";
    $search_term = "%$search%";
    $params = [$search_term, $search_term, $search_term];
    $types = "sss";
}

$query .= " ORDER BY c.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($search)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get instructors for dropdown
$instructors_stmt = $conn->prepare("SELECT id, full_name FROM users WHERE role = 'instructor' AND is_active = TRUE");
$instructors_stmt->execute();
$instructors_result = $instructors_stmt->get_result();
?>

<div class="main-content">
    <div class="content-header">
        <h1>Manage Courses</h1>
        <div class="header-actions">
            <a href="add_course.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Course
            </a>
        </div>
    </div>

    <?php echo $message; ?>

    <div class="card">
        <div class="card-body">
            <form method="GET" action="" class="filter-form">
                <div class="form-row align-items-center">
                    <div class="form-group col-md-8">
                        <input type="text" name="search" class="form-control" placeholder="Search by course title, code or instructor" 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="form-group col-md-auto">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="manage_courses.php" class="btn btn-outline-secondary">Clear</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">All Courses (<?php echo $result->num_rows; ?>)</h2>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Title</th>
                        <th>Instructor</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($course = $result->fetch_assoc()): 
                            $student_count = $course['student_count'];
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($course['title']); ?></td>
                                <td><?php echo htmlspecialchars($course['instructor_name']); ?></td>
                                <td>
                                    <span class="badge <?php echo $student_count >= $course['max_students'] ? 'badge-danger' : 'badge-primary'; ?>">
                                        <?php echo $student_count . ' / ' . $course['max_students']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $course['is_published'] ? 'badge-success' : 'badge-warning'; ?>">
                                        <?php echo $course['is_published'] ? 'Published' : 'Draft'; ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="view_course.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-info" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit_course.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-secondary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?toggle=<?php echo $course['id']; ?>" class="btn btn-sm <?php echo $course['is_published'] ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $course['is_published'] ? 'Unpublish' : 'Publish'; ?>">
                                        <i class="fas <?php echo $course['is_published'] ? 'fa-toggle-off' : 'fa-toggle-on'; ?>"></i>
                                    </a>
                                    <a href="?delete=<?php echo $course['id']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this course? This will delete all associated data.')"
                                       title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">
                                <h3>No courses found</h3>
                                <p>Try adjusting your search or create a new course.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$stmt->close();
$instructors_stmt->close();
closeConnection($conn);
require_once '../includes/footer.php';
?>