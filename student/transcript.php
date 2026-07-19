<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];

// Get student information
$student_stmt = $conn->prepare("SELECT full_name, email, username FROM users WHERE id = ?");
$student_stmt->bind_param("i", $student_id);
$student_stmt->execute();
$student_result = $student_stmt->get_result();
$student = $student_result->fetch_assoc();
$student_stmt->close();

// Get all completed courses with grades
$courses_stmt = $conn->prepare("SELECT 
    c.course_code,
    c.title,
    c.credits,
    e.grade,
    e.status,
    e.enrolled_date,
    u.full_name as instructor_name
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    JOIN users u ON c.instructor_id = u.id
    WHERE e.student_id = ? AND e.status IN ('completed', 'active')
    ORDER BY e.enrolled_date ASC, c.course_code ASC");
$courses_stmt->bind_param("i", $student_id);
$courses_stmt->execute();
$courses_result = $courses_stmt->get_result();

// Calculate GPA and statistics
$total_credits = 0;
$total_quality_points = 0;
$completed_courses = 0;
$courses_data = [];

while ($course = $courses_result->fetch_assoc()) {
    $grade = $course['grade'];
    $credits = $course['credits'];
    
    // Calculate grade points
    $grade_points = 0;
    $grade_letter = '';
    if ($grade !== null) {
        if ($grade >= 90) {
            $grade_points = 4.0;
            $grade_letter = 'A+';
        } elseif ($grade >= 85) {
            $grade_points = 4.0;
            $grade_letter = 'A';
        } elseif ($grade >= 80) {
            $grade_points = 3.7;
            $grade_letter = 'A-';
        } elseif ($grade >= 75) {
            $grade_points = 3.3;
            $grade_letter = 'B+';
        } elseif ($grade >= 70) {
            $grade_points = 3.0;
            $grade_letter = 'B';
        } elseif ($grade >= 65) {
            $grade_points = 2.7;
            $grade_letter = 'B-';
        } elseif ($grade >= 60) {
            $grade_points = 2.3;
            $grade_letter = 'C+';
        } elseif ($grade >= 55) {
            $grade_points = 2.0;
            $grade_letter = 'C';
        } elseif ($grade >= 50) {
            $grade_points = 1.7;
            $grade_letter = 'C-';
        } else {
            $grade_points = 0.0;
            $grade_letter = 'F';
        }
        
        if ($course['status'] === 'completed') {
            $total_credits += $credits;
            $total_quality_points += ($grade_points * $credits);
            $completed_courses++;
        }
    }
    
    $course['grade_points'] = $grade_points;
    $course['grade_letter'] = $grade_letter;
    $courses_data[] = $course;
}

$gpa = $total_credits > 0 ? $total_quality_points / $total_credits : 0;
$courses_stmt->close();
closeConnection($conn);
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1><i class="fas fa-scroll me-2"></i>Academic Transcript</h1>
            <p class="text-muted" style="margin: 0;">Official academic record</p>
        </div>
        <div class="header-actions">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print me-2"></i>Print Transcript
            </button>
            <a href="examination.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>

    <div class="transcript-container" id="transcript-content">
        <!-- Transcript Header -->
        <div class="transcript-header">
            <div class="text-center">
                <h1 class="transcript-title"><?php echo SITE_NAME; ?></h1>
                <h2 class="transcript-subtitle">Academic Transcript</h2>
            </div>
        </div>

        <!-- Student Information -->
        <div class="transcript-section">
            <h3 class="section-title">Student Information</h3>
            <div class="transcript-info-grid">
                <div class="info-item">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?php echo htmlspecialchars($student['full_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($student['email']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Student ID:</span>
                    <span class="info-value"><?php echo htmlspecialchars($student['username']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date Issued:</span>
                    <span class="info-value"><?php echo date('F d, Y'); ?></span>
                </div>
            </div>
        </div>

        <!-- Academic Summary -->
        <div class="transcript-section">
            <h3 class="section-title">Academic Summary</h3>
            <div class="transcript-summary-grid">
                <div class="summary-card">
                    <div class="summary-label">GPA</div>
                    <div class="summary-value"><?php echo number_format($gpa, 2); ?></div>
                </div>
                <div class="summary-card">
                    <div class="summary-label">Total Credits</div>
                    <div class="summary-value"><?php echo $total_credits; ?></div>
                </div>
                <div class="summary-card">
                    <div class="summary-label">Completed Courses</div>
                    <div class="summary-value"><?php echo $completed_courses; ?></div>
                </div>
                <div class="summary-card">
                    <div class="summary-label">Total Courses</div>
                    <div class="summary-value"><?php echo count($courses_data); ?></div>
                </div>
            </div>
        </div>

        <!-- Course Details -->
        <div class="transcript-section">
            <h3 class="section-title">Course Details</h3>
            <table class="transcript-table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Credits</th>
                        <th>Grade</th>
                        <th>Grade Points</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($courses_data)): ?>
                        <?php foreach ($courses_data as $course): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($course['title']); ?></td>
                                <td class="text-center"><?php echo $course['credits']; ?></td>
                                <td class="text-center">
                                    <?php if ($course['grade'] !== null): ?>
                                        <span class="grade-badge grade-<?php echo strtolower($course['grade_letter']); ?>">
                                            <?php echo $course['grade_letter']; ?>
                                        </span>
                                        <br>
                                        <small class="text-muted"><?php echo number_format($course['grade'], 1); ?>%</small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo $course['grade'] !== null ? number_format($course['grade_points'], 2) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <span class="status-badge status-<?php echo $course['status']; ?>">
                                        <?php echo ucfirst($course['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No courses found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Transcript Footer -->
        <div class="transcript-footer">
            <div class="transcript-note">
                <p><strong>Note:</strong> This is an unofficial transcript. For official transcripts, please contact the registrar's office.</p>
            </div>
            <div class="transcript-signature">
                <div class="signature-line"></div>
                <p>Registrar's Office</p>
            </div>
        </div>
    </div>
</div>

<style>
.transcript-container {
    background: white;
    padding: 2rem;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-md);
    max-width: 1000px;
    margin: 0 auto;
}

.transcript-header {
    text-align: center;
    padding: 2rem 0;
    border-bottom: 3px solid var(--primary-color);
    margin-bottom: 2rem;
}

.transcript-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary-color);
    margin: 0;
}

.transcript-subtitle {
    font-size: 1.5rem;
    font-weight: 500;
    color: var(--grey-700);
    margin: 0.5rem 0 0 0;
}

.transcript-section {
    margin-bottom: 2rem;
}

.section-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--primary-color);
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid var(--grey-200);
}

