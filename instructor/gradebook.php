<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_INSTRUCTOR);

$conn = getConnection();
$instructor_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$selected_assignment_id = isset($_GET['assignment']) ? intval($_GET['assignment']) : 0;
$message = '';

// Fetch instructor courses
$courses = [];
$courses_stmt = $conn->prepare("SELECT id, title, course_code FROM courses WHERE instructor_id = ? ORDER BY title");
if ($courses_stmt === false) {
    error_log("Error preparing instructor courses statement: " . $conn->error);
} else {
    $courses_stmt->bind_param("i", $instructor_id);
    $courses_stmt->execute();
    $courses_result = $courses_stmt->get_result();
    while ($row = $courses_result->fetch_assoc()) {
        $courses[] = $row;
    }
    $courses_stmt->close();
}

// Determine selected course
$selected_course = null;
if (!empty($courses)) {
    foreach ($courses as $course_option) {
        if ($course_option['id'] === $course_id) {
            $selected_course = $course_option;
            break;
        }
    }

    if ($selected_course === null) {
        $selected_course = $courses[0];
        $course_id = $selected_course['id'];
        if (isset($_GET['course_id']) && intval($_GET['course_id']) !== $course_id) {
            $message = '<div class="alert alert-warning"><i class="fas fa-exclamation-circle"></i> The requested course was not found. Showing your first course instead.</div>';
        }
    }
} else {
    $message = '<div class="alert alert-warning"><i class="fas fa-exclamation-circle"></i> No courses found. Create a course to start grading.</div>';
}

// Fetch assignments and students for the selected course
$assignments = [];
$students = [];

