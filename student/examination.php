<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_STUDENT);
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1><i class="fas fa-file-alt me-2"></i>Examination</h1>
            <p class="text-muted" style="margin: 0;">Access your academic transcript and exam datesheet</p>
        </div>
    </div>

    <div class="row">
        <!-- Transcript Card -->
        <div class="col-md-6 mb-4">
            <div class="card examination-card">
                <div class="card-header examination-card-header">
                    <div class="examination-icon-wrapper">
                        <i class="fas fa-scroll"></i>
                    </div>
                    <h2 class="card-title mb-0">Academic Transcript</h2>
                </div>
                <div class="card-body">
                    <p class="text-muted">View your complete academic record including all completed courses, grades, and GPA.</p>
                    <ul class="examination-features">
                        <li><i class="fas fa-check-circle text-success"></i> Complete course history</li>
                        <li><i class="fas fa-check-circle text-success"></i> Grade point average (GPA)</li>
                        <li><i class="fas fa-check-circle text-success"></i> Credit hours summary</li>
                        <li><i class="fas fa-check-circle text-success"></i> Official format</li>
                    </ul>
                    <div class="mt-4">
                        <a href="transcript.php" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-eye me-2"></i>View Transcript
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Datesheet Card -->
        <div class="col-md-6 mb-4">
            <div class="card examination-card">
                <div class="card-header examination-card-header">
                    <div class="examination-icon-wrapper">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <h2 class="card-title mb-0">Exam Datesheet</h2>
                </div>
                <div class="card-body">
                    <p class="text-muted">View your upcoming examination schedule with dates, times, and locations.</p>
                    <ul class="examination-features">
                        <li><i class="fas fa-check-circle text-success"></i> Exam dates and times</li>
                        <li><i class="fas fa-check-circle text-success"></i> Exam locations</li>
                        <li><i class="fas fa-check-circle text-success"></i> Duration information</li>
                        <li><i class="fas fa-check-circle text-success"></i> Course-wise schedule</li>
                    </ul>
                    <div class="mt-4">
                        <a href="datesheet.php" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-calendar-alt me-2"></i>View Datesheet
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.examination-card {
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-md);
    transition: all var(--transition-base);
    height: 100%;
    border: 1px solid var(--grey-200);
}

.examination-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
}

.examination-card-header {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    color: white;
    padding: 2rem 1.5rem;
    border-radius: var(--radius-lg) var(--radius-lg) 0 0;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.examination-icon-wrapper {
    width: 60px;
    height: 60px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.75rem;
    flex-shrink: 0;
}

.examination-card-header h2 {
    color: white;
    margin: 0;
    font-size: 1.5rem;
}

.examination-features {
    list-style: none;
    padding: 0;
    margin: 1.5rem 0;
}

.examination-features li {
    padding: 0.5rem 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 0.95rem;
}

.examination-features li i {
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .examination-card-header {
        flex-direction: column;
        text-align: center;
        padding: 1.5rem;
    }
    
    .examination-icon-wrapper {
        width: 50px;
        height: 50px;
        font-size: 1.5rem;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>

