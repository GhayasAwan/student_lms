<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];

// Check if exam_schedules table exists
$table_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'exam_schedules'");
if ($table_check !== false && $table_check->num_rows > 0) {
    $table_exists = true;
}

// Get enrolled courses
$enrolled_courses_stmt = $conn->prepare("SELECT DISTINCT c.id FROM enrollments e 
                                         JOIN courses c ON e.course_id = c.id 
                                         WHERE e.student_id = ? AND e.status = 'active'");
$enrolled_courses_stmt->bind_param("i", $student_id);
$enrolled_courses_stmt->execute();
$enrolled_courses_result = $enrolled_courses_stmt->get_result();
$course_ids = [];
while ($row = $enrolled_courses_result->fetch_assoc()) {
    $course_ids[] = $row['id'];
}
$enrolled_courses_stmt->close();

$exam_schedules = [];
if ($table_exists && !empty($course_ids)) {
    $placeholders = implode(',', array_fill(0, count($course_ids), '?'));
    $exams_stmt = $conn->prepare("SELECT 
        es.*,
        c.course_code,
        c.title,
        c.credits
        FROM exam_schedules es
        JOIN courses c ON es.course_id = c.id
        WHERE es.course_id IN ($placeholders)
        ORDER BY es.exam_date ASC, es.exam_time ASC");
    if ($exams_stmt !== false) {
        $exams_stmt->bind_param(str_repeat('i', count($course_ids)), ...$course_ids);
        $exams_stmt->execute();
        $exams_result = $exams_stmt->get_result();
        while ($exam = $exams_result->fetch_assoc()) {
            $exam_schedules[] = $exam;
        }
        $exams_stmt->close();
    }
}

// Group exams by date
$exams_by_date = [];
foreach ($exam_schedules as $exam) {
    $date = $exam['exam_date'];
    if (!isset($exams_by_date[$date])) {
        $exams_by_date[$date] = [];
    }
    $exams_by_date[$date][] = $exam;
}
ksort($exams_by_date);

closeConnection($conn);
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1><i class="fas fa-calendar-check me-2"></i>Exam Datesheet</h1>
            <p class="text-muted" style="margin: 0;">Your examination schedule</p>
        </div>
        <div class="header-actions">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print me-2"></i>Print Datesheet
            </button>
            <a href="examination.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>

    <div class="datesheet-container" id="datesheet-content">
        <!-- Datesheet Header -->
        <div class="datesheet-header">
            <div class="text-center">
                <h1 class="datesheet-title"><?php echo SITE_NAME; ?></h1>
                <h2 class="datesheet-subtitle">Examination Datesheet</h2>
                <p class="datesheet-semester"><?php echo date('F Y'); ?> Semester</p>
            </div>
        </div>

        <!-- Student Information -->
        <div class="datesheet-section">
            <div class="datesheet-info-row">
                <div class="info-block">
                    <span class="info-label">Student Name:</span>
                    <span class="info-value"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                </div>
                <div class="info-block">
                    <span class="info-label">Date Issued:</span>
                    <span class="info-value"><?php echo date('F d, Y'); ?></span>
                </div>
            </div>
        </div>

        <!-- Exam Schedule -->
        <?php if (!empty($exam_schedules)): ?>
            <div class="datesheet-section">
                <h3 class="section-title">Examination Schedule</h3>
                
                <?php foreach ($exams_by_date as $date => $exams): ?>
                    <div class="exam-date-group">
                        <div class="exam-date-header">
                            <i class="fas fa-calendar-day me-2"></i>
                            <strong><?php echo date('l, F d, Y', strtotime($date)); ?></strong>
                        </div>
                        
                        <div class="exam-list">
                            <?php foreach ($exams as $exam): 
                                $exam_time = date('h:i A', strtotime($exam['exam_time']));
                                $end_time = date('h:i A', strtotime($exam['exam_time'] . ' + ' . $exam['duration'] . ' minutes'));
                            ?>
                                <div class="exam-card">
                                    <div class="exam-card-header">
                                        <div class="exam-course-info">
                                            <h4 class="exam-course-code"><?php echo htmlspecialchars($exam['course_code']); ?></h4>
                                            <p class="exam-course-title"><?php echo htmlspecialchars($exam['title']); ?></p>
                                        </div>
                                        <div class="exam-type-badge">
                                            <?php echo htmlspecialchars($exam['exam_type']); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="exam-card-body">
                                        <div class="exam-details-grid">
                                            <div class="exam-detail-item">
                                                <i class="fas fa-clock text-primary"></i>
                                                <div>
                                                    <span class="detail-label">Time</span>
                                                    <span class="detail-value"><?php echo $exam_time; ?> - <?php echo $end_time; ?></span>
                                                </div>
                                            </div>
                                            
                                            <div class="exam-detail-item">
                                                <i class="fas fa-hourglass-half text-info"></i>
                                                <div>
                                                    <span class="detail-label">Duration</span>
                                                    <span class="detail-value"><?php echo $exam['duration']; ?> minutes</span>
                                                </div>
                                            </div>
                                            
                                            <div class="exam-detail-item">
                                                <i class="fas fa-map-marker-alt text-danger"></i>
                                                <div>
                                                    <span class="detail-label">Location</span>
                                                    <span class="detail-value"><?php echo htmlspecialchars($exam['location']); ?></span>
                                                </div>
                                            </div>
                                            
                                            <div class="exam-detail-item">
                                                <i class="fas fa-star text-warning"></i>
                                                <div>
                                                    <span class="detail-label">Credits</span>
                                                    <span class="detail-value"><?php echo $exam['credits']; ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php if (!empty($exam['instructions'])): ?>
                                            <div class="exam-instructions">
                                                <strong><i class="fas fa-info-circle me-2"></i>Instructions:</strong>
                                                <p><?php echo nl2br(htmlspecialchars($exam['instructions'])); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="datesheet-section">
                <div class="empty-state py-5">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <h3>No Exam Schedule Available</h3>
                    <p class="text-muted">Your examination schedule has not been published yet. Please check back later.</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Datesheet Footer -->
        <div class="datesheet-footer">
            <div class="datesheet-note">
                <p><strong>Important Notes:</strong></p>
                <ul>
                    <li>Please arrive at the examination venue 15 minutes before the scheduled time.</li>
                    <li>Bring your student ID card and required materials as specified by your instructor.</li>
                    <li>Any changes to the schedule will be communicated through official channels.</li>
                </ul>
            </div>
            <div class="datesheet-signature">
                <div class="signature-line"></div>
                <p>Examination Office</p>
            </div>
        </div>
    </div>
</div>

<style>
.datesheet-container {
    background: white;
    padding: 2rem;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-md);
    max-width: 1000px;
    margin: 0 auto;
}

.datesheet-header {
    text-align: center;
    padding: 2rem 0;
    border-bottom: 3px solid var(--primary-color);
    margin-bottom: 2rem;
}

.datesheet-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary-color);
    margin: 0;
}

