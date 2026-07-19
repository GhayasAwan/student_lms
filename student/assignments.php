<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$assignment_id = isset($_GET['assignment']) ? intval($_GET['assignment']) : 0;
$message = '';

// Verify student is enrolled in course
if ($course_id > 0) {
    $check_stmt = $conn->prepare("SELECT c.* FROM enrollments e 
                                 JOIN courses c ON e.course_id = c.id 
                                 WHERE e.student_id = ? AND e.course_id = ? AND e.status = 'active'");
    $check_stmt->bind_param("ii", $student_id, $course_id);
    $check_stmt->execute();
    $course_result = $check_stmt->get_result();
    
    if ($course_result->num_rows === 0) {
        header('Location: my_courses.php');
        exit();
    }
    
    $course = $course_result->fetch_assoc();
    $check_stmt->close();
} else {
    header('Location: my_courses.php');
    exit();
}

// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $assignment_id = intval($_POST['assignment_id']);
    
    // Verify assignment exists and is not past due
    $assignment_stmt = $conn->prepare("SELECT * FROM assignments WHERE id = ? AND course_id = ?");
    $assignment_stmt->bind_param("ii", $assignment_id, $course_id);
    $assignment_stmt->execute();
    $assignment_result = $assignment_stmt->get_result();
    $assignment = $assignment_result->fetch_assoc();
    $assignment_stmt->close();
    
    if (!$assignment) {
        $message = '<div class="alert alert-error">Invalid assignment!</div>';
    } elseif (strtotime($assignment['due_date']) < time()) {
        $message = '<div class="alert alert-error">Assignment is past due date!</div>';
    } elseif (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === 0) {
        // Handle file upload
        $allowed_types = ['pdf', 'doc', 'docx', 'txt', 'zip', 'jpg', 'png'];
        $file_ext = strtolower(pathinfo($_FILES['submission_file']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_types)) {
            $upload_dir = '../assets/uploads/submissions/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = time() . '_' . $student_id . '_' . basename($_FILES['submission_file']['name']);
            $target_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $target_path)) {
                $file_path = 'assets/uploads/submissions/' . $file_name;
                
                // Check if submission already exists
                $check_submission = $conn->prepare("SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?");
                $check_submission->bind_param("ii", $assignment_id, $student_id);
                $check_submission->execute();
                $existing = $check_submission->get_result();
                $check_submission->close();
                
                if ($existing->num_rows > 0) {
                    // Update existing submission
                    $stmt = $conn->prepare("UPDATE submissions SET file_path = ?, submission_date = CURRENT_TIMESTAMP WHERE assignment_id = ? AND student_id = ?");
                    $stmt->bind_param("sii", $file_path, $assignment_id, $student_id);
                } else {
                    // Insert new submission
                    $stmt = $conn->prepare("INSERT INTO submissions (assignment_id, student_id, file_path) VALUES (?, ?, ?)");
                    $stmt->bind_param("iis", $assignment_id, $student_id, $file_path);
                }
                
                if ($stmt->execute()) {
                    $message = '<div class="alert alert-success">Assignment submitted successfully!</div>';
                } else {
                    $message = '<div class="alert alert-error">Error submitting assignment!</div>';
                }
                $stmt->close();
            } else {
                $message = '<div class="alert alert-error">File upload failed!</div>';
            }
        } else {
            $message = '<div class="alert alert-error">Invalid file type! Allowed: PDF, Word, Text, ZIP, Images</div>';
        }
    } else {
        $message = '<div class="alert alert-error">Please select a file to upload!</div>';
    }
}

