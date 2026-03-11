<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

// Academic standing distribution
$standing_stats = $db->query("
    SELECT academic_standing, COUNT(*) as count
    FROM students
    GROUP BY academic_standing
")->fetchAll();

// Top performing students
$top_students = $db->query("
    SELECT s.student_id, s.first_name, s.last_name, 
           AVG(e.grade) as gpa,
           COUNT(DISTINCT e.enrollment_id) as courses_completed
    FROM students s
    LEFT JOIN enrollments e ON s.student_id = e.student_id AND e.status = 'completed'
    GROUP BY s.student_id
    HAVING gpa > 0
    ORDER BY gpa DESC
    LIMIT 10
")->fetchAll();

// Course enrollment statistics
$course_stats = $db->query("
    SELECT c.course_code, c.course_name,
           COUNT(e.enrollment_id) as total_enrollments,
           AVG(e.grade) as avg_grade
    FROM courses c
    LEFT JOIN enrollments e ON c.course_id = e.course_id
    GROUP BY c.course_id
    ORDER BY total_enrollments DESC
    LIMIT 10
")->fetchAll();

// Enrollment trends by semester
$enrollment_trends = $db->query("
    SELECT semester, year, COUNT(*) as count
    FROM enrollments
    GROUP BY semester, year
    ORDER BY year, 
             CASE semester 
                WHEN 'Spring' THEN 1 
                WHEN 'Summer' THEN 2 
                WHEN 'Fall' THEN 3 
             END
")->fetchAll();

$page_title = "Reports";
require_once 'includes/header.php';
?>

<h2 class="mb-4">Reports & Analytics</h2>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Academic Standing Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="standingChart"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Enrollment Trends</h5>
            </div>
            <div class="card-body">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Top Performing Students</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Student</th>
                                <th>GPA</th>
                                <th>Courses</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; foreach ($top_students as $student): ?>
                            <tr>
                                <td><?php echo $rank++; ?></td>
                                <td>
                                    <a href="student_details.php?id=<?php echo $student['student_id']; ?>">
                                        <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                    </a>
                                </td>
                                <td><strong><?php echo number_format($student['gpa'], 2); ?></strong></td>
                                <td><?php echo $student['courses_completed']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Most Popular Courses</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Enrollments</th>
                                <th>Avg Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($course_stats as $course): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($course['course_code']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($course['course_name']); ?></small>
                                </td>
                                <td><?php echo $course['total_enrollments']; ?></td>
                                <td><?php echo $course['avg_grade'] ? number_format($course['avg_grade'], 2) : 'N/A'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Academic Standing Chart
const standingCtx = document.getElementById('standingChart').getContext('2d');
new Chart(standingCtx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_map('ucfirst', array_column($standing_stats, 'academic_standing'))); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($standing_stats, 'count')); ?>,
            backgroundColor: ['#198754', '#ffc107', '#fd7e14', '#dc3545']
        }]
    },
    options: {
        responsive: true,
        aspectRatio: 2,
        plugins: {
            legend: { position: 'right' }
        }
    }
});

// Enrollment Trends Chart
const trendCtx = document.getElementById('trendChart').getContext('2d');
new Chart(trendCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_map(function($t) { 
            return $t['semester'] . ' ' . $t['year']; 
        }, $enrollment_trends)); ?>,
        datasets: [{
            label: 'Enrollments',
            data: <?php echo json_encode(array_column($enrollment_trends, 'count')); ?>,
            backgroundColor: '#0d6efd'
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>