.datesheet-subtitle {
    font-size: 1.5rem;
    font-weight: 500;
    color: var(--grey-700);
    margin: 0.5rem 0;
}

.datesheet-semester {
    font-size: 1.1rem;
    color: var(--grey-600);
    margin: 0.5rem 0 0 0;
}

.datesheet-section {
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

.datesheet-info-row {
    display: flex;
    justify-content: space-between;
    gap: 2rem;
    padding: 1rem;
    background: var(--grey-50);
    border-radius: var(--radius-md);
}

.info-block {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-label {
    font-weight: 600;
    color: var(--grey-700);
    font-size: 0.9rem;
}

.info-value {
    color: var(--dark-color);
    font-size: 1rem;
}

.exam-date-group {
    margin-bottom: 2rem;
}

.exam-date-header {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    color: white;
    padding: 1rem 1.5rem;
    border-radius: var(--radius-md) var(--radius-md) 0 0;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
}

.exam-list {
    border: 2px solid var(--grey-200);
    border-top: none;
    border-radius: 0 0 var(--radius-md) var(--radius-md);
    padding: 1rem;
    background: var(--grey-50);
}

.exam-card {
    background: white;
    border-radius: var(--radius-md);
    padding: 1.5rem;
    margin-bottom: 1rem;
    box-shadow: var(--shadow-sm);
    border-left: 4px solid var(--primary-color);
    transition: all var(--transition-base);
}

.exam-card:last-child {
    margin-bottom: 0;
}

.exam-card:hover {
    box-shadow: var(--shadow-md);
    transform: translateX(4px);
}

.exam-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--grey-200);
}

.exam-course-code {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--primary-color);
    margin: 0 0 0.25rem 0;
}

.exam-course-title {
    font-size: 0.95rem;
    color: var(--grey-600);
    margin: 0;
}

.exam-type-badge {
    background: var(--accent-color);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: var(--radius-md);
    font-size: 0.85rem;
    font-weight: 600;
    white-space: nowrap;
}

.exam-details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.exam-detail-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem;
    background: var(--grey-50);
    border-radius: var(--radius-md);
}

.exam-detail-item i {
    font-size: 1.25rem;
}

.detail-label {
    display: block;
    font-size: 0.8rem;
    color: var(--grey-600);
    margin-bottom: 0.25rem;
}

.detail-value {
    display: block;
    font-weight: 600;
    color: var(--dark-color);
    font-size: 0.95rem;
}

.exam-instructions {
    margin-top: 1rem;
    padding: 1rem;
    background: var(--warning-light);
    border-left: 3px solid var(--warning-color);
    border-radius: var(--radius-md);
}

.exam-instructions strong {
    color: var(--warning-color);
    display: block;
    margin-bottom: 0.5rem;
}

.exam-instructions p {
    margin: 0;
    color: var(--grey-700);
    font-size: 0.9rem;
}

.datesheet-footer {
    margin-top: 3rem;
    padding-top: 2rem;
    border-top: 2px solid var(--grey-200);
}

.datesheet-note {
    background: var(--info-light);
    padding: 1.5rem;
    border-radius: var(--radius-md);
    margin-bottom: 2rem;
}

.datesheet-note p {
    margin: 0 0 0.75rem 0;
    font-weight: 600;
    color: var(--info-color);
}

.datesheet-note ul {
    margin: 0;
    padding-left: 1.5rem;
    color: var(--grey-700);
}

.datesheet-note li {
    margin-bottom: 0.5rem;
}

.datesheet-signature {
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
    
    .datesheet-container {
        box-shadow: none;
        padding: 0;
    }
    
    .exam-card {
        page-break-inside: avoid;
    }
    
    .exam-date-group {
        page-break-inside: avoid;
    }
}

@media (max-width: 768px) {
    .datesheet-info-row {
        flex-direction: column;
        gap: 1rem;
    }
    
    .exam-card-header {
        flex-direction: column;
        gap: 1rem;
    }
    
    .exam-details-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>

