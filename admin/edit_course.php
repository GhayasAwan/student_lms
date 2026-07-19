<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_ADMIN);

$conn = getConnection();
$message = '';
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($course_id <= 0) {
    header('Location: manage_courses.php');
    exit;
}

// Fetch course data
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$result = $stmt->get_result();
$course = $result->fetch_assoc();
$stmt->close();

if (!$course) {
    header('Location: manage_courses.php');
    exit;
}

// Get instructors for dropdown
$instructors_stmt = $conn->prepare("SELECT id, full_name FROM users WHERE role = 'instructor' AND is_active = TRUE");
$instructors_stmt->execute();
$instructors_result = $instructors_stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_code = trim($_POST['course_code']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $instructor_id = intval($_POST['instructor_id']);
    $credits = intval($_POST['credits']);
    $max_students = intval($_POST['max_students']);
    $start_date = $_POST['start_date'];

    // Validation
    $errors = [];

    if (empty($course_code) || empty($title) || empty($instructor_id) || empty($credits) || empty($max_students) || empty($start_date)) {
        $errors[] = "All fields are required";
    }

    if ($credits <= 0 || $max_students <= 0) {
        $errors[] = "Credits and Max Students must be positive numbers.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE courses SET course_code = ?, title = ?, description = ?, instructor_id = ?, credits = ?, max_students = ?, start_date = ? WHERE id = ?");
        $stmt->bind_param("sssiissi", $course_code, $title, $description, $instructor_id, $credits, $max_students, $start_date, $course_id);

        if ($stmt->execute()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Course updated successfully!</div>';
            // Refresh course data
            $stmt_refresh = $conn->prepare("SELECT * FROM courses WHERE id = ?");
            $stmt_refresh->bind_param("i", $course_id);
            $stmt_refresh->execute();
            $result_refresh = $stmt_refresh->get_result();
            $course = $result_refresh->fetch_assoc();
            $stmt_refresh->close();
        } else {
            $message = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Error updating course.</div>';
        }
        $stmt->close();
    } else {
        $message = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> ' . implode('<br>', $errors) . '</div>';
    }
}
?>

<div class="main-content">
    <div class="content-header">
        <h1>Edit Course</h1>
        <div class="header-actions">
            <a href="manage_courses.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Courses
            </a>
        </div>
    </div>

    <?php if ($message): ?>
        <?php echo $message; ?>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-edit"></i> Edit Course
            </h2>
            <p class="text-muted" style="margin: 0;">Update course information</p>
        </div>
        <div class="card-body">
            <form method="POST" action="edit_course.php?id=<?php echo $course_id; ?>">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="title">
                            <i class="fas fa-book"></i> Course Title *
                        </label>
                        <input type="text" id="title" name="title" class="form-control" required
                               placeholder="e.g., Introduction to Computer Science"
                               value="<?php echo htmlspecialchars($course['title']); ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="course_code">
                            <i class="fas fa-code"></i> Course Code *
                        </label>
                        <input type="text" id="course_code" name="course_code" class="form-control" required
                               placeholder="e.g., CS101"
                               value="<?php echo htmlspecialchars($course['course_code']); ?>">
                        <small>Unique course identifier</small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i> Course Description
                    </label>
                    <textarea id="description" name="description" class="form-control" rows="5"
                              placeholder="Provide a detailed description of the course..."><?php echo htmlspecialchars($course['description']); ?></textarea>
                    <small>Describe what students will learn in this course</small>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="instructor_id">
                            <i class="fas fa-chalkboard-teacher"></i> Instructor *
                        </label>
                        <select id="instructor_id" name="instructor_id" class="form-control" required>
                            <option value="">Select Instructor</option>
                            <?php 
                            $instructors_result->data_seek(0);
                            while ($instructor = $instructors_result->fetch_assoc()): ?>
                                <option value="<?php echo $instructor['id']; ?>" <?php echo ($course['instructor_id'] == $instructor['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($instructor['full_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small>Select the instructor for this course</small>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="start_date">
                            <i class="fas fa-calendar-alt"></i> Start Date *
                        </label>
                        <input type="date" id="start_date" name="start_date" class="form-control" required
                               value="<?php echo htmlspecialchars($course['start_date']); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="credits">
                            <i class="fas fa-star"></i> Credits *
                        </label>
                        <input type="number" id="credits" name="credits" class="form-control" required min="1" max="6"
                               placeholder="3"
                               value="<?php echo htmlspecialchars($course['credits']); ?>">
                        <small>Credit hours for this course</small>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="max_students">
                            <i class="fas fa-users"></i> Max Students *
                        </label>
                        <input type="number" id="max_students" name="max_students" class="form-control" required min="1"
                               placeholder="30"
                               value="<?php echo htmlspecialchars($course['max_students']); ?>">
                        <small>Maximum enrollment capacity</small>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Course
                    </button>
                    <a href="manage_courses.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$instructors_stmt->close();
closeConnection($conn);
require_once '../includes/footer.php';
?>