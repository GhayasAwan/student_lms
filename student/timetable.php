<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);

$conn = getConnection();
$student_id = $_SESSION['user_id'];
$message = '';
$timetable_data = [];

// Check if timetable table exists
$table_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'timetable'");
if ($table_check !== false && $table_check->num_rows > 0) {
    $table_exists = true;
} else {
    $message = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Timetable system is not initialized. Please contact your administrator.</div>';
}

if ($table_exists) {
    // Fetch enrolled courses for the student
    $courses_stmt = $conn->prepare("SELECT c.id, c.course_code, c.title 
                                    FROM enrollments e 
                                    JOIN courses c ON e.course_id = c.id 
                                    WHERE e.student_id = ? AND e.status = 'active' 
                                    ORDER BY c.course_code");
    if ($courses_stmt === false) {
        error_log("Error preparing courses statement: " . $conn->error);
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Unable to load your courses.</div>';
    } else {
        $courses_stmt->bind_param("i", $student_id);
        $courses_stmt->execute();
        $courses_result = $courses_stmt->get_result();

        // Days of the week
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        
        // Initialize timetable structure
        foreach ($days as $day) {
            $timetable_data[$day] = [];
        }

        // Fetch timetable entries for enrolled courses
        if ($courses_result->num_rows > 0) {
            $course_ids = [];
            while ($course = $courses_result->fetch_assoc()) {
                $course_ids[] = $course['id'];
            }
            $courses_stmt->close();

            if (!empty($course_ids)) {
                $placeholders = implode(',', array_fill(0, count($course_ids), '?'));
                $timetable_stmt = $conn->prepare("SELECT t.*, c.course_code, c.title, c.id as course_id,
                                                 u.full_name as instructor_name
                                                 FROM timetable t 
                                                 JOIN courses c ON t.course_id = c.id 
                                                 JOIN users u ON c.instructor_id = u.id
                                                 WHERE t.course_id IN ($placeholders) 
                                                 ORDER BY t.day_of_week, t.start_time");
                if ($timetable_stmt !== false) {
                    $timetable_stmt->bind_param(str_repeat('i', count($course_ids)), ...$course_ids);
                    $timetable_stmt->execute();
                    $timetable_result = $timetable_stmt->get_result();

                    while ($entry = $timetable_result->fetch_assoc()) {
                        $day = $entry['day_of_week'];
                        $timetable_data[$day][] = $entry;
                    }
                    $timetable_stmt->close();
                }
            }
        } else {
            $courses_stmt->close();
            $message = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> You are not enrolled in any active courses yet.</div>';
        }
    }
}
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1><i class="fas fa-calendar-alt me-2"></i>My Class Timetable</h1>
            <p class="text-muted" style="margin: 0;">Your weekly class schedule for all enrolled courses</p>
        </div>
        <div class="header-actions">
            <span class="badge bg-info">
                <i class="fas fa-eye"></i> Read Only View
            </span>
        </div>
    </div>

    <?php if (!empty($message)) echo $message; ?>

    <?php if ($table_exists): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="card-title mb-0">
                    <i class="fas fa-clock me-2"></i>Weekly Schedule
                </h2>
            </div>
            <div class="card-body">
                <?php 
                $has_entries = false;
                foreach ($timetable_data as $day => $entries) {
                    if (!empty($entries)) {
                        $has_entries = true;
                        break;
                    }
                }
                ?>

                <?php if ($has_entries): ?>
                    <div class="timetable-container">
                        <?php 
                        $day_colors = [
                            'Monday' => '#3b82f6',
                            'Tuesday' => '#10b981',
                            'Wednesday' => '#f59e0b',
                            'Thursday' => '#8b5cf6',
                            'Friday' => '#ef4444',
                            'Saturday' => '#06b6d4',
                            'Sunday' => '#ec4899'
                        ];
                        
                        foreach ($days as $day): 
                            $entries = $timetable_data[$day];
                            if (!empty($entries)):
                        ?>
                            <div class="timetable-day-card">
                                <div class="timetable-day-header" style="background: linear-gradient(135deg, <?php echo $day_colors[$day]; ?>, <?php echo $day_colors[$day]; ?>dd);">
                                    <h3 class="mb-0">
                                        <i class="fas fa-calendar-day me-2"></i><?php echo $day; ?>
                                    </h3>
                                </div>
                                <div class="timetable-day-body">
                                    <?php foreach ($entries as $entry): 
                                        $start_time = date('h:i A', strtotime($entry['start_time']));
                                        $end_time = date('h:i A', strtotime($entry['end_time']));
                                    ?>
                                        <div class="timetable-entry">
                                            <div class="timetable-entry-time">
                                                <i class="fas fa-clock"></i>
                                                <strong><?php echo $start_time; ?> - <?php echo $end_time; ?></strong>
                                            </div>
                                            <div class="timetable-entry-course">
                                                <h4><?php echo htmlspecialchars($entry['course_code']); ?></h4>
                                                <p class="text-muted mb-1"><?php echo htmlspecialchars($entry['title']); ?></p>
                                                <?php if (isset($entry['instructor_name'])): ?>
                                                    <small class="text-muted">
                                                        <i class="fas fa-chalkboard-teacher"></i> 
                                                        <?php echo htmlspecialchars($entry['instructor_name']); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="timetable-entry-location">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <span><?php echo htmlspecialchars($entry['location']); ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state py-5">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h3>No Timetable Available</h3>
                        <p class="text-muted">Timetable entries have not been added for your enrolled courses yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Summary Statistics -->
        <?php 
        $total_classes = 0;
        $total_courses = 0;
        $unique_locations = [];
        foreach ($timetable_data as $entries) {
            foreach ($entries as $entry) {
                $total_classes++;
                if (!in_array($entry['location'], $unique_locations)) {
                    $unique_locations[] = $entry['location'];
                }
            }
        }
        $courses_with_timetable = [];
        foreach ($timetable_data as $entries) {
            foreach ($entries as $entry) {
                if (!in_array($entry['course_id'], $courses_with_timetable)) {
                    $courses_with_timetable[] = $entry['course_id'];
                }
            }
        }
        $total_courses = count($courses_with_timetable);
        ?>

        <?php if ($has_entries): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon stat-primary">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_classes; ?></h3>
                        <p>Total Classes Per Week</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon stat-success">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_courses; ?></h3>
                        <p>Courses Scheduled</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon stat-info">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo count($unique_locations); ?></h3>
                        <p>Different Locations</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.timetable-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.timetable-day-card {
    background: white;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-md);
    overflow: hidden;
    transition: transform var(--transition-base), box-shadow var(--transition-base);
}

.timetable-day-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.timetable-day-header {
    padding: 1rem 1.25rem;
    color: white;
    font-weight: 600;
}

.timetable-day-body {
    padding: 1rem;
}

.timetable-entry {
    background: var(--grey-50);
    border-left: 4px solid var(--primary-color);
    border-radius: var(--radius-md);
    padding: 1rem;
    margin-bottom: 1rem;
    transition: all var(--transition-base);
}

.timetable-entry:hover {
    background: var(--grey-100);
    border-left-color: var(--primary-light);
    transform: translateX(4px);
}

.timetable-entry:last-child {
    margin-bottom: 0;
}

.timetable-entry-time {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--primary-color);
    font-size: 0.9rem;
    margin-bottom: 0.75rem;
}

.timetable-entry-course h4 {
    font-size: 1.1rem;
    color: var(--dark-color);
    margin-bottom: 0.25rem;
}

.timetable-entry-location {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--grey-600);
    font-size: 0.9rem;
    margin-top: 0.75rem;
    padding-top: 0.75rem;
    border-top: 1px solid var(--grey-200);
}

.timetable-entry-location i {
    color: var(--secondary-color);
}

@media (max-width: 768px) {
    .timetable-container {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
closeConnection($conn);
require_once '../includes/footer.php';
?>

