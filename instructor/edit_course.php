<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_INSTRUCTOR);

$conn = getConnection();
$message = '';
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$instructor_id = $_SESSION['user_id'];

if ($course_id <= 0) {
    header('Location: my_courses.php');
    exit;
}

// Fetch course data and verify ownership
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND instructor_id = ?");
$stmt->bind_param("ii", $course_id, $instructor_id);
$stmt->execute();
$result = $stmt->get_result();
$course = $result->fetch_assoc();
$stmt->close();

if (!$course) {
    header('Location: my_courses.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_code = trim($_POST['course_code']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $credits = intval($_POST['credits']);
    $max_students = intval($_POST['max_students']);
    $start_date = $_POST['start_date'];
    $is_published = isset($_POST['is_published']) ? 1 : 0;

    // Validation
    $errors = [];

    if (empty($course_code) || empty($title) || empty($credits) || empty($max_students) || empty($start_date)) {
        $errors[] = "All fields are required";
    }

    if ($credits <= 0 || $max_students <= 0) {
        $errors[] = "Credits and Max Students must be positive numbers.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE courses SET course_code = ?, title = ?, description = ?, credits = ?, max_students = ?, start_date = ?, is_published = ? WHERE id = ? AND instructor_id = ?");
        $stmt->bind_param("sssiissii", $course_code, $title, $description, $credits, $max_students, $start_date, $is_published, $course_id, $instructor_id);

        if ($stmt->execute()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Course updated successfully!</div>';
            // Refresh course data
            $stmt_refresh = $conn->prepare("SELECT * FROM courses WHERE id = ? AND instructor_id = ?");
            $stmt_refresh->bind_param("ii", $course_id, $instructor_id);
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
            <a href="my_courses.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to My Courses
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
                    <div class="form-group col-md-4">
                        <label for="start_date">
                            <i class="fas fa-calendar-alt"></i> Start Date *
                        </label>
                        <input type="date" id="start_date" name="start_date" class="form-control" required
                               value="<?php echo htmlspecialchars($course['start_date']); ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="credits">
                            <i class="fas fa-star"></i> Credits *
                        </label>
                        <input type="number" id="credits" name="credits" class="form-control" required min="1" max="6"
                               placeholder="3"
                               value="<?php echo htmlspecialchars($course['credits']); ?>">
                        <small>Credit hours for this course</small>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="max_students">
                            <i class="fas fa-users"></i> Max Students *
                        </label>
                        <input type="number" id="max_students" name="max_students" class="form-control" required min="1"
                               placeholder="30"
                               value="<?php echo htmlspecialchars($course['max_students']); ?>">
                        <small>Maximum enrollment capacity</small>
                    </div>
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_published" value="1" <?php echo $course['is_published'] ? 'checked' : ''; ?>>
                        Publish this course (make it visible to students)
                    </label>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Course
                    </button>
                    <a href="my_courses.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
closeConnection($conn);
require_once '../includes/footer.php';
?>

