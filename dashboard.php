<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

// Get statistics
$total_students = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_courses = $db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$total_enrollments = $db->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();
$students_good = $db->query("SELECT COUNT(*) FROM students WHERE academic_standing = 'good'")->fetchColumn();
$students_probation = $db->query("SELECT COUNT(*) FROM students WHERE academic_standing = 'probation'")->fetchColumn();
$students_warning = $db->query("SELECT COUNT(*) FROM students WHERE academic_standing = 'warning'")->fetchColumn();
$students_suspension = $db->query("SELECT COUNT(*) FROM students WHERE academic_standing = 'suspension'")->fetchColumn();

// Get recent students
$recent_students = $db->query("SELECT * FROM students ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Get academic standing distribution
$standing_data = $db->query("
    SELECT academic_standing, COUNT(*) as count 
    FROM students 
    GROUP BY academic_standing
")->fetchAll();

$page_title = "Dashboard";
require_once 'includes/header.php';
?>

<h2 class="mb-4">Dashboard</h2>

<div class="row">
    <div class="col-md-4">
        <a href="students.php" style="text-decoration: none; color: inherit;">
            <div class="card stat-card primary">
                <div class="card-body">
                    <h6 class="text-muted">Total Students</h6>
                    <h2><?php echo $total_students; ?></h2>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="courses.php" style="text-decoration: none; color: inherit;">
            <div class="card stat-card success">
                <div class="card-body">
                    <h6 class="text-muted">Total Courses</h6>
                    <h2><?php echo $total_courses; ?></h2>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="enrollments.php" style="text-decoration: none; color: inherit;">
            <div class="card stat-card info">
                <div class="card-body">
                    <h6 class="text-muted">Active Enrollments</h6>
                    <h2><?php echo $total_enrollments; ?></h2>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-3">
        <a href="students.php?filter=good" style="text-decoration: none; color: inherit;">
            <div class="card stat-card success">
                <div class="card-body">
                    <h6 class="text-muted">Good Standing</h6>
                    <h2><?php echo $students_good; ?></h2>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="students.php?filter=probation" style="text-decoration: none; color: inherit;">
            <div class="card stat-card warning">
                <div class="card-body">
                    <h6 class="text-muted">On Probation</h6>
                    <h2><?php echo $students_probation; ?></h2>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="students.php?filter=warning" style="text-decoration: none; color: inherit;">
            <div class="card stat-card warning" style="opacity: 0.8">
                <div class="card-body">
                    <h6 class="text-muted">Academic Warning</h6>
                    <h2><?php echo $students_warning; ?></h2>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="students.php?filter=suspension" style="text-decoration: none; color: inherit;">
            <div class="card stat-card danger">
                <div class="card-body">
                    <h6 class="text-muted">Suspended</h6>
                    <h2><?php echo $students_suspension; ?></h2>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Recent Students</h5>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_students as $student): ?>
                        <tr>
                            <td><?php echo $student['student_id']; ?></td>
                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $student['academic_standing'] == 'good' ? 'success' : 
                                        ($student['academic_standing'] == 'probation' ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo ucfirst($student['academic_standing']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Academic Standing</h5>
            </div>
            <div class="card-body">
                <canvas id="standingChart"></canvas>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
const ctx = document.getElementById('standingChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_map('ucfirst', array_column($standing_data, 'academic_standing'))); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($standing_data, 'count')); ?>,
            backgroundColor: ['#198754', '#ffc107', '#fd7e14', '#dc3545']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
</script>
