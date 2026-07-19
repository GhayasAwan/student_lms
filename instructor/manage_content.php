<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_INSTRUCTOR);

$conn = getConnection();
$instructor_id = $_SESSION['user_id'];
$message = '';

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

// Handle content upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_content'])) {
    $course_id = intval($_POST['course_id']);
    $title = trim($_POST['title']);
    $content_type = $_POST['content_type'];
    $content_path = '';
    
    if (empty($title) || empty($course_id)) {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Course and title are required.</div>';
    } else {
        // Handle file upload if content type is file
        if ($content_type === 'file' && isset($_FILES['content_file']) && $_FILES['content_file']['error'] === 0) {
            $upload_dir = '../assets/uploads/course_content/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = time() . '_' . basename($_FILES['content_file']['name']);
            $target_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['content_file']['tmp_name'], $target_path)) {
                $content_path = 'assets/uploads/course_content/' . $file_name;
            }
        } elseif ($content_type === 'text') {
            $content_path = trim($_POST['text_content']);
        } elseif ($content_type === 'video') {
            $content_path = trim($_POST['video_url']);
        }
        
        $stmt = $conn->prepare("INSERT INTO course_content (course_id, title, content_type, content_path) VALUES (?, ?, ?, ?)");
        if ($stmt === false) {
            error_log("Error preparing content insert statement: " . $conn->error);
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Database error: Could not prepare statement.</div>';
        } else {
            $stmt->bind_param("isss", $course_id, $title, $content_type, $content_path);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Content added successfully!</div>';
                $_POST = array();
            } else {
                $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error adding content: ' . $stmt->error . '</div>';
            }
            $stmt->close();
        }
    }
}

// Handle content deletion
if (isset($_GET['delete'])) {
    $content_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM course_content WHERE id = ?");
    if ($stmt === false) {
        error_log("Error preparing content delete statement: " . $conn->error);
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Database error: Could not prepare statement.</div>';
    } else {
        $stmt->bind_param("i", $content_id);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Content deleted successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error deleting content: ' . $stmt->error . '</div>';
        }
        $stmt->close();
    }
}

// Get course content
$content_stmt = $conn->prepare("SELECT cc.*, c.course_code, c.title as course_title 
                                FROM course_content cc 
                                JOIN courses c ON cc.course_id = c.id 
                                WHERE c.instructor_id = ? 
                                ORDER BY cc.created_at DESC");
if ($content_stmt === false) {
    error_log("Error preparing course content statement: " . $conn->error);
    $content_result = false;
} else {
    $content_stmt->bind_param("i", $instructor_id);
    $content_stmt->execute();
    $content_result = $content_stmt->get_result();
}
?>

<div class="main-content">
    <div class="content-header">
        <div>
        <h1>Manage Course Content</h1>
            <p class="text-muted" style="margin: 0;">Upload and manage course materials</p>
        </div>
    </div>

    <?php echo $message; ?>

    <!-- Add Content Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-upload"></i> Add New Content
            </h2>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="course_id">
                            <i class="fas fa-book"></i> Course *
                        </label>
                        <select id="course_id" name="course_id" class="form-control" required>
                            <option value="">Select Course</option>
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
                    </div>
                    <div class="form-group col-md-6">
                        <label for="content_type">
                            <i class="fas fa-file-alt"></i> Content Type *
                        </label>
                        <select id="content_type" name="content_type" class="form-control" required>
                            <option value="">Select Type</option>
                            <option value="text" <?php echo (isset($_POST['content_type']) && $_POST['content_type'] == 'text') ? 'selected' : ''; ?>>Text Content</option>
                            <option value="video" <?php echo (isset($_POST['content_type']) && $_POST['content_type'] == 'video') ? 'selected' : ''; ?>>Video Link</option>
                            <option value="file" <?php echo (isset($_POST['content_type']) && $_POST['content_type'] == 'file') ? 'selected' : ''; ?>>File Upload</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="title">
                        <i class="fas fa-heading"></i> Content Title *
                    </label>
                    <input type="text" id="title" name="title" class="form-control" required
                           placeholder="Enter content title"
                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                </div>

                <div id="content-input-area">
                    <!-- Dynamic content based on type -->
                </div>

                <div class="card-footer">
                    <button type="submit" name="add_content" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Content
                    </button>
                    <button type="reset" class="btn btn-outline-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Existing Content -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-list"></i> Course Content (<?php echo ($content_result !== false) ? $content_result->num_rows : 0; ?>)
            </h2>
        </div>
        <div class="card-body">
            <?php if ($content_result !== false && $content_result->num_rows > 0): ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($content = $content_result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($content['course_code']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($content['course_title']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($content['title']); ?></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?php 
                                            $type_icons = ['text' => 'fa-file-alt', 'video' => 'fa-video', 'file' => 'fa-file'];
                                            $type_labels = ['text' => 'Text', 'video' => 'Video', 'file' => 'File'];
                                            echo '<i class="fas ' . $type_icons[$content['content_type']] . '"></i> ' . $type_labels[$content['content_type']];
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($content['created_at'])); ?></td>
                                    <td class="actions">
                                        <?php if ($content['content_path']): ?>
                                            <a href="../<?php echo htmlspecialchars($content['content_path']); ?>" 
                                               target="_blank" 
                                               class="btn btn-sm btn-info"
                                               title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="?delete=<?php echo $content['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Delete this content?')"
                                           title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-file-upload"></i>
                    <h3>No content yet</h3>
                    <p>Start adding course materials to help your students learn</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.getElementById('content_type').addEventListener('change', function() {
    const area = document.getElementById('content-input-area');
    const type = this.value;
    
    if (type === 'text') {
        area.innerHTML = `
            <div class="form-group">
                <label for="text_content"><i class="fas fa-align-left"></i> Text Content *</label>
                <textarea id="text_content" name="text_content" class="form-control" rows="8" required placeholder="Enter text content..."></textarea>
            </div>
        `;
    } else if (type === 'video') {
        area.innerHTML = `
            <div class="form-group">
                <label for="video_url"><i class="fas fa-video"></i> Video URL *</label>
                <input type="url" id="video_url" name="video_url" class="form-control" required placeholder="https://youtube.com/watch?v=... or video embed URL">
                <small>Enter YouTube URL or video embed link</small>
            </div>
        `;
    } else if (type === 'file') {
        area.innerHTML = `
            <div class="form-group">
                <label for="content_file"><i class="fas fa-file"></i> Upload File *</label>
                <input type="file" id="content_file" name="content_file" class="form-control" required>
                <small>Upload PDF, DOC, PPT, or other course materials</small>
            </div>
        `;
    } else {
        area.innerHTML = '';
    }
});
</script>

<?php
if ($courses_stmt !== false) {
    $courses_stmt->close();
}
if ($content_stmt !== false) {
    $content_stmt->close();
}
closeConnection($conn);
require_once '../includes/footer.php';
?>
