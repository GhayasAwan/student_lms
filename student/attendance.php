<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];
$message = '';
$attendance_data = [];

// Ensure attendance table exists
$table_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'attendance_records'");
if ($table_check !== false && $table_check->num_rows > 0) {
    $table_exists = true;
} else {
    $message = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Attendance records are not available yet. Please contact your instructor.</div>';
}

if ($table_exists) {
    // Fetch active courses for the student
    $courses_stmt = $conn->prepare("SELECT c.id, c.title, c.course_code, c.start_date
                                    FROM enrollments e
                                    JOIN courses c ON c.id = e.course_id
                                    WHERE e.student_id = ? AND e.status = 'active'
                                    ORDER BY c.title");
    if ($courses_stmt === false) {
        error_log("Error preparing student courses statement: " . $conn->error);
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Unable to load your courses at the moment.</div>';
    } else {
        $courses_stmt->bind_param("i", $student_id);
        $courses_stmt->execute();
        $courses_result = $courses_stmt->get_result();

        if ($courses_result->num_rows > 0) {
            while ($course = $courses_result->fetch_assoc()) {
                $course_id = $course['id'];

                // Fetch attendance summary for the course
                $summary = [
                    'total_classes' => 0,
                    'attended_classes' => 0,
                    'absent_classes' => 0,
                    'percentage' => null,
                    'absences' => []
                ];

                $summary_stmt = $conn->prepare("SELECT
                        COUNT(*) AS total_classes,
                        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS attended_classes,
                        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_classes
                    FROM attendance_records
                    WHERE course_id = ? AND student_id = ?");
                if ($summary_stmt !== false) {
                    $summary_stmt->bind_param("ii", $course_id, $student_id);
                    $summary_stmt->execute();
                    $summary_result = $summary_stmt->get_result()->fetch_assoc();
                    $summary_stmt->close();

                    if ($summary_result) {
                        $summary['total_classes'] = intval($summary_result['total_classes']);
                        $summary['attended_classes'] = intval($summary_result['attended_classes']);
                        $summary['absent_classes'] = intval($summary_result['absent_classes']);
                        if ($summary['total_classes'] > 0) {
                            $summary['percentage'] = round(($summary['attended_classes'] / $summary['total_classes']) * 100, 1);
                        }
                    }
                }

                // Fetch absent dates
                $absent_stmt = $conn->prepare("SELECT attendance_date, notes
                                               FROM attendance_records
                                               WHERE course_id = ? AND student_id = ? AND status = 'absent'
                                               ORDER BY attendance_date DESC");
                if ($absent_stmt !== false) {
                    $absent_stmt->bind_param("ii", $course_id, $student_id);
                    $absent_stmt->execute();
                    $absent_result = $absent_stmt->get_result();

                    while ($absence = $absent_result->fetch_assoc()) {
                        $absence['day_name'] = date('l', strtotime($absence['attendance_date']));
                        $summary['absences'][] = $absence;
                    }
                    $absent_stmt->close();
                }

                $attendance_data[] = [
                    'course' => $course,
                    'summary' => $summary
                ];
            }
        } else {
            $message = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> You are not enrolled in any active courses yet.</div>';
        }

        $courses_stmt->close();
    }
}
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1>Attendance Overview</h1>
            <p class="text-muted" style="margin: 0;">Track your lecture presence across all active courses</p>
        </div>
        <div class="header-actions">
            <span class="badge bg-secondary">
                <i class="fas fa-user-check"></i> Read Only Access
            </span>
        </div>
    </div>

    <?php if (!empty($message)) echo $message; ?>

    <?php if ($table_exists && !empty($attendance_data)): ?>
        <?php foreach ($attendance_data as $item):
            $course = $item['course'];
            $summary = $item['summary'];
            $percentage = $summary['percentage'];
            $percentage_badge = 'bg-success';
            if ($percentage !== null && $percentage < 75) {
                $percentage_badge = 'bg-danger';
            } elseif ($percentage !== null && $percentage < 85) {
                $percentage_badge = 'bg-warning text-dark';
            }
        ?>
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h2 class="card-title mb-0">
                            <i class="fas fa-book me-2"></i><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['title']); ?>
                        </h2>
                        <small class="text-muted">Attendance since <?php echo $course['start_date'] ? date('M d, Y', strtotime($course['start_date'])) : 'enrollment'; ?></small>
                    </div>
                    <div>
                        <span class="badge <?php echo $percentage !== null ? $percentage_badge : 'bg-secondary'; ?> py-2 px-3 fs-6">
                            <?php echo $percentage !== null ? $percentage . '%' : 'No Records'; ?> Attendance
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon stat-primary"><i class="fas fa-chalkboard"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $summary['total_classes']; ?></h3>
                                <p>Total Recorded Classes</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon stat-success"><i class="fas fa-user-check"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $summary['attended_classes']; ?></h3>
                                <p>Classes Attended</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon stat-warning"><i class="fas fa-user-times"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $summary['absent_classes']; ?></h3>
                                <p>Absences</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon stat-info"><i class="fas fa-chart-line"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $percentage !== null ? $percentage . '%' : '—'; ?></h3>
                                <p>Attendance Rate</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <h3 class="h5 mb-3"><i class="fas fa-calendar-times text-danger me-2"></i>Absent Sessions</h3>
                        <?php if (!empty($summary['absences'])): ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Day</th>
                                            <th>Instructor Note</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($summary['absences'] as $absence): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($absence['attendance_date'])); ?></td>
                                                <td><?php echo $absence['day_name']; ?></td>
                                                <td><?php echo !empty($absence['notes']) ? htmlspecialchars($absence['notes']) : '<span class="text-muted">No note provided</span>'; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state py-4">
                                <i class="fas fa-smile-beam"></i>
                                <h4>No absences recorded</h4>
                                <p class="text-muted mb-0">Great job keeping a perfect attendance record.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php elseif ($table_exists && empty($attendance_data) && empty($message)): ?>
        <div class="card">
            <div class="card-body">
                <div class="empty-state">
                    <i class="fas fa-info-circle"></i>
                    <h3>No attendance records available</h3>
                    <p>Your instructors have not posted any attendance updates yet.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
closeConnection($conn);
require_once '../includes/footer.php';
?>