if ($selected_course) {
    $assignments_stmt = $conn->prepare("SELECT id, title, due_date, max_score FROM assignments WHERE course_id = ? ORDER BY due_date");
    if ($assignments_stmt === false) {
        error_log("Error preparing assignments statement: " . $conn->error);
    } else {
        $assignments_stmt->bind_param("i", $course_id);
        $assignments_stmt->execute();
        $assignments_result = $assignments_stmt->get_result();
        while ($row = $assignments_result->fetch_assoc()) {
            $assignments[] = $row;
        }
        $assignments_stmt->close();
    }

    $students_stmt = $conn->prepare("SELECT u.id, u.full_name, u.username
                                     FROM enrollments e
                                     JOIN users u ON e.student_id = u.id
                                     WHERE e.course_id = ? AND e.status = 'active'
                                     ORDER BY u.full_name");
    if ($students_stmt === false) {
        error_log("Error preparing enrolled students statement: " . $conn->error);
    } else {
        $students_stmt->bind_param("i", $course_id);
        $students_stmt->execute();
        $students_result = $students_stmt->get_result();
        while ($row = $students_result->fetch_assoc()) {
            $students[] = $row;
        }
        $students_stmt->close();
    }
}

// Determine selected assignment
$selected_assignment = null;
if (!empty($assignments)) {
    foreach ($assignments as $assignment_option) {
        if ($assignment_option['id'] === $selected_assignment_id) {
            $selected_assignment = $assignment_option;
            break;
        }
    }

    if ($selected_assignment === null) {
        $selected_assignment = $assignments[0];
        $selected_assignment_id = $selected_assignment['id'];
    }
}

// Handle grade update
if ($selected_course && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_grades'])) {
    $assignment_id = intval($_POST['assignment_id']);

    $assignment_check_stmt = $conn->prepare("SELECT title FROM assignments WHERE id = ? AND course_id = ?");
    if ($assignment_check_stmt === false) {
        error_log("Error preparing assignment check statement: " . $conn->error);
    } else {
        $assignment_check_stmt->bind_param("ii", $assignment_id, $course_id);
        $assignment_check_stmt->execute();
        $assignment_info = $assignment_check_stmt->get_result()->fetch_assoc();
        $assignment_check_stmt->close();

        if ($assignment_info && isset($_POST['grades'])) {
            foreach ($_POST['grades'] as $student_id => $grade_data) {
                $grade = (isset($grade_data['grade']) && $grade_data['grade'] !== '') ? floatval($grade_data['grade']) : NULL;
                $feedback = (isset($grade_data['feedback']) && trim($grade_data['feedback']) !== '') ? trim($grade_data['feedback']) : NULL;

                $check_stmt = $conn->prepare("SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?");
                if ($check_stmt === false) {
                    error_log("Error preparing submission check statement: " . $conn->error);
                    continue;
                }
                $check_stmt->bind_param("ii", $assignment_id, $student_id);
                $check_stmt->execute();
                $submission_result = $check_stmt->get_result();
                $check_stmt->close();

                if ($submission_result->num_rows > 0) {
                    $update_stmt = $conn->prepare("UPDATE submissions SET score = ?, feedback = ? WHERE assignment_id = ? AND student_id = ?");
                    if ($update_stmt === false) {
                        error_log("Error preparing submission update statement: " . $conn->error);
                        continue;
                    }
                    $update_stmt->bind_param("dsii", $grade, $feedback, $assignment_id, $student_id);
                    $update_stmt->execute();
                    $update_stmt->close();

                    if ($grade !== NULL) {
                        createNotification(
                            $student_id,
                            "Assignment Graded: " . $assignment_info['title'],
                            "Your assignment has been graded. Score: " . $grade . "%",
                            'success',
                            '../student/grades.php'
                        );
                    }
                }
            }

            $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Grades saved and students notified.</div>';
        } else {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Unable to update grades for the selected assignment.</div>';
        }
    }
}
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Gradebook</h1>
            <p class="text-muted" style="margin: 0;">Assess performance across all of your courses in one place.</p>
        </div>
        <div class="header-actions">
            <a href="manage_content.php" class="btn btn-outline-secondary me-2">
                <i class="fas fa-folder-open"></i> Manage Content
            </a>
            <a href="gradebook.php" class="btn btn-primary">
                <i class="fas fa-rotate"></i> Refresh
            </a>
        </div>
    </div>

    <?php if (!empty($message)) echo $message; ?>

    <div class="card mb-4">
        <div class="card-header">
            <h2 class="card-title mb-0">
                <i class="fas fa-chalkboard-teacher"></i> Course & Assignment Selection
            </h2>
        </div>
        <div class="card-body">
            <?php if (empty($courses)): ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h3>No courses available</h3>
                    <p>Create a course to unlock the gradebook.</p>
                    <a href="add_course.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create Course
                    </a>
                </div>
            <?php else: ?>
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label for="course_id" class="form-label"><i class="fas fa-book"></i> Select Course</label>
                        <select id="course_id" name="course_id" class="form-select" onchange="this.form.submit()">
                            <?php foreach ($courses as $course_option): ?>
                                <option value="<?php echo $course_option['id']; ?>" <?php echo ($course_option['id'] === $course_id) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($course_option['course_code'] . ' — ' . $course_option['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="assignment" class="form-label"><i class="fas fa-tasks"></i> Assignment</label>
                        <select id="assignment" name="assignment" class="form-select" onchange="this.form.submit()" <?php echo empty($assignments) ? 'disabled' : ''; ?>>
                            <?php if (!empty($assignments)): ?>
                                <?php foreach ($assignments as $assignment_option): ?>
                                    <option value="<?php echo $assignment_option['id']; ?>" <?php echo ($assignment_option['id'] === $selected_assignment_id) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($assignment_option['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option>No assignments yet</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($selected_course): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-primary"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <h3><?php echo count($students); ?></h3>
                    <p>Enrolled Students</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-success"><i class="fas fa-tasks"></i></div>
                <div class="stat-info">
                    <h3><?php echo count($assignments); ?></h3>
                    <p>Total Assignments</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-warning"><i class="fas fa-book"></i></div>
                <div class="stat-info">
                    <h3><?php echo htmlspecialchars($selected_course['course_code']); ?></h3>
                    <p>Active Course</p>
                </div>
            </div>
        </div>

        <?php if (!empty($assignments) && $selected_assignment): ?>
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h2 class="card-title mb-0"><?php echo htmlspecialchars($selected_assignment['title']); ?></h2>
                        <small class="text-muted">
                            Due: <?php echo $selected_assignment['due_date'] ? date('M d, Y', strtotime($selected_assignment['due_date'])) : 'Not set'; ?> |
                            Max Score: <?php echo $selected_assignment['max_score']; ?>
                        </small>
                    </div>
                    <a href="my_courses.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-plus"></i> Manage Assignments
                    </a>
                </div>

                <?php if (empty($students)): ?>
                    <div class="card-body">
                        <div class="empty-state">
                            <i class="fas fa-user-times"></i>
                            <h3>No students enrolled</h3>
                            <p>Add enrollments to start grading.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <form method="POST" action="" class="card-body">
                        <input type="hidden" name="assignment_id" value="<?php echo $selected_assignment_id; ?>">

                        <div class="table-responsive">
                            <table class="data-table align-middle">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Username</th>
                                        <th style="width: 140px;">Grade</th>
                                        <th style="min-width: 200px;">Feedback</th>
                                        <th style="width: 170px;">Submission</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): 
                                        $submission = null;
                                        $submission_stmt = $conn->prepare("SELECT score, feedback, file_path, submission_date FROM submissions WHERE assignment_id = ? AND student_id = ?");
                                        if ($submission_stmt !== false) {
                                            $submission_stmt->bind_param("ii", $selected_assignment_id, $student['id']);
                                            $submission_stmt->execute();
                                            $submission_result = $submission_stmt->get_result();
                                            $submission = $submission_result->num_rows > 0 ? $submission_result->fetch_assoc() : null;
                                            $submission_stmt->close();
                                        }
                                    ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($student['full_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($student['username']); ?></td>
                                            <td>
                                                <input type="number"
                                                       class="form-control"
                                                       name="grades[<?php echo $student['id']; ?>][grade]"
                                                       value="<?php echo $submission ? htmlspecialchars($submission['score']) : ''; ?>"
                                                       min="0"
                                                       max="<?php echo $selected_assignment['max_score']; ?>"
                                                       step="0.1">
                                            </td>
                                            <td>
                                                <input type="text"
                                                       class="form-control"
                                                       name="grades[<?php echo $student['id']; ?>][feedback]"
                                                       value="<?php echo $submission ? htmlspecialchars($submission['feedback']) : ''; ?>"
                                                       placeholder="Optional feedback">
                                            </td>
                                            <td>
                                                <?php if ($submission && $submission['file_path']): ?>
                                                    <a href="../<?php echo htmlspecialchars($submission['file_path']); ?>" target="_blank" class="btn btn-sm btn-success w-100">
                                                        <i class="fas fa-download"></i> View
                                                    </a>
                                                    <small class="text-muted d-block mt-1">
                                                        <?php echo date('M d, Y', strtotime($submission['submission_date'])); ?>
                                                    </small>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Not submitted</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" name="update_grades" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Save Grades
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title mb-0"><i class="fas fa-chart-pie"></i> Grade Analytics</h2>
                </div>
                <div class="card-body">
                    <?php
                    $stats = [
                        'total' => 0,
                        'average' => null,
                        'min_score' => null,
                        'max_score' => null,
                        'a_grades' => 0,
                        'b_grades' => 0,
                        'c_grades' => 0,
                        'd_grades' => 0,
                        'f_grades' => 0
                    ];

                    $stats_stmt = $conn->prepare("SELECT 
                        COUNT(*) as total,
                        AVG(score) as average,
                        MIN(score) as min_score,
                        MAX(score) as max_score,
                        SUM(CASE WHEN score >= 80 THEN 1 ELSE 0 END) as a_grades,
                        SUM(CASE WHEN score >= 70 AND score < 80 THEN 1 ELSE 0 END) as b_grades,
                        SUM(CASE WHEN score >= 60 AND score < 70 THEN 1 ELSE 0 END) as c_grades,
                        SUM(CASE WHEN score >= 50 AND score < 60 THEN 1 ELSE 0 END) as d_grades,
                        SUM(CASE WHEN score < 50 THEN 1 ELSE 0 END) as f_grades
                        FROM submissions WHERE assignment_id = ?");
                    if ($stats_stmt !== false) {
                        $stats_stmt->bind_param("i", $selected_assignment_id);
                        $stats_stmt->execute();
                        $stats_result = $stats_stmt->get_result();
                        if ($stats_row = $stats_result->fetch_assoc()) {
                            $stats = $stats_row;
                        }
                        $stats_stmt->close();
                    }
                    ?>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-info">
                                <h3><?php echo $stats['total'] ?: 0; ?></h3>
                                <p>Submissions</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-info">
                                <h3><?php echo $stats['average'] !== null ? number_format($stats['average'], 1) : '—'; ?></h3>
                                <p>Average Score</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-info">
                                <h3><?php echo $stats['min_score'] !== null ? number_format($stats['min_score'], 1) : '—'; ?></h3>
                                <p>Lowest Score</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-info">
                                <h3><?php echo $stats['max_score'] !== null ? number_format($stats['max_score'], 1) : '—'; ?></h3>
                                <p>Highest Score</p>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <?php
                        $grade_breakdown = [
                            ['label' => 'A (80-100)', 'value' => $stats['a_grades'], 'class' => 'bg-success'],
                            ['label' => 'B (70-79)', 'value' => $stats['b_grades'], 'class' => 'bg-info'],
                            ['label' => 'C (60-69)', 'value' => $stats['c_grades'], 'class' => 'bg-warning text-dark'],
                            ['label' => 'D (50-59)', 'value' => $stats['d_grades'], 'class' => 'bg-secondary'],
                            ['label' => 'F (<50)', 'value' => $stats['f_grades'], 'class' => 'bg-danger']
                        ];
                        foreach ($grade_breakdown as $grade): ?>
                            <div class="col-6 col-md-4 col-lg-2">
                                <div class="card text-center shadow-sm">
                                    <div class="card-body">
                                        <span class="badge <?php echo $grade['class']; ?> mb-2"><?php echo $grade['label']; ?></span>
                                        <h3 class="mb-0"><?php echo $grade['value'] ?: 0; ?></h3>
                                        <small class="text-muted">students</small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div class="empty-state">
                        <i class="fas fa-tasks"></i>
                        <h3>No assignments</h3>
                        <p>Create an assignment to begin grading.</p>
                        <a href="my_courses.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create Assignment
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
closeConnection($conn);
require_once '../includes/footer.php';
?>