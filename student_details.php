<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get student info
$stmt = $db->prepare("
    SELECT s.*, m.major_name, m.required_credits,
           a.first_name as advisor_first, a.last_name as advisor_last
    FROM students s
    LEFT JOIN majors m ON s.major_id = m.major_id
    LEFT JOIN advisors a ON s.advisor_id = a.advisor_id
    WHERE s.student_id = ?
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    header("Location: students.php");
    exit();
}

// Get enrollments
$enrollments = $db->prepare("
    SELECT e.*, c.course_code, c.course_name, c.credits
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    WHERE e.student_id = ?
    ORDER BY e.year DESC, e.semester DESC
");
$enrollments->execute([$student_id]);
$enrollments = $enrollments->fetchAll();

// Calculate statistics
$total_credits = 0;
$completed_credits = 0;
$total_grade_points = 0;
$graded_courses = 0;

foreach ($enrollments as $enrollment) {
    if ($enrollment['status'] == 'completed') {
        $completed_credits += $enrollment['credits'];
        if ($enrollment['grade'] !== null) {
            $total_grade_points += $enrollment['grade'] * $enrollment['credits'];
            $graded_courses += $enrollment['credits'];
        }
    }
    if ($enrollment['status'] != 'dropped') {
        $total_credits += $enrollment['credits'];
    }
}

$gpa = $graded_courses > 0 ? $total_grade_points / $graded_courses : 0;

$page_title = "Student Details";
require_once 'includes/header.php';
?>

<div class="mb-4">
    <a href="students.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to Students
    </a>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="bi bi-person-circle" style="font-size: 100px; color: #0d6efd;"></i>
                </div>
                <h4><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h4>
                <p class="text-muted">ID: <?php echo $student['student_id']; ?></p>
                
                <div class="mt-4">
                    <p><strong>Email:</strong><br><?php echo htmlspecialchars($student['email']); ?></p>
                    <p><strong>Major:</strong><br><?php echo htmlspecialchars($student['major_name'] ?? 'N/A'); ?></p>
                    <p><strong>Advisor:</strong><br>
                        <?php echo htmlspecialchars(($student['advisor_first'] ?? '') . ' ' . ($student['advisor_last'] ?? 'N/A')); ?>
                    </p>
                    <p><strong>Enrolled:</strong><br><?php echo date('M d, Y', strtotime($student['enrollment_date'])); ?></p>
                    <p><strong>Academic Standing:</strong><br>
                        <span class="badge bg-<?php 
                            echo $student['academic_standing'] == 'good' ? 'success' : 
                                ($student['academic_standing'] == 'probation' ? 'warning' : 'danger'); 
                        ?> fs-6">
                            <?php echo ucfirst($student['academic_standing']); ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="card stat-card primary">
                    <div class="card-body">
                        <h6 class="text-muted">Cumulative GPA</h6>
                        <h2><?php echo number_format($gpa, 2); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card stat-card success">
                    <div class="card-body">
                        <h6 class="text-muted">Credits Completed</h6>
                        <h2><?php echo $completed_credits; ?> / <?php echo $student['required_credits'] ?? 120; ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Course History</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Semester</th>
                                <th>Credits</th>
                                <th>Grade</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrollments as $enrollment): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($enrollment['course_code']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($enrollment['course_name']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($enrollment['semester'] . ' ' . $enrollment['year']); ?></td>
                                <td><?php echo $enrollment['credits']; ?></td>
                                <td>
                                    <?php if ($enrollment['grade'] !== null): ?>
                                        <strong><?php echo number_format($enrollment['grade'], 2); ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $enrollment['status'] == 'completed' ? 'success' : 'primary'; ?>">
                                        <?php echo ucfirst($enrollment['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">GPA Trend</h5>
            </div>
            <div class="card-body">
                <canvas id="gpaChart"></canvas>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Calculate semester GPAs
const semesterData = {};
<?php foreach ($enrollments as $enrollment): ?>
    <?php if ($enrollment['grade'] !== null && $enrollment['status'] == 'completed'): ?>
    if (!semesterData['<?php echo $enrollment["semester"] . " " . $enrollment["year"]; ?>']) {
        semesterData['<?php echo $enrollment["semester"] . " " . $enrollment["year"]; ?>'] = { points: 0, credits: 0 };
    }
    semesterData['<?php echo $enrollment["semester"] . " " . $enrollment["year"]; ?>'].points += <?php echo $enrollment['grade'] * $enrollment['credits']; ?>;
    semesterData['<?php echo $enrollment["semester"] . " " . $enrollment["year"]; ?>'].credits += <?php echo $enrollment['credits']; ?>;
    <?php endif; ?>
<?php endforeach; ?>

const labels = Object.keys(semesterData).reverse();
const gpas = labels.map(key => (semesterData[key].points / semesterData[key].credits).toFixed(2));
console.log(labels);
const ctx = document.getElementById('gpaChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Semester GPA',
            data: gpas,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13, 110, 253, 0.1)',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                max: 4.0
            }
        }
    }
});
</script>
