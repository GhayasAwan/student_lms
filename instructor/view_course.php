<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_INSTRUCTOR);

$conn = getConnection();
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($course_id == 0) {
    header('Location: my_courses.php');
    exit();
}

$stmt = $conn->prepare("SELECT c.*, u.full_name as instructor_name 
                      FROM courses c 
                      JOIN users u ON c.instructor_id = u.id 
                      WHERE c.id = ? AND c.instructor_id = ?");
$stmt->bind_param("ii", $course_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$course = $result->fetch_assoc();
$stmt->close();

if (!$course) {
    // Course not found or doesn't belong to the instructor
    header('Location: my_courses.php');
    exit();
}

// Get enrolled students
$students_stmt = $conn->prepare("SELECT u.id, u.full_name, u.email, e.enrollment_date 
                               FROM enrollments e 
                               JOIN users u ON e.student_id = u.id 
                               WHERE e.course_id = ?");
$students_stmt->bind_param("i", $course_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
$students_stmt->close();

closeConnection($conn);
?>

<div class="main-content">
    <div class="content-header">
        <h1><?php echo htmlspecialchars($course['title']); ?></h1>
        <div class="header-actions">
            <a href="my_courses.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to My Courses
            </a>
            <a href="edit_course.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit Course
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Course Details</h2>
                </div>
                <div class="card-body">
                    <p><strong>Code:</strong> <?php echo htmlspecialchars($course['course_code']); ?></p>
                    <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                    <p><strong>Credits:</strong> <?php echo $course['credits']; ?></p>
                    <p><strong>Status:</strong>
                        <span class="badge <?php echo $course['is_published'] ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo $course['is_published'] ? 'Published' : 'Draft'; ?>
                        </span>
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Enrolled Students (<?php echo $students_result->num_rows; ?>)</h2>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Email</th>
                                <th>Enrolled On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($students_result->num_rows > 0): ?>
                                <?php while($student = $students_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($student['enrollment_date'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center">No students enrolled yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Course Info</h2>
                </div>
                <div class="card-body">
                    <p>
                        <strong>Instructor:</strong><br>
                        <?php echo htmlspecialchars($course['instructor_name']); ?>
                    </p>
                    <p>
                        <strong>Start Date:</strong><br>
                        <?php echo date('M d, Y', strtotime($course['start_date'])); ?>
                    </p>
                    <p>
                        <strong>Capacity:</strong><br>
                        <?php echo $students_result->num_rows . ' / ' . $course['max_students']; ?> students
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>