// Get assignments for this course
$assignments_stmt = $conn->prepare("SELECT a.*, s.score, s.feedback, s.file_path as submission_file, s.submission_date 
                                   FROM assignments a 
                                   LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = ?
                                   WHERE a.course_id = ? 
                                   ORDER BY a.due_date DESC");
$assignments_stmt->bind_param("ii", $student_id, $course_id);
$assignments_stmt->execute();
$assignments_result = $assignments_stmt->get_result();

// Get specific assignment if selected
$selected_assignment = null;
if ($assignment_id > 0) {
    $assignments_result->data_seek(0);
    while ($assignment = $assignments_result->fetch_assoc()) {
        if ($assignment['id'] == $assignment_id) {
            $selected_assignment = $assignment;
            break;
        }
    }
}
?>

<div class="main-content">
    <div class="content-header">
        <h1>Assignments</h1>
        <div class="header-actions">
            <a href="my_courses.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Courses
            </a>
        </div>
    </div>

    <!-- Course Info -->
    <div class="card">
        <h2><?php echo htmlspecialchars($course['title']); ?></h2>
        <p>Course Code: <strong><?php echo htmlspecialchars($course['course_code']); ?></strong></p>
    </div>

    <?php echo $message; ?>

    <!-- Assignment List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">All Assignments</h2>
        </div>
        <div class="table-container">
            <?php if ($assignments_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Due Date</th>
                            <th>Max Score</th>
                            <th>Status</th>
                            <th>Grade</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $assignments_result->data_seek(0);
                        while ($assignment = $assignments_result->fetch_assoc()): 
                            $status = $assignment['submission_date'] ? 'Submitted' : 'Not Submitted';
                            $is_past_due = strtotime($assignment['due_date']) < time();
                        ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($assignment['title']); ?></strong>
                                    <?php if ($is_past_due && $status == 'Not Submitted'): ?>
                                        <span class="badge badge-danger">Late</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars(substr($assignment['description'], 0, 50)); ?>...</td>
                                <td><?php echo date('M d, Y', strtotime($assignment['due_date'])); ?></td>
                                <td><?php echo $assignment['max_score']; ?></td>
                                <td>
                                    <span class="badge <?php 
                                        echo $status == 'Submitted' ? 'badge-success' : 
                                             ($is_past_due ? 'badge-danger' : 'badge-warning'); 
                                    ?>">
                                        <?php echo $status; ?>
                                        <?php if ($assignment['submission_date']): ?>
                                            <br><small><?php echo date('M d', strtotime($assignment['submission_date'])); ?></small>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($assignment['score'] !== NULL): ?>
                                        <strong><?php echo $assignment['score']; ?>%</strong>
                                        <?php if ($assignment['feedback']): ?>
                                            <br><small title="<?php echo htmlspecialchars($assignment['feedback']); ?>">
                                                <i class="fas fa-comment"></i> Feedback
                                            </small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not graded</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <a href="?course_id=<?php echo $course_id; ?>&assignment=<?php echo $assignment['id']; ?>"
                                       class="btn btn-sm <?php echo $status == 'Submitted' ? 'btn-secondary' : 'btn-primary'; ?>">
                                        <i class="fas fa-eye"></i> <?php echo $status == 'Submitted' ? 'View' : 'Submit'; ?>
                                    </a>
                                    <?php if ($assignment['submission_file']): ?>
                                        <a href="../<?php echo htmlspecialchars($assignment['submission_file']); ?>" 
                                           target="_blank" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-tasks fa-2x"></i>
                    <h3>No assignments yet</h3>
                    <p>Check back later for new assignments</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Assignment Submission Form -->
    <?php if ($selected_assignment): 
        $is_past_due = strtotime($selected_assignment['due_date']) < time();
        $can_submit = !$is_past_due || ($is_past_due && !$selected_assignment['submission_date']);
    ?>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <?php echo htmlspecialchars($selected_assignment['title']); ?>
                    <?php if ($selected_assignment['submission_date']): ?>
                        <span class="badge badge-success">Submitted</span>
                    <?php elseif ($is_past_due): ?>
                        <span class="badge badge-danger">Past Due</span>
                    <?php else: ?>
                        <span class="badge badge-warning">Pending</span>
                    <?php endif; ?>
                </h2>
                <small>Due: <?php echo date('M d, Y H:i', strtotime($selected_assignment['due_date'])); ?> | Max Score: <?php echo $selected_assignment['max_score']; ?></small>
            </div>
            
            <div class="assignment-details">
                <h3>Description</h3>
                <p><?php echo nl2br(htmlspecialchars($selected_assignment['description'])); ?></p>
                
                <?php if ($selected_assignment['attachment_path']): ?>
                    <h3 style="margin-top: 1rem;">Attachment</h3>
                    <a href="../<?php echo htmlspecialchars($selected_assignment['attachment_path']); ?>" 
                       target="_blank" class="btn btn-primary">
                        <i class="fas fa-download"></i> Download Attachment
                    </a>
                <?php endif; ?>
                
                <?php if ($selected_assignment['submission_date']): ?>
                    <h3 style="margin-top: 1rem;">Your Submission</h3>
                    <p>Submitted on: <?php echo date('M d, Y H:i', strtotime($selected_assignment['submission_date'])); ?></p>
                    <?php if ($selected_assignment['submission_file']): ?>
                        <a href="../<?php echo htmlspecialchars($selected_assignment['submission_file']); ?>" 
                           target="_blank" class="btn btn-success">
                            <i class="fas fa-download"></i> Download Your Submission
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($selected_assignment['score'] !== NULL): ?>
                        <div style="margin-top: 1rem; padding: 1rem; background: #e8f5e9; border-radius: var(--radius);">
                            <h3>Grade: <?php echo $selected_assignment['score']; ?>%</h3>
                            <?php if ($selected_assignment['feedback']): ?>
                                <p><strong>Feedback:</strong> <?php echo htmlspecialchars($selected_assignment['feedback']); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <p style="margin-top: 1rem; color: var(--warning-color);">
                            <i class="fas fa-clock"></i> Your submission is awaiting grading
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
                
                <!-- Submission Form -->
                <?php if ($can_submit): ?>
                    <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--border-color);">
                        <h3><?php echo $selected_assignment['submission_date'] ? 'Resubmit Assignment' : 'Submit Assignment'; ?></h3>
                        
                        <?php if ($is_past_due): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                This assignment is past due. Late submissions may be penalized.
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" enctype="multipart/form-data" class="auth-form">
                            <input type="hidden" name="assignment_id" value="<?php echo $selected_assignment['id']; ?>">
                            
                            <div class="form-group">
                                <label for="submission_file">Upload File *</label>
                                <input type="file" id="submission_file" name="submission_file" required 
                                       accept=".pdf,.doc,.docx,.txt,.zip,.jpg,.png">
                                <small>Allowed: PDF, Word, Text, ZIP, JPG, PNG (Max: 10MB)</small>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="submit_assignment" class="btn btn-primary">
                                    <?php echo $selected_assignment['submission_date'] ? 'Resubmit' : 'Submit Assignment'; ?>
                                </button>
                                <?php if ($selected_assignment['submission_date']): ?>
                                    <a href="?course_id=<?php echo $course_id; ?>" class="btn btn-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                <?php elseif (!$selected_assignment['submission_date'] && $is_past_due): ?>
                    <div class="alert alert-error" style="margin-top: 1rem;">
                        <i class="fas fa-times-circle"></i>
                        This assignment is past due and can no longer be submitted.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($assignment_id > 0): ?>
        <div class="alert alert-error">
            Assignment not found or you don't have access to it.
        </div>
    <?php endif; ?>
</div>

<?php
$assignments_stmt->close();
closeConnection($conn);
require_once '../includes/footer.php';
?>