<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_ADMIN);

$conn = getConnection();
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($course_id <= 0) {
    header('Location: manage_courses.php');
    exit;
}

// Fetch course data
$stmt = $conn->prepare("SELECT c.*, u.full_name as instructor_name FROM courses c JOIN users u ON c.instructor_id = u.id WHERE c.id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$result = $stmt->get_result();
$course = $result->fetch_assoc();
$stmt->close();

if (!$course) {
    header('Location: manage_courses.php');
    exit;
}

// Fetch enrolled students
$enrolled_stmt = $conn->prepare("SELECT u.id, u.full_name, u.email FROM users u JOIN enrollments e ON u.id = e.student_id WHERE e.course_id = ?");
$enrolled_stmt->bind_param("i", $course_id);
$enrolled_stmt->execute();
$enrolled_result = $enrolled_stmt->get_result();
$enrolled_stmt->close();

?>

<div class="main-content">
    <div class="content-header">
        <h1><?php echo htmlspecialchars($course['title']); ?></h1>
        <div class="header-actions">
            <a href="manage_courses.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Courses
            </a>
            <a href="edit_course.php?id=<?php echo $course_id; ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit Course
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Course Details</h2>
        </div>
        <div class="card-body">
            <p><strong>Code:</strong> <?php echo htmlspecialchars($course['course_code']); ?></p>
            <p><strong>Instructor:</strong> <?php echo htmlspecialchars($course['instructor_name']); ?></p>
            <p><strong>Credits:</strong> <?php echo htmlspecialchars($course['credits']); ?></p>
            <p><strong>Max Students:</strong> <?php echo htmlspecialchars($course['max_students']); ?></p>
            <p><strong>Start Date:</strong> <?php echo date('M d, Y', strtotime($course['start_date'])); ?></p>
            <p><strong>Status:</strong> <span class="badge <?php echo $course['is_published'] ? 'badge-success' : 'badge-warning'; ?>"><?php echo $course['is_published'] ? 'Published' : 'Draft'; ?></span></p>
            <hr>
            <p><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Enrolled Students (<?php echo $enrolled_result->num_rows; ?>)</h2>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Email</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($enrolled_result->num_rows > 0): ?>
                        <?php while ($student = $enrolled_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $student['id']; ?></td>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center">No students enrolled in this course yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php
closeConnection($conn);
require_once '../includes/footer.php';
?>