.transcript-info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
}

.info-item {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem;
    background: var(--grey-50);
    border-radius: var(--radius-md);
}

.info-label {
    font-weight: 600;
    color: var(--grey-700);
}

.info-value {
    color: var(--dark-color);
}

.transcript-summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
}

.summary-card {
    text-align: center;
    padding: 1.5rem;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    color: white;
    border-radius: var(--radius-md);
}

.summary-label {
    font-size: 0.9rem;
    opacity: 0.9;
    margin-bottom: 0.5rem;
}

.summary-value {
    font-size: 2rem;
    font-weight: 700;
}

.transcript-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
}

.transcript-table thead {
    background: var(--primary-color);
    color: white;
}

.transcript-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    font-size: 0.9rem;
}

.transcript-table td {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid var(--grey-200);
}

.transcript-table tbody tr:hover {
    background: var(--grey-50);
}

.grade-badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: var(--radius-sm);
    font-weight: 600;
    font-size: 0.9rem;
}

.grade-a, .grade-a\+ {
    background: var(--success-light);
    color: var(--success-color);
}

.grade-b, .grade-b\+, .grade-b\- {
    background: var(--info-light);
    color: var(--info-color);
}

.grade-c, .grade-c\+, .grade-c\- {
    background: var(--warning-light);
    color: var(--warning-color);
}

.grade-f {
    background: var(--error-light);
    color: var(--error-color);
}

.status-badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: var(--radius-sm);
    font-size: 0.85rem;
    font-weight: 500;
}

.status-completed {
    background: var(--success-light);
    color: var(--success-color);
}

.status-active {
    background: var(--info-light);
    color: var(--info-color);
}

.transcript-footer {
    margin-top: 3rem;
    padding-top: 2rem;
    border-top: 2px solid var(--grey-200);
}

.transcript-note {
    background: var(--warning-light);
    padding: 1rem;
    border-radius: var(--radius-md);
    margin-bottom: 2rem;
}

.transcript-signature {
    text-align: right;
    margin-top: 2rem;
}

.signature-line {
    width: 200px;
    height: 1px;
    background: var(--grey-400);
    margin: 3rem 0 0.5rem auto;
}

@media print {
    .content-header,
    .sidebar,
    .header-actions {
        display: none !important;
    }
    
    .main-content {
        margin: 0;
        padding: 0;
    }
    
    .transcript-container {
        box-shadow: none;
        padding: 0;
    }
    
    .transcript-table tbody tr {
        page-break-inside: avoid;
    }
}

@media (max-width: 768px) {
    .transcript-info-grid,
    .transcript-summary-grid {
        grid-template-columns: 1fr;
    }
    
    .transcript-table {
        font-size: 0.85rem;
    }
    
    .transcript-table th,
    .transcript-table td {
        padding: 0.5rem;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>

